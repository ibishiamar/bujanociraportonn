<?php
// Konfigurimi i databazës
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bujanoc_raporton');

// Krijimi i lidhjes
function getDBConnection() {
    try {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            throw new Exception("Lidhja dështoi: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
        
    } catch (Exception $e) {
        // Better error handling - don't expose connection details in production
        error_log("Database connection error: " . $e->getMessage());
        
        // For development
        die("Gabim në databazë: " . $e->getMessage());
        
        // For production, you might want to show a generic error:
        // die("Ndodhi një gabim. Ju lutem provoni përsëri më vonë.");
    }
}

// Funksion për mbylljen e lidhjes
function closeDBConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}

// Nuk e fillojmë session këtu - duhet të bëhet në faqen kryesore
// session_start();
?>