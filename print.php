<?php
session_start();
require_once '../config/database.php';

// Kontrollo nëse përdoruesi është i loguar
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

closeDBConnection($conn);

// Funksione ndihmëse
function getStatusText($status) {
    $statuses = [
        'pending' => 'Në Pritje',
        'in_progress' => 'Në Progres',
        'resolved' => 'Zgjidhur',
        'rejected' => 'Refuzuar'
    ];
    return $statuses[$status] ?? $status;
}

function getPriorityText($priority) {
    $priorities = [
        'low' => 'I ulët',
        'medium' => 'Mesatar',
        'high' => 'I lartë',
        'urgent' => 'Urgjent'
    ];
    return $priorities[$priority] ?? $priority;
}

function getStatusColor($status) {
    $colors = [
        'pending' => '#f39c12',
        'in_progress' => '#3498db',
        'resolved' => '#2ecc71',
        'rejected' => '#e74c3c'
    ];
    return $colors[$status] ?? '#95a5a6';
}

function getPriorityColor($priority) {
    $colors = [
        'low' => '#2ecc71',
        'medium' => '#f39c12',
        'high' => '#e74c3c',
        'urgent' => '#c0392b'
    ];
    return $colors[$priority] ?? '#95a5a6';
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printo Raportin #<?php echo $report_id; ?> - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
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
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: var(--dark);
            padding: 2rem;
        }

        @media print {
            body {
                background: white;
                padding: 0.5in;
            }
            
            .no-print {
                display: none !important;
            }
            
            .print-only {
                display: block !important;
            }
            
            .page-break {
                page-break-before: always;
            }
            
            a {
                text-decoration: none;
                color: black;
            }
            
            .badge {
                border: 1px solid #000 !important;
                color: #000 !important;
                background: transparent !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            
            .print-card {
                box-shadow: none !important;
                border: 1px solid #ddd !important;
            }
            
            .print-header {
                background: none !important;
                color: black !important;
            }
        }

        /* Print Button */
        .print-btn {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1rem;
            display: inline-flex;
            align-items: center;
            gap: 0.8rem;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.3);
            z-index: 1000;
        }

        .print-btn:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(67, 97, 238, 0.4);
        }

        /* Print Container */
        .print-container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Print Card */
        .print-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        /* Print Header */
        .print-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 2rem;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .print-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 20px 20px;
            opacity: 0.3;
        }

        .print-logo {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            letter-spacing: -1px;
        }

        .print-logo i {
            margin-right: 1rem;
        }

        .print-subtitle {
            font-size: 1rem;
            opacity: 0.9;
            letter-spacing: 1px;
        }

        .print-badge {
            display: inline-block;
            background: rgba(255,255,255,0.2);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 700;
            margin-top: 1rem;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }

        /* Print Body */
        .print-body {
            padding: 3rem;
        }

        /* Title */
        .print-title {
            font-size: 2rem;
            font-weight: 800;
            color: var(--dark);
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 3px solid var(--primary);
            line-height: 1.4;
        }

        /* Info Grid */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .info-section {
            background: var(--light);
            border-radius: 15px;
            padding: 1.5rem;
        }

        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title i {
            font-size: 1.2rem;
        }

        .info-row {
            display: flex;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px dashed #dee2e6;
        }

        .info-row:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .info-label {
            width: 40%;
            font-weight: 600;
            color: var(--gray);
            font-size: 0.9rem;
        }

        .info-value {
            width: 60%;
            font-weight: 500;
            color: var(--dark);
        }

        /* Badges */
        .badge-print {
            display: inline-block;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.9rem;
            color: white;
        }

        /* Description */
        .description-box {
            background: var(--light);
            border-radius: 15px;
            padding: 2rem;
            margin: 2rem 0;
            border-left: 4px solid var(--primary);
        }

        .description-box p {
            line-height: 1.8;
            color: var(--dark);
            margin: 0;
        }

        /* Images Grid */
        .print-images {
            margin-top: 2rem;
        }

        .images-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .images-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
        }

        .print-image-item {
            text-align: center;
        }

        .print-image {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #dee2e6;
            padding: 0.3rem;
            background: white;
        }

        .image-caption {
            margin-top: 0.5rem;
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* Footer */
        .print-footer {
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px dashed #dee2e6;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .qr-placeholder {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .qr-code {
            width: 60px;
            height: 60px;
            background: linear-gradient(45deg, #f8f9fa 25%, #e9ecef 25%, #e9ecef 50%, #f8f9fa 50%, #f8f9fa 75%, #e9ecef 75%, #e9ecef 100%);
            background-size: 10px 10px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            color: var(--gray);
            border: 1px solid #dee2e6;
        }

        /* Back Button */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.8rem 1.5rem;
            background: white;
            color: var(--primary);
            border: 2px solid var(--primary);
            border-radius: 50px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .back-button:hover {
            background: var(--primary);
            color: white;
            transform: translateX(-5px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }

            .info-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .images-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .print-body {
                padding: 1.5rem;
            }

            .print-title {
                font-size: 1.5rem;
            }

            .print-btn {
                bottom: 20px;
                right: 20px;
                padding: 0.8rem 1.5rem;
                font-size: 0.9rem;
            }
        }

        @media (max-width: 480px) {
            .images-grid {
                grid-template-columns: 1fr;
            }

            .print-footer {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <!-- Print Button -->
    <button onclick="window.print()" class="print-btn no-print">
        <i class="fas fa-print"></i>
        <span>Printo Raportin</span>
        <i class="fas fa-arrow-right"></i>
    </button>

    <div class="print-container">
        <!-- Main Print Card -->
        <div class="print-card">
            <!-- Header -->
            <div class="print-header">
                <div class="print-logo">
                    <i class="fas fa-flag"></i>
                    BujanocRaporton
                </div>
                <div class="print-subtitle">
                    Platforma për raportimin e problemeve në qytet
                </div>
                <div class="print-badge">
                    <i class="fas fa-file-alt me-2"></i>
                    RAPORTI #<?php echo $report_id; ?>
                </div>
            </div>

            <!-- Body -->
            <div class="print-body">
                <!-- Title -->
                <h1 class="print-title">
                    <?php echo htmlspecialchars($report['title']); ?>
                </h1>

                <!-- Info Grid -->
                <div class="info-grid">
                    <!-- Left Column -->
                    <div class="info-section">
                        <h3 class="section-title">
                            <i class="fas fa-info-circle"></i>
                            Detajet e Raportit
                        </h3>
                        
                        <div class="info-row">
                            <span class="info-label">Kategoria:</span>
                            <span class="info-value">
                                <span class="badge-print" style="background-color: <?php echo $report['category_color']; ?>;">
                                    <?php if ($report['category_icon']): ?>
                                        <i class="fas <?php echo $report['category_icon']; ?> me-1"></i>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($report['category_name']); ?>
                                </span>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Statusi:</span>
                            <span class="info-value">
                                <span class="badge-print" style="background-color: <?php echo getStatusColor($report['status']); ?>;">
                                    <i class="fas <?php 
                                        echo $report['status'] == 'pending' ? 'fa-clock' : 
                                            ($report['status'] == 'in_progress' ? 'fa-spinner' : 
                                            ($report['status'] == 'resolved' ? 'fa-check-circle' : 'fa-times-circle')); 
                                    ?> me-1"></i>
                                    <?php echo getStatusText($report['status']); ?>
                                </span>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Prioriteti:</span>
                            <span class="info-value">
                                <span class="badge-print" style="background-color: <?php echo getPriorityColor($report['priority']); ?>;">
                                    <i class="fas <?php 
                                        echo $report['priority'] == 'low' ? 'fa-thermometer-empty' : 
                                            ($report['priority'] == 'medium' ? 'fa-thermometer-half' : 
                                            ($report['priority'] == 'high' ? 'fa-thermometer-three-quarters' : 'fa-thermometer-full')); 
                                    ?> me-1"></i>
                                    <?php echo getPriorityText($report['priority']); ?>
                                </span>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Raportuar nga:</span>
                            <span class="info-value">
                                <i class="fas fa-user me-1"></i>
                                <?php echo htmlspecialchars($report['full_name'] ?: $report['username']); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Email:</span>
                            <span class="info-value">
                                <i class="fas fa-envelope me-1"></i>
                                <?php echo htmlspecialchars($report['email']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Right Column -->
                    <div class="info-section">
                        <h3 class="section-title">
                            <i class="fas fa-map-marker-alt"></i>
                            Vendndodhja
                        </h3>

                        <div class="info-row">
                            <span class="info-label">Data e raportimit:</span>
                            <span class="info-value">
                                <i class="fas fa-calendar me-1"></i>
                                <?php echo date('d/m/Y H:i', strtotime($report['report_date'])); ?>
                            </span>
                        </div>

                        <?php if ($report['resolved_date']): ?>
                        <div class="info-row">
                            <span class="info-label">Data e zgjidhjes:</span>
                            <span class="info-value">
                                <i class="fas fa-check-circle me-1" style="color: #2ecc71;"></i>
                                <?php echo date('d/m/Y H:i', strtotime($report['resolved_date'])); ?>
                            </span>
                        </div>
                        <?php endif; ?>

                        <div class="info-row">
                            <span class="info-label">Adresa:</span>
                            <span class="info-value">
                                <i class="fas fa-map-pin me-1" style="color: #e74c3c;"></i>
                                <?php echo htmlspecialchars($report['address']); ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Koordinatat:</span>
                            <span class="info-value">
                                <i class="fas fa-location-dot me-1"></i>
                                <?php echo $report['latitude']; ?>, <?php echo $report['longitude']; ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Link në hartë:</span>
                            <span class="info-value">
                                <a href="https://www.google.com/maps?q=<?php echo $report['latitude']; ?>,<?php echo $report['longitude']; ?>" 
                                   target="_blank" class="no-print">
                                    <i class="fas fa-external-link-alt me-1"></i>
                                    Shiko në Google Maps
                                </a>
                                <span class="print-only">
                                    https://maps.google.com/?q=<?php echo $report['latitude']; ?>,<?php echo $report['longitude']; ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div class="description-box">
                    <h3 class="section-title" style="margin-top: 0; margin-bottom: 1rem;">
                        <i class="fas fa-align-left"></i>
                        Përshkrimi i Detajuar
                    </h3>
                    <p><?php echo nl2br(htmlspecialchars($report['description'])); ?></p>
                </div>

                <!-- Images -->
                <?php if ($images->num_rows > 0): ?>
                    <div class="print-images">
                        <h3 class="images-title">
                            <i class="fas fa-images"></i>
                            Fotot e Problemit
                        </h3>

                        <div class="images-grid">
                            <?php 
                            $image_count = 0;
                            while($image = $images->fetch_assoc()): 
                                $image_count++;
                            ?>
                                <div class="print-image-item">
                                    <img src="../<?php echo $image['image_path']; ?>" 
                                         class="print-image" 
                                         alt="Foto <?php echo $image_count; ?>">
                                    <div class="image-caption">
                                        <i class="fas fa-camera me-1"></i>
                                        Foto <?php echo $image_count; ?>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Footer -->
                <div class="print-footer">
                    <div>
                        <i class="fas fa-calendar-alt me-2"></i>
                        Printuar më: <?php echo date('d/m/Y H:i'); ?>
                    </div>
                    
                    <div class="qr-placeholder">
                        <div class="qr-code">
                            <i class="fas fa-qrcode fa-2x"></i>
                        </div>
                        <div>
                            <div><strong>ID e raportit:</strong> #<?php echo $report_id; ?></div>
                            <div><small>Skano për detaje</small></div>
                        </div>
                    </div>
                </div>

                <!-- Verification Stamp -->
                <div style="text-align: center; margin-top: 2rem; opacity: 0.7; font-size: 0.8rem;">
                    <i class="fas fa-check-circle" style="color: #2ecc71;"></i>
                    Ky dokument është gjeneruar automatikisht nga sistemi BujanocRaporton
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="text-center no-print" style="margin-top: 2rem;">
            <a href="view.php?id=<?php echo $report_id; ?>" class="back-button">
                <i class="fas fa-arrow-left"></i>
                Kthehu në Raport
            </a>
            <a href="my-reports.php" class="back-button" style="margin-left: 1rem;">
                <i class="fas fa-list"></i>
        Të gjitha raportet
            </a>
        </div>
    </div>

    <!-- Auto-print Script -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('auto') === '1') {
            setTimeout(() => {
                window.print();
            }, 500);
        }
    });
    </script>
</body>
</html>