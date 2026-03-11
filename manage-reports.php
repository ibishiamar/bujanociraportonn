<?php
session_start();
require_once '../config/database.php';

// Kontrollo nëse përdoruesi është admin ose employee
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || ($_SESSION['user_type'] !== 'admin' && $_SESSION['user_type'] !== 'employee')) {
    header("Location: login.php?redirect=manage-reports.php");
    exit();
}

$conn = getDBConnection();

// Parametrat e kërkimit dhe filtrimit
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : '';
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 15; // Raporte për faqe
$offset = ($page - 1) * $limit;

// Merr kategoritë për filter
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);

// Merr departamentet për filter
$departments_query = "SELECT * FROM departments ORDER BY name";
$departments_result = $conn->query($departments_query);

// Krijimi i kushteve të query
$conditions = ["1=1"];
$params = [];
$types = '';

if (!empty($search)) {
    $conditions[] = "(r.title LIKE ? OR r.description LIKE ? OR r.address LIKE ? OR u.username LIKE ? OR u.full_name LIKE ?)";
    $search_term = "%$search%";
    for ($i = 0; $i < 5; $i++) {
        $params[] = $search_term;
        $types .= 's';
    }
}

if (!empty($status_filter)) {
    $conditions[] = "r.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($priority_filter)) {
    $conditions[] = "r.priority = ?";
    $params[] = $priority_filter;
    $types .= 's';
}

if ($category_filter > 0) {
    $conditions[] = "r.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

if (!empty($date_from)) {
    $conditions[] = "DATE(r.report_date) >= ?";
    $params[] = $date_from;
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "DATE(r.report_date) <= ?";
    $params[] = $date_to;
    $types .= 's';
}

// Sortimi
switch ($sort_by) {
    case 'oldest':
        $order_by = "r.report_date ASC";
        break;
    case 'priority_high':
        $order_by = "FIELD(r.priority, 'urgent', 'high', 'medium', 'low'), r.report_date DESC";
        break;
    case 'priority_low':
        $order_by = "FIELD(r.priority, 'low', 'medium', 'high', 'urgent'), r.report_date DESC";
        break;
    case 'status':
        $order_by = "FIELD(r.status, 'pending', 'in_progress', 'resolved', 'rejected'), r.report_date DESC";
        break;
    case 'votes':
        $order_by = "(SELECT COUNT(*) FROM report_votes WHERE report_id = r.id) DESC, r.report_date DESC";
        break;
    default:
        $order_by = "r.report_date DESC";
}

// Query për numrin total të raporteve
$count_query = "
    SELECT COUNT(DISTINCT r.id) as total 
    FROM reports r
    LEFT JOIN users u ON r.user_id = u.id
    WHERE " . implode(" AND ", $conditions);

$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_reports = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_reports / $limit);
$count_stmt->close();

// Query për raportet
$reports_query = "
    SELECT 
        r.*,
        c.name as category_name,
        c.icon as category_icon,
        c.color as category_color,
        u.username,
        u.full_name as user_name,
        u.email as user_email,
        u.user_type as user_type,
        (SELECT COUNT(*) FROM report_votes WHERE report_id = r.id AND vote_type = 'upvote') as upvotes,
        (SELECT COUNT(*) FROM report_votes WHERE report_id = r.id AND vote_type = 'downvote') as downvotes,
        (SELECT COUNT(*) FROM report_images WHERE report_id = r.id) as image_count,
        (SELECT COUNT(*) FROM report_updates WHERE report_id = r.id) as comment_count,
        (SELECT GROUP_CONCAT(d.name SEPARATOR ', ') 
         FROM report_departments rd 
         LEFT JOIN departments d ON rd.department_id = d.id 
         WHERE rd.report_id = r.id) as departments
    FROM reports r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE " . implode(" AND ", $conditions) . "
    ORDER BY $order_by
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$reports_stmt = $conn->prepare($reports_query);
if (!empty($params)) {
    $reports_stmt->bind_param($types, ...$params);
}
$reports_stmt->execute();
$reports_result = $reports_stmt->get_result();

