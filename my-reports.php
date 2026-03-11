<?php
session_start();
require_once '../config/database.php';

// Kontrollo nëse përdoruesi është i loguar
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=my-reports");
    exit();
}

$conn = getDBConnection();

// Merr ID-në e përdoruesit
$user_id = $_SESSION['user_id'];

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Merr numrin total të raporteve
$count_query = "SELECT COUNT(*) as total FROM reports WHERE user_id = ?";
$count_stmt = $conn->prepare($count_query);
$count_stmt->bind_param("i", $user_id);
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_records = $count_result->fetch_assoc()['total'];
$count_stmt->close();

$total_pages = ($limit > 0 && $total_records > 0) ? ceil($total_records / $limit) : 1;
if ($page > $total_pages) $page = $total_pages;

// Merr raportet
$reports = [];
if ($total_records > 0) {
    $reports_query = "SELECT r.*, c.name as category_name, c.icon as category_icon, c.color as category_color,
                      (SELECT COUNT(*) FROM report_images WHERE report_id = r.id) as image_count,
                      (SELECT COUNT(*) FROM report_votes WHERE report_id = r.id AND vote_type = 'upvote') as upvotes,
                      (SELECT COUNT(*) FROM report_votes WHERE report_id = r.id AND vote_type = 'downvote') as downvotes,
                      (SELECT COUNT(*) FROM report_updates WHERE report_id = r.id) as updates_count
                      FROM reports r
                      LEFT JOIN categories c ON r.category_id = c.id
                      WHERE r.user_id = ?
                      ORDER BY r.report_date DESC
                      LIMIT ? OFFSET ?";

    $reports_stmt = $conn->prepare($reports_query);
    $reports_stmt->bind_param("iii", $user_id, $limit, $offset);
    $reports_stmt->execute();
    $reports_result = $reports_stmt->get_result();
    
    while ($row = $reports_result->fetch_assoc()) {
        $reports[] = $row;
    }
    $reports_stmt->close();
}

// Merr statistikat
$stats = [
    'total_reports' => 0,
    'pending_reports' => 0,
    'in_progress_reports' => 0,
    'resolved_reports' => 0,
    'rejected_reports' => 0
];

$stats_query = "SELECT 
                COUNT(*) as total_reports,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_reports,
                COUNT(CASE WHEN status = 'in_progress' THEN 1 END) as in_progress_reports,
                COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_reports,
                COUNT(CASE WHEN status = 'rejected' THEN 1 END) as rejected_reports
                FROM reports 
                WHERE user_id = ?";

$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
if ($stats_row = $stats_result->fetch_assoc()) {
    $stats = array_merge($stats, $stats_row);
}
$stats_stmt->close();

closeDBConnection($conn);

// Funksione ndihmëse
function getStatusBadge($status) {
    $statuses = [
        'pending' => ['text' => 'Në Pritje', 'class' => 'warning', 'icon' => 'fa-clock', 'color' => '#f39c12'],
        'in_progress' => ['text' => 'Në Progres', 'class' => 'info', 'icon' => 'fa-spinner', 'color' => '#3498db'],
        'resolved' => ['text' => 'Zgjidhur', 'class' => 'success', 'icon' => 'fa-check-circle', 'color' => '#2ecc71'],
        'rejected' => ['text' => 'Refuzuar', 'class' => 'danger', 'icon' => 'fa-times-circle', 'color' => '#e74c3c']
    ];
    return $statuses[$status] ?? ['text' => 'Unknown', 'class' => 'secondary', 'icon' => 'fa-question', 'color' => '#95a5a6'];
}

function getPriorityBadge($priority) {
    $priorities = [
        'low' => ['text' => 'I ulët', 'class' => 'success', 'icon' => 'fa-thermometer-empty', 'color' => '#2ecc71'],
        'medium' => ['text' => 'Mesatar', 'class' => 'warning', 'icon' => 'fa-thermometer-half', 'color' => '#f39c12'],
        'high' => ['text' => 'I lartë', 'class' => 'danger', 'icon' => 'fa-thermometer-three-quarters', 'color' => '#e74c3c'],
        'urgent' => ['text' => 'Urgjent', 'class' => 'dark', 'icon' => 'fa-thermometer-full', 'color' => '#c0392b']
    ];
    return $priorities[$priority] ?? ['text' => 'Unknown', 'class' => 'secondary', 'icon' => 'fa-question', 'color' => '#95a5a6'];
}

