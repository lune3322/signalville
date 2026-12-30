<?php
// Route /api/compteurs : publique, sans jeton. Elle donne seulement 3 nombres, aucune donnee personnelle

// GET /api/compteurs : le nombre de signalements par statut, pour la page d'accueil
if ($methode == "GET") {
    $compteurs = ["Nouveau" => 0, "En cours" => 0, "Résolu" => 0];
    $stmt = $pdo->query("SELECT statut, COUNT(*) AS total FROM signalement GROUP BY statut");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $compteurs[$row["statut"]] = $row["total"];
    }
    repondre(200, $compteurs);
}
?>
