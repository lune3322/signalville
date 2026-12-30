<?php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";
// appeler() et l'adresse des 2 services
require_once "services.php";

// Tableau associatif : un compteur par statut (Cours ch.6, slide 64)
$compteurs = ["Nouveau" => 0, "En cours" => 0, "Résolu" => 0];

// SERVICE A : combien de signalements pour chaque statut ?
$reponse = appeler("GET", SERVICE_A . "compteurs");
$panne   = $reponse["code"] != 200;
if (!$panne) {
    $compteurs = $reponse["donnees"];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SignalVille</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require "entete.php"; ?>

<main>
    <!-- Presentation -->
    <section class="presentation">
        <h1>Un problème dans votre rue ? Signalez-le.</h1>
        <p>Nid-de-poule, lampadaire cassé, fuite d'eau : décrivez le problème,
           la commune envoie une équipe et vous suivez la réparation.</p>
        <!-- debut de yakout -->
        <!-- Si personne n'est connecte, formSignalement.php renvoie vers la connexion -->
        <a href="formSignalement.php" class="bouton">Signaler un problème</a>
    </section>

    <!-- Les chiffres viennent du service A -->
    <section>
        <h2>Où en sont les signalements ?</h2>
        <?php if ($panne) { ?>
            <p class="erreur">Le service des signalements ne répond pas, réessayez plus tard.</p>
        <?php } else { ?>
        <div class="compteurs">
            <div class="compteur nouveau">
                <strong><?php echo $compteurs["Nouveau"]; ?></strong>
                <h3>Nouveau</h3>
                <p>Le problème est déclaré, il attend une équipe.</p>
            </div>
            <div class="compteur encours">
                <strong><?php echo $compteurs["En cours"]; ?></strong>
                <h3>En cours</h3>
                <p>Une équipe s'occupe de la réparation.</p>
            </div>
            <div class="compteur resolu">
                <strong><?php echo $compteurs["Résolu"]; ?></strong>
                <h3>Résolu</h3>
                <p>La réparation est terminée.</p>
            </div>
        </div>
        <?php } ?>
    </section>
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
