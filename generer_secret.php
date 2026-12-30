<?php
// A ouvrir UNE SEULE FOIS dans le navigateur, apres l'installation :
// http://localhost/signalville_services/generer_secret.php
// Cree la cle secrete des jetons JWT et la donne au site, au service A et au service B
$fichiers = [__DIR__ . "/secret.php", __DIR__ . "/service_a/secret.php", __DIR__ . "/service_b/secret.php"];

foreach ($fichiers as $fichier) {
    if (file_exists($fichier)) {
        exit("La clé existe déjà, rien n'a été changé.");
    }
}

// 32 octets au hasard : impossible a deviner. bin2hex les ecrit en 64 caracteres
$cle = bin2hex(random_bytes(32));
foreach ($fichiers as $fichier) {
    file_put_contents($fichier, "<?php\n// Cle secrete des jetons JWT. Ne jamais la mettre sur GitHub\ndefine(\"SECRET\", \"$cle\");\n?>\n");
}
echo "La clé est créée. Vous pouvez utiliser le site.";
?>
