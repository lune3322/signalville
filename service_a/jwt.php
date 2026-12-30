<?php
// JWT (JSON Web Token) : un jeton signe qui dit QUI fait la demande.
// Il a 3 parties separees par un point : entete.contenu.signature
// HORS COURS. Le site, le service A et le service B ont chacun une copie de ce fichier
require_once __DIR__ . "/secret.php"; // la cle SECRET. Si ce fichier manque : ouvrir generer_secret.php

// Ecrit un texte en base64, sans les caracteres interdits dans un JWT (+ / =).
// Attention, ce n'est pas un chiffrement : tout le monde peut LIRE le contenu d'un jeton.
// La signature empeche seulement de le MODIFIER, donc on n'y met jamais de mot de passe
function base64url($texte)
{
    return rtrim(strtr(base64_encode($texte), "+/", "-_"), "=");
}

// La signature depend du texte ET de la cle secrete : sans la cle, on ne peut pas la calculer
function signer($texte)
{
    return base64url(hash_hmac("sha256", $texte, SECRET, true));
}

// Fabrique un jeton. $duree : 300 secondes, donc 5 minutes
function creerJwt($id, $prenom, $profil, $audience, $duree = 300)
{
    $entete  = ["alg" => "HS256", "typ" => "JWT"];
    $contenu = [
        "sub"    => $id,             // sub (subject) : qui fait la demande
        "prenom" => $prenom,
        "profil" => $profil,         // citoyen, chef, agent ou service
        "aud"    => $audience,       // aud (audience) : les services ou ce jeton marche, ["A"], ["B"] ou les 2
        "exp"    => time() + $duree  // exp (expiration) : apres cette heure, le jeton est refuse
    ];
    $texte = base64url(json_encode($entete)) . "." . base64url(json_encode($contenu));
    return $texte . "." . signer($texte);
}
?>
