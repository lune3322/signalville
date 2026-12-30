<?php
// CORRECTION CSRF : un jeton secret, different pour chaque session.
// Nos formulaires l'envoient dans un champ cache. Un autre site ne le connait pas,
// donc il ne peut plus envoyer une demande a la place de l'utilisateur connecte.

// Donne le jeton de la session. Il est cree la premiere fois
function jetonCsrf()
{
    if (!isset($_SESSION["jeton"])) {
        // HORS COURS : random_bytes donne 32 octets au hasard, bin2hex les transforme en texte
        $_SESSION["jeton"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["jeton"];
}

// Compare le jeton recu avec celui de la session. Si il est absent ou faux, on arrete tout
function verifierJeton()
{
    // HORS COURS : hash_equals compare 2 textes, comme ==, mais sans donner d'indice au pirate
    if (!isset($_SESSION["jeton"]) || !isset($_POST["jeton"])
        || !hash_equals($_SESSION["jeton"], $_POST["jeton"])) {
        http_response_code(403); // 403 : interdit
        echo "<p>Demande refusée : le jeton de sécurité est absent ou faux. Rien n'a été changé.</p>";
        echo '<p><a href="index.php">Retour à l\'accueil</a></p>';
        exit;
    }
}
?>
