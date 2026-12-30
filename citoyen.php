<?php
session_start();

// Seul le profil "citoyen" peut voir cette page
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "citoyen") {
    header("Location: connexion.php");
    exit;
}

require "bdd.php";

// Seulement les signalements du citoyen connecte
$sql  = "SELECT * FROM signalement WHERE citoyen_id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $_SESSION["id"]]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes signalements - SignalVille</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require "entete.php"; ?>

<main>
    <h1>Bonjour <?php echo $_SESSION["prenom"]; ?></h1>
    <p>Suivez ici les problèmes que vous avez déclarés.</p>

    <!-- Les notifications : le chef a termine une intervention -->
    <?php require "mesNotifications.php"; ?>

    <!-- debut de yakout -->
    <a href="formSignalement.php" class="bouton">Déclarer un problème</a>

    <h2>Mes signalements</h2>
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
        <?php while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) { ?>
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
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
