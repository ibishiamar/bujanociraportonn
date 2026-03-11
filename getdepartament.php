<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'ID mungon']);
    exit();
}

$id = intval($_GET['id']);
$conn = getDBConnection();

$query = "SELECT * FROM departments WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $department = $result->fetch_assoc();
    echo json_encode([
        'success' => true,
        'department' => $department
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Departamenti nuk u gjet']);
}

$stmt->close();
closeDBConnection($conn);
?>