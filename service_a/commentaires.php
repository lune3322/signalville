<?php
// Route /api/commentaires

// GET /api/commentaires?signalement_id=3 : les commentaires d'un signalement
if ($methode == "GET") {
    $sql  = "SELECT * FROM commentaire WHERE signalement_id = :id ORDER BY id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $_GET["signalement_id"] ?? 0]);
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

// POST /api/commentaires : ajouter un commentaire
if ($methode == "POST") {
    if (trim($donnees["contenu"] ?? "") == "" || empty($donnees["signalement_id"]) || empty($donnees["auteur_id"])
        || empty($donnees["auteur_prenom"]) || empty($donnees["auteur_profil"])) {
        repondre(400, ["erreur" => "Il manque un champ."]);
    }

    // Le prenom et le profil sont copies ici : la table utilisateur n'est pas dans la base de ce service
    $sql = "INSERT INTO commentaire
            (contenu, date_creation, signalement_id, auteur_id, auteur_prenom, auteur_profil)
            VALUES
            (:contenu, CURDATE(), :signalement_id, :auteur_id, :auteur_prenom, :auteur_profil)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "contenu"        => $donnees["contenu"],
        "signalement_id" => $donnees["signalement_id"],
        "auteur_id"      => $donnees["auteur_id"],
        "auteur_prenom"  => $donnees["auteur_prenom"],
        "auteur_profil"  => $donnees["auteur_profil"]
    ]);
    repondre(201, ["id" => (int) $pdo->lastInsertId()]);
}
?>
