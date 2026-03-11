<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// Vetëm admin dhe super_admin mund të menaxhojnë kategoritë
if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'super_admin') {
    header("Location: dashboard.php?error=unauthorized");
    exit();
}

$conn = getDBConnection();

// Përpunimi i veprimeve (Shto, Ndrysho, Fshij)
$error = '';
$success = '';

// Shto kategori të re
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $icon = trim($_POST['icon']);
        $color = trim($_POST['color']);
        
        if (empty($name)) {
            $error = "Emri i kategorisë është i detyrueshëm.";
        } else {
            $check_query = "SELECT id FROM categories WHERE name = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("s", $name);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $error = "Kjo kategori ekziston tashmë.";
            } else {
                $insert_query = "INSERT INTO categories (name, description, icon, color) VALUES (?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("ssss", $name, $description, $icon, $color);
                
                if ($insert_stmt->execute()) {
                    $success = "Kategoria u shtua me sukses!";
                } else {
                    $error = "Gabim gjatë shtimit të kategorisë: " . $conn->error;
                }
                $insert_stmt->close();
            }
            $check_stmt->close();
        }
    }
    
    // Ndrysho kategori
    elseif ($_POST['action'] == 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $icon = trim($_POST['icon']);
        $color = trim($_POST['color']);
        
        if (empty($name)) {
            $error = "Emri i kategorisë është i detyrueshëm.";
        } else {
            $check_query = "SELECT id FROM categories WHERE name = ? AND id != ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("si", $name, $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $error = "Kjo kategori ekziston tashmë.";
            } else {
                $update_query = "UPDATE categories SET name = ?, description = ?, icon = ?, color = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ssssi", $name, $description, $icon, $color, $id);
                
                if ($update_stmt->execute()) {
                    $success = "Kategoria u ndryshua me sukses!";
                } else {
                    $error = "Gabim gjatë ndryshimit të kategorisë: " . $conn->error;
                }
                $update_stmt->close();
            }
            $check_stmt->close();
        }
    }
    
    // Fshij kategori
    elseif ($_POST['action'] == 'delete') {
        $id = intval($_POST['id']);
        
        // Kontrollo nëse ka raporte të lidhura
        $check_reports = "SELECT COUNT(*) as count FROM reports WHERE category_id = ?";
        $check_stmt = $conn->prepare($check_reports);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $reports_count = $result->fetch_assoc()['count'];
        $check_stmt->close();
        
        if ($reports_count > 0) {
            $error = "Nuk mund të fshini këtë kategori sepse ka $reports_count raporte të lidhura me të.";
        } else {
            $delete_query = "DELETE FROM categories WHERE id = ?";
            $delete_stmt = $conn->prepare($delete_query);
            $delete_stmt->bind_param("i", $id);
            
            if ($delete_stmt->execute()) {
                $success = "Kategoria u fshi me sukses!";
            } else {
                $error = "Gabim gjatë fshirjes së kategorisë: " . $conn->error;
            }
            $delete_stmt->close();
        }
    }
}

// Merr të gjitha kategoritë
$categories_query = "SELECT c.*, 
                    (SELECT COUNT(*) FROM reports WHERE category_id = c.id) as report_count,
                    (SELECT COUNT(*) FROM reports WHERE category_id = c.id AND status = 'pending') as pending_count,
                    (SELECT COUNT(*) FROM reports WHERE category_id = c.id AND status = 'resolved') as resolved_count
                    FROM categories c
                    ORDER BY report_count DESC, name ASC";
$categories_result = $conn->query($categories_query);

