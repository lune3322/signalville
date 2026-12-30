<?php
// CORRECTION SESSION : toutes les pages utilisent ce fichier a la place de session_start()

// Un nom a part : la connexion des autres versions du projet ne sert pas ici, et l'inverse
session_name("SIGNALVILLE_SERVICES");

// httponly : JavaScript ne peut pas lire le cookie, donc un script XSS ne peut pas le voler
// samesite : le navigateur n'envoie pas le cookie avec un formulaire venu d'un autre site
// (en ligne avec HTTPS, il faudra ajouter "secure" => true)
session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);

// 30 minutes en secondes. PHP efface les vieilles sessions apres 24 minutes si on ne change rien
$duree = 30 * 60;
ini_set("session.gc_maxlifetime", $duree);

session_start();

// CORRECTION SESSION : deconnexion automatique apres 30 minutes sans activite
if (isset($_SESSION["profil"])) {
    // time() donne l'heure actuelle en secondes
    if (isset($_SESSION["activite"]) && time() - $_SESSION["activite"] > $duree) {
        $_SESSION = [];    // on vide la session
        session_destroy(); // on la detruit, comme dans deconnexion.php
        header("Location: connexion.php?expiree=1");
        exit;
    }
    $_SESSION["activite"] = time(); // l'heure de la derniere page ouverte
}
?>
