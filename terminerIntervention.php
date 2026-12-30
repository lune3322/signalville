<?php
// Cette page recoit le bouton "Terminer" de chef.php
// Le site demande au service B, et B demande au service A de passer le signalement a "Résolu"
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seul le chef peut terminer une intervention
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "chef") {
    header("Location: connexion.php");
    exit;
}

// Si on ouvre cette page sans cliquer sur le bouton, retour a son espace
if (!isset($_POST["intervention_id"])) {
    header("Location: chef.php");
    exit;
}

// CORRECTION CSRF : on refuse la demande si le jeton est absent ou faux
require_once "csrf.php";
verifierJeton();

require_once "services.php";

// SERVICE B : on envoie le numero du chef, B verifie que l'intervention est a une de ses equipes.
// (int) : transforme en nombre, car on le met dans une adresse
$reponse = appeler("PUT", SERVICE_B . "interventions/" . (int) $_POST["intervention_id"], [
    "statut"  => "Terminée",
    "chef_id" => $_SESSION["id"]
]);

// B repond avec un mot : ok, suivant, deja, inconnue ou panne (A ne repond pas).
// Si B lui-meme ne repond pas, il n'y a pas de mot
$resultat = $reponse["donnees"]["resultat"] ?? "panneB";

header("Location: chef.php?resultat=" . $resultat);
exit;
?>
