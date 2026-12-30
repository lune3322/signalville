<?php
// PHP : gestion des sessions
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";
// PHP : conditions et redirection HTTP
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "citoyen") {
    header("Location: connexion.php");
    exit;
}
//mesure de securite :
// Seul un citoyen connecte peut declarer un probleme
// session_start();
// if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "citoyen") {
//     header("Location: connexion.php");
//     exit;
// }

// HTTP : vérifier que le formulaire a été envoyé avec POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: formSignalement.php");
    exit;
}
// Si la photo est beaucoup trop lourde (plus de 8 Mo), PHP vide $_POST : le jeton n'arrive pas non plus
if (empty($_POST)) {
    header("Location: formSignalement.php?erreur=photo");
    exit;
}

// CORRECTION CSRF : on refuse la demande si le jeton est absent ou faux
require_once "csrf.php";
verifierJeton();

// PHP : récupérer les données envoyées par le formulaire
$titre = trim($_POST["titre"] ?? "");
$description = trim($_POST["description"] ?? "");
$categorie = $_POST["categorie"] ?? "";
$adresse = trim($_POST["adresse"] ?? "");
// PHP : tableaux et conditions pour vérifier les valeurs
$categories = ["voirie", "eclairage", "eau", "proprete", "autre"];
if (
    $titre == "" || $description == "" || $adresse == ""
    || !in_array($categorie, $categories, true)
) {
    header("Location: formSignalement.php?erreur=champs");
    exit;
}
// PHP : gestion de l'envoi de fichiers avec $_FILES
$photo = null;
if (
    isset($_FILES["photo"])
    && $_FILES["photo"]["error"] != UPLOAD_ERR_NO_FILE
) {
    // PHP : vérifier le résultat de l'envoi et la taille du fichier
    $tailleMax = 2 * 1024 * 1024;
    //$extension = strtolower(
    // pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION)
    //);
    $nom = $_FILES["photo"]["name"];
    $position = strrpos($nom, ".");
    $extension = strtolower(substr($nom, $position + 1));
    if (
        $_FILES["photo"]["error"] != UPLOAD_ERR_OK
        || $_FILES["photo"]["size"] > $tailleMax
        || !in_array($extension, ["jpg", "jpeg", "png"], true)
    ) {
        header("Location: formSignalement.php?erreur=photo");
        exit;
    }
    // PHP : fonctions de fichiers et déplacement d'un fichier envoyé
    $dossier = __DIR__ . "/upload/";
    $photo = $_FILES["photo"]["name"];
    if (!move_uploaded_file($_FILES["photo"]["tmp_name"], $dossier . $photo)) {
        header("Location: formSignalement.php?erreur=photo");
        exit;
    }
}
// Base de données : connexion PDO et insertion SQL

try {
    require "bdd.php";
    $sql = "INSERT INTO signalement
            (titre, description, categorie, adresse, photo, statut, date_creation, citoyen_id)
            VALUES
            (:titre, :description, :categorie, :adresse, :photo, 'Nouveau', CURDATE(), :citoyen_id)";
    // PHP / Base de données : préparer puis exécuter la requête SQL
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "titre" => $titre,
        "description" => $description,
        "categorie" => $categorie,
        "adresse" => $adresse,
        "photo" => $photo,
        "citoyen_id" => $_SESSION["id"]
    ]);
} catch (PDOException $e) {
    // PHP : gestion des exceptions
    header("Location: formSignalement.php?erreur=bd");
    exit;
}
// Affectation automatique : si une equipe de cette categorie est libre, elle part tout de suite
require "affectationAuto.php";
affecterAutomatiquement($pdo, $categorie);

// HTTP : redirection après l'enregistrement
header("Location: citoyen.php");
exit;
?>