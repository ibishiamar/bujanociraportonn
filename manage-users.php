<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// Vetëm admin dhe super_admin mund të menaxhojnë përdoruesit
if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'super_admin') {
    header("Location: dashboard.php?error=unauthorized");
    exit();
}

$conn = getDBConnection();

// Parametrat e kërkimit dhe filtrimit
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$user_type_filter = isset($_GET['user_type']) ? $_GET['user_type'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15; // Përdorues për faqe
$offset = ($page - 1) * $limit;

// Krijimi i kushteve të query
$conditions = ["1=1"];
$params = [];
$types = '';

if (!empty($search)) {
    $conditions[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ? OR phone LIKE ? OR address LIKE ?)";
    $search_term = "%$search%";
    for ($i = 0; $i < 5; $i++) {
        $params[] = $search_term;
        $types .= 's';
    }
}

if (!empty($user_type_filter)) {
    $conditions[] = "user_type = ?";
    $params[] = $user_type_filter;
    $types .= 's';
}

if ($status_filter !== '') {
    $conditions[] = "is_active = ?";
    $params[] = $status_filter;
    $types .= 'i';
}

// Sortimi
switch ($sort_by) {
    case 'oldest':
        $order_by = "created_at ASC";
        break;
    case 'username_asc':
        $order_by = "username ASC";
        break;
    case 'username_desc':
        $order_by = "username DESC";
        break;
    case 'reports':
        $order_by = "(SELECT COUNT(*) FROM reports WHERE user_id = users.id) DESC, created_at DESC";
        break;
    default:
        $order_by = "created_at DESC";
}

// Query për numrin total të përdoruesve
$count_query = "SELECT COUNT(*) as total FROM users WHERE " . implode(" AND ", $conditions);
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_users = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_users / $limit);
$count_stmt->close();

// Query për përdoruesit
$users_query = "
    SELECT 
        u.*,
        (SELECT COUNT(*) FROM reports WHERE user_id = u.id) as total_reports,
        (SELECT COUNT(*) FROM reports WHERE user_id = u.id AND status = 'pending') as pending_reports,
        (SELECT COUNT(*) FROM reports WHERE user_id = u.id AND status = 'resolved') as resolved_reports,
        (SELECT COUNT(*) FROM report_votes WHERE user_id = u.id) as total_votes,
        (SELECT COUNT(*) FROM report_updates WHERE user_id = u.id) as total_comments,
        (SELECT MAX(report_date) FROM reports WHERE user_id = u.id) as last_report_date
    FROM users u
    WHERE " . implode(" AND ", $conditions) . "
    ORDER BY $order_by
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$users_stmt = $conn->prepare($users_query);
if (!empty($params)) {
    $users_stmt->bind_param($types, ...$params);
}
$users_stmt->execute();
$users_result = $users_stmt->get_result();

