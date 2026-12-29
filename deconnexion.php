<?php
session_start();
$_SESSION = [];    // on vide la session
session_destroy(); // on la detruit (php slide 128)
header("Location: index.php");
exit;
?>
