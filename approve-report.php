<?php
session_start();
require_once '../config/database.php';

// Kontrollo nëse është admin
if (!isset($_SESSION['admin_id']) && (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin')) {
    header("Location: ../pages/login.php");
    exit();
}

// Përcakto admin_id
$admin_id = isset($_SESSION['admin_id']) ? $_SESSION['admin_id'] : $_SESSION['user_id'];

$conn = getDBConnection();

// Përpunimi i POST request-eve (pranimi/refuzimi)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_id = intval($_POST['report_id']);
    $action = $_POST['action'];
    $admin_comment = isset($_POST['admin_comment']) ? trim($_POST['admin_comment']) : '';
    
    if ($action === 'approve') {
        // Pranoj raportin
        $update_query = "UPDATE reports SET 
                        is_approved = 1, 
                        approved_by = ?, 
                        approved_at = NOW(),
                        admin_comment = ?,
                        status = 'in_progress' 
                        WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("isi", $admin_id, $admin_comment, $report_id);
        
        if ($stmt->execute()) {
            // Merr user_id për njoftim
            $user_query = "SELECT user_id FROM reports WHERE id = ?";
            $user_stmt = $conn->prepare($user_query);
            $user_stmt->bind_param("i", $report_id);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            $user_data = $user_result->fetch_assoc();
            
            // Krijo njoftim për përdoruesin
            $notify_query = "INSERT INTO report_notifications (report_id, user_id, type, message) 
                            VALUES (?, ?, 'approved', ?)";
            $notify_stmt = $conn->prepare($notify_query);
            $message = "Raporti juaj #{$report_id} u pranua me sukses! " . ($admin_comment ? "Komenti: " . $admin_comment : "");
            $notify_stmt->bind_param("iis", $report_id, $user_data['user_id'], $message);
            $notify_stmt->execute();
            
            $_SESSION['success'] = "Raporti #{$report_id} u pranua me sukses! Përdoruesi u njoftua.";
        }
    } elseif ($action === 'reject') {
        // Refuzoj raportin
        $update_query = "UPDATE reports SET 
                        is_approved = 0, 
                        approved_by = ?, 
                        approved_at = NOW(),
                        admin_comment = ?,
                        status = 'rejected' 
                        WHERE id = ?";
        $stmt = $conn->prepare($update_query);
        $stmt->bind_param("isi", $admin_id, $admin_comment, $report_id);
        
        if ($stmt->execute()) {
            // Merr user_id për njoftim
            $user_query = "SELECT user_id FROM reports WHERE id = ?";
            $user_stmt = $conn->prepare($user_query);
            $user_stmt->bind_param("i", $report_id);
            $user_stmt->execute();
            $user_result = $user_stmt->get_result();
            $user_data = $user_result->fetch_assoc();
            
            // Krijo njoftim për përdoruesin
            $notify_query = "INSERT INTO report_notifications (report_id, user_id, type, message) 
                            VALUES (?, ?, 'rejected', ?)";
            $notify_stmt = $conn->prepare($notify_query);
            $message = "Raporti juaj #{$report_id} u refuzua. Arsyeja: " . $admin_comment;
            $notify_stmt->bind_param("iis", $report_id, $user_data['user_id'], $message);
            $notify_stmt->execute();
            
            $_SESSION['success'] = "Raporti #{$report_id} u refuzua. Përdoruesi u njoftua.";
        }
    }
    
    header("Location: approve-report.php");
    exit();
}

// Merr të gjitha raportet që presin pranim
$pending_query = "SELECT r.*, u.username, u.full_name, u.email, 
                 c.name as category_name, c.color as category_color
                 FROM reports r
                 LEFT JOIN users u ON r.user_id = u.id
                 LEFT JOIN categories c ON r.category_id = c.id
                 WHERE r.is_approved = 0 AND r.status != 'rejected'
                 ORDER BY 
                   CASE WHEN r.priority = 'urgent' THEN 1
                        WHEN r.priority = 'high' THEN 2
                        WHEN r.priority = 'medium' THEN 3
                        ELSE 4
                   END,
                   r.report_date DESC";

