<?php
// Route /api/attente
require "affecter.php";

// GET /api/attente?categorie=voirie : le plus ancien signalement qui attend une equipe.
// Seul le service B peut appeler cette route, quand une equipe redevient libre
if ($methode == "GET") {
    autoriser($utilisateur, ["service"]);
    $signalement = plusAncien($pdo, $_GET["categorie"] ?? "");
    if (!$signalement) {
        repondre(404, ["erreur" => "Personne n'attend dans cette catégorie."]);
    }
    repondre(200, $signalement);
}
?>
