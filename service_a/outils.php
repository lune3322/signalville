<?php
// Les fonctions du service. L'autre service a sa propre copie : ils sont independants

// Envoie la reponse en JSON avec son code (200, 201, 404...), puis s'arrete
function repondre($code, $donnees)
{
    http_response_code($code);
    echo json_encode($donnees, JSON_UNESCAPED_UNICODE); // JSON_UNESCAPED_UNICODE : garde les accents
    exit;
}

// Appelle l'autre service. $donnees est envoye en JSON.
// HORS COURS : curl permet a PHP d'envoyer une requete HTTP, comme le fait un navigateur
function appeler($methode, $url, $donnees = null)
{
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $methode);  // GET, POST ou PUT
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);     // donne la reponse au lieu de l'afficher
    curl_setopt($curl, CURLOPT_TIMEOUT, 3);               // delai maximal : 3 secondes
    // JWT : ce service prouve son identite. Son jeton marche seulement chez B
    $jwt     = creerJwt("service_a", "", "service", ["B"]);
    $entetes = ["Content-Type: application/json", "Authorization: Bearer " . $jwt];
    curl_setopt($curl, CURLOPT_HTTPHEADER, $entetes);
    if ($donnees !== null) {
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($donnees));
    }
    $texte = curl_exec($curl);
    $code  = curl_getinfo($curl, CURLINFO_HTTP_CODE);     // 0 si l'autre service ne repond pas

    // Pas de JSON : ce n'est pas le service qui a repondu (page d'erreur d'Apache), donc il est en panne
    $recu = json_decode($texte, true);
    if ($recu === null) {
        $code = 0;
    }
    return ["code" => $code, "donnees" => $recu];
}

// Enregistre une notification. lu = 0 : pas encore vue
function envoyerNotification($pdo, $utilisateur_id, $message, $signalement_id)
{
    $sql = "INSERT INTO notification (message, date_creation, lu, utilisateur_id, signalement_id)
            VALUES (:message, CURDATE(), 0, :utilisateur_id, :signalement_id)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        "message"        => $message,
        "utilisateur_id" => $utilisateur_id,
        "signalement_id" => $signalement_id
    ]);
}
?>
