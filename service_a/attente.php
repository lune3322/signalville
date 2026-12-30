<?php
// Route /api/attente
require "affecter.php";

// GET /api/attente?categorie=voirie : le plus ancien signalement qui attend une equipe.
// Le service B appelle cette route quand une equipe redevient libre
if ($methode == "GET") {
    $signalement = plusAncien($pdo, $_GET["categorie"] ?? "");
    if (!$signalement) {
        repondre(404, ["erreur" => "Personne n'attend dans cette catégorie."]);
    }
    repondre(200, $signalement);
}
?>
