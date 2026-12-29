<?php
// Nawel : nouvelle page, elle recoit le formulaire de inscription.php et ajoute le compte
// Nawel : bdd.php cree la connexion $pdo, comme dans les autres pages
require "bdd.php";

// Nawel : si on ouvre cette page sans passer par le formulaire, retour au formulaire
// isset (Cours ch.6, slide 130), ! et || (Cours ch.6, slide 66)
if (!isset($_POST["nom"]) || !isset($_POST["prenom"]) || !isset($_POST["email"])
    || !isset($_POST["mot_de_passe"]) || !isset($_POST["confirmation"])) {
    header("Location: inscription.php");
    exit;
}

// Nawel : 1. recuperer les valeurs du formulaire (Cours ch.5 BD, slide 91)
// trim enleve les espaces au debut et a la fin (Cours ch.6, slide 130)
$nom          = trim($_POST["nom"]);
$prenom       = trim($_POST["prenom"]);
$email        = trim($_POST["email"]);
$mot_de_passe = $_POST["mot_de_passe"];
$confirmation = $_POST["confirmation"];

// Nawel : 2. verifier les valeurs avec if (Cours ch.6, slide 67)
// strlen donne la taille d'une chaine (slide 130) : 50 et 100 sont les tailles dans la table
// Si il y a une erreur : redirection avec header et exit (Cours ch.5 BD, slide 93)
if ($nom == "" || $prenom == "" || $email == ""
    || strlen($nom) > 50 || strlen($prenom) > 50 || strlen($email) > 100) {
    header("Location: inscription.php?erreur=champs");
    exit;
}

// Nawel : le mot de passe doit avoir 8 caracteres ou plus
if (strlen($mot_de_passe) < 8) {
    header("Location: inscription.php?erreur=court");
    exit;
}

// Nawel : les 2 mots de passe doivent etre pareils (!== comme dans le TP6 partie 2)
if ($mot_de_passe !== $confirmation) {
    header("Location: inscription.php?erreur=different");
    exit;
}

// Nawel : 3. chercher si l'email est deja dans la table
// requete parametree (Cours ch.5 BD, slide 91), fetch (Cours ch.5 BD, slide 84)
$sql  = "SELECT id FROM utilisateur WHERE email = :email";
$stmt = $pdo->prepare($sql);
$stmt->execute(["email" => $email]);
if ($stmt->fetch(PDO::FETCH_ASSOC)) {
    header("Location: inscription.php?erreur=existe");
    exit;
}

// Nawel : 4. HORS COURS, password_hash cache le mot de passe avant de l'enregistrer.
// Obligatoire ici : traiterConnexion.php utilise password_verify,
// sans password_hash le nouveau compte ne pourrait pas se connecter
$hachage = password_hash($mot_de_passe, PASSWORD_DEFAULT);

// Nawel : 5. ajouter le compte avec INSERT INTO, prepare et execute (Cours ch.5 BD, slide 91)
// Le profil 'citoyen' est ecrit ici et pas dans le formulaire :
// sinon n'importe qui pourrait se creer un compte agent
$sql  = "INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, profil)
         VALUES (:nom, :prenom, :email, :mot_de_passe, 'citoyen')";
$stmt = $pdo->prepare($sql);
$stmt->execute(["nom" => $nom, "prenom" => $prenom, "email" => $email, "mot_de_passe" => $hachage]);

// Nawel : 6. compte cree, redirection vers la connexion (Cours ch.5 BD, slide 93)
header("Location: connexion.php?inscription=1");
exit;
?>
