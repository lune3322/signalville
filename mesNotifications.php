<?php
// Morceau de page commun a citoyen.php et chef.php (comme entete.php) :
// il affiche les notifications pas encore vues (lu = 0) de la personne connectee
require_once "csrf.php"; // CORRECTION CSRF : pour jetonCsrf()
require_once "services.php";

// Les notifications du citoyen sont dans le service A, celles du chef dans le service B
$service = $_SESSION["profil"] == "citoyen" ? SERVICE_A : SERVICE_B;
$reponse = appeler("GET", $service . "notifications?utilisateur_id=" . $_SESSION["id"]);

// Service en panne : pas de notifications, mais la page s'affiche quand meme
$notifications = $reponse["code"] == 200 ? $reponse["donnees"] : [];
?>
<?php if (count($notifications) > 0) { ?>
    <section class="notifications">
        <h2>Notifications (<?php echo count($notifications); ?>)</h2>
        <?php // CORRECTION XSS : le message contient le titre tape par le citoyen ?>
        <?php foreach ($notifications as $row) { ?>
            <p>
                <?php echo $row["date_creation"]; ?> :
                <?php if ($_SESSION["profil"] == "citoyen") { ?>
                    <a href="signalement.php?id=<?php echo $row["signalement_id"]; ?>"><?php echo htmlspecialchars($row["message"]); ?></a>
                <?php } else { ?>
                    <?php echo htmlspecialchars($row["message"]); ?>
                <?php } ?>
            </p>
        <?php } ?>
        <?php // CORRECTION CSRF : le champ cache "jeton" prouve que le formulaire vient de notre site ?>
        <form action="lireNotification.php" method="POST">
            <input type="hidden" name="jeton" value="<?php echo jetonCsrf(); ?>">
            <button type="submit" class="bouton">J'ai vu</button>
        </form>
    </section>
<?php } ?>
