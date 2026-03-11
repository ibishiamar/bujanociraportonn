<?php
session_start();
require_once '../../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Ju duhet të jeni të loguar']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$report_id = $data['post_id'] ?? 0;
$comment = trim($data['comment'] ?? '');
$user_id = $_SESSION['user_id'];

if (!$report_id || empty($comment)) {
    echo json_encode(['success' => false, 'message' => 'Të dhënat janë të paplota']);
    exit();
}

$conn = getDBConnection();

// Shto komentin
$insert_query = "INSERT INTO report_comments (report_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())";
$insert_stmt = $conn->prepare($insert_query);
$insert_stmt->bind_param("iis", $report_id, $user_id, $comment);

if ($insert_stmt->execute()) {
    // Merr komentin e fundit për ta shfaqur
    $comment_id = $insert_stmt->insert_id;
    
    $select_query = "SELECT c.*, u.username, u.full_name 
                     FROM report_comments c
                     LEFT JOIN users u ON c.user_id = u.id
                     WHERE c.id = ?";
    $select_stmt = $conn->prepare($select_query);
    $select_stmt->bind_param("i", $comment_id);
    $select_stmt->execute();
    $comment_data = $select_stmt->get_result()->fetch_assoc();
    $select_stmt->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Komenti u shtua',
        'comment' => $comment_data
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Gabim gjatë shtimit të komentit']);
}

$insert_stmt->close();
closeDBConnection($conn);
?>