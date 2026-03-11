<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// Vetëm super_admin mund të ndryshojë cilësimet e sistemit
$is_super_admin = ($_SESSION['admin_role'] == 'super_admin');

$conn = getDBConnection();

$error = '';
$success = '';

// Përpunimi i ruajtjes së cilësimeve
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // Ndrysho fjalëkalimin
    if ($_POST['action'] == 'change_password' && $is_super_admin) {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = "Të gjitha fushat janë të detyrueshme.";
        } elseif ($new_password !== $confirm_password) {
            $error = "Fjalëkalimet e reja nuk përputhen.";
        } elseif (strlen($new_password) < 8) {
            $error = "Fjalëkalimi i ri duhet të ketë të paktën 8 karaktere.";
        } else {
            // Verifiko fjalëkalimin aktual
            $check_query = "SELECT password FROM admins WHERE id = ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("i", $_SESSION['admin_id']);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            $admin = $result->fetch_assoc();
            
            if (password_verify($current_password, $admin['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $update_query = "UPDATE admins SET password = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("si", $hashed_password, $_SESSION['admin_id']);
                
                if ($update_stmt->execute()) {
                    $success = "Fjalëkalimi u ndryshua me sukses!";
                } else {
                    $error = "Gabim gjatë ndryshimit të fjalëkalimit.";
                }
                $update_stmt->close();
            } else {
                $error = "Fjalëkalimi aktual është i gabuar.";
            }
            $check_stmt->close();
        }
    }
    
    // Ndrysho të dhënat e profilit
    elseif ($_POST['action'] == 'update_profile') {
        $full_name = trim($_POST['full_name']);
        $email = trim($_POST['email']);
        
        if (empty($full_name) || empty($email)) {
            $error = "Emri dhe email janë të detyrueshëm.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Email jo valid.";
        } else {
            // Kontrollo nëse email ekziston për admin tjetër
            $check_query = "SELECT id FROM admins WHERE email = ? AND id != ?";
            $check_stmt = $conn->prepare($check_query);
            $check_stmt->bind_param("si", $email, $_SESSION['admin_id']);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            
            if ($result->num_rows > 0) {
                $error = "Ky email është tashmë në përdorim nga një admin tjetër.";
            } else {
                $update_query = "UPDATE admins SET full_name = ?, email = ? WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("ssi", $full_name, $email, $_SESSION['admin_id']);
                
                if ($update_stmt->execute()) {
                    $_SESSION['admin_name'] = $full_name;
                    $success = "Profili u përditësua me sukses!";
                } else {
                    $error = "Gabim gjatë përditësimit të profilit.";
                }
                $update_stmt->close();
            }
            $check_stmt->close();
        }
    }
    
    // Ruaj cilësimet e sistemit (vetëm super_admin)
    elseif ($_POST['action'] == 'save_settings' && $is_super_admin) {
        $site_name = trim($_POST['site_name']);
        $site_email = trim($_POST['site_email']);
        $site_description = trim($_POST['site_description']);
        $items_per_page = intval($_POST['items_per_page']);
        $default_priority = $_POST['default_priority'];
        $enable_registration = isset($_POST['enable_registration']) ? 1 : 0;
        $require_email_verification = isset($_POST['require_email_verification']) ? 1 : 0;
        $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
        
        // Këtu do të ruash cilësimet në një tabelë settings ose në një skedar konfigurimi
        // Për këtë shembull, do të përdorim sesion ose do të krijojmë një tabelë settings
        
        // Nëse nuk keni tabelë settings, mund të përdorni një skedar config
        $settings = [
            'site_name' => $site_name,
            'site_email' => $site_email,
            'site_description' => $site_description,
            'items_per_page' => $items_per_page,
            'default_priority' => $default_priority,
            'enable_registration' => $enable_registration,
            'require_email_verification' => $require_email_verification,
            'maintenance_mode' => $maintenance_mode,
            'updated_at' => date('Y-m-d H:i:s'),
            'updated_by' => $_SESSION['admin_id']
        ];
        
        // Ruaj në sesion për demonstrim (në realitet duhet të ruhet në DB)
        $_SESSION['site_settings'] = $settings;
        
        $success = "Cilësimet u ruajtën me sukses!";
    }
}

