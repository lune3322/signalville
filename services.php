<?php
// Le site n'a plus les signalements ni les equipes : il les demande aux 2 services
define("SERVICE_A", "http://localhost/signalville_services/service_a/api/"); // signalements, commentaires
define("SERVICE_B", "http://localhost/signalville_services/service_b/api/"); // equipes, interventions

// Les services ou chaque profil a le droit d'aller. C'est l'audience du jeton (aud)
define("AUDIENCES", ["citoyen" => ["A"], "chef" => ["B"], "agent" => ["A", "B"]]);

require_once "jwt.php"; // creerJwt()

// Appelle un service. $donnees est envoye en JSON.
// Renvoie le code (200, 404...) et les donnees. Le code est 0 si le service ne repond pas
// HORS COURS : curl permet a PHP d'envoyer une requete HTTP, comme le fait un navigateur
function appeler($methode, $url, $donnees = null)
{
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $methode);  // GET, POST ou PUT
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);     // donne la reponse au lieu de l'afficher
    // Delai maximal : 10 secondes. Plus long que celui des services (3 secondes) :
    // si B est bloque, A a le temps de s'en rendre compte et de nous repondre
    curl_setopt($curl, CURLOPT_TIMEOUT, 10);
    // JWT : si quelqu'un est connecte, on fabrique un jeton qui dit au service qui il est
    $entetes = ["Content-Type: application/json"];
    if (isset($_SESSION["profil"])) {
        $profil    = $_SESSION["profil"];
        $jwt       = creerJwt($_SESSION["id"], $_SESSION["prenom"], $profil, AUDIENCES[$profil]);
        $entetes[] = "Authorization: Bearer " . $jwt; // [] ajoute a la fin du tableau
    }
    curl_setopt($curl, CURLOPT_HTTPHEADER, $entetes);
    if ($donnees !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($donnees));
    }
    $texte = curl_exec($curl);
    $code  = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    // Pas de JSON : ce n'est pas le service qui a repondu (page d'erreur d'Apache), donc il est en panne
    $recu = json_decode($texte, true);
    if ($recu === null) {
        $code = 0;
    }
    return ["code" => $code, "donnees" => $recu];
}
?>
