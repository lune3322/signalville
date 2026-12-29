<!-- Haut de page commun a toutes les pages -->
<header>
    <a href="index.php" class="logo">SignalVille</a>
    <nav>
        <a href="index.php">Accueil</a>
        <!-- si il est pas connecter il doit se connect sinon je ramene la session-->
        <?php if (isset($_SESSION["profil"])) { ?>
            <a href="<?php echo $_SESSION["profil"]; ?>.php">Mon espace</a>
            <a href="deconnexion.php" class="bouton">Se déconnecter</a>
        <?php } else { ?>
            <!-- Nawel : lien vers la page d'inscription, visible si on n'est pas connecte -->
            <a href="inscription.php">S'inscrire</a>
            <a href="connexion.php" class="bouton">Se connecter</a>
        <?php } ?>
    </nav>
</header>
