<?php 
session_start();
require_once 'config/database.php';

$conn = getDBConnection();

// Merr raportet më të fundit (të gjitha)
$recent_reports_query = "SELECT 
    r.id, 
    r.title, 
    r.description, 
    r.address, 
    r.status, 
    r.report_date,
    r.is_approved,
    r.approved_at,
    r.admin_comment,
    c.name as category_name,
    c.color as category_color,
    u.username,
    u.full_name,
    (SELECT image_path FROM report_images WHERE report_id = r.id LIMIT 1) as main_image
    FROM reports r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.user_id = u.id
    ORDER BY r.report_date DESC
    LIMIT 9";

$recent_reports_result = $conn->query($recent_reports_query);

// Merr raportet e pranuara (për seksion të veçantë)
$approved_reports_query = "SELECT 
    r.id, 
    r.title, 
    r.description, 
    r.address, 
    r.report_date,
    r.approved_at,
    r.admin_comment,
    c.name as category_name,
    c.color as category_color,
    u.username,
    u.full_name,
    (SELECT image_path FROM report_images WHERE report_id = r.id LIMIT 1) as main_image
    FROM reports r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.user_id = u.id
    WHERE r.is_approved = 1
    ORDER BY r.approved_at DESC
    LIMIT 6";

$approved_reports_result = $conn->query($approved_reports_query);

// Merr statistikat
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM reports) as total_reports,
    (SELECT COUNT(*) FROM reports WHERE status = 'resolved') as resolved_reports,
    (SELECT COUNT(*) FROM reports WHERE is_approved = 1) as approved_reports,
    (SELECT COUNT(*) FROM users) as active_users,
    (SELECT COUNT(DISTINCT address) FROM reports) as locations_covered";

$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

// Funksion për të marrë numrin e njoftimeve të palexuara
function getUnreadNotificationsCount($user_id) {
    if (!$user_id) return 0;
    $conn = getDBConnection();
    $query = "SELECT COUNT(*) as count FROM report_notifications WHERE user_id = ? AND is_read = 0";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    closeDBConnection($conn);
    return $row['count'] ?? 0;
}

closeDBConnection($conn);

// Funksione ndihmëse
function getStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'in_progress' => 'info',
        'resolved' => 'success',
        'rejected' => 'danger'
    ];
    return $colors[$status] ?? 'secondary';
}

function getStatusText($status) {
    $texts = [
        'pending' => 'Në Pritje',
        'in_progress' => 'Në Progres',
        'resolved' => 'Zgjidhur',
        'rejected' => 'Refuzuar'
    ];
    return $texts[$status] ?? $status;
}

function formatDate($dateString) {
    $date = new DateTime($dateString);
    return $date->format('d M Y');
}

function formatDateTime($dateString) {
    $date = new DateTime($dateString);
    return $date->format('d M Y H:i');
}

