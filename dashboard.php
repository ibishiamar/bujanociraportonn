<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// Tani përdorim session-in e ri për admin
$admin_id = $_SESSION['admin_id'];
$admin_name = $_SESSION['admin_name'];
$admin_username = $_SESSION['admin_username'];
$admin_role = $_SESSION['admin_role'];

$conn = getDBConnection();

// Statistikat e përgjithshme
$stats_query = "
    SELECT 
        COUNT(*) as total_reports,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_reports,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_reports,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_reports,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_reports,
        SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent_reports,
        COUNT(DISTINCT user_id) as active_users,
        COUNT(DISTINCT category_id) as categories_used
    FROM reports
    WHERE status != 'deleted'
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Statistikat për admin
$admin_stats_query = "
    SELECT 
        COUNT(*) as total_admins,
        SUM(CASE WHEN role = 'super_admin' THEN 1 ELSE 0 END) as super_admins,
        SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
        SUM(CASE WHEN role = 'moderator' THEN 1 ELSE 0 END) as moderators
    FROM admins
    WHERE is_active = 1
";
$admin_stats_result = $conn->query($admin_stats_query);
$admin_stats = $admin_stats_result->fetch_assoc();

// Raportet e fundit
$recent_query = "
    SELECT r.*, c.name as category_name, c.color as category_color, u.username
    FROM reports r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.status != 'deleted'
    ORDER BY r.report_date DESC
    LIMIT 10
";
$recent_reports = $conn->query($recent_query);

// Statistikat ditore për 7 ditët e fundit
$daily_stats_query = "
    SELECT 
        DATE(report_date) as date,
        COUNT(*) as count
    FROM reports
    WHERE report_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(report_date)
    ORDER BY date DESC
";
$daily_stats = $conn->query($daily_stats_query);

// Top raportuesit
$top_reporters_query = "
    SELECT u.username, u.full_name, COUNT(r.id) as report_count
    FROM users u
    LEFT JOIN reports r ON u.id = r.user_id
    WHERE u.is_active = 1
    GROUP BY u.id
    ORDER BY report_count DESC
    LIMIT 5
";
$top_reporters = $conn->query($top_reporters_query);

// Aktiviteti i fundit i admin-ve (login-et)
$admin_activity_query = "
    SELECT username, full_name, role, last_login
    FROM admins
    WHERE last_login IS NOT NULL
    ORDER BY last_login DESC
    LIMIT 5
";
$admin_activity = $conn->query($admin_activity_query);

