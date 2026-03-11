<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$user_id = $_SESSION['user_id'];

$conn = getDBConnection();

// Merr raportin (vetëm nëse i takon përdoruesit)
$query = "SELECT r.*, c.name as category_name, c.color as category_color, c.icon as category_icon,
          u.username, u.full_name, u.email
          FROM reports r
          LEFT JOIN categories c ON r.category_id = c.id
          LEFT JOIN users u ON r.user_id = u.id
          WHERE r.id = ? AND r.user_id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $report_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$report = $result->fetch_assoc();

if (!$report) {
    header("Location: my-reports.php?error=not_found");
    exit();
}

// Merr fotot
$images_query = "SELECT * FROM report_images WHERE report_id = ? ORDER BY uploaded_at";
$images_stmt = $conn->prepare($images_query);
$images_stmt->bind_param("i", $report_id);
$images_stmt->execute();
$images = $images_stmt->get_result();

// Merr komentet/përditësimet
$updates_query = "SELECT ru.*, u.username, u.full_name 
                  FROM report_updates ru
                  LEFT JOIN users u ON ru.user_id = u.id
                  WHERE ru.report_id = ? 
                  ORDER BY ru.created_at DESC";
$updates_stmt = $conn->prepare($updates_query);
$updates_stmt->bind_param("i", $report_id);
$updates_stmt->execute();
$updates = $updates_stmt->get_result();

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

// Funksion për të marrë URL-në e Google Maps
function getGoogleMapsUrl($latitude, $longitude, $address) {
    if ($latitude && $longitude && $latitude != 0 && $longitude != 0) {
        return "https://www.google.com/maps/search/?api=1&query={$latitude},{$longitude}";
    } else {
        // Nëse nuk ka koordinata, kërko me adresë
        $encoded_address = urlencode($address);
        return "https://www.google.com/maps/search/?api=1&query={$encoded_address}";
    }
}

// Funksion për të marrë URL-në e Waze
function getWazeUrl($latitude, $longitude, $address) {
    if ($latitude && $longitude && $latitude != 0 && $longitude != 0) {
        return "https://www.waze.com/ul?ll={$latitude},{$longitude}&navigate=yes";
    } else {
        $encoded_address = urlencode($address);
        return "https://www.waze.com/ul?q={$encoded_address}&navigate=yes";
    }
}

