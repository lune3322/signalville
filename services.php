<?php
// Le site n'a plus les signalements ni les equipes : il les demande aux 2 services
define("SERVICE_A", "http://localhost/signalville_services/service_a/api/"); // signalements, commentaires
define("SERVICE_B", "http://localhost/signalville_services/service_b/api/"); // equipes, interventions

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
    if ($donnees !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($donnees));
        curl_setopt($curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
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
