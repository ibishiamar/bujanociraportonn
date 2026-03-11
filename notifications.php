<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$conn = getDBConnection();

// Shëno të gjitha njoftimet si të lexuara
$mark_read = "UPDATE report_notifications SET is_read = 1 WHERE user_id = ?";
$mark_stmt = $conn->prepare($mark_read);
$mark_stmt->bind_param("i", $user_id);
$mark_stmt->execute();

// Merr njoftimet
$query = "SELECT n.*, r.title as report_title 
          FROM report_notifications n
          LEFT JOIN reports r ON n.report_id = r.id
          WHERE n.user_id = ?
          ORDER BY n.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$notifications = $stmt->get_result();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Njoftimet - BujanocRaporton</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f4f6f9; font-family: 'Inter', sans-serif; }
        .navbar { background: linear-gradient(135deg, #4361ee, #3f37c9); }
        .notification-card {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 15px;
            padding: 20px;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        .notification-card.approved { border-left-color: #2ecc71; }
        .notification-card.rejected { border-left-color: #e74c3c; }
        .notification-card.in_progress { border-left-color: #3498db; }
        .notification-icon {
            width: 40px; height: 40px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
        }
        .notification-icon.approved { background: #d4edda; color: #155724; }
        .notification-icon.rejected { background: #f8d7da; color: #721c24; }
        .notification-time { font-size: 0.8rem; color: #6c757d; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="../welcome.php">BujanocRaporton</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="new-report.php">Raporto</a></li>
                    <li class="nav-item"><a class="nav-link" href="my-reports.php">Raportet e Mia</a></li>
                    <li class="nav-item"><a class="nav-link active" href="notifications.php">Njoftimet</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Dil</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-5">
        <h2 class="mb-4">Njoftimet e Mia</h2>
        
        <?php if ($notifications && $notifications->num_rows > 0): ?>
            <?php while($notif = $notifications->fetch_assoc()): ?>
                <div class="notification-card <?php echo $notif['type']; ?>">
                    <div class="d-flex gap-3">
                        <div class="notification-icon <?php echo $notif['type']; ?>">
                            <i class="fas <?php echo $notif['type'] == 'approved' ? 'fa-check' : ($notif['type'] == 'rejected' ? 'fa-times' : 'fa-spinner'); ?>"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h5><?php echo htmlspecialchars($notif['message']); ?></h5>
                            <small class="notification-time">
                                <i class="far fa-clock me-1"></i>
                                <?php echo date('d/m/Y H:i', strtotime($notif['created_at'])); ?>
                            </small>
                        </div>
                        <a href="view.php" class="btn btn-sm btn-outline-primary">
                            Shiko Raportin
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="text-center py-5">
                <i class="fas fa-bell-slash fa-4x text-muted mb-3"></i>
                <h4>Nuk ka njoftime</h4>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>