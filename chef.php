<?php
session_start();

// Seul le profil "chef" peut voir cette page si ils essaient dacceder sans connexion non autorisee
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "chef") {
    header("Location: connexion.php");
    exit;
}

require "bdd.php";

// 1. Les equipes de ce chef
$sql     = "SELECT * FROM equipe WHERE chef_id = :id";
$equipes = $pdo->prepare($sql);
$equipes->execute(["id" => $_SESSION["id"]]);

// 2. Les interventions de ses equipes.
// JOIN relie les tables : intervention -> equipe et intervention -> signalement
$sql = "SELECT intervention.id, intervention.statut, intervention.date_debut,
               equipe.nom, signalement.titre, signalement.adresse
        FROM intervention
        JOIN equipe      ON equipe.id = intervention.equipe_id
        JOIN signalement ON signalement.id = intervention.signalement_id
        WHERE equipe.chef_id = :id";
$interventions = $pdo->prepare($sql);
$interventions->execute(["id" => $_SESSION["id"]]);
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
    <h1>Bonjour <?php echo $_SESSION["prenom"]; ?></h1>
    <p>Suivez ici vos équipes et leurs interventions.</p>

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

    <h2>Interventions</h2>
    <div class="tableau">
    <table>
        <tr>
            <th>N°</th>
            <th>Signalement</th>
            <th>Adresse</th>
            <th>Équipe</th>
            <th>Début</th>
            <th>Statut</th>
        </tr>
        <?php while ($row = $interventions->fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
            <td><?php echo $row["id"]; ?></td>
            <td><?php echo $row["titre"]; ?></td>
            <td><?php echo $row["adresse"]; ?></td>
            <td><?php echo $row["nom"]; ?></td>
            <td><?php echo $row["date_debut"]; ?></td>
            <td><?php echo $row["statut"]; ?></td>
        </tr>
        <?php } ?>
    </table>
    </div>
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
