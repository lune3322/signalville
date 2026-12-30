<?php
// Route /api/interventions

// L'intervention qui existe deja pour ce signalement, ou false
function trouverIntervention($pdo, $signalement_id)
{
    $sql  = "SELECT id, signalement_id FROM intervention WHERE signalement_id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $signalement_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Cree l'intervention, l'equipe devient occupee et son chef est prevenu
function creerIntervention($pdo, $equipe, $signalement_id, $titre, $adresse)
{
    // titre et adresse sont copies ici : la table signalement n'est pas dans la base de ce service
    $sql = "INSERT INTO intervention (signalement_id, titre, adresse, equipe_id, statut, date_debut)
            VALUES (:signalement_id, :titre, :adresse, :equipe_id, 'En cours', CURDATE())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "signalement_id" => $signalement_id,
        "titre"          => $titre,
        "adresse"        => $adresse,
        "equipe_id"      => $equipe["id"]
    ]);
    $nouvelle = (int) $pdo->lastInsertId();

    $sql  = "UPDATE equipe SET etat = 'Occupée' WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $equipe["id"]]);

    $message = "Nouvelle tâche pour " . $equipe["nom"] . " : « " . $titre . " ».";
    envoyerNotification($pdo, $equipe["chef_id"], $message, $signalement_id);
    return $nouvelle;
}

// GET /api/interventions : l'agent les voit toutes (?signalement_id=2 : celle d'un signalement),
// un chef voit seulement celles de ses equipes
if ($methode == "GET") {
    autoriser($utilisateur, ["chef", "agent"]);
    $sql = "SELECT intervention.*, equipe.nom AS equipe
            FROM intervention
            JOIN equipe ON equipe.id = intervention.equipe_id";
    $valeurs = [];
    if ($utilisateur["profil"] == "chef") {
        $sql .= " WHERE equipe.chef_id = :chef_id";
        $valeurs["chef_id"] = $utilisateur["sub"];
    } elseif (isset($_GET["signalement_id"])) {
        $sql .= " WHERE intervention.signalement_id = :signalement_id";
        $valeurs["signalement_id"] = $_GET["signalement_id"];
    }
    $stmt = $pdo->prepare($sql . " ORDER BY intervention.id");
    $stmt->execute($valeurs);
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

// POST /api/interventions : le service A demande une equipe pour un signalement. Lui seul peut le faire
if ($methode == "POST") {
    autoriser($utilisateur, ["service"]);
    if (empty($donnees["signalement_id"]) || empty($donnees["titre"])
        || empty($donnees["adresse"]) || empty($donnees["categorie"])) {
        repondre(400, ["erreur" => "Il manque un champ."]);
    }

    // Deja une intervention ? A n'a pas recu notre premiere reponse et redemande :
    // on renvoie la meme, sinon 2 equipes partiraient au meme endroit
    $existante = trouverIntervention($pdo, $donnees["signalement_id"]);
    if ($existante) {
        repondre(200, ["id" => $existante["id"]]);
    }

    if (!empty($donnees["equipe_id"])) {
        // L'agent a choisi une equipe
        $stmt = $pdo->prepare("SELECT * FROM equipe WHERE id = :id");
        $stmt->execute(["id" => $donnees["equipe_id"]]);
    } else {
        // Automatique : une equipe de cette specialite. ORDER BY etat : "Disponible" passe avant "Occupée"
        $stmt = $pdo->prepare("SELECT * FROM equipe WHERE specialite = :categorie ORDER BY etat, id LIMIT 1");
        $stmt->execute(["categorie" => $donnees["categorie"]]);
    }
    $equipe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$equipe) {
        repondre(404, ["erreur" => "Aucune équipe ne correspond."]);
    }
    if ($equipe["etat"] != "Disponible") {
        repondre(409, ["erreur" => "Cette équipe est déjà occupée."]);
    }

    $nouvelle = creerIntervention($pdo, $equipe, $donnees["signalement_id"], $donnees["titre"], $donnees["adresse"]);
    repondre(201, ["id" => $nouvelle]);
}

// PUT /api/interventions/3 : le chef termine son intervention
if ($methode == "PUT" && $id !== null) {
    autoriser($utilisateur, ["chef"]);
    if (($donnees["statut"] ?? "") != "Terminée") {
        repondre(400, ["resultat" => "inconnue", "erreur" => "Le statut doit être « Terminée »."]);
    }

    // equipe.chef_id = :chef_id : un chef ne peut pas terminer l'intervention d'un autre chef (son numero vient du jeton)
    $sql = "SELECT intervention.id, intervention.statut, intervention.signalement_id,
                   equipe.id AS equipe_id, equipe.nom, equipe.specialite, equipe.chef_id
            FROM intervention
            JOIN equipe ON equipe.id = intervention.equipe_id
            WHERE intervention.id = :id AND equipe.chef_id = :chef_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $id, "chef_id" => $utilisateur["sub"]]);
    $intervention = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$intervention) {
        repondre(404, ["resultat" => "inconnue", "erreur" => "Cette intervention n'existe pas dans vos équipes."]);
    }
    if ($intervention["statut"] != "En cours") {
        repondre(409, ["resultat" => "deja", "erreur" => "Cette intervention est déjà terminée."]);
    }

    // 1. SERVICE A : le signalement est resolu. Si A est en panne, on s'arrete : rien n'est change
    $reponse = appeler("PUT", SERVICE_A . "signalements/" . $intervention["signalement_id"], ["statut" => "Résolu"]);
    if ($reponse["code"] != 200) {
        repondre(503, ["resultat" => "panne", "erreur" => "Le service des signalements ne répond pas."]);
    }

    // 2. SERVICE B : A a reussi, donc on termine l'intervention et l'equipe est libre
    $sql  = "UPDATE intervention SET statut = 'Terminée', date_fin = CURDATE() WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $id]);

    $sql  = "UPDATE equipe SET etat = 'Disponible' WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $intervention["equipe_id"]]);

    // 3. L'equipe est libre : on demande a A le plus ancien signalement qui attend dans sa specialite
    $reponse = appeler("GET", SERVICE_A . "attente?categorie=" . urlencode($intervention["specialite"]));
    if ($reponse["code"] == 200) {
        $suivant = $reponse["donnees"];

        // On previent d'abord A, puis on cree l'intervention seulement si A a dit oui
        $reponse = appeler("PUT", SERVICE_A . "signalements/" . $suivant["id"], ["statut" => "En cours"]);
        if ($reponse["code"] == 200 && !trouverIntervention($pdo, $suivant["id"])) {
            $equipe = ["id" => $intervention["equipe_id"], "nom" => $intervention["nom"], "chef_id" => $intervention["chef_id"]];
            creerIntervention($pdo, $equipe, $suivant["id"], $suivant["titre"], $suivant["adresse"]);
            repondre(200, ["resultat" => "suivant"]);
        }
    }
    repondre(200, ["resultat" => "ok"]);
}
?>
