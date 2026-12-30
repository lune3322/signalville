<?php
// Route /api/equipes

// GET /api/equipes : l'agent voit toutes les equipes, un chef voit seulement les siennes
if ($methode == "GET") {
    autoriser($utilisateur, ["chef", "agent"]);

    if ($utilisateur["profil"] == "chef") {
        $stmt = $pdo->prepare("SELECT * FROM equipe WHERE chef_id = :chef_id");
        $stmt->execute(["chef_id" => $utilisateur["sub"]]);
    } else {
        $stmt = $pdo->query("SELECT * FROM equipe");
    }
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}
?>
