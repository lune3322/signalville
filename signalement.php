<?php
session_start();

// Seuls le citoyen et l'agent (module A) peuvent voir cette page
if (!isset($_SESSION["profil"]) || ($_SESSION["profil"] != "citoyen" && $_SESSION["profil"] != "agent")) {
    header("Location: connexion.php");
    exit;
}

// Le numero du signalement est dans l'adresse : signalement.php?id=2
if (!isset($_GET["id"])) {
    header("Location: " . $_SESSION["profil"] . ".php");
    exit;
}

require "bdd.php";

// 1. Le signalement demande
// VERSION VULNERABLE (faille IDOR) : on ne verifie pas que ce signalement
// appartient au citoyen connecte. A corriger en phase 2.
$sql  = "SELECT * FROM signalement WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $_GET["id"]]);
$signalement = $stmt->fetch(PDO::FETCH_ASSOC);

// Ce numero n'existe pas : retour a l'espace de l'utilisateur
if (!$signalement) {
    header("Location: " . $_SESSION["profil"] . ".php");
    exit;
}

// 2. Ses commentaires, avec le prenom et le profil de l'auteur
// JOIN relie les tables : commentaire -> utilisateur
//elle selectionne les anciens commentaires de la disscussion avec le signalement 
$sql = "SELECT commentaire.contenu, commentaire.date_creation,
               utilisateur.prenom, utilisateur.profil
        FROM commentaire
        JOIN utilisateur ON utilisateur.id = commentaire.auteur_id
        WHERE commentaire.signalement_id = :id
        ORDER BY commentaire.id";
$commentaires = $pdo->prepare($sql);
$commentaires->execute(["id" => $signalement["id"]]);
$nombre = 0; // pour compter les commentaires affiches

// 3. Pour l'agent seulement : les equipes et l'intervention (module B)
$panne = false;
$affectation = $_GET["affectation"] ?? ""; // resultat envoye par addIntervention.php
if ($_SESSION["profil"] == "agent") {
    // try / catch : si le module B ne repond pas, la page s'affiche quand meme
    try {
        $equipes = $pdo->query("SELECT * FROM equipe");

        $sql = "SELECT equipe.nom, intervention.statut, intervention.date_debut
                FROM intervention
                JOIN equipe ON equipe.id = intervention.equipe_id
                WHERE intervention.signalement_id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["id" => $signalement["id"]]);
        $intervention = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $panne = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signalement n° <?php echo $signalement["id"]; ?> - SignalVille</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<?php require "entete.php"; ?>

<main>
    <a href="<?php echo $_SESSION["profil"]; ?>.php">Retour à mon espace</a>

    <!-- VERSION VULNERABLE (faille XSS) : pas de htmlspecialchars. A corriger en phase 2. -->
    <section class="detail">
        <span class="statut"><?php echo $signalement["statut"]; ?></span>
        <h1><?php echo $signalement["titre"]; ?></h1>
        <p class="infos">
            <?php echo $signalement["categorie"]; ?>,
            <?php echo $signalement["adresse"]; ?>,
            déclaré le <?php echo $signalement["date_creation"]; ?>
        </p>
        <p class="texte"><?php echo $signalement["description"]; ?></p>

        <?php if ($signalement["photo"]) { ?>
            <img src="upload/<?php echo $signalement["photo"]; ?>" alt="Photo du signalement">
        <?php } ?>
    </section>

    <?php if ($_SESSION["profil"] == "agent") { ?>
        <h2>Équipe</h2>
        <?php
        // Le resultat de l'affectation
        if ($panne || $affectation == "panne") {
            echo '<p class="erreur">Le service des équipes ne répond pas. Rien n\'a été changé, réessayez plus tard.</p>';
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

        <?php if (!$panne && $intervention) { ?>
            <p>
                <strong><?php echo $intervention["nom"]; ?></strong>,
                intervention « <?php echo $intervention["statut"]; ?> »,
                début le <?php echo $intervention["date_debut"]; ?>
            </p>
        <?php } elseif (!$panne && $signalement["statut"] == "Nouveau") { ?>
            <!-- VERSION VULNERABLE (faille CSRF) : pas de jeton secret. A corriger en phase 2. -->
            <form action="addIntervention.php" method="POST" class="carte large">
                <input type="hidden" name="signalement_id" value="<?php echo $signalement["id"]; ?>">

                <label for="equipe_id">Affecter une équipe</label>
                <select id="equipe_id" name="equipe_id" required>
                    <option value="">Choisissez</option>
                    <?php while ($row = $equipes->fetch(PDO::FETCH_ASSOC)) { ?>
                        <option value="<?php echo $row["id"]; ?>"><?php echo $row["nom"]; ?> (<?php echo $row["etat"]; ?>)</option>
                    <?php } ?>
                </select>

                <button type="submit" class="bouton">Affecter</button>
            </form>
        <?php } ?>
    <?php } ?>

    <h2>Commentaires</h2>
    <?php while ($row = $commentaires->fetch(PDO::FETCH_ASSOC)) { ?>
        <?php $nombre++; ?>
        <div class="commentaire">
            <p class="infos">
                <strong><?php echo $row["prenom"]; ?></strong>
                (<?php echo $row["profil"]; ?>), le <?php echo $row["date_creation"]; ?>
            </p>
            <p class="texte"><?php echo $row["contenu"]; ?></p>
        </div>
    <?php } ?>

    <?php if ($nombre == 0) { ?>
        <p>Aucun commentaire pour l'instant.</p>
    <?php } ?>

    <!-- VERSION VULNERABLE (faille CSRF) : pas de jeton secret. A corriger en phase 2.securite -->
    <form action="addCommentaire.php" method="POST" class="carte large">
        <?php if (isset($_GET["erreur"])) { ?>
            <p class="erreur">Le commentaire n'a pas été enregistré.</p>
        <?php } ?>

        <!-- Champ cache : dit a addCommentaire.php quel signalement on commente -->
        <input type="hidden" name="signalement_id" value="<?php echo $signalement["id"]; ?>">

        <label for="contenu">Votre commentaire</label>
        <textarea id="contenu" name="contenu" rows="3" maxlength="400" required></textarea>

        <button type="submit" class="bouton">Envoyer</button>
    </form>
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
