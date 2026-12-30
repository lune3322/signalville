<?php
// Page de demonstration : elle essaie de tromper les services avec de faux jetons.
// Elle fait seulement des lectures (GET) : elle ne change rien dans les bases.
// Pour le TP seulement, a ne pas mettre en ligne
require "../services.php"; // SERVICE_A, SERVICE_B, et creerJwt() de jwt.php

// Envoie une demande avec ce jeton, renvoie le code et le message du service
function essayer($url, $jwt)
{
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_TIMEOUT, 10);
    curl_setopt($curl, CURLOPT_HTTPHEADER, ["Authorization: Bearer " . $jwt]);
    $recu = json_decode(curl_exec($curl), true);
    return [curl_getinfo($curl, CURLINFO_HTTP_CODE), $recu["erreur"] ?? "accepté"];
}

// Les bons jetons
$citoyen = creerJwt(1, "Amine", "citoyen", ["A"]);
$chef    = creerJwt(3, "Karim", "chef", ["B"]);
$agent   = creerJwt(5, "Nadia", "agent", ["A", "B"]);

// Les faux jetons, fabriques a partir de celui du citoyen
$morceaux = explode(".", $citoyen);
$contenu  = base64url(json_encode(["sub" => 1, "prenom" => "Amine", "profil" => "agent", "aud" => ["A", "B"], "exp" => time() + 300]));
$modifie  = $morceaux[0] . "." . $contenu . "." . $morceaux[2]; // il se dit agent, avec l'ancienne signature
$texte    = $morceaux[0] . "." . $contenu;
$autreCle = $texte . "." . base64url(hash_hmac("sha256", $texte, "mauvaise cle", true));
$sansSign = base64url(json_encode(["alg" => "none", "typ" => "JWT"])) . "." . $contenu . ".";
$expire   = creerJwt(1, "Amine", "citoyen", ["A"], -10); // expire depuis 10 secondes

// Chaque ligne : ce qu'on essaie, l'adresse, le jeton, le code attendu
$essais = [
    ["Aucun jeton",                                             SERVICE_A . "signalements",   "",        401],
    ["Bon jeton du citoyen",                                    SERVICE_A . "signalements",   $citoyen,  200],
    ["Signature : le citoyen se transforme en agent",           SERVICE_A . "signalements",   $modifie,  401],
    ["Signature : jeton signé avec une autre clé",              SERVICE_A . "signalements",   $autreCle, 401],
    ["Signature : jeton « alg none », sans signature",          SERVICE_A . "signalements",   $sansSign, 401],
    ["Expiration : jeton expiré depuis 10 secondes",            SERVICE_A . "signalements",   $expire,   401],
    ["Audience : le citoyen va sur le service B",               SERVICE_B . "equipes",        $citoyen,  403],
    ["Audience : le chef va sur le service A",                  SERVICE_A . "signalements",   $chef,     403],
    ["Audience : le chef va sur le service B",                  SERVICE_B . "equipes",        $chef,     200],
    ["Audience : l'agent va sur le service A",                  SERVICE_A . "signalements",   $agent,    200],
    ["Audience : l'agent va sur le service B",                  SERVICE_B . "equipes",        $agent,    200],
    ["Droits : le citoyen 1 demande le signalement d'un autre", SERVICE_A . "signalements/3", $citoyen,  404],
    ["Droits : l'agent utilise une route réservée au service B", SERVICE_A . "attente?categorie=eau", $agent, 403],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test des jetons JWT - SignalVille</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<main>
    <h1>Test des jetons JWT</h1>
    <p>Un jeton expiré, pour voir à quoi il ressemble (entête.contenu.signature) :</p>
    <p class="texte" style="overflow-wrap: anywhere"><code><?php echo $expire; ?></code></p>
    <p>Son contenu, que tout le monde peut lire :
       <code><?php echo htmlspecialchars(base64_decode(strtr(explode(".", $expire)[1], "-_", "+/")), ENT_NOQUOTES); ?></code></p>

    <h2>Ce que répondent les services</h2>
    <div class="tableau">
    <table>
        <tr>
            <th>Essai</th>
            <th>Attendu</th>
            <th>Obtenu</th>
            <th>Réponse du service</th>
            <th>Résultat</th>
        </tr>
        <?php foreach ($essais as $essai) { ?>
        <?php $reponse = essayer($essai[1], $essai[2]); ?>
        <tr>
            <td><?php echo $essai[0]; ?></td>
            <td><?php echo $essai[3]; ?></td>
            <td><?php echo $reponse[0]; ?></td>
            <td><?php echo htmlspecialchars($reponse[1]); ?></td>
            <td><?php echo $reponse[0] == $essai[3] ? "OK" : "ERREUR"; ?></td>
        </tr>
        <?php } ?>
    </table>
    </div>
</main>
</body>
</html>
