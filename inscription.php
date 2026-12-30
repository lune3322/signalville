<?php
// Nawel : nouvelle page, le formulaire pour creer un compte citoyen
// Nawel : session_start avant le html, entete.php en a besoin (Cours ch.6, slide 125)
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - SignalVille</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require "entete.php"; ?>

<main>
    <!-- Nawel : formulaire envoye en POST a traiterInscription.php (Cours HTTP, slides 93-94) -->
    <form action="traiterInscription.php" method="POST" class="carte">
        <h1>Créer un compte citoyen</h1>

        <?php
        // Nawel : traiterInscription.php renvoie ici avec ?erreur=... dans l'adresse
        // $_GET (Cours ch.6, slide 87), isset (slide 130), if / elseif / else (slide 67)
        if (isset($_GET["erreur"])) {
            echo "<p class='erreur'>";
            if ($_GET["erreur"] == "court") {
                echo "Le mot de passe doit avoir au moins 8 caractères.";
            } elseif ($_GET["erreur"] == "different") {
                echo "Les deux mots de passe sont différents.";
            } elseif ($_GET["erreur"] == "existe") {
                echo "Un compte existe déjà avec cet email.";
            } else {
                echo "Remplissez tous les champs (50 caractères maximum pour le nom et le prénom).";
            }
            echo "</p>";
        }
        ?>

        <!-- Nawel : label + input (Cours HTTP, slide 91), required (TP5) -->
        <label for="nom">Nom</label>
        <input type="text" id="nom" name="nom" required>

        <label for="prenom">Prénom</label>
        <input type="text" id="prenom" name="prenom" required>

        <!-- Nawel : type="email", le navigateur verifie le format (Cours HTTP, slide 82) -->
        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>

        <!-- Nawel : type="password" avec minlength="8" (Cours HTTP, slide 82) -->
        <label for="mot_de_passe">Mot de passe (8 caractères minimum)</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" minlength="8" required>

        <!-- Nawel : on tape le mot de passe 2 fois pour eviter une faute de frappe -->
        <label for="confirmation">Confirmer le mot de passe</label>
        <input type="password" id="confirmation" name="confirmation" minlength="8" required>

        <button type="submit" class="bouton">Créer mon compte</button>

        <!-- Nawel : lien pour celui qui a deja un compte -->
        <p class="lien">Déjà un compte ? <a href="connexion.php">Se connecter</a></p>
    </form>
</main>

<footer>SignalVille, mini-projet Web USTHB, groupe 6. Données fictives.</footer>
</body>
</html>