$pending_reports = $conn->query($pending_query);

// Merr të gjitha raportet e pranuara
$approved_query = "SELECT r.*, u.username, u.full_name, u.email, 
                  c.name as category_name, c.color as category_color,
                  adm.username as admin_username, adm.full_name as admin_fullname,
                  DATE_FORMAT(r.approved_at, '%d.%m.%Y %H:%i') as approved_date_formatted
                  FROM reports r
                  LEFT JOIN users u ON r.user_id = u.id
                  LEFT JOIN categories c ON r.category_id = c.id
                  LEFT JOIN admins adm ON r.approved_by = adm.id
                  WHERE r.is_approved = 1
                  ORDER BY r.approved_at DESC
                  LIMIT 50";

$approved_reports = $conn->query($approved_query);

// Merr statistikat
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM reports WHERE is_approved = 0 AND status != 'rejected') as total_pending,
    (SELECT COUNT(*) FROM reports WHERE is_approved = 1) as total_approved,
    (SELECT COUNT(*) FROM reports WHERE status = 'rejected') as total_rejected,
    (SELECT COUNT(*) FROM reports WHERE priority = 'urgent' AND is_approved = 0 AND status != 'rejected') as urgent_count,
    (SELECT COUNT(*) FROM reports WHERE priority = 'high' AND is_approved = 0 AND status != 'rejected') as high_count
    FROM dual";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pranimi i Raporteve - Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --dark: #1e2b3a;
            --light: #f8f9fa;
        }
        
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        
        /* Sidebar */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(135deg, #1e2b3a 0%, #0d1b2a 100%);
            color: white;
            z-index: 1000;
            overflow-y: auto;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-header h3 {
            font-size: 1.5rem;
            margin-bottom: 5px;
        }
        
        .sidebar-header small {
            color: #adb5bd;
            font-size: 0.85rem;
        }
        
        .user-info {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 15px;
        }
        
        .user-details {
            flex: 1;
        }
        
        .user-name {
            font-weight: 600;
            margin-bottom: 3px;
        }
        
        .user-role {
            font-size: 0.8rem;
            opacity: 0.8;
        }
        
        .role-badge {
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .role-super_admin { background: #dc3545; color: white; }
        .role-admin { background: #0d6efd; color: white; }
        .role-moderator { background: #6c757d; color: white; }
        
        .nav {
            padding: 15px 0;
        }
        
        .nav-item {
            width: 100%;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            transition: all 0.3s;
            border-left: 4px solid transparent;
            display: flex;
            align-items: center;
        }
        
        .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: #4cc9f0;
        }
        
        .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.15);
            border-left-color: #4cc9f0;
        }
        
        .nav-link i {
            width: 25px;
            font-size: 1.1rem;
            margin-right: 10px;
        }
        
        .nav-link .badge {
            margin-left: auto;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 20px 30px;
            min-height: 100vh;
        }
        
        .content-header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-title h1 {
            font-size: 1.8rem;
            color: var(--dark);
            margin: 0;
        }
        
        .stats-container {
            display: flex;
            gap: 15px;
        }
        
        .stats-badge {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 10px 20px;
            border-radius: 10px;
            text-align: center;
            min-width: 100px;
        }
        
        .stats-badge.success {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
        }
        
        .stats-badge.danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        
        .stats-badge .number {
            font-size: 1.8rem;
            font-weight: 700;
            line-height: 1;
        }
        
        .stats-badge .small {
            font-size: 0.8rem;
            opacity: 0.9;
        }
        
        /* Tabs */
        .tab-container {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .nav-tabs {
            border-bottom: 2px solid #e9ecef;
            margin-bottom: 25px;
        }
        
        .nav-tabs .nav-link {
            color: #6c757d;
            font-weight: 600;
            border: none;
            padding: 12px 25px;
            margin-right: 10px;
            border-radius: 8px 8px 0 0;
            transition: all 0.3s;
        }
        
        .nav-tabs .nav-link:hover {
            color: var(--primary);
            background: #f8f9fa;
        }
        
        .nav-tabs .nav-link.active {
            color: var(--primary);
            background: white;
            border-bottom: 3px solid var(--primary);
        }
        
        .nav-tabs .nav-link i {
            margin-right: 8px;
        }
        
        .tab-pane {
            padding: 10px 0;
        }
        
        .filter-bar {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-btn {
            padding: 8px 20px;
            border-radius: 30px;
            border: 1px solid #dee2e6;
            background: white;
            color: #6c757d;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        .search-box {
            position: relative;
            min-width: 250px;
        }
        
        .search-box i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
        
        .search-box input {
            padding-left: 35px;
            border-radius: 30px;
            border: 1px solid #dee2e6;
            height: 40px;
        }
        
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 6px solid transparent;
        }
        
        .report-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .report-card.urgent { border-left-color: var(--danger); }
        .report-card.high { border-left-color: var(--warning); }
        .report-card.medium { border-left-color: var(--primary); }
        .report-card.low { border-left-color: var(--success); }
        
        .report-card.approved {
            border-left-color: var(--success);
            background: #f0fff4;
        }
        
        .priority-badge {
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
        }
        
        .priority-badge.urgent { background: var(--danger); }
        .priority-badge.high { background: var(--warning); }
        .priority-badge.medium { background: var(--primary); }
        .priority-badge.low { background: var(--success); }
        
        .approved-info {
            background: #e8f5e9;
            border-radius: 8px;
            padding: 10px 15px;
            margin: 10px 0;
            font-size: 0.9rem;
            color: #2e7d32;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            border-top: 1px solid #e9ecef;
            padding-top: 15px;
            margin-top: 10px;
        }
        
        .btn-action {
            padding: 8px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
        }
        
        .btn-approve {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }
        
        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }
        
        .btn-reject {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }
        
        .btn-view {
            background: #17a2b8;
            color: white;
        }
        
        .btn-view:hover {
            background: #138496;
        }
        
        .modal-header.approve {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        
        .modal-header.reject {
            background: linear-gradient(135deg, var(--danger), #c0392b);
            color: white;
        }
        
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 20px;
        }
        
        .empty-state h4 {
            color: #4a5568;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #718096;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            
            .admin-sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 20px 15px;
            }
            
            .stats-container {
                flex-direction: column;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="admin-sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-city text-primary"></i> BujanocRaporton</h3>
            <small>Paneli Administratorit</small>
        </div>
        
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo $_SESSION['admin_name'] ?? 'Admin'; ?></div>
                <div class="user-role">
                    <span class="role-badge role-<?php echo $_SESSION['admin_role'] ?? 'admin'; ?>">
                        <?php 
                        $role = $_SESSION['admin_role'] ?? 'admin';
                        if($role == 'super_admin') echo 'Super Administrator';
                        elseif($role == 'admin') echo 'Administrator';
                        else echo 'Moderator';
                        ?>
                    </span>
                </div>
            </div>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="approve-report.php">
                    <i class="fas fa-check-circle"></i>
                    <span>Pranimi i Raporteve</span>
                    <span class="badge bg-danger float-end"><?php echo $stats['total_pending']; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-reports.php">
                    <i class="fas fa-list"></i>
                    <span>Menaxho Raportet</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-users.php">
                    <i class="fas fa-users"></i>
                    <span>Përdoruesit</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-categories.php">
                    <i class="fas fa-tags"></i>
                    <span>Kategoritë</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-departments.php">
                    <i class="fas fa-building"></i>
                    <span>Departamentet</span>
                </a>
            </li>
            <?php if(($_SESSION['admin_role'] ?? '') == 'super_admin'): ?>
            <li class="nav-item">
                <a class="nav-link" href="manage-admins.php">
                    <i class="fas fa-user-shield"></i>
                    <span>Administratorët</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link" href="statistics.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Statistikat</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="settings.php">
                    <i class="fas fa-cog"></i>
                    <span>Cilësimet</span>
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Shkyçu</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Toggle Button për Mobile -->
        <button class="btn btn-primary d-md-none mb-3" onclick="toggleSidebar()">
            <i class="fas fa-bars"></i> Menu
        </button>
        
        <!-- Header -->
        <div class="content-header">
            <div class="header-title">
                <h1><i class="fas fa-check-circle me-2" style="color: var(--primary);"></i>Pranimi i Raporteve</h1>
                <p>Shqyrtoni dhe pranoni raportet e dërguara nga qytetarët</p>
            </div>
            <div class="stats-container">
                <div class="stats-badge">
                    <div class="number"><?php echo $stats['total_pending']; ?></div>
                    <div class="small">Në Pritje</div>
                </div>
                <div class="stats-badge success">
                    <div class="number"><?php echo $stats['total_approved']; ?></div>
                    <div class="small">Të Pranuara</div>
                </div>
                <div class="stats-badge danger">
                    <div class="number"><?php echo $stats['total_rejected']; ?></div>
                    <div class="small">Të Refuzuara</div>
                </div>
            </div>
        </div>
        
        <!-- Alerts -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Tabs -->
        <div class="tab-container">
            <ul class="nav nav-tabs" id="reportTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab" aria-controls="pending" aria-selected="true">
                        <i class="fas fa-clock"></i> Në Pritje <span class="badge bg-warning text-dark ms-2"><?php echo $stats['total_pending']; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="approved-tab" data-bs-toggle="tab" data-bs-target="#approved" type="button" role="tab" aria-controls="approved" aria-selected="false">
                        <i class="fas fa-check-circle"></i> Të Pranuara <span class="badge bg-success ms-2"><?php echo $stats['total_approved']; ?></span>
                    </button>
                </li>
            </ul>
            
            <div class="tab-content" id="reportTabsContent">
                <!-- Tab: Në Pritje -->
                <div class="tab-pane fade show active" id="pending" role="tabpanel" aria-labelledby="pending-tab">
                    <!-- Filter Bar -->
                    <div class="filter-bar">
                        <span class="fw-bold me-2">Filtro:</span>
                        <button class="filter-btn active" onclick="filterReports('all', 'pending')">Të gjitha</button>
                        <button class="filter-btn" onclick="filterReports('urgent', 'pending')">Urgjente (<?php echo $stats['urgent_count']; ?>)</button>
                        <button class="filter-btn" onclick="filterReports('high', 'pending')">Prioritet i Lartë (<?php echo $stats['high_count']; ?>)</button>
                        <div class="search-box ms-auto">
                            <i class="fas fa-search"></i>
                            <input type="text" class="form-control" placeholder="Kërko në pritje..." id="searchPending" onkeyup="searchReports('pending')">
                        </div>
                    </div>
                    
                    <!-- Pending Reports List -->
                    <div id="pendingReports">
                        <?php if ($pending_reports && $pending_reports->num_rows > 0): ?>
                            <?php while($report = $pending_reports->fetch_assoc()): 
                                $priority_class = '';
                                $priority_text = '';
                                
                                switch($report['priority']) {
                                    case 'urgent':
                                        $priority_class = 'urgent';
                                        $priority_text = 'URGJENT';
                                        break;
                                    case 'high':
                                        $priority_class = 'high';
                                        $priority_text = 'Prioritet i Lartë';
                                        break;
                                    case 'medium':
                                        $priority_class = 'medium';
                                        $priority_text = 'Mesatar';
                                        break;
                                    default:
                                        $priority_class = 'low';
                                        $priority_text = 'I Ulët';
                                }
                            ?>
                                <div class="report-card <?php echo $priority_class; ?>" data-priority="<?php echo $report['priority']; ?>">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <span class="badge bg-secondary">#<?php echo str_pad($report['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                            <span class="priority-badge <?php echo $priority_class; ?> ms-2">
                                                <i class="fas fa-exclamation-circle"></i> <?php echo $priority_text; ?>
                                            </span>
                                        </div>
                                        <small class="text-muted">
                                            <i class="far fa-calendar-alt"></i> <?php echo date('d.m.Y H:i', strtotime($report['report_date'])); ?>
                                        </small>
                                    </div>
                                    
                                    <h4><?php echo htmlspecialchars($report['title']); ?></h4>
                                    
                                    <div class="mb-3 text-muted">
                                        <i class="fas fa-user me-2"></i> <?php echo htmlspecialchars($report['full_name'] ?: $report['username']); ?>
                                        <i class="fas fa-folder ms-3 me-2"></i> <?php echo htmlspecialchars($report['category_name']); ?>
                                    </div>
                                    
                                    <p class="mb-3"><?php echo nl2br(htmlspecialchars(substr($report['description'], 0, 200))); ?>...</p>
                                    
                                    <div class="action-buttons">
                                        <a href="../admin/view-report.php?id=<?php echo $report['id']; ?>" class="btn-action btn-view" target="_blank">
                                            <i class="fas fa-eye"></i> Shiko
                                        </a>
                                        <button class="btn-action btn-approve" onclick="openApproveModal(<?php echo $report['id']; ?>)">
                                            <i class="fas fa-check"></i> Pranoj
                                        </button>
                                        <button class="btn-action btn-reject" onclick="openRejectModal(<?php echo $report['id']; ?>)">
                                            <i class="fas fa-times"></i> Refuzoj
                                        </button>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-inbox"></i>
                                <h4>Nuk ka raporte në pritje</h4>
                                <p>Të gjitha raportet janë shqyrtuar.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Tab: Të Pranuara -->
                <div class="tab-pane fade" id="approved" role="tabpanel" aria-labelledby="approved-tab">
                    <!-- Search for Approved -->
                    <div class="filter-bar">
                        <span class="fw-bold me-2">Kërko në të pranuara:</span>
                        <div class="search-box ms-auto">
                            <i class="fas fa-search"></i>
                            <input type="text" class="form-control" placeholder="Kërko..." id="searchApproved" onkeyup="searchReports('approved')">
                        </div>
                    </div>
                    
                    <!-- Approved Reports List -->
                    <div id="approvedReports">
                        <?php if ($approved_reports && $approved_reports->num_rows > 0): ?>
                            <?php while($report = $approved_reports->fetch_assoc()): ?>
                                <div class="report-card approved">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <div>
                                            <span class="badge bg-secondary">#<?php echo str_pad($report['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                            <span class="badge bg-success ms-2">
                                                <i class="fas fa-check-circle"></i> E PRANUAR
                                            </span>
                                        </div>
                                        <small class="text-muted">
                                            <i class="far fa-calendar-alt"></i> Raportuar: <?php echo date('d.m.Y H:i', strtotime($report['report_date'])); ?>
                                        </small>
                                    </div>
                                    
                                    <h4><?php echo htmlspecialchars($report['title']); ?></h4>
                                    
                                    <div class="mb-2 text-muted">
                                        <i class="fas fa-user me-2"></i> <?php echo htmlspecialchars($report['full_name'] ?: $report['username']); ?>
                                        <i class="fas fa-folder ms-3 me-2"></i> <?php echo htmlspecialchars($report['category_name']); ?>
                                    </div>
                                    
                                    <div class="approved-info">
                                        <i class="fas fa-check-circle fa-lg"></i>
                                        <div>
                                            <strong>Pranuar më: <?php echo $report['approved_date_formatted']; ?></strong>
                                            <?php if ($report['admin_fullname'] || $report['admin_username']): ?>
                                                <br> nga <?php echo htmlspecialchars($report['admin_fullname'] ?: $report['admin_username']); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($report['admin_comment'])): ?>
                                                <br><small><i class="fas fa-comment me-1"></i> Komenti: <?php echo htmlspecialchars($report['admin_comment']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <p class="mt-2"><?php echo nl2br(htmlspecialchars(substr($report['description'], 0, 200))); ?>...</p>
                                    
                                    <div class="action-buttons">
                                        <a href="../admin/view-report.php?id=<?php echo $report['id']; ?>" class="btn-action btn-view" target="_blank">
                                            <i class="fas fa-eye"></i> Shiko Detajet
                                        </a>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-check-circle" style="color: #2ecc71;"></i>
                                <h4>Nuk ka raporte të pranuara</h4>
                                <p>Raportet që pranoni do të shfaqen këtu.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal për Pranim -->
    <div class="modal fade" id="approveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="approve-report.php">
                    <input type="hidden" name="report_id" id="approve_report_id">
                    <input type="hidden" name="action" value="approve">
                    
                    <div class="modal-header approve">
                        <h5 class="modal-title">
                            <i class="fas fa-check-circle me-2"></i>
                            Pranimi i Raportit
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Jeni duke pranuar këtë raport.</p>
                        <div class="mb-3">
                            <label class="form-label">Koment (opsional):</label>
                            <textarea class="form-control" name="admin_comment" rows="3" 
                                      placeholder="Shkruani një koment..."></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-success">Pranoj</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal për Refuzim -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="approve-report.php">
                    <input type="hidden" name="report_id" id="reject_report_id">
                    <input type="hidden" name="action" value="reject">
                    
                    <div class="modal-header reject">
                        <h5 class="modal-title">
                            <i class="fas fa-times-circle me-2"></i>
                            Refuzimi i Raportit
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Shkruani arsyen e refuzimit.</p>
                        <div class="mb-3">
                            <label class="form-label">Arsyeja <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="admin_comment" rows="4" required
                                      placeholder="Shkruani arsyen..."></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-danger">Refuzoj</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
    }
    
    function openApproveModal(reportId) {
        document.getElementById('approve_report_id').value = reportId;
        new bootstrap.Modal(document.getElementById('approveModal')).show();
    }
    
    function openRejectModal(reportId) {
        document.getElementById('reject_report_id').value = reportId;
        new bootstrap.Modal(document.getElementById('rejectModal')).show();
    }
    
    function filterReports(priority, tab) {
        // Update active filter button
        const filterBar = event.target.closest('.filter-bar');
        filterBar.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
        
        // Filter reports
        const containerId = tab === 'pending' ? 'pendingReports' : 'approvedReports';
        const reports = document.querySelectorAll('#' + containerId + ' .report-card');
        
        reports.forEach(report => {
            if (priority === 'all' || report.dataset.priority === priority) {
                report.style.display = 'block';
            } else {
                report.style.display = 'none';
            }
        });
    }
    
    function searchReports(tab) {
        const searchTerm = document.getElementById('search' + tab.charAt(0).toUpperCase() + tab.slice(1)).value.toLowerCase();
        const containerId = tab === 'pending' ? 'pendingReports' : 'approvedReports';
        const reports = document.querySelectorAll('#' + containerId + ' .report-card');
        
        reports.forEach(report => {
            const title = report.querySelector('h4').textContent.toLowerCase();
            const user = report.querySelector('.text-muted').textContent.toLowerCase();
            
            if (title.includes(searchTerm) || user.includes(searchTerm)) {
                report.style.display = 'block';
            } else {
                report.style.display = 'none';
            }
        });
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('.btn-primary');
        
        if (window.innerWidth <= 768) {
            if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target) && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        }
    });
    </script>
</body>
</html>