<?php
// PHP : gestion des sessions
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";
// PHP : conditions et redirection HTTP
if (!isset($_SESSION["profil"]) || $_SESSION["profil"] != "citoyen") {
    header("Location: connexion.php");
    exit;
}
require_once "csrf.php"; // CORRECTION CSRF : pour jetonCsrf()
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <!-- HTML : structure et informations de la page -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déclarer un problème - SignalVille</title>
    <!-- HTML : liaison avec une feuille de style CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <?php
    // PHP : inclusion d'un autre fichier
    require "entete.php";
    ?>
    <main>
        <!-- HTML : formulaire ; HTTP : envoi des données avec POST -->
        <!-- PHP : multipart/form-data permet l'envoi d'un fichier -->
        <form action="addSignalement.php" method="POST" enctype="multipart/form-data" class="carte">
            <?php // CORRECTION CSRF : le champ cache "jeton" prouve que le formulaire vient de notre site ?>
            <input type="hidden" name="jeton" value="<?php echo jetonCsrf(); ?>">
            <h1>Déclarer un problème</h1>
            <?php
            // PHP : récupération des paramètres transmis dans l'URL
            if (isset($_GET["erreur"])) {
                if ($_GET["erreur"] == "champs") {
                    echo '<p class="erreur">Remplissez tous les champs obligatoires et choisissez une catégorie valide.</p>';
                } elseif ($_GET["erreur"] == "photo") {
                    echo '<p class="erreur">Photo refusée : choisissez une image JPG ou PNG de 2 Mo maximum.</p>';
                } elseif ($_GET["erreur"] == "bd") {
                    echo '<p class="erreur">Le signalement n’a pas pu être enregistré. Réessayez.</p>';
                }
            }
            ?>
            <!-- HTML : champs de saisie -->
            <label for="titre">Titre</label>
            <input type="text" id="titre" name="titre" maxlength="100" required>

            <label for="description">Description</label>
            <!-- donne la main decrire plusieurs lignes -->
            <textarea id="description" name="description" rows="4" maxlength="400" required></textarea>

            <label for="categorie">Catégorie</label>
            <select id="categorie" name="categorie" required>
                <option value="">Choisissez</option>
                <option value="voirie">Voirie</option>
                <option value="eclairage">Éclairage</option>
                <option value="eau">Eau</option>
                <option value="proprete">Propreté</option>
                <option value="autre">Autre</option>
            </select>

            <label for="adresse">Adresse</label>
            <input type="text" id="adresse" name="adresse" maxlength="150" required>

            <label for="photo">Photo (facultative)</label>
            <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png">

            <button type="submit" class="bouton">Envoyer</button>

            <a href="citoyen.php" class="annuler">Annuler</a>
        </form>
    </main>
    <footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>

</html>