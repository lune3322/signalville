<?php
// Cette page recoit le formulaire de connexion.php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";
require "bdd.php";

// Si on ouvre cette page sans passer par le formulaire, retour au formulaire
if (!isset($_POST["email"]) || !isset($_POST["mot_de_passe"])) {
    header("Location: connexion.php");
    exit;
}

// 1. Recuperer les valeurs du formulaire (Cours ch.5, slide 91)
$email        = substr($_POST["email"], 0, 100); // 100 caracteres maximum, comme dans la table
$mot_de_passe = $_POST["mot_de_passe"];

// CORRECTION CONNEXION : 5 mots de passe faux maximum en 15 minutes pour un email.
// On compte dans la base et pas dans la session : effacer ses cookies ne sert a rien
$sql  = "SELECT COUNT(*) AS total FROM tentative
         WHERE email = :email AND date_tentative > NOW() - INTERVAL 15 MINUTE";
$stmt = $pdo->prepare($sql);
$stmt->execute(["email" => $email]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row["total"] >= 5) {
    // Bloque : on ne regarde meme pas le mot de passe
    header("Location: connexion.php?erreur=bloque");
    exit;
}

// 2. Chercher le compte qui a cet email, avec une requete parametree
$sql  = "SELECT * FROM utilisateur WHERE email = :email";
$stmt = $pdo->prepare($sql);
$stmt->execute(["email" => $email]);
$utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

// 3. password_verify compare le mot de passe tape avec le hachage de la base
if ($utilisateur && password_verify($mot_de_passe, $utilisateur["mot_de_passe"])) {

    // Nouvel identifiant de session apres la connexion (securite)
    session_regenerate_id(true);

    // CORRECTION CONNEXION : le mot de passe est bon, on efface les essais rates
    $sql  = "DELETE FROM tentative WHERE email = :email";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["email" => $email]);

    // 4. On garde les infos dans la session pour les autres pages
    $_SESSION["id"]     = $utilisateur["id"];
    $_SESSION["prenom"] = $utilisateur["prenom"];
    $_SESSION["profil"] = $utilisateur["profil"];

    // 5. Redirection : citoyen.php, chef.php ou agent.php
    header("Location: " . $utilisateur["profil"] . ".php");
    exit;
}

// CORRECTION CONNEXION : on note cet essai rate. NOW() donne la date et l'heure
$sql  = "INSERT INTO tentative (email, date_tentative) VALUES (:email, NOW())";
$stmt = $pdo->prepare($sql);
$stmt->execute(["email" => $email]);

// Email ou mot de passe faux : retour au formulaire avec un message
header("Location: connexion.php?erreur=1");
exit;
?>