// Merr të dhënat e adminit aktual
$admin_query = "SELECT * FROM admins WHERE id = ?";
$admin_stmt = $conn->prepare($admin_query);
$admin_stmt->bind_param("i", $_SESSION['admin_id']);
$admin_stmt->execute();
$admin_result = $admin_stmt->get_result();
$admin_data = $admin_result->fetch_assoc();
$admin_stmt->close();

// Merr cilësimet e ruajtura (nga sesioni për demonstrim)
$settings = $_SESSION['site_settings'] ?? [
    'site_name' => 'BujanocRaporton',
    'site_email' => 'info@bujanocraporton.com',
    'site_description' => 'Platforma e qytetarëve për raportimin e problemeve në Bujanoc',
    'items_per_page' => 15,
    'default_priority' => 'medium',
    'enable_registration' => 1,
    'require_email_verification' => 1,
    'maintenance_mode' => 0
];

// Statistikat e fundit për admin
$admin_activity_query = "
    SELECT 
        (SELECT COUNT(*) FROM reports) as total_reports,
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM admins) as total_admins,
        (SELECT COUNT(*) FROM reports WHERE report_date >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as reports_last_24h,
        (SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)) as users_last_24h
";
$activity_result = $conn->query($admin_activity_query);
$activity_stats = $activity_result->fetch_assoc();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cilësimet - BujanocRaporton</title>
    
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
        
        /* Settings Cards */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }
        
        .settings-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
        }
        
        .settings-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .card-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .card-header i {
            font-size: 1.8rem;
            opacity: 0.9;
        }
        
        .card-header h3 {
            margin: 0;
            font-size: 1.3rem;
            font-weight: 600;
        }
        
        .card-body {
            padding: 25px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            font-weight: 500;
            color: var(--dark-color);
            margin-bottom: 8px;
            display: block;
        }
        
        .form-control, .form-select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            transition: var(--transition);
            font-size: 0.95rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67,97,238,0.1);
            outline: none;
        }
        
        .form-control.is-invalid {
            border-color: var(--danger-color);
        }
        
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .input-group .form-control {
            padding-right: 45px;
        }
        
        .input-group .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #64748b;
            transition: var(--transition);
        }
        
        .input-group .toggle-password:hover {
            color: var(--primary-color);
        }
        
        .form-check {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .form-check-input {
            width: 20px;
            height: 20px;
            margin-right: 12px;
            cursor: pointer;
            accent-color: var(--primary-color);
        }
        
        .form-check-label {
            cursor: pointer;
            color: var(--dark-color);
        }
        
        .btn-save {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: var(--transition);
            width: 100%;
            margin-top: 10px;
        }
        
        .btn-save:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(67,97,238,0.4);
        }
        
        .btn-save:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: var(--dark-color);
            border: none;
            padding: 12px 25px;
            border-radius: 30px;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .btn-secondary:hover {
            background: #cbd5e1;
        }
        
        /* Info Box */
        .info-box {
            background: #f8fafc;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            border-left: 4px solid var(--info-color);
        }
        
        .info-box i {
            color: var(--info-color);
            margin-right: 10px;
        }
        
        .info-box p {
            margin: 0;
            color: #475569;
            font-size: 0.9rem;
        }
        
        /* Activity Stats */
        .activity-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        
        .activity-stat {
            background: #f8fafc;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
        }
        
        .activity-stat .value {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .activity-stat .label {
            font-size: 0.8rem;
            color: #64748b;
        }
        
        /* Alert */
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
            border: none;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: #dcfce7;
            color: #16a34a;
        }
        
        .alert-danger {
            background: #fee2e2;
            color: #dc2626;
        }
        
        .alert i {
            font-size: 1.2rem;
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
            
            .settings-grid {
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
                <div class="user-name"><?php echo htmlspecialchars($admin_data['full_name']); ?></div>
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
                <a class="nav-link active" href="settings.php">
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
                    <i class="fas fa-cog"></i>
                    Cilësimet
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
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <!-- Settings Grid -->
        <div class="settings-grid">
            <!-- Profili im -->
            <div class="settings-card">
                <div class="card-header">
                    <i class="fas fa-user-circle"></i>
                    <h3>Profili im</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="profileForm">
                        <input type="hidden" name="action" value="update_profile">
                        
                        <div class="form-group">
                            <label class="form-label">Emri i plotë</label>
                            <input type="text" class="form-control" name="full_name" 
                                   value="<?php echo htmlspecialchars($admin_data['full_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email" 
                                   value="<?php echo htmlspecialchars($admin_data['email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?php echo htmlspecialchars($admin_data['username']); ?>" disabled>
                            <small class="text-muted">Username nuk mund të ndryshohet</small>
                        </div>
                        
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i>
                            Ruaj ndryshimet
                        </button>
                    </form>
                    
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <p>Email-i përdoret për njoftime dhe rikuperim të llogarisë.</p>
                    </div>
                </div>
            </div>

            <!-- Ndrysho fjalëkalimin -->
            <div class="settings-card">
                <div class="card-header">
                    <i class="fas fa-key"></i>
                    <h3>Ndrysho fjalëkalimin</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="passwordForm">
                        <input type="hidden" name="action" value="change_password">
                        
                        <div class="form-group">
                            <label class="form-label">Fjalëkalimi aktual</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="current_password" id="current_password" required>
                                <span class="toggle-password" onclick="togglePassword('current_password')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Fjalëkalimi i ri</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="new_password" id="new_password" required>
                                <span class="toggle-password" onclick="togglePassword('new_password')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                            <small class="text-muted">Minimumi 8 karaktere</small>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Konfirmo fjalëkalimin e ri</label>
                            <div class="input-group">
                                <input type="password" class="form-control" name="confirm_password" id="confirm_password" required>
                                <span class="toggle-password" onclick="togglePassword('confirm_password')">
                                    <i class="fas fa-eye"></i>
                                </span>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn-save" <?php echo !$is_super_admin ? 'disabled' : ''; ?>>
                            <i class="fas fa-sync-alt"></i>
                            Ndrysho fjalëkalimin
                        </button>
                        
                        <?php if (!$is_super_admin): ?>
                            <div class="info-box mt-3">
                                <i class="fas fa-exclamation-triangle text-warning"></i>
                                <p>Vetëm Super Administratorët mund të ndryshojnë fjalëkalimin.</p>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Cilësimet e përgjithshme (vetëm super_admin) -->
            <?php if ($is_super_admin): ?>
            <div class="settings-card">
                <div class="card-header">
                    <i class="fas fa-globe"></i>
                    <h3>Cilësimet e përgjithshme</h3>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="settingsForm">
                        <input type="hidden" name="action" value="save_settings">
                        
                        <div class="form-group">
                            <label class="form-label">Emri i faqes</label>
                            <input type="text" class="form-control" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Email i faqes</label>
                            <input type="email" class="form-control" name="site_email" value="<?php echo htmlspecialchars($settings['site_email']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Përshkrimi i faqes</label>
                            <textarea class="form-control" name="site_description" rows="3"><?php echo htmlspecialchars($settings['site_description']); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Raporte për faqe</label>
                                    <select class="form-select" name="items_per_page">
                                        <option value="10" <?php echo $settings['items_per_page'] == 10 ? 'selected' : ''; ?>>10</option>
                                        <option value="15" <?php echo $settings['items_per_page'] == 15 ? 'selected' : ''; ?>>15</option>
                                        <option value="20" <?php echo $settings['items_per_page'] == 20 ? 'selected' : ''; ?>>20</option>
                                        <option value="25" <?php echo $settings['items_per_page'] == 25 ? 'selected' : ''; ?>>25</option>
                                        <option value="50" <?php echo $settings['items_per_page'] == 50 ? 'selected' : ''; ?>>50</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label">Prioriteti default</label>
                                    <select class="form-select" name="default_priority">
                                        <option value="low" <?php echo $settings['default_priority'] == 'low' ? 'selected' : ''; ?>>I ulët</option>
                                        <option value="medium" <?php echo $settings['default_priority'] == 'medium' ? 'selected' : ''; ?>>Mesatar</option>
                                        <option value="high" <?php echo $settings['default_priority'] == 'high' ? 'selected' : ''; ?>>I lartë</option>
                                        <option value="urgent" <?php echo $settings['default_priority'] == 'urgent' ? 'selected' : ''; ?>>Urgjent</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="enable_registration" id="enable_registration" 
                                   <?php echo $settings['enable_registration'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="enable_registration">
                                Lejo regjistrimin e përdoruesve të rinj
                            </label>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="require_email_verification" id="require_email_verification" 
                                   <?php echo $settings['require_email_verification'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="require_email_verification">
                                Kërko verifikim të email-it
                            </label>
                        </div>
                        
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="maintenance_mode" id="maintenance_mode" 
                                   <?php echo $settings['maintenance_mode'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="maintenance_mode" class="text-danger">
                                <i class="fas fa-exclamation-triangle"></i> Modaliteti i mirëmbajtjes
                            </label>
                        </div>
                        
                        <button type="submit" class="btn-save">
                            <i class="fas fa-save"></i>
                            Ruaj cilësimet
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- Aktiviteti i fundit -->
            <div class="settings-card">
                <div class="card-header">
                    <i class="fas fa-chart-line"></i>
                    <h3>Aktiviteti i fundit</h3>
                </div>
                <div class="card-body">
                    <div class="activity-stats">
                        <div class="activity-stat">
                            <div class="value"><?php echo $activity_stats['reports_last_24h'] ?? 0; ?></div>
                            <div class="label">Raporte (24h)</div>
                        </div>
                        <div class="activity-stat">
                            <div class="value"><?php echo $activity_stats['users_last_24h'] ?? 0; ?></div>
                            <div class="label">Përdorues (24h)</div>
                        </div>
                        <div class="activity-stat">
                            <div class="value"><?php echo $activity_stats['total_reports'] ?? 0; ?></div>
                            <div class="label">Gjithsej raporte</div>
                        </div>
                        <div class="activity-stat">
                            <div class="value"><?php echo $activity_stats['total_users'] ?? 0; ?></div>
                            <div class="label">Gjithsej përdorues</div>
                        </div>
                    </div>
                    
                    <div class="info-box mt-3">
                        <i class="fas fa-clock"></i>
                        <p>Hyrja juaj e fundit: <strong><?php echo date('d.m.Y H:i', strtotime($admin_data['last_login'] ?? 'now')); ?></strong></p>
                    </div>
                    
                    <div class="info-box mt-3">
                        <i class="fas fa-calendar-alt"></i>
                        <p>Llogaria e krijuar më: <strong><?php echo date('d.m.Y', strtotime($admin_data['created_at'])); ?></strong></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Butonat e veprimit -->
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button class="btn-secondary" onclick="window.location.href='dashboard.php'">
                <i class="fas fa-arrow-left me-2"></i>
                Kthehu në Dashboard
            </button>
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
    
    // Toggle password visibility
    function togglePassword(inputId) {
        const input = document.getElementById(inputId);
        const icon = event.currentTarget.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    
    // Validimi i formës së fjalëkalimit
    document.getElementById('passwordForm')?.addEventListener('submit', function(e) {
        const newPass = document.getElementById('new_password').value;
        const confirmPass = document.getElementById('confirm_password').value;
        
        if (newPass !== confirmPass) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Gabim!',
                text: 'Fjalëkalimet e reja nuk përputhen.'
            });
        } else if (newPass.length < 8) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Gabim!',
                text: 'Fjalëkalimi i ri duhet të ketë të paktën 8 karaktere.'
            });
        }
    });
    
    // Konfirmim për modalitetin e mirëmbajtjes
    document.getElementById('settingsForm')?.addEventListener('submit', function(e) {
        const maintenanceMode = document.getElementById('maintenance_mode');
        
        if (maintenanceMode.checked) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Aktivizo modalitetin e mirëmbajtjes?',
                text: 'Kur modaliteti i mirëmbajtjes është aktiv, përdoruesit nuk mund të qasen në faqe.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Po, aktivizo!',
                cancelButtonText: 'Anulo'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('loadingOverlay').classList.add('show');
                    setTimeout(() => {
                        e.target.submit();
                    }, 500);
                }
            });
        }
    });
    
    // Konfirmim për ndryshime të mëdha
    document.querySelectorAll('.btn-save').forEach(button => {
        button.addEventListener('click', function(e) {
            if (this.form && !this.form.hasAttribute('data-confirmed')) {
                e.preventDefault();
                
                Swal.fire({
                    title: 'Ruaj ndryshimet?',
                    text: 'A jeni i sigurt që doni të ruani këto ndryshime?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#4361ee',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Po, ruaji!',
                    cancelButtonText: 'Anulo'
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('loadingOverlay').classList.add('show');
                        this.form.setAttribute('data-confirmed', 'true');
                        this.form.submit();
                    }
                });
            }
        });
    });
    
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