function getReportImagePath($image_path) {
    if (empty($image_path)) {
        return '';
    }
    $clean_path = str_replace('../', '', $image_path);
    $physical_path = $_SERVER['DOCUMENT_ROOT'] . '/BujanociRaporton/' . $clean_path;
    if (file_exists($physical_path)) {
        return '/BujanociRaporton/' . $clean_path;
    }
    return '';
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BujanocRaporton - Raportoni Problemet në Qytet</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
            --gray-color: #95a5a6;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --border-radius: 12px;
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            color: var(--dark-color);
            line-height: 1.6;
            overflow-x: hidden;
        }
        
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Montserrat', sans-serif;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        
        /* Navigation */
        .navbar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%) !important;
            padding: 15px 0;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }
        
        .navbar-brand {
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .navbar-brand i {
            font-size: 2rem;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.1); }
            100% { transform: scale(1); }
        }
        
        .navbar-nav .nav-link {
            font-weight: 500;
            padding: 8px 20px;
            border-radius: 30px;
            margin: 0 5px;
            transition: var(--transition);
        }
        
        .navbar-nav .nav-link:hover,
        .navbar-nav .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: var(--danger-color);
            color: white;
            border-radius: 50%;
            padding: 3px 6px;
            font-size: 0.7rem;
            min-width: 18px;
            text-align: center;
        }
        
        /* Hero Section */
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), 
                        url('https://images.unsplash.com/photo-1514565131-fce0801e5785?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            color: white;
            padding: 120px 0;
            position: relative;
            overflow: hidden;
        }
        
        .hero-section::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(67, 97, 238, 0.9), rgba(58, 12, 163, 0.9));
            opacity: 0.8;
        }
        
        .hero-section .container {
            position: relative;
            z-index: 2;
        }
        
        .display-4 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 10px rgba(0, 0, 0, 0.3);
        }
        
        .lead {
            font-size: 1.3rem;
            margin-bottom: 3rem;
            opacity: 0.9;
        }
        
        .hero-cards {
            margin-top: 4rem;
        }
        
        .hero-card {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--border-radius);
            padding: 30px;
            height: 100%;
            transition: var(--transition);
        }
        
        .hero-card:hover {
            transform: translateY(-10px);
            background: rgba(255, 255, 255, 0.25);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }
        
        .hero-card i {
            font-size: 3rem;
            margin-bottom: 20px;
            background: rgba(255, 255, 255, 0.2);
            width: 80px;
            height: 80px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }
        
        /* Stats Section */
        .stats-section {
            padding: 80px 0;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
        }
        
        .stat-item {
            text-align: center;
            padding: 30px;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 10px;
            display: block;
        }
        
        .stat-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 2rem;
        }
        
        /* Reports Section */
        .reports-section {
            padding: 100px 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }
        
        .section-title {
            text-align: center;
            margin-bottom: 60px;
        }
        
        .section-title h2 {
            font-size: 2.5rem;
            position: relative;
            display: inline-block;
            padding-bottom: 15px;
        }
        
        .section-title h2::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
        }
        
        .report-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            height: 100%;
            transition: var(--transition);
        }
        
        .report-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .report-image {
            height: 200px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .report-image.no-image {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
        }
        
        .report-category {
            position: absolute;
            top: 1rem;
            left: 1rem;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            color: white;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }
        
        .approved-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--success-color);
            color: white;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }
        
        .approved-info {
            background: #e8f5e9;
            border-radius: 8px;
            padding: 10px;
            margin: 10px 0;
            font-size: 0.85rem;
            color: #2e7d32;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        /* CTA Section */
        .cta-section {
            padding: 100px 0;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
        }
        
        .cta-title {
            font-size: 2.5rem;
            margin-bottom: 20px;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            padding: 15px 40px;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.4);
        }
        
        .btn-outline-primary {
            border: 2px solid white;
            color: white;
            padding: 15px 40px;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
        }
        
        .btn-outline-primary:hover {
            background: white;
            color: var(--primary-color);
        }
        
        /* Footer */
        footer {
            background: var(--dark-color);
            color: white;
            padding: 80px 0 30px;
        }
        
        .footer-logo {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 20px;
        }
        
        .footer-links ul {
            list-style: none;
            padding: 0;
        }
        
        .footer-links ul li a {
            color: #bdc3c7;
            text-decoration: none;
            transition: var(--transition);
        }
        
        .footer-links ul li a:hover {
            color: white;
            transform: translateX(5px);
        }
        
        .social-links a {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            margin: 0 5px;
            transition: var(--transition);
        }
        
        .social-links a:hover {
            background: var(--primary-color);
            transform: translateY(-3px);
        }
        
        @media (max-width: 768px) {
            .display-4 { font-size: 2.2rem; }
            .hero-section { padding: 60px 0; }
            .cta-buttons { flex-direction: column; }
            .btn-primary, .btn-outline-primary { width: 100%; }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="welcome.php">
                <i class="fas fa-flag"></i> BujanocRaporton
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" href="welcome.php">Kryefaqja</a>
                    </li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li class="nav-item position-relative">
                            <a class="nav-link" href="pages/notifications.php">
                                <i class="fas fa-bell"></i> Njoftimet
                                <?php 
                                $unread_count = getUnreadNotificationsCount($_SESSION['user_id']);
                                if ($unread_count > 0): ?>
                                    <span class="notification-badge"><?php echo $unread_count; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pages/new-report.php">Raporto</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pages/my-reports.php">Raportet e Mia</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pages/logout.php">Dil</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="pages/login.php">Hyrje</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pages/register.php">Regjistrohu</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10 text-center" data-aos="fade-up">
                    <h1 class="display-4">Ndihmo për të përmirësuar, <br> Vendin Tuaj!</h1>
                    <p class="lead">Platforma jonë ju mundëson të raportoni problemet në qytet dhe në fshatrat, të ndihmoni në zgjidhjen e tyre.</p>
                    
                    <div class="hero-cards">
                        <div class="row g-4">
                            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                                <div class="hero-card">
                                    <i class="fas fa-road text-white"></i>
                                    <h5>Rrugë të Dëmtuara</h5>
                                </div>
                            </div>
                            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                                <div class="hero-card">
                                    <i class="fas fa-lightbulb text-warning"></i>
                                    <h5>Ndriçim Publik</h5>
                                </div>
                            </div>
                            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                                <div class="hero-card">
                                    <i class="fas fa-trash text-success"></i>
                                    <h5>Probleme me Mbeturinat</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row text-center">
                <div class="col-md-3 col-6" data-aos="fade-up">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fas fa-flag"></i></div>
                        <span class="stat-number"><?php echo $stats['total_reports'] ?? 0; ?></span>
                        <span class="stat-label">Raporte të Dërguara</span>
                    </div>
                </div>
                <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
                        <span class="stat-number"><?php echo $stats['approved_reports'] ?? 0; ?></span>
                        <span class="stat-label">Raporte të Pranuara</span>
                    </div>
                </div>
                <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <span class="stat-number"><?php echo $stats['active_users'] ?? 0; ?></span>
                        <span class="stat-label">Përdorues Aktivë</span>
                    </div>
                </div>
                <div class="col-md-3 col-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="stat-item">
                        <div class="stat-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <span class="stat-number"><?php echo $stats['locations_covered'] ?? 0; ?>+</span>
                        <span class="stat-label">Vende të Mbuluara</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Recent Reports (Të gjitha) -->
    <section class="reports-section">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Raportet e Fundit</h2>
                <p>Shikoni problemet më të fundit të raportuara nga qytetarët tanë</p>
            </div>
            
            <div class="row">
                <?php if ($recent_reports_result && $recent_reports_result->num_rows > 0): ?>
                    <?php while($report = $recent_reports_result->fetch_assoc()): 
                        $image_path = getReportImagePath($report['main_image']);
                    ?>
                        <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up">
                            <div class="report-card">
                                <div class="report-image <?php echo !$image_path ? 'no-image' : ''; ?>" 
                                     style="<?php echo $image_path ? "background-image: url('$image_path')" : ''; ?>">
                                    <?php if (!$image_path): ?>
                                        <i class="fas fa-image"></i>
                                    <?php endif; ?>
                                    <?php if ($report['category_name']): ?>
                                        <span class="report-category" style="background-color: <?php echo $report['category_color'] ?? '#4361ee'; ?>;">
                                            <?php echo htmlspecialchars($report['category_name']); ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if ($report['is_approved'] == 1): ?>
                                        <span class="approved-badge">
                                            <i class="fas fa-check-circle"></i> E Pranuar
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body">
                                    <span class="badge bg-<?php echo getStatusColor($report['status']); ?> float-end">
                                        <?php echo getStatusText($report['status']); ?>
                                    </span>
                                    <h5 class="card-title"><?php echo htmlspecialchars($report['title']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars(substr($report['description'], 0, 100)) . '...'; ?></p>
                                    <div class="location">
                                        <i class="fas fa-map-marker-alt"></i>
                                        <span><?php echo htmlspecialchars(substr($report['address'], 0, 40)) . '...'; ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center">
                                        <small class="text-muted">
                                            <i class="far fa-clock me-1"></i>
                                            <?php echo formatDate($report['report_date']); ?>
                                        </small>
                                  
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle me-2"></i>
                            Nuk ka raporte akoma. Bëhuni i pari që raporton një problem!
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Approved Reports Section (E veçantë) -->
    <?php if ($approved_reports_result && $approved_reports_result->num_rows > 0): ?>
    <section class="reports-section" style="padding-top: 0; background: white;">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Raportet e Pranuara</h2>
                <p>Problemet që janë pranuar dhe janë duke u trajtuar</p>
            </div>
            
            <div class="row">
                <?php while($report = $approved_reports_result->fetch_assoc()): 
                    $image_path = getReportImagePath($report['main_image']);
                ?>
                    <div class="col-lg-4 col-md-6 mb-4" data-aos="fade-up">
                        <div class="report-card">
                            <div class="report-image <?php echo !$image_path ? 'no-image' : ''; ?>" 
                                 style="<?php echo $image_path ? "background-image: url('$image_path')" : ''; ?>">
                                <?php if (!$image_path): ?>
                                    <i class="fas fa-image"></i>
                                <?php endif; ?>
                                <?php if ($report['category_name']): ?>
                                    <span class="report-category" style="background-color: <?php echo $report['category_color'] ?? '#4361ee'; ?>;">
                                        <?php echo htmlspecialchars($report['category_name']); ?>
                                    </span>
                                <?php endif; ?>
                                <span class="approved-badge">
                                    <i class="fas fa-check-circle"></i> E Pranuar
                                </span>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($report['title']); ?></h5>
                                
                                <?php if (!empty($report['approved_at'])): ?>
                                    <div class="approved-info">
                                        <i class="fas fa-calendar-check"></i>
                                        <span>Pranuar më: <?php echo formatDateTime($report['approved_at']); ?></span>
                                    </div>
                                <?php endif; ?>
                                
                                <p class="card-text"><?php echo htmlspecialchars(substr($report['description'], 0, 100)) . '...'; ?></p>
                                <div class="location">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <span><?php echo htmlspecialchars(substr($report['address'], 0, 40)) . '...'; ?></span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <small class="text-muted">
                                        <i class="fas fa-user me-1"></i>
                                        <?php echo htmlspecialchars($report['full_name'] ?: $report['username']); ?>
                                    </small>
                                   
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- How It Works -->
    <section class="how-it-works py-5">
        <div class="container">
            <div class="section-title" data-aos="fade-up">
                <h2>Si Funksionon</h2>
                <p>Vetëm 3 hapa të thjeshtë</p>
            </div>
            
            <div class="row">
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="step-card text-center">
                        <div class="step-number mx-auto">1</div>
                        <h4>Regjistrohu</h4>
                        <p>Krijo një llogari falas</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="step-card text-center">
                        <div class="step-number mx-auto">2</div>
                        <h4>Raporto</h4>
                        <p>Shkruaj dhe fotografo problemin</p>
                    </div>
                </div>
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="step-card text-center">
                        <div class="step-number mx-auto">3</div>
                        <h4>Ndjek</h4>
                        <p>Shiko progresin e raportit</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <h2 class="cta-title" data-aos="fade-up">Gati për të ndihmuar?</h2>
            <p class="cta-text" data-aos="fade-up" data-aos-delay="100">Bashkohuni me qindra qytetarë të tjerë për një Bujanoc më të mirë.</p>
            
            <div class="cta-buttons" data-aos="fade-up" data-aos-delay="200">
                <a href="pages/register.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Regjistrohu Falas
                </a>
                <a href="pages/login.php" class="btn btn-outline-primary">
                    <i class="fas fa-sign-in-alt"></i> Hyr në Llogari
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="about">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-5 mb-lg-0">
                    <div class="footer-logo">
                        <i class="fas fa-flag"></i> BujanocRaporton
                    </div>
                    <p>Platforma kryesore për raportimin e problemeve në qytetin e Bujanocit.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-5 mb-md-0">
                    <div class="footer-links">
                        <h5>Navigimi</h5>
                        <ul>
                            <li><a href="welcome.php">Kryefaqja</a></li>
                            <li><a href="pages/login.php">Hyrje</a></li>
                            <li><a href="pages/register.php">Regjistrohu</a></li>
                        </ul>
                    </div>
                </div>
                
                <div class="col-lg-4 col-md-12" id="contact">
                    <div class="footer-links">
                        <h5>Na Kontaktoni</h5>
                        <ul class="footer-contact">
                            <li><i class="fas fa-map-marker-alt"></i> Rr. Sali Bajrami, Bujanoc</li>
                            <li><i class="fas fa-phone"></i> +383 44 123 456</li>
                            <li><i class="fas fa-envelope"></i> info@bujanocraporton.com</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom text-center mt-5">
                <p>&copy; <?php echo date('Y'); ?> BujanocRaporton. Të gjitha të drejtat e rezervuara.</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
    AOS.init({ duration: 800, once: true });
    </script>
</body>
</html>