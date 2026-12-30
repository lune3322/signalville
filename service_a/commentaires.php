<?php
// Route /api/commentaires : pour le citoyen (ses signalements) et l'agent (tous)
autoriser($utilisateur, ["citoyen", "agent"]);

// GET /api/commentaires?signalement_id=3 : les commentaires d'un signalement
if ($methode == "GET") {
    $signalement = chercherSignalement($pdo, $_GET["signalement_id"] ?? 0, $utilisateur);

    $sql  = "SELECT * FROM commentaire WHERE signalement_id = :id ORDER BY id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $signalement["id"]]);
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

// POST /api/commentaires : ajouter un commentaire
if ($methode == "POST") {
    if (trim($donnees["contenu"] ?? "") == "") {
        repondre(400, ["erreur" => "Le commentaire est vide."]);
    }
    $signalement = chercherSignalement($pdo, $donnees["signalement_id"] ?? 0, $utilisateur);

    // L'auteur vient du jeton signe : on ne peut pas ecrire au nom de quelqu'un d'autre.
    // Son prenom et son profil sont copies ici : la table utilisateur n'est pas dans la base de ce service
    $sql = "INSERT INTO commentaire
            (contenu, date_creation, signalement_id, auteur_id, auteur_prenom, auteur_profil)
            VALUES
            (:contenu, CURDATE(), :signalement_id, :auteur_id, :auteur_prenom, :auteur_profil)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "contenu"        => $donnees["contenu"],
        "signalement_id" => $signalement["id"],
        "auteur_id"      => $utilisateur["sub"],
        "auteur_prenom"  => $utilisateur["prenom"],
        "auteur_profil"  => $utilisateur["profil"]
    ]);
    repondre(201, ["id" => (int) $pdo->lastInsertId()]);
}
?>
