<?php
session_start();

// Kontrollo nëse admini është i loguar
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php?redirect=" . urlencode($_SERVER['PHP_SELF']));
    exit();
}

// Kontrollo nëse session-i ka të dhënat e nevojshme
if (!isset($_SESSION['admin_username']) || !isset($_SESSION['admin_role']) || !isset($_SESSION['admin_name'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Kontrollo nëse admini është aktiv (mund të shtosh logjikë shtesë)
// Këtu mund të bësh një query për të kontrolluar në DB nëse është ende aktiv
?>