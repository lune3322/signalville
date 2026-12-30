<?php
// SERVICE A : les signalements et les commentaires
// Toutes les adresses /api/... arrivent ici grace a .htaccess (Cours ch.8, slides 124 a 126)
require "outils.php";
require "config.php";
require "jwt.php";   // creer et signer un jeton
require "acces.php"; // verifier un jeton
header("Content-Type: application/json; charset=utf-8");

// L'adresse est par exemple /signalville_services/service_a/api/signalements/3
// explode coupe le texte apres "/api/" a chaque "/" : ["signalements", "3"]
$chemin    = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$morceaux  = explode("/", substr($chemin, strpos($chemin, "/api/") + 5));
$ressource = $morceaux[0];
$id        = isset($morceaux[1]) ? (int) $morceaux[1] : null; // null : pas de numero dans l'adresse

$methode = $_SERVER["REQUEST_METHOD"];                              // GET, POST ou PUT
$donnees = json_decode(file_get_contents("php://input"), true) ?? []; // le JSON recu

// Les routes de ce service. Une autre adresse n'existe pas : 404
$routes = ["signalements", "affectations", "attente", "commentaires", "notifications", "compteurs"];
if (!in_array($ressource, $routes, true)) {
    repondre(404, ["erreur" => "Cette route n'existe pas."]);
}

// JWT : sans un jeton valide, on s'arrete ici. Seuls les compteurs de l'accueil sont publics
if ($ressource != "compteurs") {
    $utilisateur = verifierJwt("A"); // qui fait la demande : sub, prenom et profil
}

try {
    require "bdd.php";
    require $ressource . ".php"; // ce fichier traite la demande et repond

    // Si on arrive ici, le fichier n'a pas repondu : la route existe, mais pas avec cette methode
    repondre(405, ["erreur" => "Méthode non autorisée sur cette route."]);
} catch (PDOException $e) {
    // La base de ce service est en panne. On ne montre pas les details techniques
    repondre(503, ["erreur" => "La base de données du service ne répond pas."]);
} catch (Error $e) {
    // Une erreur PHP, par exemple un tableau recu a la place d'un texte
    repondre(500, ["erreur" => "Erreur dans le service."]);
}
?>
