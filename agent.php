<?php
session_start();

// Seul le profil "agent" peut voir cette page
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "agent") {
    header("Location: connexion.php");
    exit;
}

require "bdd.php";

// L'agent voit tout : les signalements (module A) et les equipes (module B)
$signalements = $pdo->query("SELECT * FROM signalement");
$equipes      = $pdo->query("SELECT * FROM equipe");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace agent - SignalVille</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require "entete.php"; ?>

<main>
    <h1>Bonjour <?php echo $_SESSION["prenom"]; ?></h1>
    <p>Vous voyez tous les signalements et toutes les équipes.</p>

    <h2>Tous les signalements</h2>
    <div class="tableau">
    <table>
        <tr>
            <th>N°</th>
            <th>Titre</th>
            <th>Catégorie</th>
            <th>Adresse</th>
            <th>Date</th>
            <th>Statut</th>
        </tr>
        <?php while ($row = $signalements->fetch(PDO::FETCH_ASSOC)) { ?>
        <tr>
            <td><?php echo $row["id"]; ?></td>
            <td><a href="signalement.php?id=<?php echo $row["id"]; ?>"><?php echo $row["titre"]; ?></a></td>
            <td><?php echo $row["categorie"]; ?></td>
            <td><?php echo $row["adresse"]; ?></td>
            <td><?php echo $row["date_creation"]; ?></td>
            <td><?php echo $row["statut"]; ?></td>
        </tr>
        <?php } ?>
    </table>
    </div>

    <h2>Les équipes</h2>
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
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
