<?php
// Connexion a la base de donnees avec PDO (Cours ch.5, slides 84 a 86)
// Ce fichier est appele par toutes les pages qui ont besoin de la base.
$host     = "localhost";
$user     = "root";
$password = "";
$dbname   = "signalville_comptes";
$port     = 3306;

// Data Source Name (DSN). charset=utf8mb4 : pour bien afficher les accents
$dsn = "mysql:host=".$host.";dbname=".$dbname.";port=".$port.";charset=utf8mb4";

// Creation d'une instance de la classe PDO
$pdo = new PDO($dsn, $user, $password);
?>
