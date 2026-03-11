<?php
session_start();

// Shkatërro të gjitha të dhënat e session
$_SESSION = array();

// Nëse dëshiron të shkatërrosh cookie-in e session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Shkatërro session-in
session_destroy();

// Ridrejto përdoruesin në faqen e hyrjes
header("Location: login.php?message=logged_out");
exit();
?>