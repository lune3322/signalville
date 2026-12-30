<?php
session_start();

// Seul le profil "citoyen" peut voir cette page
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "citoyen") {
    header("Location: connexion.php");
    exit;
}

require "bdd.php";

$mot          = $_GET["mot"] ?? ""; // le mot tape dans la recherche
$echec        = false;              // true si la recherche a provoque une erreur SQL
$signalements = [];

if ($mot == "") {
    // Pas de recherche : seulement les signalements du citoyen connecte
    $sql  = "SELECT * FROM signalement WHERE citoyen_id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $_SESSION["id"]]);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $signalements[] = $row;
    }
} else {
    // Recherche dans le titre et l'adresse. CONCAT colle les deux textes
    // VERSION VULNERABLE (injection SQL) : $mot est colle directement dans la requete.
    // A corriger en phase 2 avec prepare et :mot, comme dans agent.php
    $id  = $_SESSION["id"];
    $sql = "SELECT * FROM signalement
            WHERE citoyen_id = $id AND CONCAT(titre, ' ', adresse) LIKE '%$mot%'";
    try {
        $stmt = $pdo->query($sql);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $signalements[] = $row;
        }
    } catch (PDOException $e) {
        $echec = true;
    }
}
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

    <!-- Recherche. GET : le mot est visible dans l'adresse, citoyen.php?mot=fuite -->
    <!-- VERSION VULNERABLE (faille XSS) : $mot est affiche sans htmlspecialchars. A corriger en phase 2. -->
    <form action="citoyen.php" method="GET" class="recherche">
        <input type="text" name="mot" value="<?php echo $mot; ?>" placeholder="Un mot du titre ou de l'adresse" aria-label="Rechercher">
        <button type="submit" class="bouton">Rechercher</button>
        <?php if ($mot != "") { ?>
            <a href="citoyen.php">Tout afficher</a>
        <?php } ?>
    </form>

    <?php
    if ($echec) {
        echo '<p class="erreur">La recherche a échoué.</p>';
    } elseif ($mot != "" && count($signalements) == 0) {
        echo '<p>Aucun signalement trouvé.</p>';
    }
    ?>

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
        <?php foreach ($signalements as $row) { ?>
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
