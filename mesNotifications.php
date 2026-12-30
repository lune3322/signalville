<?php
// Morceau de page commun a citoyen.php et chef.php (comme entete.php) :
// il affiche les notifications pas encore vues (lu = 0) de la personne connectee
$notifications = [];
try {
    $sql     = "SELECT * FROM notification WHERE utilisateur_id = :id AND lu = 0 ORDER BY id";
    $requete = $pdo->prepare($sql);
    $requete->execute(["id" => $_SESSION["id"]]);
    while ($row = $requete->fetch(PDO::FETCH_ASSOC)) {
        $notifications[] = $row;
    }
} catch (PDOException $e) {
    // Pas de notifications, mais la page s'affiche quand meme
}
?>
<?php if (count($notifications) > 0) { ?>
    <section class="notifications">
        <h2>Notifications (<?php echo count($notifications); ?>)</h2>
        <?php foreach ($notifications as $row) { ?>
            <p>
                <?php echo $row["date_creation"]; ?> :
                <?php if ($_SESSION["profil"] == "citoyen") { ?>
                    <a href="signalement.php?id=<?php echo $row["signalement_id"]; ?>"><?php echo $row["message"]; ?></a>
                <?php } else { ?>
                    <?php echo $row["message"]; ?>
                <?php } ?>
            </p>
        <?php } ?>
        <form action="lireNotification.php" method="POST">
            <button type="submit" class="bouton">J'ai vu</button>
        </form>
    </section>
<?php } ?>