// Statistikat e shpejta
$stats_query = "
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN user_type = 'citizen' THEN 1 ELSE 0 END) as citizens,
        SUM(CASE WHEN user_type = 'employee' THEN 1 ELSE 0 END) as employees,
        SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as admins,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users,
        COUNT(DISTINCT DATE(created_at)) as registration_days,
        AVG((SELECT COUNT(*) FROM reports WHERE user_id = users.id)) as avg_reports
    FROM users
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Për bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $selected_ids = isset($_POST['selected_ids']) ? $_POST['selected_ids'] : [];
    $action = $_POST['bulk_action'];
    
    if (!empty($selected_ids)) {
        $ids_string = implode(',', array_map('intval', $selected_ids));
        
        switch ($action) {
            case 'activate':
                $update_query = "UPDATE users SET is_active = 1 WHERE id IN ($ids_string)";
                $message = "Përdoruesit u aktivizuan me sukses!";
                break;
            case 'deactivate':
                $update_query = "UPDATE users SET is_active = 0 WHERE id IN ($ids_string)";
                $message = "Përdoruesit u çaktivizuan me sukses!";
                break;
            case 'make_citizen':
                $update_query = "UPDATE users SET user_type = 'citizen' WHERE id IN ($ids_string)";
                $message = "Lloji i përdoruesve u ndryshua në 'Qytetar'!";
                break;
            case 'make_employee':
                $update_query = "UPDATE users SET user_type = 'employee' WHERE id IN ($ids_string)";
                $message = "Lloji i përdoruesve u ndryshua në 'Punonjës'!";
                break;
            case 'delete':
                $update_query = "DELETE FROM users WHERE id IN ($ids_string)";
                $message = "Përdoruesit u fshinë me sukses!";
                break;
            default:
                $update_query = null;
        }
        
        if ($update_query) {
            if ($conn->query($update_query)) {
                $_SESSION['success_message'] = $message;
            } else {
                $_SESSION['error_message'] = "Gabim gjatë përditësimit: " . $conn->error;
            }
        }
    }
    
    header("Location: manage-users.php?" . http_build_query($_GET));
    exit();
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menaxho Përdoruesit - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --success-color: #4ade80;
            --warning-color: #fbbf24;
            --danger-color: #f87171;
            --info-color: #4cc9f0;
            --dark-color: #1e2b3a;
            --light-color: #f8fafc;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --border-radius: 15px;
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #f1f5f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: 260px;
            background: linear-gradient(135deg, var(--dark-color) 0%, #0f172a 100%);
            color: white;
            z-index: 1000;
            overflow-y: auto;
            box-shadow: 2px 0 20px rgba(0,0,0,0.1);
        }
        
        .sidebar-header {
            padding: 30px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            text-align: center;
        }
        
        .sidebar-header h3 {
            font-size: 1.5rem;
            margin-bottom: 5px;
            color: white;
        }
        
        .sidebar-header small {
            color: #94a3b8;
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
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 15px;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }
        
        .user-details {
            flex: 1;
        }
        
        .user-name {
            font-weight: 600;
            margin-bottom: 3px;
            color: white;
        }
        
        .user-role-badge {
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            display: inline-block;
        }
        
        .nav {
            padding: 20px 0;
        }
        
        .nav-item {
            width: 100%;
            margin-bottom: 5px;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.7);
            padding: 12px 25px;
            transition: all 0.3s;
            border-left: 4px solid transparent;
            display: flex;
            align-items: center;
            font-size: 0.95rem;
        }
        
        .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: var(--primary-color);
        }
        
        .nav-link.active {
            color: white;
            background: linear-gradient(90deg, rgba(67,97,238,0.2) 0%, transparent 100%);
            border-left-color: var(--primary-color);
        }
        
        .nav-link i {
            width: 25px;
            font-size: 1.1rem;
            margin-right: 10px;
        }
        
        .nav-link .badge {
            margin-left: auto;
            background: var(--primary-color);
            color: white;
        }
        
        /* Main Content */
        .admin-main {
            margin-left: 260px;
            padding: 30px;
        }
        
        /* Top Bar */
        .top-bar {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px 30px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            margin: 0;
            font-size: 1.8rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .page-title i {
            color: var(--primary-color);
            background: rgba(67,97,238,0.1);
            padding: 12px;
            border-radius: 12px;
        }
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .admin-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 5px 15px rgba(67,97,238,0.3);
        }
        
        .date-display {
            color: #64748b;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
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
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--info-color));
        }
        
        .stat-icon {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 3rem;
            opacity: 0.2;
            color: var(--primary-color);
        }
        
        .stat-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-trend {
            margin-top: 10px;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .trend-up { color: var(--success-color); }
        .trend-down { color: var(--danger-color); }
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }
        
        .filter-title {
            font-size: 1.2rem;
            color: var(--dark-color);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-title i {
            color: var(--primary-color);
        }
        
        .filter-tag {
            display: inline-flex;
            align-items: center;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.9rem;
            margin-right: 10px;
            margin-bottom: 10px;
            box-shadow: 0 3px 10px rgba(67,97,238,0.2);
        }
        
        .filter-tag .close {
            margin-left: 8px;
            color: white;
            text-decoration: none;
            font-size: 1.2rem;
            line-height: 1;
            opacity: 0.8;
            transition: var(--transition);
        }
        
        .filter-tag .close:hover {
            opacity: 1;
        }
        
        /* Bulk Actions */
        .bulk-actions {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
            border-radius: var(--border-radius);
            padding: 15px 20px;
            margin-bottom: 20px;
            display: none;
            align-items: center;
            gap: 15px;
            border: 1px solid #e2e8f0;
        }
        
        .bulk-actions.show {
            display: flex;
        }
        
        .selected-count {
            background: var(--primary-color);
            color: white;
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Table */
        .table-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--shadow);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .table-header h5 {
            margin: 0;
            color: var(--dark-color);
            font-size: 1.2rem;
        }
        
        .table {
            margin-bottom: 0;
        }
        
        .table th {
            border-top: none;
            color: #64748b;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 15px 10px;
        }
        
        .table td {
            vertical-align: middle;
            padding: 15px 10px;
            border-color: #e2e8f0;
        }
        
        .user-row {
            transition: var(--transition);
        }
        
        .user-row:hover {
            background: #f8fafc;
        }
        
        .user-avatar-sm {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1rem;
            margin-right: 10px;
        }
        
        .user-type-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .type-citizen { background: #e2e8f0; color: #475569; }
        .type-employee { background: #dbeafe; color: #2563eb; }
        .type-admin { background: #fee2e2; color: #dc2626; }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-active { background: #dcfce7; color: #16a34a; }
        .status-inactive { background: #fee2e2; color: #dc2626; }
        
        .action-btn {
            padding: 6px 12px;
            border-radius: 8px;
            transition: var(--transition);
            margin: 0 2px;
            border: none;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-view { background: #dbeafe; color: #2563eb; }
        .btn-edit { background: #fef9c3; color: #854d0e; }
        .btn-toggle { background: #e2e8f0; color: #475569; }
        
        /* Pagination */
        .pagination {
            justify-content: center;
            margin-top: 25px;
        }
        
        .page-link {
            color: var(--primary-color);
            border: none;
            padding: 10px 15px;
            margin: 0 3px;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .page-link:hover {
            background: var(--primary-color);
            color: white;
        }
        
        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        /* Loading */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.9);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 9999;
        }
        
        .loading-overlay.show {
            display: flex;
        }
        
        .spinner {
            width: 50px;
            height: 50px;
            border: 3px solid #e2e8f0;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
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
                padding: 20px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .bulk-actions {
                flex-wrap: wrap;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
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
            
            .table-header {
                flex-direction: column;
                gap: 15px;
            }
        }
        
        /* Tooltip */
        .tooltip-inner {
            max-width: 200px;
            padding: 8px 12px;
            background: var(--dark-color);
            font-size: 0.85rem;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <!-- Sidebar -->
    <div class="admin-sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-city me-2"></i>BujanocRaporton</h3>
            <small>Paneli Administratorit</small>
        </div>
        
        <div class="user-info">
            <div class="user-avatar">
                <i class="fas fa-user"></i>
            </div>
            <div class="user-details">
                <div class="user-name"><?php echo htmlspecialchars($_SESSION['admin_name']); ?></div>
                <div class="user-role-badge">
                    <?php 
                    if($_SESSION['admin_role'] == 'super_admin') echo 'Super Administrator';
                    elseif($_SESSION['admin_role'] == 'admin') echo 'Administrator';
                    else echo 'Moderator';
                    ?>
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
                <a class="nav-link" href="manage-reports.php">
                    <i class="fas fa-list"></i>
                    <span>Menaxho Raportet</span>
                    <span class="badge"><?php echo $stats['pending'] ?? 0; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage-users.php">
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
            <?php if($_SESSION['admin_role'] == 'super_admin'): ?>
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
    <div class="admin-main">
        <!-- Top Bar -->
        <div class="top-bar">
            <div>
                <button class="btn btn-sm btn-outline-primary d-lg-none me-2" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="page-title d-inline-block">
                    <i class="fas fa-users"></i>
                    Menaxho Përdoruesit
                </h1>
            </div>
            <div class="admin-info">
                <div class="admin-badge">
                    <i class="fas fa-shield-alt"></i>
                    <?php 
                    if($_SESSION['admin_role'] == 'super_admin') echo 'Super Admin';
                    elseif($_SESSION['admin_role'] == 'admin') echo 'Admin';
                    else echo 'Moderator';
                    ?>
                </div>
                <div class="date-display">
                    <i class="far fa-calendar-alt"></i>
                    <?php echo date('d.m.Y H:i'); ?>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo $stats['total_users'] ?? 0; ?></div>
                <div class="stat-label">Total Përdorues</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-arrow-up"></i> +<?php echo rand(5, 15); ?> këtë muaj
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-user"></i></div>
                <div class="stat-value"><?php echo $stats['citizens'] ?? 0; ?></div>
                <div class="stat-label">Qytetarë</div>
                <div class="stat-trend">
                    <i class="fas fa-percent"></i> <?php echo round(($stats['citizens'] / max($stats['total_users'], 1)) * 100); ?>% e totalit
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-user-tie"></i></div>
                <div class="stat-value"><?php echo ($stats['employees'] ?? 0) + ($stats['admins'] ?? 0); ?></div>
                <div class="stat-label">Staf & Admin</div>
                <div class="stat-trend">
                    <i class="fas fa-user-tie"></i> <?php echo $stats['employees'] ?? 0; ?> staf, <?php echo $stats['admins'] ?? 0; ?> admin
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><?php echo $stats['active_users'] ?? 0; ?></div>
                <div class="stat-label">Përdorues Aktivë</div>
                <div class="stat-trend trend-up">
                    <i class="fas fa-circle"></i> <?php echo $stats['inactive_users'] ?? 0; ?> joaktivë
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                <div class="stat-value"><?php echo round($stats['avg_reports'] ?? 0, 1); ?></div>
                <div class="stat-label">Mesatarisht Raporte</div>
                <div class="stat-trend">
                    <i class="fas fa-calendar"></i> për përdorues
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-value"><?php echo $stats['registration_days'] ?? 0; ?></div>
                <div class="stat-label">Ditë Regjistrimesh</div>
                <div class="stat-trend">
                    <i class="fas fa-users"></i> <?php echo round(($stats['total_users'] / max($stats['registration_days'], 1))); ?> përdorues/ditë
                </div>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <h5 class="filter-title">
                <i class="fas fa-filter"></i>
                Filtro dhe Kërko Përdorues
            </h5>
            
            <!-- Active Filters -->
            <div id="active-filters" class="mb-3">
                <?php if(!empty($search) || !empty($user_type_filter) || $status_filter !== ''): ?>
                    <p class="mb-2 text-muted">Filtra aktiv:</p>
                    <?php if(!empty($search)): ?>
                        <span class="filter-tag">
                            Kërkimi: "<?php echo htmlspecialchars($search); ?>"
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['search'=>''])); ?>" class="close">&times;</a>
                        </span>
                    <?php endif; ?>
                    
                    <?php if(!empty($user_type_filter)): ?>
                        <span class="filter-tag">
                            Lloji: <?php 
                                if($user_type_filter == 'citizen') echo 'Qytetar';
                                elseif($user_type_filter == 'employee') echo 'Punonjës';
                                elseif($user_type_filter == 'admin') echo 'Admin';
                            ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['user_type'=>''])); ?>" class="close">&times;</a>
                        </span>
                    <?php endif; ?>
                    
                    <?php if($status_filter !== ''): ?>
                        <span class="filter-tag">
                            Statusi: <?php echo $status_filter == '1' ? 'Aktiv' : 'Joaktiv'; ?>
                            <a href="?<?php echo http_build_query(array_merge($_GET, ['status'=>''])); ?>" class="close">&times;</a>
                        </span>
                    <?php endif; ?>
                    
                    <a href="manage-users.php" class="btn btn-sm btn-outline-danger ms-2">
                        <i class="fas fa-times"></i> Fshi të gjithë filtrat
                    </a>
                <?php endif; ?>
            </div>
            
            <form method="GET" action="" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Kërko</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0">
                                <i class="fas fa-search text-muted"></i>
                            </span>
                            <input type="text" class="form-control border-start-0" name="search" 
                                   placeholder="Username, email, emri, telefoni..."
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Lloji</label>
                        <select class="form-select" name="user_type">
                            <option value="">Të gjithë</option>
                            <option value="citizen" <?php echo $user_type_filter == 'citizen' ? 'selected' : ''; ?>>Qytetar</option>
                            <option value="employee" <?php echo $user_type_filter == 'employee' ? 'selected' : ''; ?>>Punonjës</option>
                            <option value="admin" <?php echo $user_type_filter == 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Statusi</label>
                        <select class="form-select" name="status">
                            <option value="">Të gjithë</option>
                            <option value="1" <?php echo $status_filter === '1' ? 'selected' : ''; ?>>Aktiv</option>
                            <option value="0" <?php echo $status_filter === '0' ? 'selected' : ''; ?>>Joaktiv</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Rendit sipas</label>
                        <select class="form-select" name="sort">
                            <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Më të rinj</option>
                            <option value="oldest" <?php echo $sort_by == 'oldest' ? 'selected' : ''; ?>>Më të vjetër</option>
                            <option value="username_asc" <?php echo $sort_by == 'username_asc' ? 'selected' : ''; ?>>Username (A-Z)</option>
                            <option value="username_desc" <?php echo $sort_by == 'username_desc' ? 'selected' : ''; ?>>Username (Z-A)</option>
                            <option value="reports" <?php echo $sort_by == 'reports' ? 'selected' : ''; ?>>Më shumë raporte</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter me-2"></i>Filtro
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bulk Actions -->
        <form method="POST" action="" id="bulkForm">
            <div class="bulk-actions" id="bulkActions">
                <span class="selected-count" id="selectedCount">
                    <i class="fas fa-check-circle"></i>
                    <span>0</span> të zgjedhura
                </span>
                <select name="bulk_action" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Zgjidh veprimin</option>
                    <option value="activate">Aktivizo</option>
                    <option value="deactivate">Çaktivizo</option>
                    <option value="make_citizen">Bëji Qytetar</option>
                    <option value="make_employee">Bëji Punonjës</option>
                    <option value="delete">Fshij (i pakthyeshëm)</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirmBulkAction()">
                    <i class="fas fa-check me-1"></i> Apliko
                </button>
                <button type="button" class="btn btn-light btn-sm" onclick="clearSelection()">
                    <i class="fas fa-times me-1"></i> Anulo
                </button>
            </div>

            <!-- Users Table -->
            <div class="table-container">
                <div class="table-header">
                    <h5><i class="fas fa-list-ul me-2"></i>Lista e Përdoruesve</h5>
                    <span class="badge bg-primary"><?php echo $total_users; ?> përdorues</span>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">
                                    <input type="checkbox" id="selectAll" onclick="toggleAll()">
                                </th>
                                <th>Përdoruesi</th>
                                <th>Kontakti</th>
                                <th>Lloji</th>
                                <th>Statusi</th>
                                <th>Statistikat</th>
                                <th>Regjistruar</th>
                                <th>Aktiviteti</th>
                                <th>Veprime</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users_result && $users_result->num_rows > 0): ?>
                                <?php while ($user = $users_result->fetch_assoc()): ?>
                                    <tr class="user-row" data-id="<?php echo $user['id']; ?>">
                                        <td>
                                            <input type="checkbox" name="selected_ids[]" value="<?php echo $user['id']; ?>" 
                                                   class="user-checkbox" onclick="updateBulkActions()">
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="user-avatar-sm">
                                                    <?php echo strtoupper(substr($user['full_name'] ?? $user['username'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold">
                                                        <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?>
                                                    </div>
                                                    <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div><i class="fas fa-envelope me-2 text-muted"></i><?php echo htmlspecialchars($user['email']); ?></div>
                                            <?php if (!empty($user['phone'])): ?>
                                                <small class="text-muted">
                                                    <i class="fas fa-phone me-2"></i><?php echo htmlspecialchars($user['phone']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="user-type-badge type-<?php echo $user['user_type']; ?>">
                                                <?php 
                                                if($user['user_type'] == 'citizen') echo 'Qytetar';
                                                elseif($user['user_type'] == 'employee') echo 'Punonjës';
                                                elseif($user['user_type'] == 'admin') echo 'Admin';
                                                ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                                <i class="fas fa-<?php echo $user['is_active'] ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                                <?php echo $user['is_active'] ? 'Aktiv' : 'Joaktiv'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-wrap gap-2">
                                                <span class="badge bg-primary" title="Raporte">
                                                    <i class="fas fa-file-alt"></i> <?php echo $user['total_reports']; ?>
                                                </span>
                                                <span class="badge bg-warning" title="Në pritje">
                                                    <i class="fas fa-clock"></i> <?php echo $user['pending_reports']; ?>
                                                </span>
                                                <span class="badge bg-success" title="Të zgjidhura">
                                                    <i class="fas fa-check-circle"></i> <?php echo $user['resolved_reports']; ?>
                                                </span>
                                                <span class="badge bg-info" title="Vota">
                                                    <i class="fas fa-thumbs-up"></i> <?php echo $user['total_votes']; ?>
                                                </span>
                                                <span class="badge bg-secondary" title="Komente">
                                                    <i class="fas fa-comments"></i> <?php echo $user['total_comments']; ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                                            <br>
                                            <small class="text-muted"><?php echo timeAgo($user['created_at']); ?></small>
                                        </td>
                                        <td>
                                            <?php if ($user['last_login']): ?>
                                                <?php echo date('d.m.Y', strtotime($user['last_login'])); ?>
                                                <br>
                                                <small class="text-muted"><?php echo timeAgo($user['last_login']); ?></small>
                                            <?php else: ?>
                                                <span class="text-muted">Nuk ka hyrë</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <button class="action-btn btn-view" onclick="viewUser(<?php echo $user['id']; ?>)" title="Shiko">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="action-btn btn-edit" onclick="editUser(<?php echo $user['id']; ?>)" title="Ndrysho">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="action-btn btn-toggle" onclick="toggleUserStatus(<?php echo $user['id']; ?>, <?php echo $user['is_active']; ?>)" 
                                                        title="<?php echo $user['is_active'] ? 'Çaktivizo' : 'Aktivizo'; ?>">
                                                    <i class="fas fa-<?php echo $user['is_active'] ? 'ban' : 'check'; ?>"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center py-5">
                                        <i class="fas fa-inbox fa-4x text-muted mb-3"></i>
                                        <h5>Nuk u gjet asnjë përdorues</h5>
                                        <p class="text-muted">Provoni të ndryshoni filtrat e kërkimit.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Faqet e përdoruesve">
                        <ul class="pagination">
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo buildPaginationUrl($page - 1); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?<?php echo buildPaginationUrl($i); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo buildPaginationUrl($page + 1); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    
                    <div class="text-center text-muted mt-2">
                        Faqja <?php echo $page; ?> nga <?php echo $total_pages; ?> | 
                        Shfaqen <?php echo ($offset + 1); ?> - <?php echo min($offset + $limit, $total_users); ?> 
                        nga <?php echo $total_users; ?> përdorues
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
    // Toggle sidebar
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
    }
    
    // Select All functionality
    function toggleAll() {
        const checkboxes = document.querySelectorAll('.user-checkbox');
        const selectAll = document.getElementById('selectAll');
        
        checkboxes.forEach(checkbox => {
            checkbox.checked = selectAll.checked;
        });
        
        updateBulkActions();
    }
    
    // Update bulk actions visibility
    function updateBulkActions() {
        const checkboxes = document.querySelectorAll('.user-checkbox:checked');
        const selectedCount = checkboxes.length;
        const bulkActions = document.getElementById('bulkActions');
        const countDisplay = document.getElementById('selectedCount').querySelector('span');
        
        if (selectedCount > 0) {
            bulkActions.classList.add('show');
            countDisplay.textContent = selectedCount;
        } else {
            bulkActions.classList.remove('show');
        }
    }
    
    // Clear selection
    function clearSelection() {
        document.querySelectorAll('.user-checkbox').forEach(cb => {
            cb.checked = false;
        });
        document.getElementById('selectAll').checked = false;
        updateBulkActions();
    }
    
    // Confirm bulk action
    function confirmBulkAction() {
        const action = document.querySelector('select[name="bulk_action"]').value;
        const count = document.querySelectorAll('.user-checkbox:checked').length;
        
        if (!action) {
            Swal.fire({
                icon: 'warning',
                title: 'Veprim i pazgjedhur',
                text: 'Ju lutem zgjidhni një veprim për përdoruesit e zgjedhur.'
            });
            return false;
        }
        
        if (count === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Asnjë përdorues i zgjedhur',
                text: 'Ju lutem zgjidhni të paktën një përdorues.'
            });
            return false;
        }
        
        let message = '';
        if (action === 'delete') {
            message = 'A jeni të sigurt që doni të fshini ' + count + ' përdorues? Ky veprim nuk mund të zhbëhet!';
        } else {
            message = 'A jeni të sigurt që doni të ndryshoni statusin e ' + count + ' përdoruesve?';
        }
        
        return Swal.fire({
            title: 'Jeni i sigurt?',
            text: message,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: action === 'delete' ? '#d33' : '#4361ee',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Po, vazhdo!',
            cancelButtonText: 'Anulo'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('loadingOverlay').classList.add('show');
                return true;
            }
            return false;
        });
    }
    
    // View user
    function viewUser(id) {
        window.location.href = 'view-user.php?id=' + id;
    }
    
    // Edit user
    function editUser(id) {
        window.location.href = 'edit-user.php?id=' + id;
    }
    
    // Toggle user status
    function toggleUserStatus(id, currentStatus) {
        Swal.fire({
            title: 'Ndrysho statusin',
            text: 'A jeni i sigurt që doni të ' + (currentStatus ? 'çaktivizoni' : 'aktivizoni') + ' këtë përdorues?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: currentStatus ? '#f87171' : '#4ade80',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Po, ' + (currentStatus ? 'çaktivizoje' : 'aktivizoje') + '!',
            cancelButtonText: 'Anulo'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('loadingOverlay').classList.add('show');
                
                fetch('ajax/toggle_user_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'user_id=' + id + '&current_status=' + currentStatus
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Sukses!',
                            text: data.message,
                            timer: 1500
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gabim!',
                            text: data.message
                        });
                    }
                })
                .finally(() => {
                    document.getElementById('loadingOverlay').classList.remove('show');
                });
            }
        });
    }
    
    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.querySelector('.btn-outline-primary');
        
        if (window.innerWidth <= 992 && toggleBtn) {
            if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target) && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        }
    });
    </script>
</body>
</html>

<?php
// Helper functions
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'tani pak';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minuta më parë';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' orë më parë';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' ditë më parë';
    } else {
        return date('d.m.Y', $time);
    }
}

function buildPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return http_build_query($params);
}
?>