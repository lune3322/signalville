<?php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seul le profil "citoyen" peut voir cette page
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "citoyen") {
    header("Location: connexion.php");
    exit;
}

require "bdd.php";

$mot = $_GET["mot"] ?? ""; // le mot tape dans la recherche

// Seulement les signalements du citoyen connecte.
// Recherche dans le titre et l'adresse. CONCAT colle les deux textes.
// LIKE '%fuite%' : le texte contient "fuite". Si $mot est vide, '%%' accepte tout
// CORRECTION INJECTION SQL : le mot n'est plus colle dans la requete. prepare envoie
// la requete avec :mot, et execute donne la valeur : elle reste un simple texte
$sql  = "SELECT * FROM signalement
         WHERE citoyen_id = :id AND CONCAT(titre, ' ', adresse) LIKE :mot";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $_SESSION["id"], "mot" => "%" . $mot . "%"]);
$signalements = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $signalements[] = $row;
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
    <?php // CORRECTION XSS : le prenom est tape a l'inscription, htmlspecialchars l'affiche comme du texte ?>
    <h1>Bonjour <?php echo htmlspecialchars($_SESSION["prenom"]); ?></h1>
    <p>Suivez ici les problèmes que vous avez déclarés.</p>

    <!-- Les notifications : le chef a termine une intervention -->
    <?php require "mesNotifications.php"; ?>

    <!-- debut de yakout -->
    <a href="formSignalement.php" class="bouton">Déclarer un problème</a>

    <h2>Mes signalements</h2>

    <!-- Recherche. GET : le mot est visible dans l'adresse, citoyen.php?mot=fuite -->
    <?php // CORRECTION XSS : le mot tape est affiche avec htmlspecialchars ?>
    <form action="citoyen.php" method="GET" class="recherche">
        <input type="text" name="mot" value="<?php echo htmlspecialchars($mot); ?>" placeholder="Un mot du titre ou de l'adresse" aria-label="Rechercher">
        <button type="submit" class="bouton">Rechercher</button>
        <?php if ($mot != "") { ?>
            <a href="citoyen.php">Tout afficher</a>
        <?php } ?>
    </form>

    <?php
    if ($mot != "" && count($signalements) == 0) {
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
        <?php // CORRECTION XSS : htmlspecialchars sur tout ce que le citoyen a tape ?>
        <?php foreach ($signalements as $row) { ?>
        <tr>
            <td><?php echo $row["id"]; ?></td>
            <td><a href="signalement.php?id=<?php echo $row["id"]; ?>"><?php echo htmlspecialchars($row["titre"]); ?></a></td>
            <td><?php echo htmlspecialchars($row["categorie"]); ?></td>
            <td><?php echo htmlspecialchars($row["adresse"]); ?></td>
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
