<?php
// Connexion a la base du SERVICE B avec PDO (Cours ch.5, slides 84 a 86)
// Ce service utilise seulement cette base, jamais celle de l'autre service.
$host     = "localhost";
$user     = "root";
$password = "";
$dbname   = "signalville_b";
$port     = 3306;

// Data Source Name (DSN). charset=utf8mb4 : pour bien afficher les accents
$dsn = "mysql:host=".$host.";dbname=".$dbname.";port=".$port.";charset=utf8mb4";

// Creation d'une instance de la classe PDO
$pdo = new PDO($dsn, $user, $password);
?>
