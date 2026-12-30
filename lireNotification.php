<?php
// Cette page recoit le bouton "J'ai vu" de mesNotifications.php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seuls le citoyen et le chef ont des notifications
if (!isset($_SESSION["profil"]) || ($_SESSION["profil"] != "citoyen" && $_SESSION["profil"] != "chef")) {
    header("Location: connexion.php");
    exit;
}

// Si on ouvre cette page sans cliquer sur le bouton, on ne change rien
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CORRECTION CSRF : on refuse la demande si le jeton est absent ou faux
    require_once "csrf.php";
    verifierJeton();

    require_once "services.php";

    // Les notifications du citoyen sont dans le service A, celles du chef dans le service B
    $service = $_SESSION["profil"] == "citoyen" ? SERVICE_A : SERVICE_B;
    appeler("PUT", $service . "notifications?utilisateur_id=" . $_SESSION["id"]);
}

// Retour a son espace : citoyen.php ou chef.php
header("Location: " . $_SESSION["profil"] . ".php");
exit;
?>
