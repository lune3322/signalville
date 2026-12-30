<?php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seul le profil "chef" peut voir cette page si ils essaient dacceder sans connexion non autorisee
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "chef") {
    header("Location: connexion.php");
    exit;
}

require "bdd.php";
require_once "csrf.php"; // CORRECTION CSRF : pour jetonCsrf()

// 1. Les equipes de ce chef
$sql     = "SELECT * FROM equipe WHERE chef_id = :id";
$equipes = $pdo->prepare($sql);
$equipes->execute(["id" => $_SESSION["id"]]);

// 2. Les interventions de ses equipes.
// JOIN relie les tables : intervention -> equipe et intervention -> signalement
$sql = "SELECT intervention.id, intervention.statut, intervention.date_debut, intervention.date_fin,
               equipe.nom, signalement.titre, signalement.adresse
        FROM intervention
        JOIN equipe      ON equipe.id = intervention.equipe_id
        JOIN signalement ON signalement.id = intervention.signalement_id
        WHERE equipe.chef_id = :id";
$panne = false;
// try / catch : si le module A (signalement) ne repond pas, la page s'affiche quand meme
try {
    $interventions = $pdo->prepare($sql);
    $interventions->execute(["id" => $_SESSION["id"]]);
} catch (PDOException $e) {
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
    if ($panne || $resultat == "panne") {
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
        <?php while ($row = $equipes->fetch(PDO::FETCH_ASSOC)) { ?>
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
        <?php while ($row = $interventions->fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
            <td><?php echo $row["id"]; ?></td>
            <td><?php echo htmlspecialchars($row["titre"]); ?></td>
            <td><?php echo htmlspecialchars($row["adresse"]); ?></td>
            <td><?php echo $row["nom"]; ?></td>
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
