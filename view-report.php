<?php
session_start();
require_once '../config/database.php';

// Kontrollo nëse përdoruesi është i loguar
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Përcakto nëse është admin
$is_admin = false;
$user_id = null;

if (isset($_SESSION['admin_id'])) {
    // Admin nga tabela admins
    $is_admin = true;
    $current_user_id = $_SESSION['admin_id'];
} elseif (isset($_SESSION['user_id']) && isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin') {
    // Admin nga tabela users
    $is_admin = true;
    $current_user_id = $_SESSION['user_id'];
} elseif (isset($_SESSION['user_id'])) {
    // Përdorues normal
    $current_user_id = $_SESSION['user_id'];
}

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

$conn = getDBConnection();

// Merr raportin - admin sheh të gjitha, përdoruesi sheh vetëm të tijat
if ($is_admin) {
    // Admin sheh të gjitha raportet
    $query = "SELECT r.*, c.name as category_name, c.color as category_color, c.icon as category_icon,
              u.username, u.full_name,
              adm.username as admin_username, adm.full_name as admin_fullname
              FROM reports r
              LEFT JOIN categories c ON r.category_id = c.id
              LEFT JOIN users u ON r.user_id = u.id
              LEFT JOIN admins adm ON r.approved_by = adm.id
              WHERE r.id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $report_id);
} else {
    // Përdoruesi sheh vetëm raportet e tij
    $query = "SELECT r.*, c.name as category_name, c.color as category_color, c.icon as category_icon,
              u.username, u.full_name,
              adm.username as admin_username, adm.full_name as admin_fullname
              FROM reports r
              LEFT JOIN categories c ON r.category_id = c.id
              LEFT JOIN users u ON r.user_id = u.id
              LEFT JOIN admins adm ON r.approved_by = adm.id
              WHERE r.id = ? AND r.user_id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("ii", $report_id, $current_user_id);
}

$stmt->execute();
$result = $stmt->get_result();
$report = $result->fetch_assoc();

if (!$report) {
    if ($is_admin) {
        header("Location: ../admin/approve-report.php?error=not_found");
    } else {
        header("Location: my-reports.php?error=not_found");
    }
    exit();
}

// Merr fotot
$images_query = "SELECT * FROM report_images WHERE report_id = ? ORDER BY uploaded_at";
$images_stmt = $conn->prepare($images_query);
$images_stmt->bind_param("i", $report_id);
$images_stmt->execute();
$images = $images_stmt->get_result();

// Merr përditësimet
$updates_query = "SELECT ru.*, u.username, u.full_name 
                  FROM report_updates ru
                  LEFT JOIN users u ON ru.user_id = u.id
                  WHERE ru.report_id = ? 
                  ORDER BY ru.created_at DESC";
$updates_stmt = $conn->prepare($updates_query);
$updates_stmt->bind_param("i", $report_id);
$updates_stmt->execute();
$updates = $updates_stmt->get_result();

// Merr informacionin e adminit që ka pranuar raportin
$admin_info = null;
if ($report['approved_by']) {
    // Kontrollo nëse është admin nga tabela admins
    $admin_query = "SELECT full_name, username FROM admins WHERE id = ?";
    $admin_stmt = $conn->prepare($admin_query);
    $admin_stmt->bind_param("i", $report['approved_by']);
    $admin_stmt->execute();
    $admin_result = $admin_stmt->get_result();
    $admin_info = $admin_result->fetch_assoc();
    
    // Nëse nuk u gjet në admins, provo te users
    if (!$admin_info) {
        $user_admin_query = "SELECT full_name, username FROM users WHERE id = ?";
        $user_admin_stmt = $conn->prepare($user_admin_query);
        $user_admin_stmt->bind_param("i", $report['approved_by']);
        $user_admin_stmt->execute();
        $user_admin_result = $user_admin_stmt->get_result();
        $admin_info = $user_admin_result->fetch_assoc();
    }
}