// Statistikat e kategorive
$stats_query = "
    SELECT 
        COUNT(*) as total_categories,
        SUM((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as total_reports,
        AVG((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as avg_reports,
        COUNT(DISTINCT icon) as unique_icons,
        MAX((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as max_reports,
        MIN((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as min_reports
    FROM categories
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Ikonat e disponueshme
$available_icons = [
    'fa-road', 'fa-lightbulb', 'fa-tint', 'fa-trash', 'fa-tree',
    'fa-wrench', 'fa-bolt', 'fa-fire', 'fa-water', 'fa-leaf',
    'fa-park', 'fa-bicycle', 'fa-bus', 'fa-car', 'fa-paw',
    'fa-dog', 'fa-cat', 'fa-seedling', 'fa-recycle', 'fa-dumpster',
    'fa-toilet', 'fa-shower', 'fa-plug', 'fa-charging-station', 'fa-snowplow'
];

// Ngjyrat e disponueshme
$available_colors = [
    '#007bff', '#ffc107', '#17a2b8', '#28a745', '#dc3545',
    '#6c757d', '#6610f2', '#e83e8c', '#fd7e14', '#20c997',
    '#343a40', '#f8f9fa', '#d63384', '#0dcaf0', '#198754'
];

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menaxho Kategoritë - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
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
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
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
            right: 15px;
            top: 15px;
            font-size: 2.5rem;
            opacity: 0.15;
            color: var(--primary-color);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #64748b;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-trend {
            margin-top: 8px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 25px;
        }
        
        .btn-add {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
            box-shadow: 0 5px 15px rgba(67,97,238,0.3);
        }
        
        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67,97,238,0.4);
            color: white;
        }
        
        .btn-refresh {
            background: white;
            color: var(--dark-color);
            border: 1px solid #e2e8f0;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: var(--transition);
        }
        
        .btn-refresh:hover {
            background: #f8fafc;
            transform: translateY(-2px);
        }
        
        /* Categories Grid */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .category-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
            overflow: hidden;
            border-left: 5px solid;
        }
        
        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .category-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
        }
        
        .category-actions {
            display: flex;
            gap: 5px;
        }
        
        .category-action-btn {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            cursor: pointer;
        }
        
        .btn-edit-cat {
            background: #dbeafe;
            color: #2563eb;
        }
        
        .btn-edit-cat:hover {
            background: #2563eb;
            color: white;
        }
        
        .btn-delete-cat {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .btn-delete-cat:hover {
            background: #dc2626;
            color: white;
        }
        
        .category-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            color: var(--dark-color);
        }
        
        .category-description {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 15px;
            line-height: 1.5;
        }
        
        .category-stats {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .stat-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        
        .stat-total {
            background: #e2e8f0;
            color: #475569;
        }
        
        .stat-pending {
            background: #fef9c3;
            color: #854d0e;
        }
        
        .stat-resolved {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .progress {
            height: 8px;
            border-radius: 4px;
            background: #e2e8f0;
            margin: 10px 0;
        }
        
        .progress-bar {
            background: linear-gradient(90deg, var(--primary-color), var(--info-color));
            border-radius: 4px;
        }
        
        .category-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }
        
        .category-id {
            color: #94a3b8;
            font-size: 0.8rem;
        }
        
        .report-count {
            font-weight: 600;
            color: var(--primary-color);
        }
        
        /* Modal */
        .modal-content {
            border-radius: var(--border-radius);
            border: none;
            box-shadow: var(--shadow);
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-radius: var(--border-radius) var(--border-radius) 0 0;
            padding: 20px 30px;
        }
        
        .modal-header .btn-close {
            filter: brightness(0) invert(1);
        }
        
        .modal-body {
            padding: 30px;
        }
        
        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #e2e8f0;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 8px;
        }
        
        .form-control, .form-select {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 15px;
            transition: var(--transition);
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67,97,238,0.1);
            outline: none;
        }
        
        .icon-selector {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 10px;
            margin-top: 10px;
            max-height: 200px;
            overflow-y: auto;
            padding: 10px;
            background: #f8fafc;
            border-radius: 10px;
        }
        
        .icon-option {
            width: 45px;
            height: 45px;
            border-radius: 8px;
            background: white;
            border: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: var(--dark-color);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .icon-option:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
            transform: scale(1.05);
        }
        
        .icon-option.selected {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }
        
        .color-selector {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 10px;
        }
        
        .color-option {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
        }
        
        .color-option:hover {
            transform: scale(1.1);
        }
        
        .color-option.selected {
            border-color: var(--dark-color);
            transform: scale(1.1);
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #cbd5e1;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            color: var(--dark-color);
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #64748b;
            margin-bottom: 20px;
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
            
            .categories-grid {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .top-bar {
                flex-direction: column;
                gap: 15px;
                text-align: center;
            }
            
            .admin-info {
                width: 100%;
                justify-content: center;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-add, .btn-refresh {
                width: 100%;
                justify-content: center;
            }
            
            .icon-selector {
                grid-template-columns: repeat(4, 1fr);
            }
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
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="manage-users.php">
                    <i class="fas fa-users"></i>
                    <span>Përdoruesit</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage-categories.php">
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
                    <i class="fas fa-tags"></i>
                    Menaxho Kategoritë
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
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-tags"></i></div>
                <div class="stat-value"><?php echo $stats['total_categories'] ?? 0; ?></div>
                <div class="stat-label">Kategori Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-folder-open"></i> Të gjitha kategoritë
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-value"><?php echo $stats['total_reports'] ?? 0; ?></div>
                <div class="stat-label">Raporte Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-chart-line"></i> Në të gjitha kategoritë
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calculator"></i></div>
                <div class="stat-value"><?php echo round($stats['avg_reports'] ?? 0, 1); ?></div>
                <div class="stat-label">Mesatarisht Raporte</div>
                <div class="stat-trend">
                    <i class="fas fa-percent"></i> Për kategori
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-icons"></i></div>
                <div class="stat-value"><?php echo $stats['unique_icons'] ?? 0; ?></div>
                <div class="stat-label">Ikonë unike</div>
                <div class="stat-trend">
                    <i class="fas fa-paint-brush"></i> Të ndryshme
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
                <div class="stat-value"><?php echo $stats['max_reports'] ?? 0; ?></div>
                <div class="stat-label">Maksimumi Raporte</div>
                <div class="stat-trend">
                    <i class="fas fa-fire"></i> Kategoria më aktive
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-arrow-down"></i></div>
                <div class="stat-value"><?php echo $stats['min_reports'] ?? 0; ?></div>
                <div class="stat-label">Minimumi Raporte</div>
                <div class="stat-trend">
                    <i class="fas fa-snowflake"></i> Kategoria më pak aktive
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn-add" onclick="openAddModal()">
                <i class="fas fa-plus-circle"></i>
                Shto Kategori të Re
            </button>
            <button class="btn-refresh" onclick="refreshPage()">
                <i class="fas fa-sync-alt"></i>
                Rifresko
            </button>
        </div>

        <!-- Categories Grid -->
        <?php if ($categories_result && $categories_result->num_rows > 0): ?>
            <div class="categories-grid">
                <?php while ($category = $categories_result->fetch_assoc()): 
                    $total = $category['report_count'] ?? 0;
                    $pending = $category['pending_count'] ?? 0;
                    $resolved = $category['resolved_count'] ?? 0;
                    $progress_percentage = $total > 0 ? round(($resolved / $total) * 100) : 0;
                ?>
                    <div class="category-card" style="border-left-color: <?php echo $category['color'] ?? '#4361ee'; ?>;">
                        <div class="category-header">
                            <div class="category-icon" style="background-color: <?php echo $category['color'] ?? '#4361ee'; ?>;">
                                <i class="fas <?php echo $category['icon'] ?? 'fa-tag'; ?>"></i>
                            </div>
                            <div class="category-actions">
                                <button class="category-action-btn btn-edit-cat" onclick="openEditModal(<?php echo $category['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="category-action-btn btn-delete-cat" onclick="deleteCategory(<?php echo $category['id']; ?>, '<?php echo htmlspecialchars($category['name']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        
                        <h3 class="category-name"><?php echo htmlspecialchars($category['name']); ?></h3>
                        
                        <?php if (!empty($category['description'])): ?>
                            <p class="category-description"><?php echo htmlspecialchars($category['description']); ?></p>
                        <?php endif; ?>
                        
                        <div class="category-stats">
                            <span class="stat-badge stat-total">
                                <i class="fas fa-file-alt"></i> <?php echo $total; ?> gjithsej
                            </span>
                            <span class="stat-badge stat-pending">
                                <i class="fas fa-clock"></i> <?php echo $pending; ?> në pritje
                            </span>
                            <span class="stat-badge stat-resolved">
                                <i class="fas fa-check-circle"></i> <?php echo $resolved; ?> të zgjidhura
                            </span>
                        </div>
                        
                        <?php if ($total > 0): ?>
                            <div class="progress">
                                <div class="progress-bar" style="width: <?php echo $progress_percentage; ?>%;"></div>
                            </div>
                            <small class="text-muted"><?php echo $progress_percentage; ?>% e raporteve të zgjidhura</small>
                        <?php endif; ?>
                        
                        <div class="category-footer">
                            <span class="category-id">ID: #<?php echo $category['id']; ?></span>
                            <span class="report-count">
                                <i class="fas fa-flag"></i> <?php echo $total; ?> raporte
                            </span>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <i class="fas fa-tags"></i>
                <h3>Nuk ka kategori</h3>
                <p>Nuk u gjet asnjë kategori. Kliko butonin "Shto Kategori të Re" për të krijuar kategorinë e parë.</p>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i>
                    Shto Kategori të Re
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Category Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>
                        Shto Kategori të Re
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" id="addCategoryForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label">Emri i Kategorisë *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Përshkrimi</label>
                            <textarea class="form-control" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Zgjidh Ikonën</label>
                            <input type="hidden" name="icon" id="add_icon" value="fa-tag">
                            <div class="icon-selector" id="add_icon_selector">
                                <?php foreach ($available_icons as $icon): ?>
                                    <div class="icon-option" data-icon="<?php echo $icon; ?>" onclick="selectIcon('add', '<?php echo $icon; ?>')">
                                        <i class="fas <?php echo $icon; ?>"></i>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Zgjidh Ngjyrën</label>
                            <input type="hidden" name="color" id="add_color" value="#4361ee">
                            <div class="color-selector" id="add_color_selector">
                                <?php foreach ($available_colors as $color): ?>
                                    <div class="color-option" style="background-color: <?php echo $color; ?>;" 
                                         onclick="selectColor('add', '<?php echo $color; ?>')"></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Ruaj Kategorinë
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Category Modal -->
    <div class="modal fade" id="editCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>
                        Ndrysho Kategorinë
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" id="editCategoryForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Emri i Kategorisë *</label>
                            <input type="text" class="form-control" name="name" id="edit_name" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Përshkrimi</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Zgjidh Ikonën</label>
                            <input type="hidden" name="icon" id="edit_icon">
                            <div class="icon-selector" id="edit_icon_selector">
                                <?php foreach ($available_icons as $icon): ?>
                                    <div class="icon-option" data-icon="<?php echo $icon; ?>" onclick="selectIcon('edit', '<?php echo $icon; ?>')">
                                        <i class="fas <?php echo $icon; ?>"></i>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Zgjidh Ngjyrën</label>
                            <input type="hidden" name="color" id="edit_color">
                            <div class="color-selector" id="edit_color_selector">
                                <?php foreach ($available_colors as $color): ?>
                                    <div class="color-option" style="background-color: <?php echo $color; ?>;" 
                                         onclick="selectColor('edit', '<?php echo $color; ?>')"></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Ruaj Ndryshimet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
    // Toggle sidebar
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
    }
    
    // Refresh page
    function refreshPage() {
        document.getElementById('loadingOverlay').classList.add('show');
        location.reload();
    }
    
    // Open Add Modal
    function openAddModal() {
        // Reset form
        document.getElementById('addCategoryForm').reset();
        
        // Reset selected icon and color
        document.querySelectorAll('#add_icon_selector .icon-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        document.querySelector('#add_icon_selector .icon-option[data-icon="fa-tag"]').classList.add('selected');
        document.getElementById('add_icon').value = 'fa-tag';
        
        document.querySelectorAll('#add_color_selector .color-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        document.querySelector('#add_color_selector .color-option:first-child').classList.add('selected');
        document.getElementById('add_color').value = '#4361ee';
        
        new bootstrap.Modal(document.getElementById('addCategoryModal')).show();
    }
    
    // Open Edit Modal
    function openEditModal(id) {
        document.getElementById('loadingOverlay').classList.add('show');
        
        fetch('ajax/get_category.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('edit_id').value = data.category.id;
                    document.getElementById('edit_name').value = data.category.name;
                    document.getElementById('edit_description').value = data.category.description || '';
                    
                    // Set selected icon
                    document.querySelectorAll('#edit_icon_selector .icon-option').forEach(opt => {
                        opt.classList.remove('selected');
                        if (opt.getAttribute('data-icon') === data.category.icon) {
                            opt.classList.add('selected');
                        }
                    });
                    document.getElementById('edit_icon').value = data.category.icon || 'fa-tag';
                    
                    // Set selected color
                    document.querySelectorAll('#edit_color_selector .color-option').forEach(opt => {
                        opt.classList.remove('selected');
                        if (opt.style.backgroundColor === data.category.color) {
                            opt.classList.add('selected');
                        }
                    });
                    document.getElementById('edit_color').value = data.category.color || '#4361ee';
                    
                    new bootstrap.Modal(document.getElementById('editCategoryModal')).show();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gabim!',
                        text: data.message || 'Nuk mund të ngarkohet kategoria.'
                    });
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Swal.fire({
                    icon: 'error',
                    title: 'Gabim!',
                    text: 'Gabim në komunikim me serverin.'
                });
            })
            .finally(() => {
                document.getElementById('loadingOverlay').classList.remove('show');
            });
    }
    
    // Select icon
    function selectIcon(modal, icon) {
        document.querySelectorAll('#' + modal + '_icon_selector .icon-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        event.currentTarget.classList.add('selected');
        document.getElementById(modal + '_icon').value = icon;
    }
    
    // Select color
    function selectColor(modal, color) {
        document.querySelectorAll('#' + modal + '_color_selector .color-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        event.currentTarget.classList.add('selected');
        document.getElementById(modal + '_color').value = color;
    }
    
    // Delete category
    function deleteCategory(id, name) {
        Swal.fire({
            title: 'A jeni i sigurt?',
            html: `Dëshironi të fshini kategorinë <strong>${name}</strong>?<br><br>
                   <span class="text-danger"><i class="fas fa-exclamation-triangle me-1"></i> 
                   Kjo veprim nuk mund të zhbëhet!</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Po, fshije!',
            cancelButtonText: 'Anulo'
        }).then((result) => {
            if (result.isConfirmed) {
                document.getElementById('loadingOverlay').classList.add('show');
                
                let form = document.createElement('form');
                form.method = 'POST';
                form.action = 'manage-categories.php';
                
                let actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';
                
                let idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = 'id';
                idInput.value = id;
                
                form.appendChild(actionInput);
                form.appendChild(idInput);
                document.body.appendChild(form);
                form.submit();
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