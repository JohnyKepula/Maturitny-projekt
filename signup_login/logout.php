<?php
// Spustenie session pre prácu so session premennými
session_start();

// Vymazanie všetkých session premenných
$_SESSION = array();

// Ukončenie session
session_destroy();

// Presmerovanie na stránku účtu (account.php)
header("Location: ../account.php");
exit;
?>
