<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Nuk jeni i loguar']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') {
    echo json_encode(['success' => false, 'message' => 'Metodë e pavlefshme']);
    exit();
}

// Merr ID-në e raportit
$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($report_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID e pavlefshme']);
    exit();
}

$conn = getDBConnection();

// Kontrollo nëse raporti i përket përdoruesit aktual
$check_query = "SELECT id FROM reports WHERE id = ? AND user_id = ?";
$check_stmt = $conn->prepare($check_query);
$check_stmt->bind_param("ii", $report_id, $_SESSION['user_id']);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    $check_stmt->close();
    closeDBConnection($conn);
    echo json_encode(['success' => false, 'message' => 'Raporti nuk u gjet ose nuk i përket juaj']);
    exit();
}

$check_stmt->close();

// Fshi raportin (do të fshihen automatikisht të gjitha lidhjet për shkak të CASCADE)
$delete_query = "DELETE FROM reports WHERE id = ?";
$delete_stmt = $conn->prepare($delete_query);
$delete_stmt->bind_param("i", $report_id);

if ($delete_stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Raporti u fshi me sukses']);
} else {
    echo json_encode(['success' => false, 'message' => 'Gabim në fshirjen e raportit']);
}

$delete_stmt->close();
closeDBConnection($conn);
?>