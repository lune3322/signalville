<?php
// Cette page recoit le formulaire "Affecter" de agent.php et de signalement.php
// C'est l'operation commune : le module A demande au module B de creer une intervention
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

require "bdd.php";

// 1. MODULE A : chercher le signalement
$sql  = "SELECT id, titre, statut FROM signalement WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $_POST["signalement_id"]]);
$signalement = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$signalement) {
    header("Location: agent.php");
    exit;
}

// Page de retour. On ajoute le resultat a la fin : &affectation=ok, occupee, panne...
$retour = "Location: signalement.php?id=" . $signalement["id"] . "&affectation=";
// Si l'agent a utilise le tableau de agent.php, on revient sur ce tableau
if (isset($_POST["page"]) && $_POST["page"] == "agent") {
    $retour = "Location: agent.php?affectation=";
}

// Un signalement "En cours" ou "Résolu" a deja eu son equipe
if ($signalement["statut"] != "Nouveau") {
    header($retour . "deja");
    exit;
}

// 2. MODULE B : verifier l'equipe, puis creer l'intervention
try {
    $sql  = "SELECT id, nom, etat, chef_id FROM equipe WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $_POST["equipe_id"]]);
    $equipe = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$equipe) {
        header($retour . "choix");
        exit;
    }

    // Equipe occupee : on refuse AVANT de modifier quoi que ce soit
    if ($equipe["etat"] != "Disponible") {
        header($retour . "occupee");
        exit;
    }

    // Equipe disponible : creer l'intervention
    $sql = "INSERT INTO intervention (signalement_id, equipe_id, statut, date_debut)
            VALUES (:signalement_id, :equipe_id, 'En cours', CURDATE())";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["signalement_id" => $signalement["id"], "equipe_id" => $equipe["id"]]);

    // L'equipe n'est plus libre
    $sql  = "UPDATE equipe SET etat = 'Occupée' WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $equipe["id"]]);

} catch (PDOException $e) {
    // Module B en panne : on s'arrete ici, le signalement reste "Nouveau"
    header($retour . "panne");
    exit;
}

// 3. MODULE A : le module B a reussi, donc le signalement passe "En cours"
$sql  = "UPDATE signalement SET statut = 'En cours' WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $signalement["id"]]);

// 4. Prevenir le chef de cette equipe
require_once "notification.php";
$message = "Nouvelle tâche pour " . $equipe["nom"] . " : « " . $signalement["titre"] . " ».";
envoyerNotification($pdo, $equipe["chef_id"], $message, $signalement["id"]);

header($retour . "ok");
exit;
?>
