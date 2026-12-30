<?php
// Route /api/signalements
require "affecter.php";

// GET /api/signalements/3 : un seul signalement
if ($methode == "GET" && $id !== null) {
    $sql  = "SELECT * FROM signalement WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $id]);
    $signalement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$signalement) {
        repondre(404, ["erreur" => "Ce signalement n'existe pas."]);
    }
    repondre(200, $signalement);
}

// GET /api/signalements?citoyen_id=1&mot=fuite : la liste. Les 2 parametres sont facultatifs
if ($methode == "GET") {
    $sql     = "SELECT * FROM signalement WHERE CONCAT(titre, ' ', adresse) LIKE :mot";
    $valeurs = ["mot" => "%" . ($_GET["mot"] ?? "") . "%"];

    if (isset($_GET["citoyen_id"])) {
        $sql .= " AND citoyen_id = :citoyen_id";
        $valeurs["citoyen_id"] = $_GET["citoyen_id"];
    }
    $stmt = $pdo->prepare($sql . " ORDER BY id");
    $stmt->execute($valeurs);
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC)); // fetchAll : toutes les lignes dans un tableau
}

// POST /api/signalements : declarer un probleme
if ($methode == "POST") {
    $titre       = trim($donnees["titre"] ?? "");
    $description = trim($donnees["description"] ?? "");
    $categorie   = $donnees["categorie"] ?? "";
    $adresse     = trim($donnees["adresse"] ?? "");
    $categories  = ["voirie", "eclairage", "eau", "proprete", "autre"];

    if ($titre == "" || $description == "" || $adresse == "" || empty($donnees["citoyen_id"])
        || !in_array($categorie, $categories, true)) {
        repondre(400, ["erreur" => "Il manque un champ, ou la catégorie n'existe pas."]);
    }

    $sql = "INSERT INTO signalement
            (titre, description, categorie, adresse, photo, statut, date_creation, citoyen_id)
            VALUES
            (:titre, :description, :categorie, :adresse, :photo, 'Nouveau', CURDATE(), :citoyen_id)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "titre"       => $titre,
        "description" => $description,
        "categorie"   => $categorie,
        "adresse"     => $adresse,
        "photo"       => $donnees["photo"] ?? null,
        "citoyen_id"  => $donnees["citoyen_id"]
    ]);
    $nouveau = (int) $pdo->lastInsertId();

    // Affectation automatique : on propose a B le plus ancien de cette categorie.
    // Si B est en panne ou si l'equipe est occupee, il attend : le signalement est quand meme enregistre
    $signalement = plusAncien($pdo, $categorie);
    if ($signalement) {
        demanderIntervention($pdo, $signalement);
    }
    repondre(201, ["id" => $nouveau]);
}

// PUT /api/signalements/3 : changer le statut. C'est le service B qui appelle cette route
if ($methode == "PUT" && $id !== null) {
    $statut = $donnees["statut"] ?? "";
    if ($statut != "En cours" && $statut != "Résolu") {
        repondre(400, ["erreur" => "Le statut doit être « En cours » ou « Résolu »."]);
    }

    $sql  = "SELECT titre, statut, citoyen_id FROM signalement WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $id]);
    $signalement = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$signalement) {
        repondre(404, ["erreur" => "Ce signalement n'existe pas."]);
    }

    // Si le statut est deja le bon, on ne refait rien (sinon le citoyen aurait 2 notifications)
    if ($signalement["statut"] != $statut) {
        $sql  = "UPDATE signalement SET statut = :statut WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["statut" => $statut, "id" => $id]);

        // Prevenir le citoyen que son probleme est regle
        if ($statut == "Résolu") {
            $message = "Votre problème « " . $signalement["titre"] . " » est réglé.";
            envoyerNotification($pdo, $signalement["citoyen_id"], $message, $id);
        }
    }
    repondre(200, ["id" => $id, "statut" => $statut]);
}
?>