function formatDate($date) {
    return date('d/m/Y H:i', strtotime($date));
}

function truncateText($text, $length = 100) {
    if (strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }
    return $text;
}

// Llogarit përqindjen e suksesit
$success_percentage = 0;
if ($stats['total_reports'] > 0) {
    $success_percentage = round(($stats['resolved_reports'] / $stats['total_reports']) * 100);
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raportet e Mia - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --success: #4cc9f0;
            --danger: #f72585;
            --warning: #f8961e;
            --dark: #1e2b3a;
            --light: #f8f9fa;
            --gray: #6c757d;
            --gradient: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            --shadow-sm: 0 2px 4px rgba(0,0,0,0.02);
            --shadow: 0 10px 30px rgba(0,0,0,0.08);
            --shadow-lg: 0 20px 40px rgba(0,0,0,0.12);
            --radius: 20px;
            --radius-sm: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
            min-height: 100vh;
            color: var(--dark);
        }

        /* Modern Navbar */
        .navbar-modern {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: var(--shadow-sm);
            border-bottom: 1px solid rgba(0,0,0,0.05);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            letter-spacing: -0.5px;
        }

        .nav-link {
            font-weight: 500;
            color: var(--dark) !important;
            padding: 0.5rem 1.2rem !important;
            border-radius: 50px;
            transition: var(--transition);
        }

        .nav-link:hover {
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary) !important;
        }

        .nav-link.active {
            background: var(--gradient);
            color: white !important;
        }

        /* Container */
        .modern-container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* Header Section */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 3rem;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .header-left {
            flex: 1;
        }

        .header-title {
            font-size: 2.5rem;
            font-weight: 800;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 0.5rem;
            letter-spacing: -1px;
        }

        .header-subtitle {
            color: var(--gray);
            font-size: 1rem;
            font-weight: 400;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .header-subtitle i {
            color: var(--primary);
        }

        .btn-primary-modern {
            background: var(--gradient);
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            text-decoration: none;
        }

        .btn-primary-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }

        .stat-card-modern {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid rgba(255,255,255,0.2);
            backdrop-filter: blur(10px);
            position: relative;
            overflow: hidden;
        }

        .stat-card-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient);
            opacity: 0;
            transition: var(--transition);
        }

        .stat-card-modern:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .stat-card-modern:hover::before {
            opacity: 1;
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1) 0%, rgba(63, 55, 201, 0.1) 100%);
            border-radius: 50px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: var(--primary);
        }

        .stat-content {
            flex: 1;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 0.3rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.9rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Filters */
        .filters-modern {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2.5rem;
            box-shadow: var(--shadow);
            border: 1px solid rgba(0,0,0,0.05);
        }

        .filters-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--dark);
        }

        .filter-group {
            margin-bottom: 1rem;
        }

        .filter-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--gray);
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-select-modern, .form-input-modern {
            width: 100%;
            padding: 0.8rem 1.2rem;
            border: 2px solid #e9ecef;
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            transition: var(--transition);
            background: white;
            cursor: pointer;
        }

        .form-select-modern:focus, .form-input-modern:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        /* Reports Grid */
        .reports-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .report-card-modern {
            background: white;
            border-radius: var(--radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid rgba(0,0,0,0.05);
            position: relative;
        }

        .report-card-modern:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .report-header {
            padding: 1.5rem 1.5rem 1rem 1.5rem;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
        }

        .report-id-badge {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1) 0%, rgba(63, 55, 201, 0.1) 100%);
            color: var(--primary);
            font-weight: 700;
            font-size: 0.9rem;
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .report-status {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .report-body {
            padding: 1.5rem;
        }

        .report-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 0.8rem;
            color: var(--dark);
            line-height: 1.4;
        }

        .report-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .meta-item i {
            color: var(--primary);
            font-size: 0.8rem;
        }

        .category-tag {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }

        .report-footer {
            padding: 1rem 1.5rem 1.5rem 1.5rem;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .report-stats {
            display: flex;
            gap: 1rem;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .stat-badge {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .stat-badge i {
            color: var(--primary);
        }

        .action-buttons-modern {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }

        .btn-action:hover {
            transform: translateY(-3px);
        }

        .btn-info { background: linear-gradient(135deg, #3498db, #2980b9); }
        .btn-warning { background: linear-gradient(135deg, #f39c12, #e67e22); }
        .btn-danger { background: linear-gradient(135deg, #e74c3c, #c0392b); }
        .btn-secondary { background: linear-gradient(135deg, #95a5a6, #7f8c8d); }

        /* Pagination */
        .pagination-modern {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }

        .page-link-modern {
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            background: white;
            color: var(--dark);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            box-shadow: var(--shadow-sm);
        }

        .page-link-modern:hover {
            background: var(--gradient);
            color: white;
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .page-link-modern.active {
            background: var(--gradient);
            color: white;
        }

        .page-link-modern.disabled {
            opacity: 0.5;
            pointer-events: none;
            background: #e9ecef;
        }

        /* Empty State */
        .empty-state-modern {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .empty-icon {
            font-size: 5rem;
            color: var(--primary);
            opacity: 0.3;
            margin-bottom: 1.5rem;
        }

        .empty-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1rem;
        }

        .empty-text {
            color: var(--gray);
            margin-bottom: 2rem;
            font-size: 1.1rem;
        }

        /* Quick Stats */
        .quick-stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
            margin-top: 3rem;
        }

        .quick-stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 1.5rem;
            box-shadow: var(--shadow);
        }

        .quick-stat-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--dark);
        }

        /* Animations */
        [data-aos] {
            pointer-events: none;
        }
        
        [data-aos].aos-animate {
            pointer-events: auto;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .modern-container {
                padding: 0 1rem;
            }

            .header-title {
                font-size: 2rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .reports-grid {
                grid-template-columns: 1fr;
            }

            .quick-stats-grid {
                grid-template-columns: 1fr;
            }

            .report-footer {
                flex-direction: column;
                align-items: flex-start;
            }

            .action-buttons-modern {
                width: 100%;
                justify-content: flex-end;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .btn-primary-modern {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <!-- Modern Navbar -->
    <nav class="navbar-modern">
        <div class="modern-container">
            <div class="d-flex justify-content-between align-items-center">
                <a class="navbar-brand" href="../index.php">
                    <i class="fas fa-flag me-2"></i>BujanocRaporton
                </a>
                <div class="d-flex gap-2">
                    <a href="../welocme2.php" class="nav-link">Kryefaqja</a>
                    <a href="new-report.php" class="nav-link">Raporto</a>
                    <a href="my-reports.php" class="nav-link active">Raportet e Mia</a>
                    <a href="../pages/logout.php" class="nav-link">Dil</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="modern-container">
        <!-- Page Header -->
        <div class="page-header" data-aos="fade-up">
            <div class="header-left">
                <h1 class="header-title">
                    <i class="fas fa-file-alt me-3"></i>Raportet e Mia
                </h1>
                <p class="header-subtitle">
                    <i class="fas fa-info-circle"></i>
                    Shiko dhe menaxho të gjitha raportet që ke dërguar
                </p>
            </div>
            <a href="new-report.php" class="btn-primary-modern">
                <i class="fas fa-plus-circle"></i>
                <span>Raporto Problem të Ri</span>
                <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <!-- Statistics -->
        <div class="stats-grid" data-aos="fade-up" data-aos-delay="100">
            <div class="stat-card-modern">
                <div class="stat-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['total_reports']; ?></div>
                    <div class="stat-label">Total Raporte</div>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['pending_reports']; ?></div>
                    <div class="stat-label">Në Pritje</div>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon">
                    <i class="fas fa-spinner"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['in_progress_reports']; ?></div>
                    <div class="stat-label">Në Progres</div>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['resolved_reports']; ?></div>
                    <div class="stat-label">Zgjidhur</div>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $stats['rejected_reports']; ?></div>
                    <div class="stat-label">Refuzuar</div>
                </div>
            </div>
            
            <div class="stat-card-modern">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?php echo $success_percentage; ?>%</div>
                    <div class="stat-label">Sukses</div>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-modern" data-aos="fade-up" data-aos-delay="150">
            <h5 class="filters-title">
                <i class="fas fa-filter"></i>
                Filtro Raportet
            </h5>
            <form method="GET" class="row g-4">
                <div class="col-md-3">
                    <div class="filter-group">
                        <label class="filter-label">Statusi</label>
                        <select class="form-select-modern" name="status" onchange="this.form.submit()">
                            <option value="">Të gjitha</option>
                            <option value="pending" <?php echo isset($_GET['status']) && $_GET['status'] == 'pending' ? 'selected' : ''; ?>>Në Pritje</option>
                            <option value="in_progress" <?php echo isset($_GET['status']) && $_GET['status'] == 'in_progress' ? 'selected' : ''; ?>>Në Progres</option>
                            <option value="resolved" <?php echo isset($_GET['status']) && $_GET['status'] == 'resolved' ? 'selected' : ''; ?>>Zgjidhur</option>
                            <option value="rejected" <?php echo isset($_GET['status']) && $_GET['status'] == 'rejected' ? 'selected' : ''; ?>>Refuzuar</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="filter-group">
                        <label class="filter-label">Prioriteti</label>
                        <select class="form-select-modern" name="priority" onchange="this.form.submit()">
                            <option value="">Të gjitha</option>
                            <option value="low" <?php echo isset($_GET['priority']) && $_GET['priority'] == 'low' ? 'selected' : ''; ?>>I ulët</option>
                            <option value="medium" <?php echo isset($_GET['priority']) && $_GET['priority'] == 'medium' ? 'selected' : ''; ?>>Mesatar</option>
                            <option value="high" <?php echo isset($_GET['priority']) && $_GET['priority'] == 'high' ? 'selected' : ''; ?>>I lartë</option>
                            <option value="urgent" <?php echo isset($_GET['priority']) && $_GET['priority'] == 'urgent' ? 'selected' : ''; ?>>Urgjent</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="filter-group">
                        <label class="filter-label">Data nga</label>
                        <input type="date" class="form-input-modern" name="date_from" 
                               value="<?php echo isset($_GET['date_from']) ? $_GET['date_from'] : ''; ?>" 
                               onchange="this.form.submit()">
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="filter-group">
                        <label class="filter-label">Data deri</label>
                        <input type="date" class="form-input-modern" name="date_to" 
                               value="<?php echo isset($_GET['date_to']) ? $_GET['date_to'] : ''; ?>" 
                               onchange="this.form.submit()">
                    </div>
                </div>
            </form>
        </div>

        <!-- Reports Grid -->
        <?php if (count($reports) > 0): ?>
            <div class="reports-grid" data-aos="fade-up" data-aos-delay="200">
                <?php foreach ($reports as $index => $report): 
                    $status = getStatusBadge($report['status']);
                    $priority = getPriorityBadge($report['priority']);
                ?>
                    <div class="report-card-modern" data-aos="fade-up" data-aos-delay="<?php echo $index * 50; ?>">
                        <div class="report-header">
                            <span class="report-id-badge">
                                <i class="fas fa-hashtag"></i> #<?php echo $report['id']; ?>
                            </span>
                            <span class="report-status" style="background: <?php echo $status['color']; ?>20; color: <?php echo $status['color']; ?>">
                                <i class="fas <?php echo $status['icon']; ?>"></i>
                                <?php echo $status['text']; ?>
                            </span>
                        </div>
                        
                        <div class="report-body">
                            <h3 class="report-title"><?php echo htmlspecialchars(truncateText($report['title'], 60)); ?></h3>
                            
                            <div class="report-meta">
                                <span class="meta-item">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars(truncateText($report['address'], 25)); ?>
                                </span>
                                <span class="meta-item">
                                    <i class="fas fa-calendar"></i>
                                    <?php echo formatDate($report['report_date']); ?>
                                </span>
                            </div>
                            
                            <div>
                                <?php if ($report['category_name']): ?>
                                    <span class="category-tag" style="background-color: <?php echo $report['category_color']; ?>;">
                                        <?php if ($report['category_icon']): ?>
                                            <i class="fas <?php echo $report['category_icon']; ?> me-1"></i>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($report['category_name']); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="category-tag" style="background-color: <?php echo $priority['color']; ?>;">
                                    <i class="fas <?php echo $priority['icon']; ?> me-1"></i>
                                    <?php echo $priority['text']; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="report-footer">
                            <div class="report-stats">
                                <?php if ($report['image_count'] > 0): ?>
                                    <span class="stat-badge">
                                        <i class="fas fa-camera"></i>
                                        <?php echo $report['image_count']; ?>
                                    </span>
                                <?php endif; ?>
                                
                                <span class="stat-badge">
                                    <i class="fas fa-arrow-up"></i>
                                    <?php echo $report['upvotes']; ?>
                                </span>
                                
                                <span class="stat-badge">
                                    <i class="fas fa-arrow-down"></i>
                                    <?php echo $report['downvotes']; ?>
                                </span>
                                
                                <?php if ($report['updates_count'] > 0): ?>
                                    <span class="stat-badge">
                                        <i class="fas fa-comments"></i>
                                        <?php echo $report['updates_count']; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            
                            <div class="action-buttons-modern">
                                <a href="view.php?id=<?php echo $report['id']; ?>" class="btn-action btn-info" title="Shiko">
                                    <i class="fas fa-eye"></i>
                                </a>
                                
                                <?php if ($report['status'] == 'pending'): ?>
                                    <a href="edit.php?id=<?php echo $report['id']; ?>" class="btn-action btn-warning" title="Edito">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    
                                    <button class="btn-action btn-danger delete-report" 
                                            data-id="<?php echo $report['id']; ?>" 
                                            data-title="<?php echo htmlspecialchars($report['title']); ?>"
                                            title="Fshi">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                <?php endif; ?>
                                
                                <a href="print.php?id=<?php echo $report['id']; ?>" class="btn-action btn-secondary" title="Printo" target="_blank">
                                    <i class="fas fa-print"></i>
                                </a>
                            </div>
                        </div>
                        
                        <?php if ($report['resolved_date']): ?>
                            <div style="position: absolute; bottom: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #2ecc71, #27ae60);"></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination-modern" data-aos="fade-up">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?><?php echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; ?><?php echo isset($_GET['priority']) ? '&priority=' . $_GET['priority'] : ''; ?>" 
                           class="page-link-modern">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    <?php else: ?>
                        <span class="page-link-modern disabled">
                            <i class="fas fa-chevron-left"></i>
                        </span>
                    <?php endif; ?>
                    
                    <?php 
                    $start = max(1, $page - 2);
                    $end = min($total_pages, $start + 4);
                    
                    if ($end - $start < 4) {
                        $start = max(1, $end - 4);
                    }
                    
                    for ($i = $start; $i <= $end; $i++):
                    ?>
                        <a href="?page=<?php echo $i; ?><?php echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; ?><?php echo isset($_GET['priority']) ? '&priority=' . $_GET['priority'] : ''; ?>" 
                           class="page-link-modern <?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <a href="?page=<?php echo $page + 1; ?><?php echo isset($_GET['status']) ? '&status=' . $_GET['status'] : ''; ?><?php echo isset($_GET['priority']) ? '&priority=' . $_GET['priority'] : ''; ?>" 
                           class="page-link-modern">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <span class="page-link-modern disabled">
                            <i class="fas fa-chevron-right"></i>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
        <?php else: ?>
            <!-- Empty State -->
            <div class="empty-state-modern" data-aos="fade-up">
                <div class="empty-icon">
                    <i class="fas fa-file-alt"></i>
                </div>
                <h3 class="empty-title">Nuk ke raporte akoma</h3>
                <p class="empty-text">Asnjë raport nuk është dërguar nga llogaria jote.</p>
                <a href="new-report.php" class="btn-primary-modern">
                    <i class="fas fa-plus-circle"></i>
                    <span>Krijo Raportin të Parë</span>
                </a>
            </div>
        <?php endif; ?>

        <!-- Quick Stats -->
        <?php if (count($reports) > 0): ?>
            <div class="quick-stats-grid" data-aos="fade-up" data-aos-delay="300">
                <div class="quick-stat-card">
                    <h6 class="quick-stat-title">
                        <i class="fas fa-chart-pie" style="color: <?php echo $status['color']; ?>"></i>
                        Shpërndarja sipas Statusit
                    </h6>
                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-circle text-warning me-2"></i> Në Pritje</span>
                            <span class="badge bg-warning rounded-pill px-3 py-2"><?php echo $stats['pending_reports']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-circle text-info me-2"></i> Në Progres</span>
                            <span class="badge bg-info rounded-pill px-3 py-2"><?php echo $stats['in_progress_reports']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-circle text-success me-2"></i> Zgjidhur</span>
                            <span class="badge bg-success rounded-pill px-3 py-2"><?php echo $stats['resolved_reports']; ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="fas fa-circle text-danger me-2"></i> Refuzuar</span>
                            <span class="badge bg-danger rounded-pill px-3 py-2"><?php echo $stats['rejected_reports']; ?></span>
                        </div>
                    </div>
                </div>
                
                <div class="quick-stat-card">
                    <h6 class="quick-stat-title">
                        <i class="fas fa-chart-bar" style="color: var(--primary);"></i>
                        Aktivitetet e Fundit
                    </h6>
                    <div class="d-flex flex-column gap-3">
                        <?php 
                        $recent_reports = array_slice($reports, 0, 5);
                        foreach ($recent_reports as $activity):
                            $status = getStatusBadge($activity['status']);
                        ?>
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-2">
                                <div>
                                    <small class="text-muted"><?php echo formatDate($activity['report_date']); ?></small>
                                    <h6 class="mb-0"><?php echo htmlspecialchars(truncateText($activity['title'], 25)); ?></h6>
                                </div>
                                <span class="badge" style="background-color: <?php echo $status['color']; ?>; color: white;">
                                    <?php echo $status['text']; ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content" style="border-radius: 20px; border: none;">
                <div class="modal-header" style="background: linear-gradient(135deg, #f72585, #b5179e); color: white; border-radius: 20px 20px 0 0;">
                    <h5 class="modal-title">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Konfirmo Fshirjen
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="mb-3">Jeni i sigurt që dëshironi të fshini raportin:</p>
                    <h5 class="text-center p-3 bg-light rounded" id="reportTitle" style="color: var(--danger);"></h5>
                    <p class="text-danger mt-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Ky veprim nuk mund të kthehet mbrapa!
                    </p>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary px-4 py-2" style="border-radius: 50px;" data-bs-dismiss="modal">Anulo</button>
                    <button type="button" class="btn px-4 py-2" id="confirmDelete" style="background: linear-gradient(135deg, #f72585, #b5179e); color: white; border-radius: 50px;">Fshi Raportin</button>
                </div>
            </div>
        </div>
    </div>

    <?php 
    $footer_path = '../includes/footer.php';
    if (file_exists($footer_path)) {
        include $footer_path;
    }
    ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Delete confirmation
        const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
        let reportIdToDelete = null;
        
        document.querySelectorAll('.delete-report').forEach(button => {
            button.addEventListener('click', function() {
                reportIdToDelete = this.getAttribute('data-id');
                const reportTitle = this.getAttribute('data-title');
                
                document.getElementById('reportTitle').textContent = reportTitle;
                deleteModal.show();
            });
        });
        
        // Confirm delete
        document.getElementById('confirmDelete').addEventListener('click', function() {
            if (reportIdToDelete) {
                fetch(`../api/delete_report.php?id=${reportIdToDelete}`, {
                    method: 'DELETE'
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Gabim në fshirjen e raportit: ' + (data.message || 'E panjohur'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Ndodhi një gabim. Ju lutem provoni përsëri.');
                });
            }
            
            deleteModal.hide();
        });

        // Smooth scroll for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
    });
    </script>
</body>
</html>