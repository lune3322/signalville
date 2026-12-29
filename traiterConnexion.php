<?php
// Cette page recoit le formulaire de connexion.php
session_start(); // debut de la session (Cours ch.6, slide 125)
require "bdd.php";

// Si on ouvre cette page sans passer par le formulaire, retour au formulaire
if (!isset($_POST["email"]) || !isset($_POST["mot_de_passe"])) {
    header("Location: connexion.php");
    exit;
}

// 1. Recuperer les valeurs du formulaire (Cours ch.5, slide 91)
$email        = $_POST["email"];
$mot_de_passe = $_POST["mot_de_passe"];

// 2. Chercher le compte qui a cet email, avec une requete parametree
$sql  = "SELECT * FROM utilisateur WHERE email = :email";
$stmt = $pdo->prepare($sql);
$stmt->execute(["email" => $email]);
$utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

// 3. password_verify compare le mot de passe tape avec le hachage de la base
if ($utilisateur && password_verify($mot_de_passe, $utilisateur["mot_de_passe"])) {

    // Nouvel identifiant de session apres la connexion (securite)
    session_regenerate_id(true);

    // 4. On garde les infos dans la session pour les autres pages
    $_SESSION["id"]     = $utilisateur["id"];
    $_SESSION["prenom"] = $utilisateur["prenom"];
    $_SESSION["profil"] = $utilisateur["profil"];

    // 5. Redirection : citoyen.php, chef.php ou agent.php
    header("Location: " . $utilisateur["profil"] . ".php");
    exit;
}

// Email ou mot de passe faux : retour au formulaire avec un message
header("Location: connexion.php?erreur=1");
exit;
?>
