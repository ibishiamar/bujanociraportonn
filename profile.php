<?php
session_start();

// Përdor rrugën absolute për të shmangur probleme
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];

// Merr të dhënat e përdoruesit
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_result = $user_stmt->get_result();
$user = $user_result->fetch_assoc();
$user_stmt->close();

// Merr statistikat e përdoruesit
$stats_query = "SELECT 
                COUNT(*) as total_reports,
                COUNT(CASE WHEN status = 'resolved' THEN 1 END) as resolved_reports,
                COUNT(CASE WHEN status = 'pending' THEN 1 END) as pending_reports,
                COUNT(DISTINCT category_id) as categories_used
                FROM reports 
                WHERE user_id = ?";

$stats_stmt = $conn->prepare($stats_query);
$stats_stmt->bind_param("i", $user_id);
$stats_stmt->execute();
$stats_result = $stats_stmt->get_result();
$stats = $stats_result->fetch_assoc();
$stats_stmt->close();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profili Im - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4361ee;
            --secondary-color: #3a0ca3;
            --accent-color: #4cc9f0;
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
            --gray-color: #95a5a6;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --border-radius: 15px;
            --transition: all 0.3s ease;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: #f5f7fa;
            color: var(--dark-color);
        }
        
        .profile-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 60px 0 40px;
            margin-bottom: 40px;
            position: relative;
            overflow: hidden;
        }
        
        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23000000" fill-opacity="0.1" d="M0,96L48,112C96,128,192,160,288,186.7C384,213,480,235,576,213.3C672,192,768,128,864,128C960,128,1056,192,1152,208C1248,224,1344,192,1392,176L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>');
            background-size: cover;
            background-position: bottom;
            opacity: 0.2;
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 4rem;
            color: var(--primary-color);
            margin: 0 auto 20px;
            border: 5px solid white;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            position: relative;
            z-index: 2;
            transition: var(--transition);
        }
        
        .profile-avatar:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
        }
        
        .user-rank {
            background: linear-gradient(135deg, #ff9a9e 0%, #fad0c4 100%);
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 10px;
        }
        
        .stat-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 25px;
            text-align: center;
            box-shadow: var(--shadow);
            margin-bottom: 20px;
            transition: var(--transition);
            border: none;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
        }
        
        .stat-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            display: inline-block;
            width: 70px;
            height: 70px;
            line-height: 70px;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: 50%;
        }
        
        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        
        .stat-label {
            color: var(--gray-color);
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .info-card {
            background: white;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: var(--shadow);
            border: none;
            transition: var(--transition);
        }
        
        .info-card:hover {
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        }
        
        .info-card h5 {
            color: var(--dark-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
            position: relative;
        }
        
        .info-card h5::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background: linear-gradient(to right, var(--primary-color), var(--accent-color));
        }
        
        .info-item {
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .info-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .info-label {
            flex: 0 0 200px;
            font-weight: 600;
            color: var(--dark-color);
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .info-label i {
            color: var(--primary-color);
            width: 20px;
            text-align: center;
        }
        
        .info-value {
            flex: 1;
            color: #666;
        }
        
        .badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .btn-action {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            margin-bottom: 10px;
        }
        
        .btn-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
            color: white;
        }
        
        .btn-outline-action {
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
            background: white;
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            margin-bottom: 10px;
        }
        
        .btn-outline-action:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
        
        .activity-item {
            padding: 15px;
            border-radius: 10px;
            background: #f8f9fa;
            margin-bottom: 10px;
            transition: var(--transition);
        }
        
        .activity-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }
        
        .activity-title {
            font-weight: 500;
            margin-bottom: 5px;
            color: var(--dark-color);
        }
        
        .activity-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: var(--gray-color);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray-color);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .profile-header {
                padding: 40px 0 30px;
            }
            
            .profile-avatar {
                width: 120px;
                height: 120px;
                font-size: 3rem;
            }
            
            .info-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
            
            .info-label {
                flex: none;
                width: 100%;
            }
            
            .info-value {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php 
    // Përdor rrugën absolute për include
    include __DIR__ . '/../includes/navigation.php'; 
    ?>
    
    <!-- Profile Header -->
    <div class="profile-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-3 text-center">
                    <div class="profile-avatar">
                        <i class="fas fa-user"></i>
                    </div>
                    <?php 
                    // Llogarit rank bazuar në numrin e raporteve
                    $rank = 'Fillestar';
                    if ($stats['total_reports'] >= 50) $rank = 'Ekspert';
                    elseif ($stats['total_reports'] >= 20) $rank = 'Aktiv';
                    elseif ($stats['total_reports'] >= 10) $rank = 'Fillestar';
                    ?>
                    <div class="user-rank">
                        <i class="fas fa-trophy me-1"></i> <?php echo $rank; ?>
                    </div>
                </div>
                <div class="col-md-9">
                    <h1 class="display-5 mb-2"><?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?></h1>
                    <p class="lead mb-3">Anëtar i BujanocRaporton</p>
                    <div class="d-flex flex-wrap gap-3">
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-user-tag me-1"></i>
                            <?php echo htmlspecialchars(ucfirst($user['user_type'])); ?>
                        </span>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-calendar-alt me-1"></i>
                            Anëtar që nga: <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                        </span>
                        <?php if(isset($user['last_login'])): ?>
                            <span class="badge bg-light text-dark">
                                <i class="fas fa-sign-in-alt me-1"></i>
                                Hyrja e fundit: <?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?>
                            </span>
                        <?php endif; ?>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-star me-1"></i>
                            Raporte: <?php echo $stats['total_reports'] ?? 0; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Main Content -->
    <div class="container mb-5">
        <div class="row">
            <!-- Left Column - Statistics & Quick Actions -->
            <div class="col-lg-4 mb-4">
                <!-- Statistics -->
                <div class="row g-3">
                    <div class="col-md-6 col-lg-12">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['total_reports'] ?? 0; ?></div>
                            <div class="stat-label">Raporte të Dërguara</div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-12">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['resolved_reports'] ?? 0; ?></div>
                            <div class="stat-label">Probleme të Zgjidhura</div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-12">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['pending_reports'] ?? 0; ?></div>
                            <div class="stat-label">Në Pritje</div>
                        </div>
                    </div>
                    
                    <div class="col-md-6 col-lg-12">
                        <div class="stat-card">
                            <div class="stat-icon">
                                <i class="fas fa-tags"></i>
                            </div>
                            <div class="stat-number"><?php echo $stats['categories_used'] ?? 0; ?></div>
                            <div class="stat-label">Kategori të Përdorura</div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="info-card">
                    <h5><i class="fas fa-bolt me-2"></i> Veprime të Shpejta</h5>
                    <div class="d-grid gap-2">
                        <a href="new-report.php" class="btn-action">
                            <i class="fas fa-plus-circle"></i>
                            <span>Krijo Raport të Ri</span>
                        </a>
                        <a href="my-reports.php" class="btn-outline-action">
                            <i class="fas fa-list"></i>
                            <span>Shiko Raportet e Mia</span>
                        </a>
                        <a href="edit-profile.php" class="btn-outline-action">
                            <i class="fas fa-user-edit"></i>
                            <span>Edito Profilin</span>
                        </a>
                        <a href="change-password.php" class="btn-outline-action">
                            <i class="fas fa-key"></i>
                            <span>Ndrysho Fjalëkalimin</span>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Right Column - User Information & Activity -->
            <div class="col-lg-8">
                <!-- Personal Information -->
                <div class="info-card">
                    <h5><i class="fas fa-user-circle me-2"></i> Informacione Personale</h5>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-user"></i>
                            <span>Emri i Plotë</span>
                        </div>
                        <div class="info-value"><?php echo htmlspecialchars($user['full_name'] ?? 'Nuk është vendosur'); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-at"></i>
                            <span>Username</span>
                        </div>
                        <div class="info-value">
                            <span class="badge bg-primary">@<?php echo htmlspecialchars($user['username']); ?></span>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-envelope"></i>
                            <span>Email Adresa</span>
                        </div>
                        <div class="info-value"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-phone"></i>
                            <span>Numri i Telefonit</span>
                        </div>
                        <div class="info-value"><?php echo htmlspecialchars($user['phone'] ?? 'Nuk është vendosur'); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-home"></i>
                            <span>Adresa</span>
                        </div>
                        <div class="info-value"><?php echo htmlspecialchars($user['address'] ?? 'Nuk është vendosur'); ?></div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-user-tag"></i>
                            <span>Lloji i Përdoruesit</span>
                        </div>
                        <div class="info-value">
                            <span class="badge bg-success">
                                <?php echo htmlspecialchars(ucfirst($user['user_type'])); ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-calendar-plus"></i>
                            <span>Data e Regjistrimit</span>
                        </div>
                        <div class="info-value"><?php echo date('d/m/Y H:i', strtotime($user['created_at'])); ?></div>
                    </div>
                    
                    <?php if(isset($user['last_login'])): ?>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-sign-in-alt"></i>
                            <span>Hyrja e Fundit</span>
                        </div>
                        <div class="info-value"><?php echo date('d/m/Y H:i', strtotime($user['last_login'])); ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(isset($user['email_verified_at'])): ?>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-check-circle"></i>
                            <span>Statusi i Email-it</span>
                        </div>
                        <div class="info-value">
                            <span class="badge bg-success">
                                <i class="fas fa-check me-1"></i> Verifikuar
                            </span>
                            <small class="text-muted ms-2"><?php echo date('d/m/Y', strtotime($user['email_verified_at'])); ?></small>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="info-item">
                        <div class="info-label">
                            <i class="fas fa-exclamation-circle"></i>
                            <span>Statusi i Email-it</span>
                        </div>
                        <div class="info-value">
                            <span class="badge bg-warning">
                                <i class="fas fa-exclamation me-1"></i> Pa Verifikuar
                            </span>
                            <a href="../pages/verify-email.php" class="btn btn-sm btn-outline-warning ms-2">Verifiko</a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Recent Activity -->
                <div class="info-card">
                    <h5><i class="fas fa-history me-2"></i> Aktiviteti i Fundit</h5>
                    
                    <?php
                    $conn = getDBConnection();
                    
                    // Merr aktivitetin e fundit
                    $activity_query = "SELECT r.title, r.status, r.report_date 
                                     FROM reports r 
                                     WHERE r.user_id = ? 
                                     ORDER BY r.report_date DESC 
                                     LIMIT 5";
                    
                    $activity_stmt = $conn->prepare($activity_query);
                    $activity_stmt->bind_param("i", $user_id);
                    $activity_stmt->execute();
                    $activity_result = $activity_stmt->get_result();
                    
                    if ($activity_result->num_rows > 0):
                    ?>
                        <?php while ($activity = $activity_result->fetch_assoc()): 
                            $status_bg = match($activity['status']) {
                                'pending' => 'warning',
                                'in_progress' => 'info',
                                'resolved' => 'success',
                                'rejected' => 'danger',
                                default => 'secondary'
                            };
                            $status_text = match($activity['status']) {
                                'pending' => 'Në Pritje',
                                'in_progress' => 'Në Progres',
                                'resolved' => 'Zgjidhur',
                                'rejected' => 'Refuzuar',
                                default => $activity['status']
                            };
                        ?>
                            <div class="activity-item">
                                <div class="activity-title"><?php echo htmlspecialchars($activity['title']); ?></div>
                                <div class="activity-meta">
                                    <span>
                                        <i class="far fa-clock me-1"></i>
                                        <?php echo date('d/m/Y H:i', strtotime($activity['report_date'])); ?>
                                    </span>
                                    <span class="badge bg-<?php echo $status_bg; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        
                        <div class="mt-3 text-center">
                            <a href="my-reports.php" class="btn btn-outline-primary">
                                <i class="fas fa-external-link-alt me-1"></i> Shiko të Gjitha Raportet
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <p>Nuk ka aktivitete akoma</p>
                            <a href="new-report.php" class="btn btn-primary mt-2">
                                <i class="fas fa-plus-circle me-1"></i> Krijo Raportin të Parë
                            </a>
                        </div>
                    <?php 
                    endif;
                    
                    $activity_stmt->close();
                    closeDBConnection($conn);
                    ?>
                </div>
            </div>
        </div>
    </div>
    
    <?php 
    // Përdor rrugën absolute për include
    include __DIR__ . '/../includes/footer.php'; 
    ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    // Add some interactive effects
    document.addEventListener('DOMContentLoaded', function() {
        // Animate stat numbers on scroll into view
        const statNumbers = document.querySelectorAll('.stat-number');
        
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    const element = entry.target;
                    const target = parseInt(element.textContent);
                    let current = 0;
                    const increment = target / 50;
                    const interval = setInterval(() => {
                        current += increment;
                        if (current >= target) {
                            current = target;
                            clearInterval(interval);
                        }
                        element.textContent = Math.floor(current);
                    }, 30);
                    
                    observer.unobserve(element);
                }
            });
        }, { threshold: 0.5 });
        
        statNumbers.forEach(stat => observer.observe(stat));
    });
    </script>
</body>
</html>