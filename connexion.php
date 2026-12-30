<?php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - SignalVille</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require "entete.php"; ?>

<main>
   
    <form action="traiterConnexion.php" method="POST" class="carte">
        <h1>Se connecter</h1>
        <?php // CORRECTION CONNEXION : message quand il y a eu trop d'essais ?>
        <?php if (isset($_GET["erreur"]) && $_GET["erreur"] == "bloque") { ?>
            <p class="erreur">Trop d'essais. Réessayez dans 15 minutes.</p>
        <?php } elseif (isset($_GET["erreur"])) { ?>
            <p class="erreur">Email ou mot de passe incorrect.</p>
        <?php } ?>
        <?php // CORRECTION SESSION : message apres 30 minutes sans activite ?>
        <?php if (isset($_GET["expiree"])) { ?>
            <p class="erreur">Votre session a expiré. Reconnectez-vous.</p>
        <?php } ?>
        <!-- Nawel : message affiche apres une inscription reussie, $_GET (Cours ch.6, slide 87) -->
        <?php if (isset($_GET["inscription"])) { ?>
            <p class="succes">Votre compte est créé. Vous pouvez vous connecter.</p>
        <?php } ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <button type="submit" class="bouton">Se connecter</button>
        <!-- Nawel : lien pour celui qui n'a pas encore de compte -->
        <p class="lien">Pas encore de compte ? <a href="inscription.php">S'inscrire</a></p>
    </form>
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
