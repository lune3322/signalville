<?php
// Route /api/affectations
require "affecter.php";

// POST /api/affectations : l'agent choisit une equipe pour un signalement
if ($methode == "POST") {
    autoriser($utilisateur, ["agent"]);
    $sql  = "SELECT id, titre, adresse, categorie, statut FROM signalement WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $donnees["signalement_id"] ?? 0]);
    $signalement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$signalement) {
        repondre(404, ["resultat" => "inconnu", "erreur" => "Ce signalement n'existe pas."]);
    }
    if (empty($donnees["equipe_id"])) {
        repondre(400, ["resultat" => "choix", "erreur" => "Il manque l'équipe."]);
    }
    // Un signalement "En cours" ou "Résolu" a deja eu son equipe
    if ($signalement["statut"] != "Nouveau") {
        repondre(409, ["resultat" => "deja", "erreur" => "Ce signalement a déjà une équipe."]);
    }

    // On demande a B, puis on traduit son code pour le site
    $code = demanderIntervention($pdo, $signalement, $donnees["equipe_id"]);
    if ($code == 201 || $code == 200) {
        repondre(201, ["resultat" => "ok"]);
    }
    if ($code == 404) {
        repondre(404, ["resultat" => "choix", "erreur" => "Cette équipe n'existe pas."]);
    }
    if ($code == 409) {
        repondre(409, ["resultat" => "occupee", "erreur" => "Cette équipe est déjà occupée."]);
    }
    // Autre code, ou 0 : B est en panne
    repondre(503, ["resultat" => "panne", "erreur" => "Le service des équipes ne répond pas."]);
}
?>
