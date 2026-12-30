<?php
// Cette page recoit le formulaire de signalement.php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seuls le citoyen et l'agent (module A) peuvent commenter probleme de securite un autre citoyen peut commenter en changeant un id qui nest pas le sien (corrige plus bas, IDOR)
if (!isset($_SESSION["profil"]) || ($_SESSION["profil"] != "citoyen" && $_SESSION["profil"] != "agent")) {
    header("Location: connexion.php");
    exit;
}

// Si on ouvre cette page sans passer par le formulaire, retour a son espace
if (!isset($_POST["contenu"]) || !isset($_POST["signalement_id"])) {
    header("Location: " . $_SESSION["profil"] . ".php");
    exit;
}

// CORRECTION CSRF : on refuse la demande si le jeton est absent ou faux
require_once "csrf.php";
verifierJeton();

// 1. Recuperer les valeurs du formulaire. trim enleve les espaces au debut et a la fin
$contenu        = trim($_POST["contenu"]);
$signalement_id = $_POST["signalement_id"];

require "bdd.php";

// 2. Verifier que le signalement existe
$sql  = "SELECT id, citoyen_id FROM signalement WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $signalement_id]);
$signalement = $stmt->fetch(PDO::FETCH_ASSOC);

// CORRECTION IDOR : un citoyen ne peut commenter que SES signalements (l'agent peut tous les commenter)
if ($signalement && $_SESSION["profil"] == "citoyen" && $signalement["citoyen_id"] != $_SESSION["id"]) {
    $signalement = false;
}

if (!$signalement) {
    header("Location: " . $_SESSION["profil"] . ".php");
    exit;
}


// 4. Enregistrer. L'auteur est la personne connectee, CURDATE() donne la date du jour
try {
    $sql = "INSERT INTO commentaire (contenu, date_creation, signalement_id, auteur_id)
            VALUES (:contenu, CURDATE(), :signalement_id, :auteur_id)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "contenu"        => $contenu,
        "signalement_id" => $signalement["id"],
        "auteur_id"      => $_SESSION["id"]
    ]);
} catch (PDOException $e) {
    header("Location: signalement.php?id=" . $signalement["id"] . "&erreur=1");
    exit;
}

// 5. Retour a la page du signalement, avec le nouveau commentaire
header("Location: signalement.php?id=" . $signalement["id"]);
exit;
?>
