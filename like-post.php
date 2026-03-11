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
$user_id = $_SESSION['user_id'];

if (!$report_id) {
    echo json_encode(['success' => false, 'message' => 'ID e postimit mungon']);
    exit();
}

$conn = getDBConnection();

// Kontrollo nëse përdoruesi ka already liked
$check_query = "SELECT id, vote_type FROM report_votes WHERE report_id = ? AND user_id = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param("ii", $report_id, $user_id);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows > 0) {
    $vote = $check_result->fetch_assoc();
    
    if ($vote['vote_type'] === 'upvote') {
        // Nëse e ka like, hiq like-un (unlike)
        $delete_query = "DELETE FROM report_votes WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $vote['id']);
        $delete_stmt->execute();
        $delete_stmt->close();
        $message = 'Like u hoq';
    } else {
        // Nëse e ka downvote, ndrysho në upvote
        $update_query = "UPDATE report_votes SET vote_type = 'upvote' WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("i", $vote['id']);
        $update_stmt->execute();
        $update_stmt->close();
        $message = 'Postimi u pëlqye';
    }
} else {
    // Shto like të ri
    $insert_query = "INSERT INTO report_votes (report_id, user_id, vote_type, voted_at) VALUES (?, ?, 'upvote', NOW())";
    $insert_stmt = $conn->prepare($insert_query);
    $insert_stmt->bind_param("ii", $report_id, $user_id);
    $insert_stmt->execute();
    $insert_stmt->close();
    $message = 'Postimi u pëlqye';
}

$check_stmt->close();

// Merr numrin e ri të like-ve
$count_query = "SELECT COUNT(*) as total FROM report_votes WHERE report_id = ? AND vote_type = 'upvote'";
$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param("i", $report_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$like_count = $count_result->fetch_assoc()['total'];
$count_stmt->close();

closeDBConnection($conn);

echo json_encode([
    'success' => true,
    'message' => $message,
    'like_count' => $like_count
]);
?>