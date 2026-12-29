<?php session_start(); ?>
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
         <!-- bob -->
        <?php if (isset($_GET["erreur"])) { ?>
            <p class="erreur">Email ou mot de passe incorrect.</p>
        <?php } ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" required>

        <button type="submit" class="bouton">Se connecter</button>
    </form>
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
