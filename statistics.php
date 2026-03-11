<?php
require_once 'auth_check.php';
require_once '../config/database.php';

$conn = getDBConnection();

// Statistikat e përgjithshme
$general_stats = [];

// 1. Statistikat e raporteve
$reports_stats_query = "
    SELECT 
        COUNT(*) as total_reports,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_reports,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_reports,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_reports,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_reports,
        SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent_reports,
        SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high_reports,
        SUM(CASE WHEN priority = 'medium' THEN 1 ELSE 0 END) as medium_reports,
        SUM(CASE WHEN priority = 'low' THEN 1 ELSE 0 END) as low_reports,
        COUNT(DISTINCT user_id) as unique_reporters,
        COUNT(DISTINCT category_id) as categories_used,
        AVG(LENGTH(description)) as avg_description_length,
        MIN(report_date) as first_report,
        MAX(report_date) as last_report
    FROM reports
    WHERE status != 'deleted'
";
$reports_stats_result = $conn->query($reports_stats_query);
$general_stats['reports'] = $reports_stats_result->fetch_assoc();

// 2. Statistikat e përdoruesve
$users_stats_query = "
    SELECT 
        COUNT(*) as total_users,
        SUM(CASE WHEN user_type = 'citizen' THEN 1 ELSE 0 END) as citizens,
        SUM(CASE WHEN user_type = 'employee' THEN 1 ELSE 0 END) as employees,
        SUM(CASE WHEN user_type = 'admin' THEN 1 ELSE 0 END) as admins,
        SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
        SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users,
        COUNT(DISTINCT DATE(created_at)) as registration_days,
        MIN(created_at) as first_user,
        MAX(created_at) as last_user,
        AVG(TIMESTAMPDIFF(DAY, created_at, NOW())) as avg_account_age_days
    FROM users
";
$users_stats_result = $conn->query($users_stats_query);
$general_stats['users'] = $users_stats_result->fetch_assoc();

