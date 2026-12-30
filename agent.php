<?php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";

// Seul le profil "agent" peut voir cette page
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "agent") {
    header("Location: connexion.php");
    exit;
}

require_once "services.php";
require_once "csrf.php"; // CORRECTION CSRF : pour jetonCsrf()

// L'agent voit tout : les signalements (service A) et les equipes (service B)
$mot = $_GET["mot"] ?? ""; // le mot tape dans la recherche

// SERVICE A : tous les signalements, avec ce mot dans le titre ou l'adresse.
// urlencode : le mot est dans une adresse, un espace ou un & doit etre code
$reponse      = appeler("GET", SERVICE_A . "signalements?mot=" . urlencode($mot));
$panneA       = $reponse["code"] != 200;
$signalements = $panneA ? [] : $reponse["donnees"];

// SERVICE B : si il ne repond pas, la page s'affiche quand meme
$reponse  = appeler("GET", SERVICE_B . "equipes");
$panne    = $reponse["code"] != 200;
$equipes  = $panne ? [] : $reponse["donnees"];
$envoyees = []; // l'equipe envoyee pour chaque signalement : [2 => "Équipe Éclairage"]
if (!$panne) {
    $reponse = appeler("GET", SERVICE_B . "interventions");
    $panne   = $reponse["code"] != 200;
    if (!$panne) {
        foreach ($reponse["donnees"] as $row) {
            $envoyees[$row["signalement_id"]] = $row["equipe"];
        }
    }
}

$affectation = $_GET["affectation"] ?? ""; // resultat envoye par addIntervention.php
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
    <?php // CORRECTION XSS : le prenom est tape a l'inscription, htmlspecialchars l'affiche comme du texte ?>
    <h1>Bonjour <?php echo htmlspecialchars($_SESSION["prenom"]); ?></h1>
    <p>Les équipes sont affectées automatiquement selon la catégorie, dans l'ordre d'arrivée.
       Un signalement « Nouveau » attend une équipe : vous pouvez aussi en choisir une vous-même.</p>

    <?php
    if ($panneA && $affectation != "panneA") {
        echo '<p class="erreur">Le service des signalements ne répond pas, réessayez plus tard.</p>';
    }
    // Le resultat de l'affectation
    if ($panne || $affectation == "panne") {
        echo '<p class="erreur">Le service des équipes ne répond pas. Rien n\'a été changé, réessayez plus tard.</p>';
    } elseif ($affectation == "panneA") {
        echo '<p class="erreur">Le service des signalements ne répond pas. Rien n\'a été changé, réessayez plus tard.</p>';
    } elseif ($affectation == "occupee") {
        echo '<p class="erreur">Cette équipe est déjà occupée. Rien n\'a été changé, choisissez une autre équipe.</p>';
    } elseif ($affectation == "deja") {
        echo '<p class="erreur">Ce signalement a déjà une équipe.</p>';
    } elseif ($affectation == "choix") {
        echo '<p class="erreur">Choisissez une équipe dans la liste.</p>';
    } elseif ($affectation == "ok") {
        echo '<p class="succes">L\'équipe est affectée. Le signalement passe « En cours ».</p>';
    }
    ?>

    <h2>Tous les signalements</h2>

    <!-- Recherche. GET : le mot est visible dans l'adresse, agent.php?mot=fuite -->
    <?php // CORRECTION XSS : le mot tape est affiche avec htmlspecialchars ?>
    <form action="agent.php" method="GET" class="recherche">
        <input type="text" name="mot" value="<?php echo htmlspecialchars($mot); ?>" placeholder="Un mot du titre ou de l'adresse" aria-label="Rechercher">
        <button type="submit" class="bouton">Rechercher</button>
        <?php if ($mot != "") { ?>
            <a href="agent.php">Tout afficher</a>
        <?php } ?>
    </form>

    <?php
    if (!$panneA && $mot != "" && count($signalements) == 0) {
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
            <th>Équipe</th>
        </tr>
        <?php // CORRECTION XSS : htmlspecialchars sur tout ce que le citoyen a tape ?>
        <?php foreach ($signalements as $row) { ?>
        <tr>
            <td><?php echo $row["id"]; ?></td>
            <td><a href="signalement.php?id=<?php echo $row["id"]; ?>"><?php echo htmlspecialchars($row["titre"]); ?></a></td>
            <td><?php echo htmlspecialchars($row["categorie"]); ?></td>
            <td><?php echo htmlspecialchars($row["adresse"]); ?></td>
            <td class="date"><?php echo $row["date_creation"]; ?></td>
            <td><?php echo $row["statut"]; ?></td>
            <td>
                <?php if (isset($envoyees[$row["id"]])) { ?>
                    <?php echo $envoyees[$row["id"]]; ?>
                <?php } elseif (!$panne && $row["statut"] == "Nouveau") { ?>
                    <?php // CORRECTION CSRF : le champ cache "jeton" prouve que le formulaire vient de notre site ?>
                    <form action="addIntervention.php" method="POST" class="affecter">
                        <input type="hidden" name="jeton" value="<?php echo jetonCsrf(); ?>">
                        <input type="hidden" name="signalement_id" value="<?php echo $row["id"]; ?>">
                        <!-- Pour revenir sur cette page apres l'affectation -->
                        <input type="hidden" name="page" value="agent">

                        <!-- L'equipe de la meme specialite que le probleme est choisie d'avance -->
                        <select name="equipe_id" aria-label="Équipe" required>
                            <?php foreach ($equipes as $equipe) { ?>
                                <option value="<?php echo $equipe["id"]; ?>" <?php if ($equipe["specialite"] == $row["categorie"]) { echo "selected"; } ?>>
                                    <?php echo $equipe["nom"]; ?> (<?php echo $equipe["etat"]; ?>)
                                </option>
                            <?php } ?>
                        </select>
                        <button type="submit" class="bouton">Affecter</button>
                    </form>
                <?php } ?>
            </td>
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
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