closeDBConnection($conn);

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
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raporti #<?php echo $report_id; ?> - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Lightbox CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --dark: #1e2b3a;
            --light: #f8f9fa;
            --gray: #6c757d;
            --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --shadow: 0 10px 30px rgba(0,0,0,0.08);
            --radius: 20px;
            --radius-sm: 12px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f3f4f6;
            color: var(--dark);
        }

        .navbar-modern {
            background: white;
            box-shadow: var(--shadow);
            padding: 1rem 0;
        }

        .navbar-brand {
            font-weight: 800;
            font-size: 1.5rem;
            background: var(--gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .modern-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* Report Header */
        .report-header {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .report-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient);
        }

        .report-title {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
        }

        .badge-custom {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            color: white;
        }

        /* Meta Grid */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--light);
            border-radius: var(--radius-sm);
        }

        .meta-icon {
            width: 45px;
            height: 45px;
            background: white;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            color: var(--primary);
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }

        /* Statusi i Pranimit */
        .approval-status {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            border-left: 6px solid transparent;
        }
        
        .approval-status.pending {
            border-left-color: var(--warning);
        }
        
        .approval-status.approved {
            border-left-color: var(--success);
        }
        
        .approval-status.rejected {
            border-left-color: var(--danger);
        }

        .admin-actions {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            border: 2px solid var(--primary);
        }

        .btn-approve {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
        }

        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(46, 204, 113, 0.3);
        }

        .btn-reject {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            border: none;
            transition: var(--transition);
        }

        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(231, 76, 60, 0.3);
        }

        /* Description Card */
        .description-card {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .description-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .description-content {
            background: var(--light);
            padding: 2rem;
            border-radius: var(--radius-sm);
            line-height: 1.8;
        }

        /* Images Grid */
        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .image-card {
            position: relative;
            border-radius: var(--radius-sm);
            overflow: hidden;
            box-shadow: var(--shadow);
            cursor: pointer;
            transition: var(--transition);
            aspect-ratio: 1;
            background: #f0f0f0;
        }

        .image-card:hover {
            transform: scale(1.03);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .image-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .image-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.7), transparent);
            padding: 1rem;
            color: white;
            transform: translateY(100%);
            transition: var(--transition);
        }

        .image-card:hover .image-overlay {
            transform: translateY(0);
        }

        /* Updates Section */
        .updates-section {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
        }

        .update-item {
            padding: 1.5rem;
            border-left: 4px solid var(--primary);
            background: var(--light);
            border-radius: var(--radius-sm);
            margin-bottom: 1rem;
        }

        .update-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
        }

        .update-author {
            font-weight: 700;
            color: var(--primary);
        }

        .update-date {
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .btn-modern {
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-primary-modern {
            background: var(--gradient);
            color: white;
        }

        .btn-secondary-modern {
            background: white;
            color: var(--dark);
            border: 2px solid var(--primary);
        }

        .btn-secondary-modern:hover {
            background: var(--gradient);
            color: white;
            border-color: transparent;
        }

        .btn-warning-modern {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            color: white;
        }

        /* Modal */
        .modal-content {
            border-radius: var(--radius);
            border: none;
        }

        .modal-header {
            background: var(--gradient);
            color: white;
            border-radius: var(--radius) var(--radius) 0 0;
            padding: 1.5rem;
        }

        .modal-header.reject {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .modal-body {
            padding: 2rem;
        }

        .modal-footer {
            padding: 1.5rem;
            border-top: 1px solid #e9ecef;
        }

        @media (max-width: 768px) {
            .images-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .action-buttons {
                flex-direction: column;
            }
            .btn-modern {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .images-grid {
                grid-template-columns: 1fr;
            }
        }

        /* No Image Placeholder */
        .no-image-placeholder {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1rem;
            text-align: center;
            padding: 1rem;
        }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar-modern">
        <div class="modern-container">
            <div class="d-flex justify-content-between align-items-center">
                <a class="navbar-brand" href="../index.php">
                    <i class="fas fa-flag me-2"></i>BujanocRaporton
                </a>
                <div class="d-flex gap-2">
                    <?php if ($is_admin): ?>
                        <a href="../admin/dashboard.php" class="nav-link">Dashboard</a>
                        <a href="../admin/approve-report.php" class="nav-link">Pranimet</a>
                    <?php else: ?>
                        <a href="my-reports.php" class="nav-link">Raportet e Mia</a>
                        <a href="../welcome.php" class="nav-link">Kryefaqja</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-link">Dil</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="modern-container">
        <?php 
        $status = getStatusBadge($report['status']);
        $priority = getPriorityBadge($report['priority']);
        ?>

        <!-- Report Header -->
        <div class="report-header">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <h1 class="report-title">
                    <i class="fas fa-file-alt me-3" style="color: var(--primary);"></i>
                    <?php echo htmlspecialchars($report['title']); ?>
                </h1>
                <div class="d-flex gap-2">
                    <span class="badge-custom" style="background-color: <?php echo $status['color']; ?>">
                        <i class="fas <?php echo $status['icon']; ?>"></i>
                        <?php echo $status['text']; ?>
                    </span>
                    <span class="badge-custom" style="background-color: <?php echo $priority['color']; ?>">
                        <i class="fas <?php echo $priority['icon']; ?>"></i>
                        <?php echo $priority['text']; ?>
                    </span>
                </div>
            </div>

            <div class="meta-grid">
                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-hashtag"></i></div>
                    <div>
                        <div class="text-muted small">ID e Raportit</div>
                        <strong>#<?php echo $report_id; ?></strong>
                    </div>
                </div>

                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-folder"></i></div>
                    <div>
                        <div class="text-muted small">Kategoria</div>
                        <strong>
                            <?php if ($report['category_icon']): ?>
                                <i class="fas <?php echo $report['category_icon']; ?> me-1"></i>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($report['category_name']); ?>
                        </strong>
                    </div>
                </div>

                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-calendar"></i></div>
                    <div>
                        <div class="text-muted small">Data e Raportimit</div>
                        <strong><?php echo formatDate($report['report_date']); ?></strong>
                    </div>
                </div>

                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div>
                        <div class="text-muted small">Adresa</div>
                        <strong><?php echo htmlspecialchars($report['address']); ?></strong>
                    </div>
                </div>
                
                <div class="meta-item">
                    <div class="meta-icon"><i class="fas fa-user"></i></div>
                    <div>
                        <div class="text-muted small">Raportuesi</div>
                        <strong><?php echo htmlspecialchars($report['full_name'] ?: $report['username']); ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statusi i Pranimit -->
        <div class="approval-status <?php 
            if ($report['is_approved'] == 1) echo 'approved';
            elseif ($report['status'] == 'rejected') echo 'rejected';
            else echo 'pending';
        ?>">
            <h5 class="fw-bold mb-3" style="color: var(--primary);">
                <i class="fas fa-clipboard-check me-2"></i>
                Statusi i Pranimit
            </h5>
            
            <?php if ($report['is_approved'] == 1): ?>
                <div class="alert alert-success mb-0">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-check-circle fa-2x me-3"></i>
                        <div>
                            <strong class="fs-5">✓ Raporti u pranua me sukses!</strong>
                            <p class="mb-0 mt-2">Raporti juaj është pranuar dhe është në proces të trajtimit.</p>
                            <?php if (!empty($report['admin_comment'])): ?>
                                <hr class="my-2">
                                <p class="mb-0"><i class="fas fa-comment me-2"></i> <strong>Komenti i adminit:</strong> <?php echo htmlspecialchars($report['admin_comment']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($report['approved_at'])): ?>
                                <small class="text-muted mt-2 d-block">
                                    <i class="fas fa-calendar me-1"></i>
                                    Pranuar më: <?php echo date('d/m/Y H:i', strtotime($report['approved_at'])); ?>
                                    <?php if ($admin_info): ?>
                                        nga <?php echo htmlspecialchars($admin_info['full_name'] ?: $admin_info['username']); ?>
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php elseif ($report['status'] == 'rejected'): ?>
                <div class="alert alert-danger mb-0">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-times-circle fa-2x me-3"></i>
                        <div>
                            <strong class="fs-5">✗ Raporti u refuzua</strong>
                            <?php if (!empty($report['admin_comment'])): ?>
                                <p class="mb-0 mt-2"><strong>Arsyeja:</strong> <?php echo htmlspecialchars($report['admin_comment']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning mb-0">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-clock fa-2x me-3"></i>
                        <div>
                            <strong class="fs-5">⏳ Raporti është në pritje të pranimit</strong>
                            <p class="mb-0 mt-2">Raporti juaj është duke u shqyrtuar nga administratorët. Do të njoftoheni sapo të merret një vendim.</p>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Admin Actions - Vetëm për admin dhe vetëm nëse raporti nuk është pranuar ende -->
        <?php if ($is_admin && $report['is_approved'] == 0 && $report['status'] != 'rejected'): ?>
            <div class="admin-actions">
                <h5 class="fw-bold mb-3" style="color: var(--primary);">
                    <i class="fas fa-gavel me-2"></i>
                    Veprimet e Administratorit
                </h5>
                <p class="text-muted mb-4">Ju mund të pranoni ose refuzoni këtë raport. Vendimi juaj do t'i njoftohet përdoruesit.</p>
                
                <div class="d-flex gap-3 justify-content-center">
                    <button class="btn-approve" onclick="openApproveModal(<?php echo $report_id; ?>)">
                        <i class="fas fa-check me-2"></i>Prano Raportin
                    </button>
                    <button class="btn-reject" onclick="openRejectModal(<?php echo $report_id; ?>)">
                        <i class="fas fa-times me-2"></i>Refuzo Raportin
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <!-- Description Card -->
        <div class="description-card">
            <h5 class="description-title">
                <i class="fas fa-align-left"></i>
                Përshkrimi i Detajuar
            </h5>
            <div class="description-content">
                <?php echo nl2br(htmlspecialchars($report['description'])); ?>
            </div>
        </div>

        <!-- Images Section -->
        <?php if ($images->num_rows > 0): ?>
            <div class="description-card">
                <h5 class="description-title">
                    <i class="fas fa-images"></i>
                    Fotot e Problemit
                </h5>
                <div class="images-grid">
                    <?php 
                    $image_count = 0;
                    while($image = $images->fetch_assoc()): 
                        $image_count++;
                        
                        // Rruga e saktë për foton
                        $image_path = '/BujanociRaporton/' . $image['image_path'];
                        
                        // Rruga absolute për kontroll
                        $physical_path = $_SERVER['DOCUMENT_ROOT'] . '/BujanociRaporton/' . $image['image_path'];
                        
                        // Nëse fotografia nuk ekziston, përdor placeholder
                        if (!file_exists($physical_path)) {
                            $image_path = '/BujanociRaporton/assets/images/no-image.jpg';
                        }
                    ?>
                        <a href="<?php echo $image_path; ?>" 
                           data-lightbox="report-images" 
                           data-title="Foto <?php echo $image_count; ?> - Raporti #<?php echo $report_id; ?>">
                            <div class="image-card">
                                <img src="<?php echo $image_path; ?>" 
                                     alt="Foto <?php echo $image_count; ?>"
                                     onerror="this.onerror=null; this.src='/BujanociRaporton/assets/images/no-image.jpg';">
                                <div class="image-overlay">
                                    <i class="fas fa-search-plus me-2"></i>
                                    Kliko për të zmadhuar
                                </div>
                            </div>
                        </a>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Updates Section -->
        <?php if ($updates->num_rows > 0): ?>
            <div class="updates-section">
                <h5 class="description-title">
                    <i class="fas fa-history"></i>
                    Përditësimet e Raportit
                </h5>
                <?php while($update = $updates->fetch_assoc()): ?>
                    <div class="update-item">
                        <div class="update-header">
                            <span class="update-author">
                                <i class="fas fa-user-circle me-2"></i>
                                <?php echo htmlspecialchars($update['full_name'] ?: $update['username']); ?>
                            </span>
                            <span class="update-date">
                                <i class="fas fa-clock me-1"></i>
                                <?php echo formatDate($update['created_at']); ?>
                            </span>
                        </div>
                        <div class="update-content">
                            <?php echo nl2br(htmlspecialchars($update['update_text'])); ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="action-buttons">
            <?php if ($is_admin): ?>
                <a href="../admin/approve-report.php" class="btn-modern btn-secondary-modern">
                    <i class="fas fa-arrow-left"></i>
                    Kthehu te Pranimet
                </a>
            <?php else: ?>
                <a href="my-reports.php" class="btn-modern btn-secondary-modern">
                    <i class="fas fa-arrow-left"></i>
                    Kthehu në Listë
                </a>
            <?php endif; ?>
            
            <?php if (!$is_admin && $report['status'] == 'pending'): ?>
                <a href="edit-report.php?id=<?php echo $report_id; ?>" class="btn-modern btn-warning-modern">
                    <i class="fas fa-edit"></i>
                    Modifiko Raportin
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal për Pranim -->
    <div class="modal fade" id="approveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="../admin/approve-report.php">
                    <input type="hidden" name="report_id" id="approve_report_id">
                    <input type="hidden" name="action" value="approve">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-check-circle me-2"></i>
                            Pranimi i Raportit
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Jeni duke pranuar këtë raport. Raporti do të shënohet si "Në Progres".</p>
                        
                        <div class="mb-3">
                            <label class="form-label">Koment (opsional):</label>
                            <textarea class="form-control" name="admin_comment" rows="3" 
                                      placeholder="Shkruani një koment për përdoruesin..."></textarea>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            Përdoruesi do të njoftohet për pranimin e raportit.
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check"></i> Konfirmo Pranimin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal për Refuzim -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="../admin/approve-report.php">
                    <input type="hidden" name="report_id" id="reject_report_id">
                    <input type="hidden" name="action" value="reject">
                    
                    <div class="modal-header reject">
                        <h5 class="modal-title">
                            <i class="fas fa-times-circle me-2"></i>
                            Refuzimi i Raportit
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Jeni duke refuzuar këtë raport. Shkruani arsyen e refuzimit.</p>
                        
                        <div class="mb-3">
                            <label class="form-label">Arsyeja e refuzimit <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="admin_comment" rows="4" required
                                      placeholder="Shkruani arsyen e refuzimit..."></textarea>
                            <small class="text-muted">Ky koment do t'i dërgohet përdoruesit.</small>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times"></i> Konfirmo Refuzimin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>
    
    <script>
    function openApproveModal(reportId) {
        document.getElementById('approve_report_id').value = reportId;
        new bootstrap.Modal(document.getElementById('approveModal')).show();
    }
    
    function openRejectModal(reportId) {
        document.getElementById('reject_report_id').value = reportId;
        new bootstrap.Modal(document.getElementById('rejectModal')).show();
    }
    
    lightbox.option({
        'resizeDuration': 300,
        'wrapAround': true,
        'albumLabel': 'Foto %1 nga %2',
        'fadeDuration': 300
    });
    </script>
</body>
</html>