// Statistikat e shpejta
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent,
        SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high,
        SUM(CASE WHEN priority = 'medium' THEN 1 ELSE 0 END) as medium,
        SUM(CASE WHEN priority = 'low' THEN 1 ELSE 0 END) as low
    FROM reports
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
            case 'delete':
                $update_query = "UPDATE reports SET status = 'deleted' WHERE id IN ($ids_string)";
                $message = "Raportet u fshinë me sukses!";
                break;
            case 'mark_pending':
                $update_query = "UPDATE reports SET status = 'pending' WHERE id IN ($ids_string)";
                $message = "Statusi u ndryshua në 'Në Pritje'!";
                break;
            case 'mark_progress':
                $update_query = "UPDATE reports SET status = 'in_progress' WHERE id IN ($ids_string)";
                $message = "Statusi u ndryshua në 'Në Progres'!";
                break;
            case 'mark_resolved':
                $update_query = "UPDATE reports SET status = 'resolved', resolved_date = NOW() WHERE id IN ($ids_string)";
                $message = "Statusi u ndryshua në 'Të Zgjidhura'!";
                break;
            case 'mark_rejected':
                $update_query = "UPDATE reports SET status = 'rejected' WHERE id IN ($ids_string)";
                $message = "Statusi u ndryshua në 'Refuzuar'!";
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
    
    header("Location: manage-reports.php?" . http_build_query($_GET));
    exit();
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menaxho Raportet - BujanocRaporton (Admin)</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css">
    <!-- Date Range Picker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
    <!-- Custom CSS -->
    <link href="../assets/css/admin.css" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-width: 250px;
        }
        
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        /* Sidebar */
        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            width: var(--sidebar-width);
            background: linear-gradient(135deg, #1e2b3a 0%, #0d1b2a 100%);
            color: white;
            z-index: 1000;
            overflow-y: auto;
            transition: all 0.3s;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        
        .admin-sidebar .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .admin-sidebar .sidebar-header h3 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .admin-sidebar .sidebar-header small {
            color: #adb5bd;
            font-size: 0.85rem;
        }
        
        .admin-sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            transition: all 0.3s;
            border-left: 3px solid transparent;
        }
        
        .admin-sidebar .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
            border-left-color: #007bff;
        }
        
        .admin-sidebar .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.15);
            border-left-color: #007bff;
            font-weight: 500;
        }
        
        .admin-sidebar .nav-link i {
            width: 25px;
            font-size: 1.1rem;
        }
        
        /* Main Content */
        .admin-main {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: 100vh;
        }
        
        /* Top Navigation */
        .admin-top-nav {
            background: white;
            padding: 15px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .page-title {
            margin: 0;
            font-size: 1.5rem;
            color: #343a40;
        }
        
        .page-title i {
            color: #007bff;
            margin-right: 10px;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }
        
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.3s, box-shadow 0.3s;
            border-left: 4px solid;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .stat-card .stat-title {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 600;
            margin: 10px 0 5px;
        }
        
        .stat-card .stat-icon {
            float: right;
            font-size: 2.5rem;
            opacity: 0.2;
        }
        
        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .filter-title {
            margin-bottom: 20px;
            color: #495057;
            font-size: 1.2rem;
        }
        
        .filter-title i {
            color: #007bff;
            margin-right: 8px;
        }
        
        /* Table */
        .table-container {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .table th {
            border-top: none;
            color: #495057;
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .table td {
            vertical-align: middle;
        }
        
        .report-row {
            transition: background-color 0.2s;
        }
        
        .report-row:hover {
            background-color: #f8f9fa !important;
        }
        
        .priority-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .priority-urgent { background: #dc3545; color: white; }
        .priority-high { background: #ffc107; color: #000; }
        .priority-medium { background: #0d6efd; color: white; }
        .priority-low { background: #198754; color: white; }
        
        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .status-pending { background: #ffc107; color: #000; }
        .status-in_progress { background: #17a2b8; color: white; }
        .status-resolved { background: #28a745; color: white; }
        .status-rejected { background: #6c757d; color: white; }
        
        .action-btn {
            padding: 5px 10px;
            margin: 0 2px;
            border-radius: 5px;
            transition: all 0.2s;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
        }
        
        /* Bulk Actions */
        .bulk-actions {
            background: #e9ecef;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            display: none;
            align-items: center;
            gap: 15px;
        }
        
        .bulk-actions.show {
            display: flex;
        }
        
        .selected-count {
            background: #007bff;
            color: white;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        /* Pagination */
        .pagination {
            justify-content: center;
            margin-top: 20px;
        }
        
        .page-link {
            color: #007bff;
            border: none;
            padding: 8px 15px;
            margin: 0 3px;
            border-radius: 5px;
        }
        
        .page-item.active .page-link {
            background: #007bff;
            color: white;
        }
        
        /* Loading */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.8);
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
            border: 3px solid #f3f3f3;
            border-top: 3px solid #007bff;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .admin-sidebar {
                transform: translateX(-100%);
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
        
        /* Tooltip */
        .tooltip-inner {
            max-width: 200px;
            padding: 8px 12px;
            background: #343a40;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <!-- Sidebar -->
    <div class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-city text-primary"></i> BujanocRaporton</h3>
            <small>Paneli Administratorit</small>
        </div>
        
        <div class="user-info p-3 border-bottom border-secondary">
            <div class="d-flex align-items-center">
                <div class="flex-shrink-0">
                    <i class="fas fa-user-circle fa-2x text-secondary"></i>
                </div>
                <div class="flex-grow-1 ms-3">
                    <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></div>
                    <small class="text-secondary">
                        <?php echo $_SESSION['user_type'] === 'admin' ? 'Administrator' : 'Staf'; ?>
                    </small>
                </div>
            </div>
        </div>
        
        <ul class="nav flex-column mt-3">
            <li class="nav-item">
                <a class="nav-link" href="admin-dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage-reports.php">
                    <i class="fas fa-list"></i> Menaxho Raportet
                    <span class="badge bg-danger float-end"><?php echo $stats['pending'] ?? 0; ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-users.php">
                    <i class="fas fa-users"></i> Përdoruesit
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-categories.php">
                    <i class="fas fa-tags"></i> Kategoritë
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-departments.php">
                    <i class="fas fa-building"></i> Departamentet
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="statistics.php">
                    <i class="fas fa-chart-bar"></i> Statistikat
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="settings.php">
                    <i class="fas fa-cog"></i> Cilësimet
                </a>
            </li>
            <li class="nav-item mt-4">
                <a class="nav-link text-danger" href="#" onclick="logout()">
                    <i class="fas fa-sign-out-alt"></i> Shkyçu
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="admin-main">
        <!-- Top Navigation -->
        <div class="admin-top-nav">
            <div>
                <button class="btn btn-sm btn-outline-primary d-md-none me-2" onclick="toggleSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                <h4 class="page-title d-inline-block">
                    <i class="fas fa-list"></i> Menaxho Raportet
                </h4>
            </div>
            <div>
                <a href="new-report.php" class="btn btn-primary btn-sm">
                    <i class="fas fa-plus"></i> Raport i Ri
                </a>
                <a href="export-reports.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success btn-sm ms-2">
                    <i class="fas fa-download"></i> Eksporto
                </a>
                <button class="btn btn-info btn-sm ms-2" onclick="refreshData()">
                    <i class="fas fa-sync-alt"></i> Rifresko
                </button>
            </div>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error_message']); ?>
        <?php endif; ?>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card" style="border-left-color: #007bff;">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-title">Total Raporte</div>
                <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
                <small class="text-muted">Të gjitha raportet</small>
            </div>
            
            <div class="stat-card" style="border-left-color: #ffc107;">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-title">Në Pritje</div>
                <div class="stat-value"><?php echo $stats['pending'] ?? 0; ?></div>
                <small class="text-muted">Presin shqyrtim</small>
            </div>
            
            <div class="stat-card" style="border-left-color: #17a2b8;">
                <div class="stat-icon"><i class="fas fa-spinner"></i></div>
                <div class="stat-title">Në Progres</div>
                <div class="stat-value"><?php echo $stats['in_progress'] ?? 0; ?></div>
                <small class="text-muted">Duke u trajtuar</small>
            </div>
            
            <div class="stat-card" style="border-left-color: #28a745;">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-title">Të Zgjidhura</div>
                <div class="stat-value"><?php echo $stats['resolved'] ?? 0; ?></div>
                <small class="text-muted">Përfunduar</small>
            </div>
            
            <div class="stat-card" style="border-left-color: #dc3545;">
                <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-title">Urgjente</div>
                <div class="stat-value"><?php echo $stats['urgent'] ?? 0; ?></div>
                <small class="text-muted">Kërkojnë vëmendje</small>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <h5 class="filter-title"><i class="fas fa-filter"></i> Filtro dhe Kërko Raporte</h5>
            
            <form method="GET" action="" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Kërko</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                            <input type="text" class="form-control" name="search" 
                                   placeholder="Titulli, përshkrimi, adresa, përdoruesi..."
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Statusi</label>
                        <select class="form-select" name="status">
                            <option value="">Të gjitha</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Në Pritje</option>
                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>Në Progres</option>
                            <option value="resolved" <?php echo $status_filter === 'resolved' ? 'selected' : ''; ?>>Të Zgjidhura</option>
                            <option value="rejected" <?php echo $status_filter === 'rejected' ? 'selected' : ''; ?>>Refuzuar</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Prioriteti</label>
                        <select class="form-select" name="priority">
                            <option value="">Të gjitha</option>
                            <option value="urgent" <?php echo $priority_filter === 'urgent' ? 'selected' : ''; ?>>Urgjent</option>
                            <option value="high" <?php echo $priority_filter === 'high' ? 'selected' : ''; ?>>I Lartë</option>
                            <option value="medium" <?php echo $priority_filter === 'medium' ? 'selected' : ''; ?>>Mesatar</option>
                            <option value="low" <?php echo $priority_filter === 'low' ? 'selected' : ''; ?>>I Ulët</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Kategoria</label>
                        <select class="form-select" name="category">
                            <option value="">Të gjitha</option>
                            <?php 
                            $categories_result->data_seek(0);
                            while($cat = $categories_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-3">
                        <label class="form-label">Rendit sipas</label>
                        <select class="form-select" name="sort">
                            <option value="newest" <?php echo $sort_by === 'newest' ? 'selected' : ''; ?>>Më të rejat</option>
                            <option value="oldest" <?php echo $sort_by === 'oldest' ? 'selected' : ''; ?>>Më të vjetrat</option>
                            <option value="priority_high" <?php echo $sort_by === 'priority_high' ? 'selected' : ''; ?>>Prioriteti (më i lartë)</option>
                            <option value="priority_low" <?php echo $sort_by === 'priority_low' ? 'selected' : ''; ?>>Prioriteti (më i ulët)</option>
                            <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Statusi</option>
                            <option value="votes" <?php echo $sort_by === 'votes' ? 'selected' : ''; ?>>Më të votuarat</option>
                        </select>
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Nga data</label>
                        <input type="date" class="form-control" name="date_from" value="<?php echo $date_from; ?>">
                    </div>
                    
                    <div class="col-md-2">
                        <label class="form-label">Deri më</label>
                        <input type="date" class="form-control" name="date_to" value="<?php echo $date_to; ?>">
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> Filtro
                        </button>
                    </div>
                    
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="manage-reports.php" class="btn btn-secondary w-100">
                            <i class="fas fa-undo"></i> Pastro
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bulk Actions -->
        <form method="POST" action="" id="bulkForm">
            <div class="bulk-actions" id="bulkActions">
                <span class="selected-count" id="selectedCount">0 të zgjedhura</span>
                <select name="bulk_action" class="form-select form-select-sm" style="width: auto;">
                    <option value="">Zgjidh veprimin</option>
                    <option value="mark_pending">Ndrysho në 'Në Pritje'</option>
                    <option value="mark_progress">Ndrysho në 'Në Progres'</option>
                    <option value="mark_resolved">Ndrysho në 'Të Zgjidhura'</option>
                    <option value="mark_rejected">Ndrysho në 'Refuzuar'</option>
                    <option value="delete">Fshij (Soft Delete)</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm" onclick="return confirmBulkAction()">
                    <i class="fas fa-check"></i> Apliko
                </button>
                <button type="button" class="btn btn-light btn-sm" onclick="clearSelection()">
                    <i class="fas fa-times"></i> Anulo
                </button>
            </div>

            <!-- Table -->
            <div class="table-container">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th width="40">
                                    <input type="checkbox" id="selectAll" onclick="toggleAll()">
                                </th>
                                <th>ID</th>
                                <th>Raporti</th>
                                <th>Kategoria</th>
                                <th>Përdoruesi</th>
                                <th>Statusi</th>
                                <th>Prioriteti</th>
                                <th>Data</th>
                                <th>Statistikat</th>
                                <th>Veprime</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($reports_result->num_rows > 0): ?>
                                <?php while ($report = $reports_result->fetch_assoc()): ?>
                                    <tr class="report-row" data-id="<?php echo $report['id']; ?>">
                                        <td>
                                            <input type="checkbox" name="selected_ids[]" value="<?php echo $report['id']; ?>" 
                                                   class="report-checkbox" onclick="updateBulkActions()">
                                        </td>
                                        <td>
                                            <strong>#<?php echo str_pad($report['id'], 5, '0', STR_PAD_LEFT); ?></strong>
                                        </td>
                                        <td>
                                            <div class="fw-bold">
                                                <a href="view-report.php?id=<?php echo $report['id']; ?>" class="text-decoration-none text-dark">
                                                    <?php echo htmlspecialchars(substr($report['title'], 0, 50)); ?>
                                                    <?php if (strlen($report['title']) > 50): ?>...<?php endif; ?>
                                                </a>
                                            </div>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars(substr($report['description'], 0, 60)); ?>...
                                            </small>
                                        </td>
                                        <td>
                                            <span class="badge" style="background-color: <?php echo $report['category_color']; ?>; color: white;">
                                                <i class="fas fa-<?php echo $report['category_icon'] ?? 'tag'; ?>"></i>
                                                <?php echo htmlspecialchars($report['category_name']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div><?php echo htmlspecialchars($report['user_name'] ?? $report['username']); ?></div>
                                            <small class="text-muted">
                                                <?php echo htmlspecialchars($report['user_email']); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <span class="status-badge status-<?php echo $report['status']; ?>">
                                                <?php echo getStatusText($report['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="priority-badge priority-<?php echo $report['priority']; ?>">
                                                <?php echo getPriorityText($report['priority']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div><?php echo date('d.m.Y', strtotime($report['report_date'])); ?></div>
                                            <small class="text-muted"><?php echo date('H:i', strtotime($report['report_date'])); ?></small>
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <span class="badge bg-success" title="Vota pro">
                                                    <i class="fas fa-thumbs-up"></i> <?php echo $report['upvotes']; ?>
                                                </span>
                                                <span class="badge bg-danger" title="Vota kundër">
                                                    <i class="fas fa-thumbs-down"></i> <?php echo $report['downvotes']; ?>
                                                </span>
                                                <span class="badge bg-info" title="Komente">
                                                    <i class="fas fa-comment"></i> <?php echo $report['comment_count']; ?>
                                                </span>
                                                <span class="badge bg-warning" title="Foto">
                                                    <i class="fas fa-image"></i> <?php echo $report['image_count']; ?>
                                                </span>
                                            </div>
                                            <?php if (!empty($report['departments'])): ?>
                                                <small class="text-muted d-block mt-1">
                                                    <i class="fas fa-building"></i> <?php echo htmlspecialchars($report['departments']); ?>
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="view-report.php?id=<?php echo $report['id']; ?>" 
                                                   class="btn btn-sm btn-info action-btn" title="Shiko">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="edit-report.php?id=<?php echo $report['id']; ?>" 
                                                   class="btn btn-sm btn-warning action-btn" title="Ndrysho">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button type="button" class="btn btn-sm btn-danger action-btn" 
                                                        onclick="deleteReport(<?php echo $report['id']; ?>)" title="Fshij">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                            
                                            <!-- Quick Status Change -->
                                            <div class="mt-2" style="min-width: 120px;">
                                                <select class="form-select form-select-sm" onchange="quickStatusChange(<?php echo $report['id']; ?>, this.value)">
                                                    <option value="">Ndrysho status</option>
                                                    <option value="pending">Në Pritje</option>
                                                    <option value="in_progress">Në Progres</option>
                                                    <option value="resolved">Të Zgjidhura</option>
                                                    <option value="rejected">Refuzuar</option>
                                                </select>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="10" class="text-center py-5">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <h5>Nuk u gjet asnjë raport</h5>
                                        <p class="text-muted">Provoni të ndryshoni filtrat e kërkimit.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Faqet e raporteve">
                        <ul class="pagination">
                            <!-- Butoni prapa -->
                            <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo buildPaginationUrl($page - 1); ?>">
                                    <i class="fas fa-chevron-left"></i>
                                </a>
                            </li>
                            
                            <!-- Numrat e faqeve -->
                            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                                <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                                    <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="?<?php echo buildPaginationUrl($i); ?>">
                                            <?php echo $i; ?>
                                        </a>
                                    </li>
                                <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <!-- Butoni përpara -->
                            <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?<?php echo buildPaginationUrl($page + 1); ?>">
                                    <i class="fas fa-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                    
                    <div class="text-center text-muted mt-2">
                        Faqja <?php echo $page; ?> nga <?php echo $total_pages; ?> | 
                        Shfaqen <?php echo ($offset + 1); ?> - <?php echo min($offset + $limit, $total_reports); ?> 
                        nga <?php echo $total_reports; ?> raporte
                    </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Logout Modal -->
    <div class="modal fade" id="logoutModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="fas fa-sign-out-alt"></i> Konfirmimi i Shkyçjes
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>A jeni i sigurt që doni të shkyçeni nga paneli admin?</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                    <a href="logout.php" class="btn btn-danger">Shkyçu</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <script>
    // Toggle sidebar
    function toggleSidebar() {
        document.getElementById('adminSidebar').classList.toggle('show');
    }
    
    // Logout
    function logout() {
        new bootstrap.Modal(document.getElementById('logoutModal')).show();
    }
    
    // Refresh data
    function refreshData() {
        document.getElementById('loadingOverlay').classList.add('show');
        location.reload();
    }
    
    // Select All functionality
    function toggleAll() {
        const checkboxes = document.querySelectorAll('.report-checkbox');
        const selectAll = document.getElementById('selectAll');
        
        checkboxes.forEach(checkbox => {
            checkbox.checked = selectAll.checked;
        });
        
        updateBulkActions();
    }
    
    // Update bulk actions visibility
    function updateBulkActions() {
        const checkboxes = document.querySelectorAll('.report-checkbox:checked');
        const selectedCount = checkboxes.length;
        const bulkActions = document.getElementById('bulkActions');
        const countDisplay = document.getElementById('selectedCount');
        
        if (selectedCount > 0) {
            bulkActions.classList.add('show');
            countDisplay.textContent = selectedCount + ' të zgjedhura';
        } else {
            bulkActions.classList.remove('show');
        }
    }
    
    // Clear selection
    function clearSelection() {
        document.querySelectorAll('.report-checkbox').forEach(cb => {
            cb.checked = false;
        });
        document.getElementById('selectAll').checked = false;
        updateBulkActions();
    }
    
    // Confirm bulk action
    function confirmBulkAction() {
        const action = document.querySelector('select[name="bulk_action"]').value;
        const count = document.querySelectorAll('.report-checkbox:checked').length;
        
        if (!action) {
            Swal.fire({
                icon: 'warning',
                title: 'Veprim i pazgjedhur',
                text: 'Ju lutem zgjidhni një veprim për raportet e zgjedhura.'
            });
            return false;
        }
        
        if (count === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Asnjë raport i zgjedhur',
                text: 'Ju lutem zgjidhni të paktën një raport.'
            });
            return false;
        }
        
        let message = '';
        switch(action) {
            case 'delete':
                message = 'A jeni të sigurt që doni të fshini ' + count + ' raporte?';
                break;
            default:
                message = 'A jeni të sigurt që doni të ndryshoni statusin e ' + count + ' raporteve?';
        }
        
        return confirm(message);
    }
    
    // Delete single report
    function deleteReport(id) {
        Swal.fire({
            title: 'A jeni i sigurt?',
            text: "Ky raport do të fshihet përkohësisht!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Po, fshije!',
            cancelButtonText: 'Anulo'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('loadingOverlay').classList.add('show');
                
                fetch('ajax/delete_report.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'report_id=' + id
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'U fshi!',
                            text: 'Raporti u fshi me sukses.',
                            timer: 1500
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gabim!',
                            text: data.message || 'Nuk mund të fshihet raporti.'
                        });
                    }
                })
                .finally(() => {
                    document.getElementById('loadingOverlay').classList.remove('show');
                });
            }
        });
    }
    
    // Quick status change
    function quickStatusChange(id, status) {
        if (!status) return;
        
        Swal.fire({
            title: 'Ndrysho statusin',
            text: 'A jeni i sigurt që doni të ndryshoni statusin?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#007bff',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Po, ndryshoje!',
            cancelButtonText: 'Anulo'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('loadingOverlay').classList.add('show');
                
                fetch('ajax/update_status.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'report_id=' + id + '&status=' + status
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'U ndryshua!',
                            text: 'Statusi u ndryshua me sukses.',
                            timer: 1500
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gabim!',
                            text: data.message || 'Nuk mund të ndryshohet statusi.'
                        });
                    }
                })
                .finally(() => {
                    document.getElementById('loadingOverlay').classList.remove('show');
                });
            }
        });
    }
    
    // Auto-refresh every 60 seconds
    setInterval(() => {
        if (!document.hidden) {
            refreshData();
        }
    }, 60000);
    
    // Tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
    </script>
</body>
</html>

<?php
// Helper functions
function getStatusText($status) {
    $statuses = [
        'pending' => 'Në Pritje',
        'in_progress' => 'Në Progres',
        'resolved' => 'Të Zgjidhura',
        'rejected' => 'Refuzuar'
    ];
    return $statuses[$status] ?? $status;
}

function getPriorityText($priority) {
    $priorities = [
        'urgent' => 'Urgjent',
        'high' => 'I Lartë',
        'medium' => 'Mesatar',
        'low' => 'I Ulët'
    ];
    return $priorities[$priority] ?? $priority;
}

function buildPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return http_build_query($params);
}
?>