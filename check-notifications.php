<?php
// api/check-notifications.php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['unread' => 0]);
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Kontrollo nëse tabela e notifications ekziston
$check_table = "SHOW TABLES LIKE 'notifications'";
$table_exists = $conn->query($check_table)->num_rows > 0;

if ($table_exists) {
    $query = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $unread = $result['unread'] ?? 0;
} else {
    $unread = 0;
}

closeDBConnection($conn);

echo json_encode(['unread' => $unread]);
?>