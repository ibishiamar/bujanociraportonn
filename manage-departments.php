<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// Vetëm admin dhe super_admin mund të menaxhojnë departamentet
if ($_SESSION['admin_role'] !== 'admin' && $_SESSION['admin_role'] !== 'super_admin') {
    header("Location: dashboard.php?error=unauthorized");
    exit();
}

$conn = getDBConnection();

// Përpunimi i veprimeve (Shto, Ndrysho, Fshij)
$error = '';
$success = '';

// Shto departament të ri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] == 'add') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $description = trim($_POST['description']);
        
        if (empty($name)) {
            $error = "Emri i departamentit është i detyrueshëm.";
        } else {
            $check_query = "SELECT id FROM departments WHERE name = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("s", $name);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $error = "Ky departament ekziston tashmë.";
            } else {
                $insert_query = "INSERT INTO departments (name, email, phone, description) VALUES (?, ?, ?, ?)";
                $insert_stmt = $conn->prepare($insert_query);
                $insert_stmt->bind_param("ssss", $name, $email, $phone, $description);
                
                if ($insert_stmt->execute()) {
                    $success = "Departamenti u shtua me sukses!";
                } else {
                    $error = "Gabim gjatë shtimit të departamentit: " . $conn->error;
                }
                $insert_stmt->close();
            }
            $check_stmt->close();
        }
    }
    
    // Ndrysho departament
    elseif ($_POST['action'] == 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $description = trim($_POST['description']);
        
        if (empty($name)) {
            $error = "Emri i departamentit është i detyrueshëm.";
        } else {
            $check_query = "SELECT id FROM departments WHERE name = ? AND id != ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("si", $name, $id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $error = "Ky departament ekziston tashmë.";
            } else {
                $update_query = "UPDATE departments SET name = ?, email = ?, phone = ?, description = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ssssi", $name, $email, $phone, $description, $id);
                
                if ($update_stmt->execute()) {
                    $success = "Departamenti u ndryshua me sukses!";
                } else {
                    $error = "Gabim gjatë ndryshimit të departamentit: " . $conn->error;
                }
                $update_stmt->close();
            }
            $check_stmt->close();
        }
    }
    
    // Fshij departament
    elseif ($_POST['action'] == 'delete') {
        $id = intval($_POST['id']);
        
        // Kontrollo nëse ka raporte të lidhura
        $check_reports = "SELECT COUNT(*) as count FROM report_departments WHERE department_id = ?";
        $check_stmt = $conn->prepare($check_reports);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        $reports_count = $result->fetch_assoc()['count'];
        $check_stmt->close();
        
        if ($reports_count > 0) {
            $error = "Nuk mund të fshini këtë departament sepse ka $reports_count raporte të lidhura me të.";
        } else {
            $delete_query = "DELETE FROM departments WHERE id = ?";
            $delete_stmt = $conn->prepare($delete_query);
            $delete_stmt->bind_param("i", $id);
            
            if ($delete_stmt->execute()) {
                $success = "Departamenti u fshi me sukses!";
            } else {
                $error = "Gabim gjatë fshirjes së departamentit: " . $conn->error;
            }
            $delete_stmt->close();
        }
    }
}

// Merr të gjitha departamentet
$departments_query = "SELECT d.*, 
                    (SELECT COUNT(*) FROM report_departments WHERE department_id = d.id) as assigned_reports,
                    (SELECT COUNT(DISTINCT report_id) FROM report_departments WHERE department_id = d.id) as unique_reports,
                    (SELECT COUNT(*) FROM report_departments rd 
                     JOIN reports r ON rd.report_id = r.id 
                     WHERE rd.department_id = d.id AND r.status = 'pending') as pending_reports,
                    (SELECT COUNT(*) FROM report_departments rd 
                     JOIN reports r ON rd.report_id = r.id 
                     WHERE rd.department_id = d.id AND r.status = 'resolved') as resolved_reports,
                    (SELECT MAX(rd.assigned_date) FROM report_departments rd WHERE rd.department_id = d.id) as last_assigned
                    FROM departments d
                    ORDER BY assigned_reports DESC, name ASC";
$departments_result = $conn->query($departments_query);

