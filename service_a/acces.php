<?php
// Qui a le droit d'utiliser ce service ?

// Verifie le jeton recu et renvoie son contenu : sub (le numero), prenom, profil...
// 401 : on ne sait pas qui appelle. 403 : on le sait, mais il n'a pas le droit
function verifierJwt($service)
{
    // Le jeton arrive dans l'entete HTTP "Authorization: Bearer xxxxx"
    $entete   = getallheaders()["Authorization"] ?? "";
    $morceaux = explode(".", str_replace("Bearer ", "", $entete));
    if (count($morceaux) != 3) {
        repondre(401, ["erreur" => "Il faut un jeton."]);
    }

    // 1. LA SIGNATURE : on la recalcule avec notre cle. Si le contenu a ete modifie, elle est differente.
    // On utilise toujours HS256, sans regarder ce que dit l'entete : un pirate peut y ecrire "none"
    if (!hash_equals(signer($morceaux[0] . "." . $morceaux[1]), $morceaux[2])) {
        repondre(401, ["erreur" => "La signature du jeton est fausse."]);
    }

    // La signature est bonne : on peut lire le contenu et lui faire confiance
    $contenu = json_decode(base64_decode(strtr($morceaux[1], "-_", "+/")), true);

    // 2. L'EXPIRATION : un jeton vole ne sert plus a rien apres 5 minutes
    if ($contenu["exp"] < time()) {
        repondre(401, ["erreur" => "Le jeton a expiré."]);
    }

    // 3. L'AUDIENCE : le jeton d'un chef est fait pour B, donc A le refuse
    if (!in_array($service, $contenu["aud"], true)) {
        repondre(403, ["erreur" => "Ce jeton n'est pas fait pour ce service."]);
    }
    return $contenu;
}

// Refuse la demande si ce profil n'a pas le droit d'utiliser cette route
function autoriser($utilisateur, $profils)
{
    if (!in_array($utilisateur["profil"], $profils, true)) {
        repondre(403, ["erreur" => "Votre profil n'a pas le droit de faire cette demande."]);
    }
}

// Cherche un signalement que cette personne a le droit de voir. Sinon : 404
// CORRECTION IDOR : un citoyen ne voit que SES signalements, l'agent les voit tous.
// C'est le service qui verifie : meme en appelant l'API directement, on ne peut pas tricher
function chercherSignalement($pdo, $id, $utilisateur)
{
    $sql  = "SELECT * FROM signalement WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $id]);
    $signalement = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$signalement || ($utilisateur["profil"] == "citoyen" && $signalement["citoyen_id"] != $utilisateur["sub"])) {
        repondre(404, ["erreur" => "Ce signalement n'existe pas."]);
    }
    return $signalement;
}
?>
