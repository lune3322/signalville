<?php
// Cette page recoit le formulaire "Affecter" de agent.php et de signalement.php
// C'est l'operation commune : le site demande au service A, et A demande au service B
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seul l'agent peut affecter une equipe
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "agent") {
    header("Location: connexion.php");
    exit;
}

// Si on ouvre cette page sans passer par le formulaire, retour a son espace
if (!isset($_POST["signalement_id"]) || !isset($_POST["equipe_id"])) {
    header("Location: agent.php");
    exit;
}

// CORRECTION CSRF : on refuse la demande si le jeton est absent ou faux
require_once "csrf.php";
verifierJeton();

require_once "services.php";

// (int) : transforme en nombre, car on le met dans une adresse
$signalement_id = (int) $_POST["signalement_id"];

// SERVICE A : il verifie le signalement, demande l'equipe a B, puis change le statut
$reponse = appeler("POST", SERVICE_A . "affectations", [
    "signalement_id" => $signalement_id,
    "equipe_id"      => (int) $_POST["equipe_id"]
]);

// A repond avec un mot : ok, occupee, deja, choix, inconnu ou panne (B ne repond pas).
// Si A lui-meme ne repond pas, il n'y a pas de mot
$resultat = $reponse["donnees"]["resultat"] ?? "panneA";

if ($resultat == "inconnu") {
    header("Location: agent.php");
    exit;
}

// Si l'agent a utilise le tableau de agent.php, on revient sur ce tableau
if (isset($_POST["page"]) && $_POST["page"] == "agent") {
    header("Location: agent.php?affectation=" . $resultat);
    exit;
}
header("Location: signalement.php?id=" . $signalement_id . "&affectation=" . $resultat);
exit;
?>