// Statistikat e departamenteve
$stats_query = "
    SELECT 
        COUNT(*) as total_departments,
        SUM((SELECT COUNT(*) FROM report_departments WHERE department_id = departments.id)) as total_assignments,
        AVG((SELECT COUNT(*) FROM report_departments WHERE department_id = departments.id)) as avg_assignments,
        COUNT(DISTINCT email) as departments_with_email,
        COUNT(DISTINCT phone) as departments_with_phone,
        MAX((SELECT COUNT(*) FROM report_departments WHERE department_id = departments.id)) as max_assignments
    FROM departments
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menaxho Departamentet - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
        
        /* Departments Grid */
        .departments-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 25px;
            margin-top: 20px;
        }
        
        .department-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid #e2e8f0;
        }
        
        .department-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .department-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px;
            position: relative;
        }
        
        .department-icon {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 15px;
            border: 3px solid rgba(255,255,255,0.3);
        }
        
        .department-name {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 5px;
            padding-right: 80px;
        }
        
        .department-actions {
            position: absolute;
            top: 20px;
            right: 20px;
            display: flex;
            gap: 5px;
        }
        
        .action-btn {
            width: 35px;
            height: 35px;
            border-radius: 8px;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: var(--transition);
            cursor: pointer;
            background: rgba(255,255,255,0.2);
            color: white;
        }
        
        .action-btn:hover {
            background: rgba(255,255,255,0.3);
            transform: scale(1.1);
        }
        
        .btn-edit {
            background: rgba(255,255,255,0.2);
        }
        
        .btn-delete {
            background: rgba(255,255,255,0.2);
        }
        
        .department-body {
            padding: 20px;
        }
        
        .contact-info {
            background: #f8fafc;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 15px;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: var(--dark-color);
        }
        
        .contact-item:last-child {
            margin-bottom: 0;
        }
        
        .contact-item i {
            width: 20px;
            color: var(--primary-color);
        }
        
        .department-description {
            color: #64748b;
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .stats-row {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .stat-badge {
            flex: 1;
            min-width: 70px;
            padding: 8px 10px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 500;
            text-align: center;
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
        
        .department-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid #e2e8f0;
        }
        
        .department-id {
            color: #94a3b8;
            font-size: 0.8rem;
        }
        
        .last-assigned {
            font-size: 0.8rem;
            color: #64748b;
        }
        
        .last-assigned i {
            margin-right: 3px;
        }
        
        /* Progress Bar */
        .progress {
            height: 6px;
            border-radius: 3px;
            background: #e2e8f0;
            margin: 10px 0;
        }
        
        .progress-bar {
            background: linear-gradient(90deg, var(--success-color), var(--primary-color));
            border-radius: 3px;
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
            
            .departments-grid {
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
            
            .stats-row {
                flex-direction: column;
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
                <a class="nav-link" href="manage-categories.php">
                    <i class="fas fa-tags"></i>
                    <span>Kategoritë</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link active" href="manage-departments.php">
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
                    <i class="fas fa-building"></i>
                    Menaxho Departamentet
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
                <div class="stat-icon"><i class="fas fa-building"></i></div>
                <div class="stat-value"><?php echo $stats['total_departments'] ?? 0; ?></div>
                <div class="stat-label">Departamente Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-building"></i> Të gjitha departamentet
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                <div class="stat-value"><?php echo $stats['total_assignments'] ?? 0; ?></div>
                <div class="stat-label">Caktime Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-chart-line"></i> Raporte të caktuara
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calculator"></i></div>
                <div class="stat-value"><?php echo round($stats['avg_assignments'] ?? 0, 1); ?></div>
                <div class="stat-label">Mesatarisht Caktime</div>
                <div class="stat-trend">
                    <i class="fas fa-percent"></i> Për departament
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-envelope"></i></div>
                <div class="stat-value"><?php echo $stats['departments_with_email'] ?? 0; ?></div>
                <div class="stat-label">Me Email</div>
                <div class="stat-trend">
                    <i class="fas fa-envelope-open"></i> Kanë email të regjistruar
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-phone"></i></div>
                <div class="stat-value"><?php echo $stats['departments_with_phone'] ?? 0; ?></div>
                <div class="stat-label">Me Telefon</div>
                <div class="stat-trend">
                    <i class="fas fa-phone-alt"></i> Kanë telefon të regjistruar
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-arrow-up"></i></div>
                <div class="stat-value"><?php echo $stats['max_assignments'] ?? 0; ?></div>
                <div class="stat-label">Maksimumi Caktime</div>
                <div class="stat-trend">
                    <i class="fas fa-fire"></i> Departamenti më aktiv
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <button class="btn-add" onclick="openAddModal()">
                <i class="fas fa-plus-circle"></i>
                Shto Departament të Ri
            </button>
            <button class="btn-refresh" onclick="refreshPage()">
                <i class="fas fa-sync-alt"></i>
                Rifresko
            </button>
        </div>

        <!-- Departments Grid -->
        <?php if ($departments_result && $departments_result->num_rows > 0): ?>
            <div class="departments-grid">
                <?php while ($dept = $departments_result->fetch_assoc()): 
                    $total = $dept['assigned_reports'] ?? 0;
                    $pending = $dept['pending_reports'] ?? 0;
                    $resolved = $dept['resolved_reports'] ?? 0;
                    $unique = $dept['unique_reports'] ?? 0;
                    $progress_percentage = $total > 0 ? round(($resolved / $total) * 100) : 0;
                ?>
                    <div class="department-card">
                        <div class="department-header">
                            <div class="department-icon">
                                <i class="fas fa-building"></i>
                            </div>
                            <h3 class="department-name"><?php echo htmlspecialchars($dept['name']); ?></h3>
                            <div class="department-actions">
                                <button class="action-btn btn-edit" onclick="openEditModal(<?php echo $dept['id']; ?>)">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn btn-delete" onclick="deleteDepartment(<?php echo $dept['id']; ?>, '<?php echo htmlspecialchars($dept['name']); ?>')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="department-body">
                            <div class="contact-info">
                                <?php if (!empty($dept['email'])): ?>
                                    <div class="contact-item">
                                        <i class="fas fa-envelope"></i>
                                        <span><?php echo htmlspecialchars($dept['email']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($dept['phone'])): ?>
                                    <div class="contact-item">
                                        <i class="fas fa-phone"></i>
                                        <span><?php echo htmlspecialchars($dept['phone']); ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <?php if (!empty($dept['description'])): ?>
                                <div class="department-description">
                                    <?php echo htmlspecialchars($dept['description']); ?>
                                </div>
                            <?php endif; ?>
                            
                            <div class="stats-row">
                                <div class="stat-badge stat-total">
                                    <i class="fas fa-tasks"></i>
                                    <div><strong><?php echo $total; ?></strong></div>
                                    <small>Gjithsej</small>
                                </div>
                                <div class="stat-badge stat-pending">
                                    <i class="fas fa-clock"></i>
                                    <div><strong><?php echo $pending; ?></strong></div>
                                    <small>Në Pritje</small>
                                </div>
                                <div class="stat-badge stat-resolved">
                                    <i class="fas fa-check-circle"></i>
                                    <div><strong><?php echo $resolved; ?></strong></div>
                                    <small>Të Zgjidhura</small>
                                </div>
                            </div>
                            
                            <?php if ($total > 0): ?>
                                <div class="progress">
                                    <div class="progress-bar" style="width: <?php echo $progress_percentage; ?>%;"></div>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-chart-line"></i> 
                                    <?php echo $progress_percentage; ?>% e raporteve të zgjidhura
                                </small>
                            <?php endif; ?>
                            
                            <div class="department-footer">
                                <span class="department-id">ID: #<?php echo $dept['id']; ?></span>
                                <?php if ($dept['last_assigned']): ?>
                                    <span class="last-assigned">
                                        <i class="far fa-clock"></i>
                                        <?php echo date('d.m.Y', strtotime($dept['last_assigned'])); ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($unique != $total && $unique > 0): ?>
                                <small class="text-muted d-block mt-2">
                                    <i class="fas fa-info-circle"></i>
                                    <?php echo $unique; ?> raporte unike (disa janë caktuar disa herë)
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state">
                <i class="fas fa-building"></i>
                <h3>Nuk ka departamente</h3>
                <p>Nuk u gjet asnjë departament. Kliko butonin "Shto Departament të Ri" për të krijuar departamentin e parë.</p>
                <button class="btn-add" onclick="openAddModal()">
                    <i class="fas fa-plus-circle"></i>
                    Shto Departament të Ri
                </button>
            </div>
        <?php endif; ?>
    </div>

    <!-- Add Department Modal -->
    <div class="modal fade" id="addDepartmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-plus-circle me-2"></i>
                        Shto Departament të Ri
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" id="addDepartmentForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        
                        <div class="mb-3">
                            <label class="form-label">Emri i Departamentit *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" placeholder="email@example.com">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Telefoni</label>
                                <input type="text" class="form-control" name="phone" placeholder="+381 xx xxx xxx">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Përshkrimi</label>
                            <textarea class="form-control" name="description" rows="4" placeholder="Përshkruani rolin dhe përgjegjësitë e këtij departamenti..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Ruaj Departamentin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Department Modal -->
    <div class="modal fade" id="editDepartmentModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">
                        <i class="fas fa-edit me-2"></i>
                        Ndrysho Departamentin
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="" id="editDepartmentForm">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        
                        <div class="mb-3">
                            <label class="form-label">Emri i Departamentit *</label>
                            <input type="text" class="form-control" name="name" id="edit_name" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" id="edit_email">
                            </div>
                            
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Telefoni</label>
                                <input type="text" class="form-control" name="phone" id="edit_phone">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Përshkrimi</label>
                            <textarea class="form-control" name="description" id="edit_description" rows="4"></textarea>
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
        document.getElementById('addDepartmentForm').reset();
        new bootstrap.Modal(document.getElementById('addDepartmentModal')).show();
    }
    
    // Open Edit Modal
    function openEditModal(id) {
        document.getElementById('loadingOverlay').classList.add('show');
        
        fetch('ajax/get_department.php?id=' + id)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById('edit_id').value = data.department.id;
                    document.getElementById('edit_name').value = data.department.name;
                    document.getElementById('edit_email').value = data.department.email || '';
                    document.getElementById('edit_phone').value = data.department.phone || '';
                    document.getElementById('edit_description').value = data.department.description || '';
                    
                    new bootstrap.Modal(document.getElementById('editDepartmentModal')).show();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gabim!',
                        text: data.message || 'Nuk mund të ngarkohet departamenti.'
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
    
    // Delete department
    function deleteDepartment(id, name) {
        Swal.fire({
            title: 'A jeni i sigurt?',
            html: `Dëshironi të fshini departamentin <strong>${name}</strong>?<br><br>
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
                form.action = 'manage-departments.php';
                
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