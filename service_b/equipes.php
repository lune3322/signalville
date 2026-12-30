<?php
// Route /api/equipes

// GET /api/equipes : toutes les equipes. GET /api/equipes?chef_id=3 : celles d'un chef
if ($methode == "GET") {
    if (isset($_GET["chef_id"])) {
        $stmt = $pdo->prepare("SELECT * FROM equipe WHERE chef_id = :chef_id");
        $stmt->execute(["chef_id" => $_GET["chef_id"]]);
    } else {
        $stmt = $pdo->query("SELECT * FROM equipe");
    }
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}
?>