// Përpunimi i POST request-eve për pranim/refuzim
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
    
    // Rifresko faqen për të parë ndryshimet
    header("Location: dashboard.php");
    exit();
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #1e2b3a;
            --secondary-color: #0d1b2a;
            --accent-color: #4cc9f0;
            --success-color: #2ecc71;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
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
            border-left-color: var(--accent-color);
        }
        
        .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.15);
            border-left-color: var(--accent-color);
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
        .admin-main {
            margin-left: 260px;
            padding: 20px 30px;
            min-height: 100vh;
        }
        
        /* Top Bar */
        .top-bar {
            background: white;
            padding: 15px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            margin: 0;
            font-size: 1.6rem;
            color: var(--primary-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .page-title i {
            color: var(--accent-color);
        }
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .admin-badge i {
            font-size: 1rem;
        }
        
        .date-display {
            color: #6c757d;
            font-size: 0.95rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        }
        
        .stat-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 3rem;
            opacity: 0.15;
            color: var(--primary-color);
        }
        
        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-trend {
            margin-top: 10px;
            font-size: 0.85rem;
            color: #28a745;
        }
        
        .stat-trend i {
            margin-right: 3px;
        }
        
        /* Charts */
        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            height: 350px;
        }
        
        /* Tables */
        .table-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .table-title {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .table-title i {
            color: var(--accent-color);
            margin-right: 8px;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            border-top: none;
            color: #6c757d;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 8px;
        }
        
        .table td {
            vertical-align: middle;
            padding: 12px 8px;
            border-color: #e9ecef;
        }
        
        .badge {
            padding: 5px 10px;
            border-radius: 30px;
            font-weight: 500;
            font-size: 0.8rem;
        }
        
        .badge-pending { background: #ffc107; color: #000; }
        .badge-progress { background: #17a2b8; color: white; }
        .badge-resolved { background: #28a745; color: white; }
        .badge-rejected { background: #6c757d; color: white; }
        .badge-urgent { background: #dc3545; color: white; }
        .badge-high { background: #fd7e14; color: white; }
        .badge-medium { background: #0d6efd; color: white; }
        .badge-low { background: #20c997; color: white; }
        
        .btn-sm {
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
        }
        
        .btn-info {
            background: #17a2b8;
            border: none;
            color: white;
        }
        
        .btn-info:hover {
            background: #138496;
        }
        
        /* Quick Action Buttons */
        .quick-actions {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .action-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
            border: 1px solid transparent;
        }
        
        .action-card:hover {
            transform: translateY(-3px);
            border-color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .action-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            color: white;
            font-size: 1.2rem;
        }
        
        .action-title {
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .action-count {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        /* Welcome Banner */
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .welcome-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .welcome-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 0;
        }
        
        /* Responsive */
        @media (max-width: 992px) {
            .admin-sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }
            
            .admin-sidebar.show {
                transform: translateX(0);
            }
            
            .admin-main {
                margin-left: 0;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .admin-main {
                padding: 20px 15px;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .admin-info {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar - E RREGULLUAR -->
    <div class="admin-sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-city text-primary"></i> BujanocRaporton</h3>
            <small>Paneli Administratorit</small>
        </div>
        
        <div class="user-info d-flex align-items-center">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($admin_name); ?></div>
                <div class="user-role">
                    <span class="role-badge role-<?php echo $admin_role; ?>">
                        <?php 
                        if($admin_role == 'super_admin') echo 'Super Administrator';
                        elseif($admin_role == 'admin') echo 'Administrator';
                        else echo 'Moderator';
                        ?>
                    </span>
                </div>
            </div>
        </div>
        
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            
            <!-- LINKU PËR PRANIMIN E RAPORTEVE -->
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'approve-report.php' ? 'active' : ''; ?>" href="approve-report.php">
                    <i class="fas fa-check-circle"></i>
                    <span>Pranimi i Raporteve</span>
                    <?php if(($stats['pending_reports'] ?? 0) > 0): ?>
                        <span class="badge bg-danger float-end"><?php echo $stats['pending_reports'] ?? 0; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-reports.php' ? 'active' : ''; ?>" href="manage-reports.php">
                    <i class="fas fa-list"></i>
                    <span>Menaxho Raportet</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-users.php' ? 'active' : ''; ?>" href="manage-users.php">
                    <i class="fas fa-users"></i>
                    <span>Përdoruesit</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-categories.php' ? 'active' : ''; ?>" href="manage-categories.php">
                    <i class="fas fa-tags"></i>
                    <span>Kategoritë</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-departments.php' ? 'active' : ''; ?>" href="manage-departments.php">
                    <i class="fas fa-building"></i>
                    <span>Departamentet</span>
                </a>
            </li>
            <?php if($admin_role == 'super_admin'): ?>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-admins.php' ? 'active' : ''; ?>" href="manage-admins.php">
                    <i class="fas fa-user-shield"></i>
                    <span>Administratorët</span>
                    <span class="badge bg-info float-end"><?php echo $admin_stats['total_admins'] ?? 0; ?></span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'statistics.php' ? 'active' : ''; ?>" href="statistics.php">
                    <i class="fas fa-chart-bar"></i>
                    <span>Statistikat</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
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
    <div class="admin-main">
        <!-- Top Bar -->
        <div class="top-bar">
            <div>
                <button class="btn btn-sm btn-outline-primary d-md-none me-2" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title d-inline-block">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </h1>
            </div>
            <div class="admin-info">
                <div class="admin-badge">
                    <i class="fas fa-shield-alt"></i> 
                    <?php 
                    if($admin_role == 'super_admin') echo 'Super Admin';
                    elseif($admin_role == 'admin') echo 'Admin';
                    else echo 'Moderator';
                    ?>
                </div>
                <div class="date-display">
                    <i class="far fa-calendar-alt me-1"></i>
                    <?php echo date('d.m.Y H:i'); ?>
                </div>
            </div>
        </div>

        <!-- Welcome Banner -->
        <div class="welcome-banner">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="welcome-title">Mirë se vini, <?php echo htmlspecialchars($admin_name); ?>!</h1>
                    <p class="welcome-subtitle">
                        Ju keni <strong><?php echo $stats['pending_reports'] ?? 0; ?></strong> raporte në pritje dhe 
                        <strong><?php echo $stats['urgent_reports'] ?? 0; ?></strong> urgjente që kërkojnë vëmendje.
                    </p>
                </div>
                <div class="col-md-4 text-md-end">
                    <span class="badge bg-white text-dark p-3">
                        <i class="fas fa-clock me-2"></i>
                        <?php echo date('l, d F Y'); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <h5 class="mb-3">
                <i class="fas fa-bolt me-2" style="color: var(--primary-color);"></i>
                Veprime të Shpejta
            </h5>
            <div class="action-grid">
                <a href="approve-report.php" class="action-card text-decoration-none">
                    <div class="action-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="action-title">Pranimi i Raporteve</div>
                    <div class="action-count"><?php echo $stats['pending_reports'] ?? 0; ?> në pritje</div>
                </a>
                <a href="manage-reports.php" class="action-card text-decoration-none">
                    <div class="action-icon">
                        <i class="fas fa-list"></i>
                    </div>
                    <div class="action-title">Menaxho Raportet</div>
                    <div class="action-count"><?php echo $stats['total_reports'] ?? 0; ?> gjithsej</div>
                </a>
                <a href="manage-users.php" class="action-card text-decoration-none">
                    <div class="action-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="action-title">Përdoruesit</div>
                    <div class="action-count">Menaxho përdoruesit</div>
                </a>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-value"><?php echo $stats['total_reports'] ?? 0; ?></div>
                <div class="stat-label">Total Raporte</div>
                <div class="stat-trend">
                    <i class="fas fa-arrow-up"></i> +12% këtë muaj
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-value"><?php echo $stats['pending_reports'] ?? 0; ?></div>
                <div class="stat-label">Në Pritje</div>
                <div class="stat-trend text-warning">
                    <i class="fas fa-exclamation-circle"></i> Presin shqyrtim
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-spinner"></i></div>
                <div class="stat-value"><?php echo $stats['in_progress_reports'] ?? 0; ?></div>
                <div class="stat-label">Në Progres</div>
                <div class="stat-trend text-info">
                    <i class="fas fa-sync-alt"></i> Duke u trajtuar
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><?php echo $stats['resolved_reports'] ?? 0; ?></div>
                <div class="stat-label">Të Zgjidhura</div>
                <div class="stat-trend text-success">
                    <i class="fas fa-check"></i> Përfunduar
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-value"><?php echo $stats['urgent_reports'] ?? 0; ?></div>
                <div class="stat-label">Urgjente</div>
                <div class="stat-trend text-danger">
                    <i class="fas fa-fire"></i> Kërkojnë vëmendje
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo $stats['active_users'] ?? 0; ?></div>
                <div class="stat-label">Përdorues Aktiv</div>
                <div class="stat-trend">
                    <i class="fas fa-user-plus"></i> +5 këtë javë
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-lg-8 mb-4 mb-lg-0">
                <div class="chart-container">
                    <canvas id="reportsChart"></canvas>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Recent Reports -->
        <div class="table-card">
            <div class="table-title">
                <span>
                    <i class="fas fa-history"></i> Raportet e Fundit
                </span>
                <a href="manage-reports.php" class="btn btn-sm btn-primary">
                    <i class="fas fa-external-link-alt me-1"></i> Shiko të gjitha
                </a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Titulli</th>
                            <th>Kategoria</th>
                            <th>Raportuesi</th>
                            <th>Statusi</th>
                            <th>Data</th>
                            <th>Veprime</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($recent_reports && $recent_reports->num_rows > 0): ?>
                            <?php while($report = $recent_reports->fetch_assoc()): 
                                $status_class = '';
                                $status_text = '';
                                
                                switch($report['status']) {
                                    case 'pending':
                                        $status_class = 'pending';
                                        $status_text = 'Në Pritje';
                                        break;
                                    case 'in_progress':
                                        $status_class = 'progress';
                                        $status_text = 'Në Progres';
                                        break;
                                    case 'resolved':
                                        $status_class = 'resolved';
                                        $status_text = 'Të Zgjidhura';
                                        break;
                                    case 'rejected':
                                        $status_class = 'rejected';
                                        $status_text = 'Refuzuar';
                                        break;
                                }
                            ?>
                            <tr>
                                <td><strong>#<?php echo str_pad($report['id'], 5, '0', STR_PAD_LEFT); ?></strong></td>
                                <td><?php echo htmlspecialchars(substr($report['title'], 0, 50)); ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?php echo $report['category_color'] ?? '#6c757d'; ?>; color: white;">
                                        <?php echo htmlspecialchars($report['category_name'] ?? 'Pa kategori'); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($report['username'] ?? 'Anonim'); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </td>
                                <td><?php echo date('d.m.Y H:i', strtotime($report['report_date'])); ?></td>
                                <td>
                                    <a href="view-report.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2"></i>
                                    <p>Nuk ka raporte të fundit</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Bottom Row -->
        <div class="row">
            <div class="col-md-6 mb-4 mb-md-0">
                <div class="table-card">
                    <div class="table-title">
                        <span>
                            <i class="fas fa-trophy"></i> Top Raportuesit
                        </span>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Përdoruesi</th>
                                <th>Raporte</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            if($top_reporters && $top_reporters->num_rows > 0):
                                $rank = 1;
                                while($reporter = $top_reporters->fetch_assoc()): 
                            ?>
                            <tr>
                                <td>
                                    <span class="badge bg-<?php echo $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : ($rank == 3 ? 'bronze' : 'light')); ?>">
                                        #<?php echo $rank++; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($reporter['full_name'] ?? $reporter['username']); ?></td>
                                <td><span class="badge bg-primary"><?php echo $reporter['report_count']; ?></span></td>
                            </tr>
                            <?php 
                                endwhile;
                            else:
                            ?>
                            <tr>
                                <td colspan="3" class="text-center py-3 text-muted">
                                    <i class="fas fa-users-slash me-2"></i>Nuk ka të dhëna
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="table-card">
                    <div class="table-title">
                        <span>
                            <i class="fas fa-chart-line"></i> Statistikat Ditore
                        </span>
                    </div>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Data</th>
                                <th>Raporte</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($daily_stats && $daily_stats->num_rows > 0): ?>
                                <?php 
                                $total = 0;
                                while($daily = $daily_stats->fetch_assoc()): 
                                    $total += $daily['count'];
                                ?>
                                <tr>
                                    <td><?php echo date('d.m.Y', strtotime($daily['date'])); ?></td>
                                    <td>
                                        <span class="badge bg-info"><?php echo $daily['count']; ?></span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <tr class="table-active">
                                    <td><strong>Total</strong></td>
                                    <td><strong class="text-primary"><?php echo $total; ?></strong></td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="text-center py-3 text-muted">
                                        <i class="fas fa-chart-bar me-2"></i>Nuk ka të dhëna për 7 ditët e fundit
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Admin Activity (vetëm për super_admin) -->
        <?php if($admin_role == 'super_admin' && $admin_activity && $admin_activity->num_rows > 0): ?>
        <div class="row mt-4">
            <div class="col-12">
                <div class="table-card">
                    <div class="table-title">
                        <span>
                            <i class="fas fa-user-clock"></i> Aktiviteti i Administratorëve
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Emri</th>
                                    <th>Username</th>
                                    <th>Roli</th>
                                    <th>Hyrja e Fundit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($activity = $admin_activity->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($activity['username']); ?></td>
                                    <td>
                                        <span class="role-badge role-<?php echo $activity['role']; ?>">
                                            <?php 
                                            if($activity['role'] == 'super_admin') echo 'Super Admin';
                                            elseif($activity['role'] == 'admin') echo 'Admin';
                                            else echo 'Moderator';
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        if($activity['last_login']) {
                                            echo date('d.m.Y H:i', strtotime($activity['last_login']));
                                        } else {
                                            echo '<span class="text-muted">Nuk ka hyrë</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Scripts -->
    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
    }
    
    // Charts
    const ctx1 = document.getElementById('reportsChart').getContext('2d');
    
    <?php 
    $dates = [];
    $counts = [];
    if ($daily_stats) {
        $daily_stats->data_seek(0);
        while($row = $daily_stats->fetch_assoc()) {
            $dates[] = date('d.m', strtotime($row['date']));
            $counts[] = $row['count'];
        }
    }
    ?>
    
    new Chart(ctx1, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_reverse($dates)); ?>,
            datasets: [{
                label: 'Raporte Ditore',
                data: <?php echo json_encode(array_reverse($counts)); ?>,
                borderColor: '#1e2b3a',
                backgroundColor: 'rgba(30,43,58,0.1)',
                tension: 0.4,
                fill: true,
                pointBackgroundColor: '#4cc9f0',
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    },
                    grid: {
                        color: 'rgba(0,0,0,0.05)'
                    }
                },
                x: {
                    grid: {
                        display: false
                    }
                }
            }
        }
    });
    
    const ctx2 = document.getElementById('statusChart').getContext('2d');
    new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: ['Në Pritje', 'Në Progres', 'Të Zgjidhura', 'Refuzuar'],
            datasets: [{
                data: [
                    <?php echo $stats['pending_reports'] ?? 0; ?>,
                    <?php echo $stats['in_progress_reports'] ?? 0; ?>,
                    <?php echo $stats['resolved_reports'] ?? 0; ?>,
                    <?php echo $stats['rejected_reports'] ?? 0; ?>
                ],
                backgroundColor: ['#ffc107', '#17a2b8', '#28a745', '#6c757d'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 15,
                        font: {
                            size: 11
                        }
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.label || '';
                            let value = context.raw || 0;
                            let total = context.dataset.data.reduce((a, b) => a + b, 0);
                            let percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                            return `${label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            cutout: '65%'
        }
    });
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('.btn-outline-primary');
        
        if (window.innerWidth <= 992) {
            if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target) && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        }
    });
    </script>
</body>
</html>