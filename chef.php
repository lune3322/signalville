<?php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seul le profil "chef" peut voir cette page si ils essaient dacceder sans connexion non autorisee
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "chef") {
    header("Location: connexion.php");
    exit;
}

require_once "services.php";
require_once "csrf.php"; // CORRECTION CSRF : pour jetonCsrf()

// SERVICE B : le jeton dit quel chef est connecte, donc B donne seulement SES equipes
// et leurs interventions. Le service A n'est pas utile ici :
// le titre et l'adresse du signalement sont copies dans l'intervention
$panne         = false;
$equipes       = [];
$interventions = [];
$reponse = appeler("GET", SERVICE_B . "equipes");
if ($reponse["code"] == 200) {
    $equipes = $reponse["donnees"];
    $reponse = appeler("GET", SERVICE_B . "interventions");
}
if ($reponse["code"] == 200) {
    $interventions = $reponse["donnees"];
} else {
    $panne = true;
}

$resultat = $_GET["resultat"] ?? ""; // resultat envoye par terminerIntervention.php
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace chef d'équipe - SignalVille</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require "entete.php"; ?>

<main>
    <?php // CORRECTION XSS : le prenom est tape a l'inscription, htmlspecialchars l'affiche comme du texte ?>
    <h1>Bonjour <?php echo htmlspecialchars($_SESSION["prenom"]); ?></h1>
    <p>Suivez ici vos équipes et leurs interventions.</p>

    <?php
    // Le resultat du bouton "Terminer"
    if ($panne || $resultat == "panneB") {
        echo '<p class="erreur">Le service des équipes ne répond pas. Rien n\'a été changé, réessayez plus tard.</p>';
    } elseif ($resultat == "panne") {
        echo '<p class="erreur">Le service des signalements ne répond pas. Rien n\'a été changé, réessayez plus tard.</p>';
    } elseif ($resultat == "inconnue") {
        echo '<p class="erreur">Cette intervention n\'existe pas dans vos équipes.</p>';
    } elseif ($resultat == "deja") {
        echo '<p class="erreur">Cette intervention est déjà terminée.</p>';
    } elseif ($resultat == "ok") {
        echo '<p class="succes">L\'intervention est terminée. Le signalement est « Résolu » et l\'équipe est disponible.</p>';
    } elseif ($resultat == "suivant") {
        echo '<p class="succes">L\'intervention est terminée. Le signalement est « Résolu » et une équipe part sur le signalement suivant.</p>';
    }
    ?>

    <!-- Les notifications : une de ses equipes a recu une nouvelle tache -->
    <?php require "mesNotifications.php"; ?>

    <h2>Mes équipes</h2>
    <div class="tableau">
    <table>
        <tr>
            <th>N°</th>
            <th>Équipe</th>
            <th>Spécialité</th>
            <th>État</th>
        </tr>
        <?php foreach ($equipes as $row) { ?>
        <tr>
            <td><?php echo $row["id"]; ?></td>
            <td><?php echo $row["nom"]; ?></td>
            <td><?php echo $row["specialite"]; ?></td>
            <td><?php echo $row["etat"]; ?></td>
        </tr>
        <?php } ?>
    </table>
    </div>

    <?php if (!$panne) { ?>
    <h2>Interventions</h2>
    <div class="tableau">
    <table>
        <tr>
            <th>N°</th>
            <th>Signalement</th>
            <th>Adresse</th>
            <th>Équipe</th>
            <th>Début</th>
            <th>Fin</th>
            <th>Statut</th>
            <th>Action</th>
        </tr>
        <?php // CORRECTION XSS : htmlspecialchars sur tout ce que le citoyen a tape ?>
        <?php foreach ($interventions as $row) { ?>
        <tr>
            <td><?php echo $row["id"]; ?></td>
            <td><?php echo htmlspecialchars($row["titre"]); ?></td>
            <td><?php echo htmlspecialchars($row["adresse"]); ?></td>
            <td><?php echo $row["equipe"]; ?></td>
            <td class="date"><?php echo $row["date_debut"]; ?></td>
            <td class="date"><?php echo $row["date_fin"]; ?></td>
            <td><?php echo $row["statut"]; ?></td>
            <td>
                <?php if ($row["statut"] == "En cours") { ?>
                    <?php // CORRECTION CSRF : le champ cache "jeton" prouve que le formulaire vient de notre site ?>
                    <form action="terminerIntervention.php" method="POST">
                        <input type="hidden" name="jeton" value="<?php echo jetonCsrf(); ?>">
                        <input type="hidden" name="intervention_id" value="<?php echo $row["id"]; ?>">
                        <button type="submit" class="bouton">Terminer</button>
                    </form>
                <?php } ?>
            </td>
        </tr>
        <?php } ?>
    </table>
    </div>
    <?php } ?>
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
