<?php
// CORRECTION SESSION : session.php demarre la session avec les protections
require "session.php";
$_SESSION = [];    // on vide la session
session_destroy(); // on la detruit (php slide 128)
header("Location: index.php");
exit;
?>
