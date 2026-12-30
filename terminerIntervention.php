<?php
// Cette page recoit le bouton "Terminer" de chef.php
// Ici c'est le module B qui demande au module A de passer le signalement a "Résolu"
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

require "bdd.php";

// 1. MODULE B : chercher l'intervention
// equipe.chef_id = :chef_id : un chef ne peut pas terminer l'intervention d'un autre chef
$sql = "SELECT intervention.id, intervention.statut,
               intervention.signalement_id, intervention.equipe_id, equipe.specialite
        FROM intervention
        JOIN equipe ON equipe.id = intervention.equipe_id
        WHERE intervention.id = :id AND equipe.chef_id = :chef_id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $_POST["intervention_id"], "chef_id" => $_SESSION["id"]]);
$intervention = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$intervention) {
    header("Location: chef.php?resultat=inconnue");
    exit;
}

// Deja terminee : il n'y a rien a faire
if ($intervention["statut"] != "En cours") {
    header("Location: chef.php?resultat=deja");
    exit;
}

// 2. MODULE A : le signalement est resolu
try {
    $sql  = "UPDATE signalement SET statut = 'Résolu' WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $intervention["signalement_id"]]);
} catch (PDOException $e) {
    // Module A en panne : on s'arrete ici, l'intervention reste "En cours"
    header("Location: chef.php?resultat=panne");
    exit;
}

// 3. MODULE B : le module A a reussi, donc on termine l'intervention
$sql  = "UPDATE intervention SET statut = 'Terminée', date_fin = CURDATE() WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $intervention["id"]]);

// L'equipe est de nouveau libre
$sql  = "UPDATE equipe SET etat = 'Disponible' WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $intervention["equipe_id"]]);

// 4. MODULE A : prevenir le citoyen que son probleme est regle
$sql  = "SELECT titre, citoyen_id FROM signalement WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $intervention["signalement_id"]]);
$signalement = $stmt->fetch(PDO::FETCH_ASSOC);

require_once "notification.php";
$message = "Votre problème « " . $signalement["titre"] . " » est réglé.";
envoyerNotification($pdo, $signalement["citoyen_id"], $message, $intervention["signalement_id"]);

// 5. L'equipe est libre : elle part sur le signalement suivant de sa specialite, si il y en a un
require "affectationAuto.php";
if (affecterAutomatiquement($pdo, $intervention["specialite"])) {
    header("Location: chef.php?resultat=suivant");
    exit;
}

header("Location: chef.php?resultat=ok");
exit;
?>