// Funksion për të marrë URL-në e OpenStreetMap
function getOSMUrl($latitude, $longitude) {
    if ($latitude && $longitude && $latitude != 0 && $longitude != 0) {
        return "https://www.openstreetmap.org/?mlat={$latitude}&mlon={$longitude}#map=16/{$latitude}/{$longitude}";
    }
    return "#";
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
    <!-- AOS CSS -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Lightbox CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/css/lightbox.min.css" rel="stylesheet">
    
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
            --gradient-danger: linear-gradient(135deg, #f72585 0%, #b5179e 100%);
            --gradient-success: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            --gradient-warning: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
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
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }

        /* Report Header */
        .report-header-modern {
            background: white;
            border-radius: var(--radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .report-header-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient);
        }

        .report-title-modern {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 1rem;
            color: var(--dark);
            line-height: 1.3;
        }

        .report-meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }

        .meta-item-modern {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--light);
            border-radius: var(--radius-sm);
            transition: var(--transition);
        }

        .meta-item-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        .meta-icon {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: var(--primary);
            box-shadow: var(--shadow-sm);
        }

        .meta-content {
            flex: 1;
        }

        .meta-label {
            font-size: 0.8rem;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.2rem;
        }

        .meta-value {
            font-weight: 700;
            font-size: 1rem;
            color: var(--dark);
        }

        /* Badges */
        .status-badge-modern {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            color: white;
        }

        .priority-badge-modern {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            color: white;
        }

        /* Address Styles - E RE! */
        .address-container {
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .address-text {
            color: var(--primary);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            border-bottom: 2px dashed var(--primary);
            padding-bottom: 2px;
        }

        .address-text:hover {
            color: var(--secondary);
            border-bottom-color: var(--secondary);
        }

        .map-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .map-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            border: 1px solid transparent;
        }

        .map-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow);
        }

        .map-btn.google {
            background: #4285F4;
            color: white;
        }

        .map-btn.google:hover {
            background: #3367D6;
        }

        .map-btn.waze {
            background: #33CCFF;
            color: #1E1E1E;
        }

        .map-btn.waze:hover {
            background: #00BFFF;
        }

        .map-btn.osm {
            background: #7EB43C;
            color: white;
        }

        .map-btn.osm:hover {
            background: #6A9C30;
        }

        .coordinates-badge {
            background: white;
            padding: 0.2rem 0.8rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-family: monospace;
            color: var(--gray);
            border: 1px solid #e0e0e0;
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
            color: var(--dark);
        }

        .description-title i {
            color: var(--primary);
        }

        .description-content {
            background: var(--light);
            padding: 2rem;
            border-radius: var(--radius-sm);
            line-height: 1.8;
            color: var(--dark);
            font-size: 1rem;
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
        }

        .image-card:hover {
            transform: scale(1.05);
            box-shadow: var(--shadow-lg);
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
            transition: var(--transition);
        }

        .update-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow);
        }

        .update-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .update-content {
            color: var(--dark);
            line-height: 1.6;
        }

        /* Action Buttons */
        .action-buttons-modern {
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
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
            color: white;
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
            border-color: transparent;
        }

        .btn-danger-modern {
            background: var(--gradient-danger);
            color: white;
        }

        .btn-warning-modern {
            background: var(--gradient-warning);
            color: white;
        }

        .btn-success-modern {
            background: var(--gradient-success);
            color: white;
        }

        /* Empty State */
        .empty-state-modern {
            text-align: center;
            padding: 3rem;
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
        }

        .empty-icon {
            font-size: 4rem;
            color: var(--primary);
            opacity: 0.3;
            margin-bottom: 1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .modern-container {
                padding: 0 1rem;
            }

            .report-title-modern {
                font-size: 1.5rem;
            }

            .report-meta-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons-modern {
                flex-direction: column;
            }

            .btn-modern {
                width: 100%;
                justify-content: center;
            }

            .images-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .address-container {
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media (max-width: 480px) {
            .images-grid {
                grid-template-columns: 1fr;
            }

            .map-buttons {
                width: 100%;
            }

            .map-btn {
                flex: 1;
                justify-content: center;
            }
        }

        /* Tooltip */
        [data-tooltip] {
            position: relative;
            cursor: pointer;
        }

        [data-tooltip]:before {
            content: attr(data-tooltip);
            position: absolute;
            bottom: 100%;
            left: 50%;
            transform: translateX(-50%);
            padding: 0.3rem 0.8rem;
            background: var(--dark);
            color: white;
            font-size: 0.75rem;
            border-radius: 50px;
            white-space: nowrap;
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            z-index: 10;
        }

        [data-tooltip]:hover:before {
            opacity: 1;
            visibility: visible;
            bottom: 120%;
        }
    </style>
</head>
<body>
    <!-- Modern Navbar -->
    <nav class="navbar-modern">
        <div class="modern-container">
            <div class="d-flex justify-content-between align-items-center">
                <a class="navbar-brand" href="../welcome.php">
                    <i class="fas fa-flag me-2"></i>BujanocRaporton
                </a>
                <div class="d-flex gap-2">
                    <a href="../welcome.php" class="nav-link">Kryefaqja</a>
                    <a href="new-report.php" class="nav-link">Raporto</a>
                    <a href="my-reports.php" class="nav-link active">Raportet e Mia</a>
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
        <div class="report-header-modern" data-aos="fade-up">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                <h1 class="report-title-modern">
                    <i class="fas fa-file-alt me-3" style="color: var(--primary);"></i>
                    <?php echo htmlspecialchars($report['title']); ?>
                </h1>
                <div class="d-flex gap-2">
                    <span class="status-badge-modern" style="background-color: <?php echo $status['color']; ?>">
                        <i class="fas <?php echo $status['icon']; ?>"></i>
                        <?php echo $status['text']; ?>
                    </span>
                    <span class="priority-badge-modern" style="background-color: <?php echo $priority['color']; ?>">
                        <i class="fas <?php echo $priority['icon']; ?>"></i>
                        <?php echo $priority['text']; ?>
                    </span>
                </div>
            </div>

            <div class="report-meta-grid">
                <div class="meta-item-modern">
                    <div class="meta-icon">
                        <i class="fas fa-hashtag"></i>
                    </div>
                    <div class="meta-content">
                        <div class="meta-label">ID e Raportit</div>
                        <div class="meta-value">#<?php echo $report_id; ?></div>
                    </div>
                </div>

                <div class="meta-item-modern">
                    <div class="meta-icon">
                        <i class="fas fa-folder"></i>
                    </div>
                    <div class="meta-content">
                        <div class="meta-label">Kategoria</div>
                        <div class="meta-value">
                            <span class="badge" style="background-color: <?php echo $report['category_color']; ?>; color: white;">
                                <?php if ($report['category_icon']): ?>
                                    <i class="fas <?php echo $report['category_icon']; ?> me-1"></i>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($report['category_name']); ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="meta-item-modern">
                    <div class="meta-icon">
                        <i class="fas fa-calendar"></i>
                    </div>
                    <div class="meta-content">
                        <div class="meta-label">Data e Raportimit</div>
                        <div class="meta-value"><?php echo formatDate($report['report_date']); ?></div>
                    </div>
                </div>

                <!-- Adresa - Tani e klikueshme dhe me opsione harte! -->
                <div class="meta-item-modern">
                    <div class="meta-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="meta-content">
                        <div class="meta-label">Adresa</div>
                        <div class="meta-value">
                            <div class="address-container">
                                <!-- Adresa e klikueshme që hap Google Maps -->
                                <a href="<?php echo getGoogleMapsUrl($report['latitude'], $report['longitude'], $report['address']); ?>" 
                                   target="_blank" 
                                   class="address-text"
                                   data-tooltip="Kliko për të hapur në Google Maps">
                                    <i class="fas fa-map-pin me-1"></i>
                                    <?php echo htmlspecialchars($report['address']); ?>
                                </a>
                                
                                <!-- Butonat për harta të ndryshme -->
                                <div class="map-buttons">
                                    <?php if ($report['latitude'] && $report['longitude'] && $report['latitude'] != 0 && $report['longitude'] != 0): ?>
                                        <span class="coordinates-badge" data-tooltip="Koordinatat GPS">
                                            <i class="fas fa-crosshairs me-1"></i>
                                            <?php echo number_format($report['latitude'], 6); ?>, <?php echo number_format($report['longitude'], 6); ?>
                                        </span>
                                    <?php endif; ?>
                                    
                                    <a href="<?php echo getGoogleMapsUrl($report['latitude'], $report['longitude'], $report['address']); ?>" 
                                       target="_blank" 
                                       class="map-btn google"
                                       data-tooltip="Hap në Google Maps">
                                        <i class="fab fa-google"></i>
                                        <span class="d-none d-md-inline">Google</span>
                                    </a>
                                    
                                    <a href="<?php echo getWazeUrl($report['latitude'], $report['longitude'], $report['address']); ?>" 
                                       target="_blank" 
                                       class="map-btn waze"
                                       data-tooltip="Hap në Waze">
                                        <i class="fab fa-waze"></i>
                                        <span class="d-none d-md-inline">Waze</span>
                                    </a>
                                    
                                    <?php if ($report['latitude'] && $report['longitude'] && $report['latitude'] != 0 && $report['longitude'] != 0): ?>
                                        <a href="<?php echo getOSMUrl($report['latitude'], $report['longitude']); ?>" 
                                           target="_blank" 
                                           class="map-btn osm"
                                           data-tooltip="Hap në OpenStreetMap">
                                            <i class="fas fa-map"></i>
                                            <span class="d-none d-md-inline">OSM</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="meta-item-modern">
                    <div class="meta-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="meta-content">
                        <div class="meta-label">Raportuar nga</div>
                        <div class="meta-value"><?php echo htmlspecialchars($report['full_name'] ?: $report['username']); ?></div>
                    </div>
                </div>

                <?php if ($report['resolved_date']): ?>
                <div class="meta-item-modern">
                    <div class="meta-icon">
                        <i class="fas fa-check-circle" style="color: #2ecc71;"></i>
                    </div>
                    <div class="meta-content">
                        <div class="meta-label">Data e Zgjidhjes</div>
                        <div class="meta-value"><?php echo formatDate($report['resolved_date']); ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Description Card -->
        <div class="description-card" data-aos="fade-up" data-aos-delay="100">
            <h5 class="description-title">
                <i class="fas fa-align-left"></i>
                Përshkrimi i Detajuar
            </h5>
            <div class="description-content">
                <?php echo nl2br(htmlspecialchars($report['description'])); ?>
            </div>
        </div>

        <!-- Images Section - E rregulluar me kontroll të ekzistencës -->
        <?php if ($images->num_rows > 0): ?>
            <div class="description-card" data-aos="fade-up" data-aos-delay="150">
                <h5 class="description-title">
                    <i class="fas fa-images"></i>
                    Fotot e Problemit
                </h5>
                <div class="images-grid">
                    <?php 
                    $image_count = 0;
                    while($image = $images->fetch_assoc()): 
                        $image_count++;
                        
                        // Pastro rrugën nga "../" nëse ka
                        $clean_path = str_replace('../', '', $image['image_path']);
                        $image_path = '/BujanociRaporton/' . $clean_path;
                        
                        // Kontrollo nëse fotografia ekziston
                        $physical_path = $_SERVER['DOCUMENT_ROOT'] . '/BujanociRaporton/' . $clean_path;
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
            <div class="updates-section" data-aos="fade-up" data-aos-delay="200">
                <h5 class="description-title">
                    <i class="fas fa-history"></i>
                    Përditësimet e Raportit
                </h5>
                <div class="updates-list">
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
            </div>
        <?php endif; ?>

        <!-- Action Buttons -->
        <div class="action-buttons-modern" data-aos="fade-up" data-aos-delay="250">
            <a href="my-reports.php" class="btn-modern btn-secondary-modern">
                <i class="fas fa-arrow-left"></i>
                Kthehu në Listë
            </a>
            
            <?php if ($report['status'] == 'pending'): ?>
                <a href="edit-report.php?id=<?php echo $report_id; ?>" class="btn-modern btn-warning-modern">
                    <i class="fas fa-edit"></i>
                    Modifiko Raportin
                </a>
            <?php endif; ?>
            
            <a href="print-report.php?id=<?php echo $report_id; ?>" class="btn-modern btn-primary-modern" target="_blank">
                <i class="fas fa-print"></i>
                Printo Raportin
            </a>
            
            <?php if ($report['status'] == 'resolved'): ?>
                <a href="#" class="btn-modern btn-success-modern" onclick="alert('Faleminderit për kontributin tuaj!');">
                    <i class="fas fa-star"></i>
                    Vlerëso Zgjidhjen
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/js/lightbox.min.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Lightbox options
        lightbox.option({
            'resizeDuration': 300,
            'wrapAround': true,
            'albumLabel': 'Foto %1 nga %2',
            'fadeDuration': 300,
            'imageFadeDuration': 300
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

        // Konfirmim për fshirje nëse ekziston
        const deleteBtn = document.querySelector('.btn-danger-modern');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', function(e) {
                if (!confirm('A jeni i sigurt që dëshironi të fshini këtë raport?')) {
                    e.preventDefault();
                }
            });
        }
    });
    </script>
</body>
</html>