// 3. Statistikat e kategorive
$categories_stats_query = "
    SELECT 
        COUNT(*) as total_categories,
        SUM((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as total_reports_in_categories,
        AVG((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as avg_reports_per_category,
        MAX((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as max_reports_in_category,
        MIN((SELECT COUNT(*) FROM reports WHERE category_id = categories.id)) as min_reports_in_category,
        COUNT(DISTINCT icon) as unique_icons
    FROM categories
";
$categories_stats_result = $conn->query($categories_stats_query);
$general_stats['categories'] = $categories_stats_result->fetch_assoc();

// 4. Statistikat e departamenteve
$departments_stats_query = "
    SELECT 
        COUNT(*) as total_departments,
        SUM((SELECT COUNT(*) FROM report_departments WHERE department_id = departments.id)) as total_assignments,
        AVG((SELECT COUNT(*) FROM report_departments WHERE department_id = departments.id)) as avg_assignments_per_dept,
        MAX((SELECT COUNT(*) FROM report_departments WHERE department_id = departments.id)) as max_assignments,
        COUNT(DISTINCT email) as depts_with_email,
        COUNT(DISTINCT phone) as depts_with_phone
    FROM departments
";
$departments_stats_result = $conn->query($departments_stats_query);
$general_stats['departments'] = $departments_stats_result->fetch_assoc();

// 5. Statistikat e votave dhe komenteve
$engagement_stats_query = "
    SELECT 
        (SELECT COUNT(*) FROM report_votes) as total_votes,
        (SELECT COUNT(*) FROM report_votes WHERE vote_type = 'upvote') as upvotes,
        (SELECT COUNT(*) FROM report_votes WHERE vote_type = 'downvote') as downvotes,
        (SELECT COUNT(*) FROM report_updates) as total_comments,
        (SELECT COUNT(*) FROM report_updates WHERE update_type = 'comment') as regular_comments,
        (SELECT COUNT(*) FROM report_updates WHERE update_type = 'status_update') as status_updates,
        (SELECT COUNT(DISTINCT user_id) FROM report_votes) as users_who_voted,
        (SELECT COUNT(DISTINCT user_id) FROM report_updates) as users_who_commented,
        (SELECT COUNT(*) FROM report_images) as total_images
";
$engagement_stats_result = $conn->query($engagement_stats_query);
$general_stats['engagement'] = $engagement_stats_result->fetch_assoc();

// 6. Trendi ditor për 30 ditët e fundit
$daily_trend_query = "
    SELECT 
        DATE(report_date) as date,
        COUNT(*) as report_count,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
        SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent_count
    FROM reports
    WHERE report_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)
    GROUP BY DATE(report_date)
    ORDER BY date DESC
";
$daily_trend_result = $conn->query($daily_trend_query);

// 7. Kategoritë më të përdorura
$top_categories_query = "
    SELECT 
        c.id,
        c.name,
        c.color,
        c.icon,
        COUNT(r.id) as report_count,
        SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN r.status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
        ROUND(COUNT(r.id) * 100.0 / (SELECT COUNT(*) FROM reports), 2) as percentage
    FROM categories c
    LEFT JOIN reports r ON c.id = r.category_id
    GROUP BY c.id
    ORDER BY report_count DESC
    LIMIT 10
";
$top_categories_result = $conn->query($top_categories_query);

// 8. Departamentet më aktive
$top_departments_query = "
    SELECT 
        d.id,
        d.name,
        COUNT(rd.report_id) as assignment_count,
        COUNT(DISTINCT rd.report_id) as unique_reports,
        SUM(CASE WHEN r.status = 'pending' THEN 1 ELSE 0 END) as pending_reports,
        SUM(CASE WHEN r.status = 'resolved' THEN 1 ELSE 0 END) as resolved_reports
    FROM departments d
    LEFT JOIN report_departments rd ON d.id = rd.department_id
    LEFT JOIN reports r ON rd.report_id = r.id
    GROUP BY d.id
    ORDER BY assignment_count DESC
    LIMIT 10
";
$top_departments_result = $conn->query($top_departments_query);

// 9. Përdoruesit më aktivë
$top_users_query = "
    SELECT 
        u.id,
        u.username,
        u.full_name,
        u.created_at,
        COUNT(r.id) as report_count,
        SUM(CASE WHEN r.status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
        (SELECT COUNT(*) FROM report_votes WHERE user_id = u.id) as vote_count,
        (SELECT COUNT(*) FROM report_updates WHERE user_id = u.id) as comment_count
    FROM users u
    LEFT JOIN reports r ON u.id = r.user_id
    GROUP BY u.id
    ORDER BY report_count DESC
    LIMIT 10
";
$top_users_result = $conn->query($top_users_query);

// 10. Statistikat sipas muajve (12 muajt e fundit)
$monthly_stats_query = "
    SELECT 
        DATE_FORMAT(report_date, '%Y-%m') as month,
        COUNT(*) as report_count,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count,
        SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent_count,
        COUNT(DISTINCT user_id) as unique_users
    FROM reports
    WHERE report_date >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(report_date, '%Y-%m')
    ORDER BY month DESC
";
$monthly_stats_result = $conn->query($monthly_stats_query);

// 11. Performanca e zgjidhjes (koha mesatare)
$resolution_time_query = "
    SELECT 
        AVG(TIMESTAMPDIFF(HOUR, report_date, resolved_date)) as avg_resolution_hours,
        MIN(TIMESTAMPDIFF(HOUR, report_date, resolved_date)) as min_resolution_hours,
        MAX(TIMESTAMPDIFF(HOUR, report_date, resolved_date)) as max_resolution_hours,
        SUM(CASE WHEN TIMESTAMPDIFF(HOUR, report_date, resolved_date) <= 24 THEN 1 ELSE 0 END) as resolved_within_24h,
        SUM(CASE WHEN TIMESTAMPDIFF(HOUR, report_date, resolved_date) <= 48 THEN 1 ELSE 0 END) as resolved_within_48h,
        SUM(CASE WHEN TIMESTAMPDIFF(HOUR, report_date, resolved_date) <= 72 THEN 1 ELSE 0 END) as resolved_within_72h
    FROM reports
    WHERE status = 'resolved' AND resolved_date IS NOT NULL
";
$resolution_time_result = $conn->query($resolution_time_query);
$resolution_stats = $resolution_time_result->fetch_assoc();

// 12. Statistikat për raportet e papërfunduara
$unresolved_stats_query = "
    SELECT 
        COUNT(*) as total_unresolved,
        SUM(CASE WHEN report_date < DATE_SUB(NOW(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) as older_than_7_days,
        SUM(CASE WHEN report_date < DATE_SUB(NOW(), INTERVAL 30 DAY) THEN 1 ELSE 0 END) as older_than_30_days,
        AVG(TIMESTAMPDIFF(DAY, report_date, NOW())) as avg_waiting_days
    FROM reports
    WHERE status IN ('pending', 'in_progress')
";
$unresolved_stats_result = $conn->query($unresolved_stats_query);
$unresolved_stats = $unresolved_stats_result->fetch_assoc();

closeDBConnection($conn);

// Funksione ndihmëse
function formatNumber($number) {
    return number_format($number, 0, ',', '.');
}

function formatPercentage($value, $total) {
    if ($total == 0) return '0%';
    return round(($value / $total) * 100, 1) . '%';
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'tani pak';
    if ($diff < 3600) return floor($diff / 60) . ' minuta më parë';
    if ($diff < 86400) return floor($diff / 3600) . ' orë më parë';
    if ($diff < 2592000) return floor($diff / 86400) . ' ditë më parë';
    return date('d.m.Y', $time);
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistikat - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- ApexCharts -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/apexcharts/dist/apexcharts.css">
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    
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
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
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
        
        /* Charts Container */
        .chart-container {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .chart-title {
            font-size: 1.2rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .chart-title i {
            color: var(--primary-color);
        }
        
        .chart-body {
            height: 350px;
            position: relative;
        }
        
        /* Tables */
        .table-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }
        
        .table-title {
            font-size: 1.2rem;
            color: var(--dark-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .table-title i {
            color: var(--primary-color);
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
            padding: 12px 10px;
            border-color: #e2e8f0;
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .badge-primary { background: #dbeafe; color: #2563eb; }
        .badge-success { background: #dcfce7; color: #16a34a; }
        .badge-warning { background: #fef9c3; color: #854d0e; }
        .badge-danger { background: #fee2e2; color: #dc2626; }
        .badge-info { background: #cffafe; color: #0891b2; }
        
        .progress {
            height: 8px;
            border-radius: 4px;
            background: #e2e8f0;
            margin: 5px 0;
        }
        
        .progress-bar {
            background: linear-gradient(90deg, var(--primary-color), var(--info-color));
            border-radius: 4px;
        }
        
        /* Summary Cards */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            box-shadow: var(--shadow);
        }
        
        .summary-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .summary-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .summary-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark-color);
        }
        
        .summary-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .summary-label {
            color: #64748b;
        }
        
        .summary-value {
            font-weight: 600;
            color: var(--dark-color);
        }
        
        /* Time Filter */
        .time-filter {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .time-filter .btn {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
        }
        
        .btn-outline-primary {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }
        
        .btn-outline-primary:hover,
        .btn-outline-primary.active {
            background: var(--primary-color);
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
            
            .chart-body {
                height: 300px;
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
                <a class="nav-link active" href="statistics.php">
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
                    <i class="fas fa-chart-bar"></i>
                    Statistikat e Sistemit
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

        <!-- Statistics Overview -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-value"><?php echo formatNumber($general_stats['reports']['total_reports'] ?? 0); ?></div>
                <div class="stat-label">Raporte Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-calendar"></i> 
                    Nga <?php echo date('d.m.Y', strtotime($general_stats['reports']['first_report'] ?? 'now')); ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo formatNumber($general_stats['users']['total_users'] ?? 0); ?></div>
                <div class="stat-label">Përdorues Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-user-check"></i> 
                    <?php echo $general_stats['users']['active_users'] ?? 0; ?> aktivë
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                <div class="stat-value"><?php echo formatNumber($general_stats['reports']['resolved_reports'] ?? 0); ?></div>
                <div class="stat-label">Raporte të Zgjidhura</div>
                <div class="stat-trend">
                    <i class="fas fa-percent"></i> 
                    <?php echo formatPercentage($general_stats['reports']['resolved_reports'] ?? 0, $general_stats['reports']['total_reports'] ?? 1); ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-value"><?php echo round($unresolved_stats['avg_waiting_days'] ?? 0, 1); ?></div>
                <div class="stat-label">Ditë Mesatare Pritje</div>
                <div class="stat-trend">
                    <i class="fas fa-hourglass-half"></i> 
                    <?php echo $unresolved_stats['total_unresolved'] ?? 0; ?> në pritje
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-tags"></i></div>
                <div class="stat-value"><?php echo $general_stats['categories']['total_categories'] ?? 0; ?></div>
                <div class="stat-label">Kategori</div>
                <div class="stat-trend">
                    <i class="fas fa-chart-line"></i> 
                    <?php echo $general_stats['categories']['total_reports_in_categories'] ?? 0; ?> raporte
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-building"></i></div>
                <div class="stat-value"><?php echo $general_stats['departments']['total_departments'] ?? 0; ?></div>
                <div class="stat-label">Departamente</div>
                <div class="stat-trend">
                    <i class="fas fa-tasks"></i> 
                    <?php echo $general_stats['departments']['total_assignments'] ?? 0; ?> caktime
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-thumbs-up"></i></div>
                <div class="stat-value"><?php echo formatNumber($general_stats['engagement']['total_votes'] ?? 0); ?></div>
                <div class="stat-label">Vota Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-arrow-up text-success"></i> <?php echo $general_stats['engagement']['upvotes'] ?? 0; ?> 
                    <i class="fas fa-arrow-down text-danger ms-2"></i> <?php echo $general_stats['engagement']['downvotes'] ?? 0; ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-comments"></i></div>
                <div class="stat-value"><?php echo formatNumber($general_stats['engagement']['total_comments'] ?? 0); ?></div>
                <div class="stat-label">Komente Gjithsej</div>
                <div class="stat-trend">
                    <i class="fas fa-users"></i> 
                    <?php echo $general_stats['engagement']['users_who_commented'] ?? 0; ?> përdorues
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-header">
                    <div class="summary-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div class="summary-title">Shpërndarja e Raporteve</div>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-warning me-2"></i>Në Pritje</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['pending_reports'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-info me-2"></i>Në Progres</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['in_progress_reports'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-success me-2"></i>Të Zgjidhura</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['resolved_reports'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-danger me-2"></i>Refuzuara</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['rejected_reports'] ?? 0); ?></span>
                </div>
                <div class="mt-3">
                    <div class="progress">
                        <?php 
                        $total = $general_stats['reports']['total_reports'] ?? 1;
                        $resolved_percent = round(($general_stats['reports']['resolved_reports'] ?? 0) * 100 / $total);
                        $progress_percent = $resolved_percent;
                        ?>
                        <div class="progress-bar" style="width: <?php echo $progress_percent; ?>%;"></div>
                    </div>
                    <small class="text-muted"><?php echo $progress_percent; ?>% e raporteve të zgjidhura</small>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-header">
                    <div class="summary-icon">
                        <i class="fas fa-thermometer-half"></i>
                    </div>
                    <div class="summary-title">Prioriteti i Raporteve</div>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-danger me-2"></i>Urgjente</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['urgent_reports'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-warning me-2"></i>Të Larta</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['high_reports'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-primary me-2"></i>Mesatare</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['medium_reports'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-circle text-success me-2"></i>Të Ulëta</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['reports']['low_reports'] ?? 0); ?></span>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-1">
                        <small>Urgjente</small>
                        <small><?php echo formatPercentage($general_stats['reports']['urgent_reports'] ?? 0, $total); ?></small>
                    </div>
                    <div class="progress">
                        <div class="progress-bar bg-danger" style="width: <?php echo formatPercentage($general_stats['reports']['urgent_reports'] ?? 0, $total); ?>;"></div>
                    </div>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-header">
                    <div class="summary-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="summary-title">Koha e Zgjidhjes</div>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Mesatarisht</span>
                    <span class="summary-value"><?php echo round($resolution_stats['avg_resolution_hours'] ?? 0); ?> orë</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Më shpejt</span>
                    <span class="summary-value"><?php echo round($resolution_stats['min_resolution_hours'] ?? 0); ?> orë</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Më gjatë</span>
                    <span class="summary-value"><?php echo round($resolution_stats['max_resolution_hours'] ?? 0); ?> orë</span>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between mb-1">
                        <small>24 orë</small>
                        <small><?php echo $resolution_stats['resolved_within_24h'] ?? 0; ?> raporte</small>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <small>48 orë</small>
                        <small><?php echo $resolution_stats['resolved_within_48h'] ?? 0; ?> raporte</small>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <small>72 orë</small>
                        <small><?php echo $resolution_stats['resolved_within_72h'] ?? 0; ?> raporte</small>
                    </div>
                </div>
            </div>

            <div class="summary-card">
                <div class="summary-header">
                    <div class="summary-icon">
                        <i class="fas fa-user-friends"></i>
                    </div>
                    <div class="summary-title">Përdoruesit</div>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-user me-2"></i>Qytetarë</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['users']['citizens'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-user-tie me-2"></i>Punonjës</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['users']['employees'] ?? 0); ?></span>
                </div>
                <div class="summary-item">
                    <span class="summary-label"><i class="fas fa-user-shield me-2"></i>Admin</span>
                    <span class="summary-value"><?php echo formatNumber($general_stats['users']['admins'] ?? 0); ?></span>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between">
                        <small>Anëtarësimi mesatar</small>
                        <small><?php echo round($general_stats['users']['avg_account_age_days'] ?? 0); ?> ditë</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daily Trend Chart -->
        <div class="chart-container">
            <div class="chart-header">
                <h5 class="chart-title">
                    <i class="fas fa-chart-line"></i>
                    Trendi Ditor (30 ditët e fundit)
                </h5>
                <div class="time-filter">
                    <button class="btn btn-sm btn-outline-primary active" data-range="30">30 ditë</button>
                    <button class="btn btn-sm btn-outline-primary" data-range="90">90 ditë</button>
                    <button class="btn btn-sm btn-outline-primary" data-range="365">1 vit</button>
                </div>
            </div>
            <div class="chart-body">
                <canvas id="dailyTrendChart"></canvas>
            </div>
        </div>

        <!-- Monthly Stats Chart -->
        <div class="row">
            <div class="col-lg-6">
                <div class="chart-container">
                    <div class="chart-header">
                        <h5 class="chart-title">
                            <i class="fas fa-calendar-alt"></i>
                            Statistikat Mujore
                        </h5>
                    </div>
                    <div class="chart-body">
                        <canvas id="monthlyChart"></canvas>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="chart-container">
                    <div class="chart-header">
                        <h5 class="chart-title">
                            <i class="fas fa-chart-pie"></i>
                            Shpërndarja sipas Statusit
                        </h5>
                    </div>
                    <div class="chart-body">
                        <canvas id="statusPieChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Categories -->
        <div class="row">
            <div class="col-lg-6">
                <div class="table-card">
                    <h5 class="table-title">
                        <i class="fas fa-trophy"></i>
                        Kategoritë më Aktive
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Kategoria</th>
                                    <th>Raporte</th>
                                    <th>% e Totalit</th>
                                    <th>Të Zgjidhura</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $top_categories_result->data_seek(0);
                                while($cat = $top_categories_result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="badge me-2" style="background-color: <?php echo $cat['color']; ?>; width: 20px; height: 20px; border-radius: 4px;"></span>
                                            <i class="fas <?php echo $cat['icon']; ?> me-2" style="color: <?php echo $cat['color']; ?>;"></i>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </div>
                                    </td>
                                    <td><strong><?php echo $cat['report_count']; ?></strong></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="me-2"><?php echo $cat['percentage']; ?>%</span>
                                            <div class="progress flex-grow-1" style="height: 5px;">
                                                <div class="progress-bar" style="width: <?php echo $cat['percentage']; ?>%;"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-success"><?php echo $cat['resolved_count']; ?></span>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-6">
                <div class="table-card">
                    <h5 class="table-title">
                        <i class="fas fa-building"></i>
                        Departamentet më Aktive
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Departamenti</th>
                                    <th>Caktime</th>
                                    <th>Raporte Unike</th>
                                    <th>Në Pritje</th>
                                    <th>Të Zgjidhura</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $top_departments_result->data_seek(0);
                                while($dept = $top_departments_result->fetch_assoc()): 
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($dept['name']); ?></td>
                                    <td><strong><?php echo $dept['assignment_count']; ?></strong></td>
                                    <td><?php echo $dept['unique_reports']; ?></td>
                                    <td><span class="badge badge-warning"><?php echo $dept['pending_reports']; ?></span></td>
                                    <td><span class="badge badge-success"><?php echo $dept['resolved_reports']; ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Users -->
        <div class="table-card">
            <h5 class="table-title">
                <i class="fas fa-star"></i>
                Përdoruesit më Aktivë
            </h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Përdoruesi</th>
                            <th>Raporte</th>
                            <th>Të Zgjidhura</th>
                            <th>Vota</th>
                            <th>Komente</th>
                            <th>Anëtar që nga</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $top_users_result->data_seek(0);
                        $rank = 1;
                        while($user = $top_users_result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><span class="badge bg-<?php echo $rank == 1 ? 'warning' : ($rank == 2 ? 'secondary' : ($rank == 3 ? 'bronze' : 'light')); ?>">#<?php echo $rank++; ?></span></td>
                            <td>
                                <div>
                                    <strong><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></strong>
                                    <br>
                                    <small class="text-muted">@<?php echo htmlspecialchars($user['username']); ?></small>
                                </div>
                            </td>
                            <td><strong><?php echo $user['report_count']; ?></strong></td>
                            <td><span class="badge badge-success"><?php echo $user['resolved_count']; ?></span></td>
                            <td><?php echo $user['vote_count']; ?></td>
                            <td><?php echo $user['comment_count']; ?></td>
                            <td><?php echo date('d.m.Y', strtotime($user['created_at'])); ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Additional Stats -->
        <div class="row">
            <div class="col-md-4">
                <div class="summary-card">
                    <div class="summary-header">
                        <div class="summary-icon">
                            <i class="fas fa-camera"></i>
                        </div>
                        <div class="summary-title">Fotot</div>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Total foto të ngarkuara</span>
                        <span class="summary-value"><?php echo formatNumber($general_stats['engagement']['total_images'] ?? 0); ?></span>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="summary-card">
                    <div class="summary-header">
                        <div class="summary-icon">
                            <i class="fas fa-pencil-alt"></i>
                        </div>
                        <div class="summary-title">Përshkrimet</div>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Gjatësia mesatare</span>
                        <span class="summary-value"><?php echo round($general_stats['reports']['avg_description_length'] ?? 0); ?> karaktere</span>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="summary-card">
                    <div class="summary-header">
                        <div class="summary-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="summary-title">Raporte të Vonuara</div>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Më shumë se 7 ditë</span>
                        <span class="summary-value text-warning"><?php echo $unresolved_stats['older_than_7_days'] ?? 0; ?></span>
                    </div>
                    <div class="summary-item">
                        <span class="summary-label">Më shumë se 30 ditë</span>
                        <span class="summary-value text-danger"><?php echo $unresolved_stats['older_than_30_days'] ?? 0; ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Toggle sidebar
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('show');
    }
    
    // Daily Trend Chart
    const dailyCtx = document.getElementById('dailyTrendChart').getContext('2d');
    
    <?php 
    $daily_labels = [];
    $daily_reports = [];
    $daily_resolved = [];
    $daily_urgent = [];
    
    $daily_trend_result->data_seek(0);
    while($row = $daily_trend_result->fetch_assoc()) {
        $daily_labels[] = date('d.m', strtotime($row['date']));
        $daily_reports[] = $row['report_count'];
        $daily_resolved[] = $row['resolved_count'];
        $daily_urgent[] = $row['urgent_count'];
    }
    ?>
    
    new Chart(dailyCtx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_reverse($daily_labels)); ?>,
            datasets: [
                {
                    label: 'Raporte',
                    data: <?php echo json_encode(array_reverse($daily_reports)); ?>,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#4361ee',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                },
                {
                    label: 'Të Zgjidhura',
                    data: <?php echo json_encode(array_reverse($daily_resolved)); ?>,
                    borderColor: '#4ade80',
                    backgroundColor: 'rgba(74, 222, 128, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#4ade80',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                },
                {
                    label: 'Urgjente',
                    data: <?php echo json_encode(array_reverse($daily_urgent)); ?>,
                    borderColor: '#f87171',
                    backgroundColor: 'rgba(248, 113, 113, 0.1)',
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#f87171',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom'
                },
                tooltip: {
                    mode: 'index',
                    intersect: false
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
    
    // Monthly Chart
    const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
    
    <?php 
    $monthly_labels = [];
    $monthly_reports = [];
    $monthly_resolved = [];
    $monthly_users = [];
    
    $monthly_stats_result->data_seek(0);
    while($row = $monthly_stats_result->fetch_assoc()) {
        $monthly_labels[] = $row['month'];
        $monthly_reports[] = $row['report_count'];
        $monthly_resolved[] = $row['resolved_count'];
        $monthly_users[] = $row['unique_users'];
    }
    ?>
    
    new Chart(monthlyCtx, {
        type: 'bar',
        data: {
            labels: <?php echo json_encode(array_reverse($monthly_labels)); ?>,
            datasets: [
                {
                    label: 'Raporte',
                    data: <?php echo json_encode(array_reverse($monthly_reports)); ?>,
                    backgroundColor: '#4361ee',
                    borderRadius: 6
                },
                {
                    label: 'Të Zgjidhura',
                    data: <?php echo json_encode(array_reverse($monthly_resolved)); ?>,
                    backgroundColor: '#4ade80',
                    borderRadius: 6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'bottom'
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
    
    // Status Pie Chart
    const pieCtx = document.getElementById('statusPieChart').getContext('2d');
    
    new Chart(pieCtx, {
        type: 'doughnut',
        data: {
            labels: ['Në Pritje', 'Në Progres', 'Të Zgjidhura', 'Refuzuara'],
            datasets: [{
                data: [
                    <?php echo $general_stats['reports']['pending_reports'] ?? 0; ?>,
                    <?php echo $general_stats['reports']['in_progress_reports'] ?? 0; ?>,
                    <?php echo $general_stats['reports']['resolved_reports'] ?? 0; ?>,
                    <?php echo $general_stats['reports']['rejected_reports'] ?? 0; ?>
                ],
                backgroundColor: ['#fbbf24', '#4cc9f0', '#4ade80', '#f87171'],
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
                        padding: 20,
                        font: {
                            size: 12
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
        
        if (window.innerWidth <= 992 && toggleBtn) {
            if (!sidebar.contains(event.target) && !toggleBtn.contains(event.target) && sidebar.classList.contains('show')) {
                sidebar.classList.remove('show');
            }
        }
    });
    </script>
</body>
</html>