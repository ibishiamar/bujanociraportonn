<?php
session_start();
require_once '../config/database.php';

// Kontrollo nëse përdoruesi është i loguar
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$conn = getDBConnection();
$user_id = $_SESSION['user_id'];
$report_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Merr raportin (vetëm nëse i takon përdoruesit dhe është në pritje)
$query = "SELECT * FROM reports WHERE id = ? AND user_id = ? AND status = 'pending'";
$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $report_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();
$report = $result->fetch_assoc();

if (!$report) {
    header("Location: my-reports.php?error=not_found");
    exit();
}

// Merr kategoritë
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);

// Merr departamentet
$departments_query = "SELECT * FROM departments ORDER BY name";
$departments_result = $conn->query($departments_query);

// Merr departamentin e zgjedhur (nëse ka)
$dept_query = "SELECT department_id FROM report_departments WHERE report_id = ?";
$dept_stmt = $conn->prepare($dept_query);
$dept_stmt->bind_param("i", $report_id);
$dept_stmt->execute();
$dept_result = $dept_stmt->get_result();
$selected_department = $dept_result->fetch_assoc();
$dept_stmt->close();

// Merr fotot ekzistuese
$images_query = "SELECT * FROM report_images WHERE report_id = ? ORDER BY uploaded_at";
$images_stmt = $conn->prepare($images_query);
$images_stmt->bind_param("i", $report_id);
$images_stmt->execute();
$existing_images = $images_stmt->get_result();

$error = '';
$success = '';

// Përpunimi i formës
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = intval($_POST['category_id']);
    $department_id = isset($_POST['department_id']) && !empty($_POST['department_id']) ? intval($_POST['department_id']) : NULL;
    $address = trim($_POST['address']);
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    $priority = $_POST['priority'];
    
    // Validimi
    $errors = [];
    
    if (empty($title)) $errors[] = "Titulli është i detyrueshëm.";
    if (empty($description)) $errors[] = "Përshkrimi është i detyrueshëm.";
    if (empty($address)) $errors[] = "Adresa është e detyrueshme.";
    if ($category_id <= 0) $errors[] = "Kategoria është e detyrueshme.";
    
    if (empty($errors)) {
        // Përditëso raportin
        $update_query = "UPDATE reports SET 
                        title = ?, 
                        description = ?, 
                        category_id = ?, 
                        address = ?, 
                        latitude = ?, 
                        longitude = ?, 
                        priority = ? 
                        WHERE id = ? AND user_id = ?";
        
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ssisddssi", 
            $title, $description, $category_id, 
            $address, $latitude, $longitude, 
            $priority, $report_id, $user_id
        );
        
        if ($update_stmt->execute()) {
            // Përditëso departamentin
            $dept_delete = $conn->prepare("DELETE FROM report_departments WHERE report_id = ?");
            $dept_delete->bind_param("i", $report_id);
            $dept_delete->execute();
            $dept_delete->close();
            
            if (!empty($department_id)) {
                $dept_insert = $conn->prepare("INSERT INTO report_departments (report_id, department_id, assigned_date) VALUES (?, ?, NOW())");
                $dept_insert->bind_param("ii", $report_id, $department_id);
                $dept_insert->execute();
                $dept_insert->close();
            }
            
            // Përpunimi i fotove të reja
            if (isset($_FILES['new_images']) && !empty($_FILES['new_images']['name'][0])) {
                $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/bujanoc_raporton/uploads/reports/';
                
                if (!is_dir($upload_dir)) {
                    $upload_dir = __DIR__ . '/../../uploads/reports/';
                }
                
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $uploaded_count = 0;
                for ($i = 0; $i < count($_FILES['new_images']['name']); $i++) {
                    if ($_FILES['new_images']['error'][$i] === 0) {
                        $file_ext = strtolower(pathinfo($_FILES['new_images']['name'][$i], PATHINFO_EXTENSION));
                        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
                        
                        if (in_array($file_ext, $allowed_ext)) {
                            if ($_FILES['new_images']['size'][$i] <= 5 * 1024 * 1024) {
                                $new_filename = $report_id . '_' . time() . '_' . $i . '.' . $file_ext;
                                $file_path = $upload_dir . $new_filename;
                                
                                if (move_uploaded_file($_FILES['new_images']['tmp_name'][$i], $file_path)) {
                                    $image_stmt = $conn->prepare("INSERT INTO report_images (report_id, image_path, uploaded_at) VALUES (?, ?, NOW())");
                                    $image_path_db = 'uploads/reports/' . $new_filename;
                                    $image_stmt->bind_param("is", $report_id, $image_path_db);
                                    $image_stmt->execute();
                                    $image_stmt->close();
                                    $uploaded_count++;
                                }
                            }
                        }
                    }
                }
                
                if ($uploaded_count > 0) {
                    $success = 'Raporti u përditësua me sukses! ' . $uploaded_count . ' foto të reja u ngarkuan.';
                } else {
                    $success = 'Raporti u përditësua me sukses!';
                }
            } else {
                $success = 'Raporti u përditësua me sukses!';
            }
            
            // Rifresko të dhënat
            $stmt->execute();
            $result = $stmt->get_result();
            $report = $result->fetch_assoc();
            
            // Rifresko fotot
            $images_stmt->execute();
            $existing_images = $images_stmt->get_result();
            
        } else {
            $error = 'Gabim në përditësimin e raportit.';
        }
        $update_stmt->close();
    } else {
        $error = implode("<br>", $errors);
    }
}

// Përpunimi i fshirjes së fotove
if (isset($_POST['delete_image'])) {
    $image_id = intval($_POST['delete_image']);
    
    // Merr path-in e fotos
    $path_query = "SELECT image_path FROM report_images WHERE id = ? AND report_id = ?";
    $path_stmt = $conn->prepare($path_query);
    $path_stmt->bind_param("ii", $image_id, $report_id);
    $path_stmt->execute();
    $path_result = $path_stmt->get_result();
    $image_data = $path_result->fetch_assoc();
    
    if ($image_data) {
        // Fshi nga databaza
        $delete_query = "DELETE FROM report_images WHERE id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $image_id);
        
        if ($delete_stmt->execute()) {
            // Fshi nga serveri
            $file_path = $_SERVER['DOCUMENT_ROOT'] . '/bujanoc_raporton/' . $image_data['image_path'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            $success = 'Foto u fshi me sukses!';
        }
        $delete_stmt->close();
    }
    $path_stmt->close();
}

closeDBConnection($conn);

// Funksione ndihmëse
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
    <title>Modifiko Raportin #<?php echo $report_id; ?> - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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

        /* Edit Card */
        .edit-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            position: relative;
        }

        .edit-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: var(--gradient-warning);
        }

        .edit-header {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
            padding: 2rem;
            color: white;
        }

        .edit-header h3 {
            font-weight: 700;
            font-size: 1.8rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .edit-body {
            padding: 2rem;
        }

        /* Info Alert */
        .info-alert {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1) 0%, rgba(63, 55, 201, 0.1) 100%);
            border-left: 4px solid var(--primary);
            padding: 1.5rem;
            border-radius: var(--radius-sm);
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .info-alert i {
            font-size: 1.5rem;
            color: var(--primary);
        }

        /* Form Elements */
        .form-group-modern {
            margin-bottom: 2rem;
        }

        .form-label-modern {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-label-modern i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .form-control-modern {
            width: 100%;
            padding: 1rem 1.2rem;
            border: 2px solid #e9ecef;
            border-radius: var(--radius-sm);
            font-size: 1rem;
            transition: var(--transition);
            background: white;
        }

        .form-control-modern:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-control-modern.error {
            border-color: var(--danger);
        }

        select.form-control-modern {
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%236c757d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1rem;
        }

        /* Priority Options */
        .priority-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .priority-option-modern {
            padding: 1.5rem 1rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
            text-align: center;
            background: var(--light);
        }

        .priority-option-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        .priority-option-modern.selected {
            border-color: var(--primary);
            background: white;
            box-shadow: var(--shadow);
        }

        .priority-option-modern i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .priority-option-modern.low i { color: #2ecc71; }
        .priority-option-modern.medium i { color: #f39c12; }
        .priority-option-modern.high i { color: #e74c3c; }
        .priority-option-modern.urgent i { color: #c0392b; }

        /* Map Container */
        .map-container-modern {
            height: 350px;
            border-radius: var(--radius-sm);
            border: 2px solid #e9ecef;
            margin-bottom: 1rem;
            z-index: 1;
        }

        /* Images Grid */
        .images-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .image-item {
            position: relative;
            border-radius: var(--radius-sm);
            overflow: hidden;
            aspect-ratio: 1;
            box-shadow: var(--shadow-sm);
        }

        .image-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .image-item:hover img {
            transform: scale(1.1);
        }

        .image-actions {
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            display: flex;
            gap: 0.3rem;
            opacity: 0;
            transition: var(--transition);
        }

        .image-item:hover .image-actions {
            opacity: 1;
        }

        .image-btn {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: none;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            color: white;
        }

        .image-btn.view {
            background: var(--primary);
        }

        .image-btn.delete {
            background: var(--danger);
        }

        .image-btn:hover {
            transform: scale(1.1);
        }

        /* Preview Images */
        .preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .preview-item {
            border-radius: var(--radius-sm);
            overflow: hidden;
            aspect-ratio: 1;
            border: 2px solid #e9ecef;
        }

        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid #e9ecef;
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
            background: var(--light);
            color: var(--dark);
            border: 2px solid var(--primary);
        }

        .btn-secondary-modern:hover {
            background: var(--gradient);
            border-color: transparent;
        }

        .btn-warning-modern {
            background: var(--gradient-warning);
            color: white;
        }

        /* Alerts */
        .alert-modern {
            padding: 1.2rem 1.5rem;
            border-radius: var(--radius-sm);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .alert-success-modern {
            background: linear-gradient(135deg, rgba(46, 204, 113, 0.1) 0%, rgba(39, 174, 96, 0.1) 100%);
            border-left: 4px solid #2ecc71;
            color: #27ae60;
        }

        .alert-danger-modern {
            background: linear-gradient(135deg, rgba(231, 76, 60, 0.1) 0%, rgba(192, 57, 43, 0.1) 100%);
            border-left: 4px solid #e74c3c;
            color: #c0392b;
        }

        .alert-info-modern {
            background: linear-gradient(135deg, rgba(52, 152, 219, 0.1) 0%, rgba(41, 128, 185, 0.1) 100%);
            border-left: 4px solid #3498db;
            color: #2980b9;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .modern-container {
                padding: 0 1rem;
            }

            .priority-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .action-buttons {
                flex-direction: column;
            }

            .btn-modern {
                width: 100%;
                justify-content: center;
            }

            .edit-header h3 {
                font-size: 1.4rem;
            }
        }

        @media (max-width: 480px) {
            .priority-grid {
                grid-template-columns: 1fr;
            }

            .images-grid {
                grid-template-columns: repeat(2, 1fr);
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
                    <a href="new-report.php" class="nav-link">Raporto</a>
                    <a href="my-reports.php" class="nav-link active">Raportet e Mia</a>
                    <a href="../pages/logout.php" class="nav-link">Dil</a>
                </div>
            </div>
        </div>
    </nav>

    <div class="modern-container">
        <div class="edit-card" data-aos="fade-up">
            <div class="edit-header">
                <h3>
                    <i class="fas fa-edit"></i>
                    Modifiko Raportin #<?php echo $report_id; ?>
                </h3>
            </div>

            <div class="edit-body">
                <!-- Info Alert -->
                <div class="info-alert" data-aos="fade-up" data-aos-delay="50">
                    <i class="fas fa-info-circle fa-2x"></i>
                    <div>
                        <strong>Vetëm raportet në pritje mund të modifikohen!</strong><br>
                        Pas modifikimit, raporti do të shqyrtohet sërish nga administratorët.
                    </div>
                </div>

                <!-- Alerts -->
                <?php if ($error): ?>
                    <div class="alert-modern alert-danger-modern" data-aos="fade-up" data-aos-delay="50">
                        <i class="fas fa-exclamation-circle fa-lg"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert-modern alert-success-modern" data-aos="fade-up" data-aos-delay="50">
                        <i class="fas fa-check-circle fa-lg"></i>
                        <div><?php echo $success; ?></div>
                    </div>
                <?php endif; ?>

                <!-- Form -->
                <form method="POST" enctype="multipart/form-data" id="editForm">
                    <!-- Titulli -->
                    <div class="form-group-modern" data-aos="fade-up" data-aos-delay="100">
                        <label class="form-label-modern">
                            <i class="fas fa-heading"></i>
                            Titulli i Problemit
                        </label>
                        <input type="text" class="form-control-modern" id="title" name="title" 
                               value="<?php echo htmlspecialchars($report['title']); ?>" 
                               required maxlength="200" placeholder="Shkruani titullin e problemit...">
                    </div>

                    <!-- Kategoria dhe Departamenti -->
                    <div class="row" data-aos="fade-up" data-aos-delay="150">
                        <div class="col-md-6">
                            <div class="form-group-modern">
                                <label class="form-label-modern">
                                    <i class="fas fa-folder"></i>
                                    Kategoria
                                </label>
                                <select class="form-control-modern" id="category_id" name="category_id" required>
                                    <option value="">Zgjidhni një kategori</option>
                                    <?php 
                                    if ($categories_result && $categories_result->num_rows > 0) {
                                        $categories_result->data_seek(0);
                                        while ($category = $categories_result->fetch_assoc()): ?>
                                            <option value="<?php echo $category['id']; ?>"
                                                <?php echo $report['category_id'] == $category['id'] ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endwhile;
                                    } ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group-modern">
                                <label class="form-label-modern">
                                    <i class="fas fa-building"></i>
                                    Departamenti (opsional)
                                </label>
                                <select class="form-control-modern" id="department_id" name="department_id">
                                    <option value="">Zgjidhni një departament</option>
                                    <?php 
                                    if ($departments_result && $departments_result->num_rows > 0) {
                                        $departments_result->data_seek(0);
                                        while ($department = $departments_result->fetch_assoc()): ?>
                                            <option value="<?php echo $department['id']; ?>"
                                                <?php echo ($selected_department && $selected_department['department_id'] == $department['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($department['name']); ?>
                                            </option>
                                        <?php endwhile;
                                    } ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Përshkrimi -->
                    <div class="form-group-modern" data-aos="fade-up" data-aos-delay="200">
                        <label class="form-label-modern">
                            <i class="fas fa-align-left"></i>
                            Përshkrimi i Detajuar
                        </label>
                        <textarea class="form-control-modern" id="description" name="description" 
                                  rows="6" required placeholder="Përshkruani problemin në detaje..."><?php echo htmlspecialchars($report['description']); ?></textarea>
                    </div>

                    <!-- Prioriteti -->
                    <div class="form-group-modern" data-aos="fade-up" data-aos-delay="250">
                        <label class="form-label-modern">
                            <i class="fas fa-exclamation-triangle"></i>
                            Prioriteti
                        </label>
                        <div class="priority-grid">
                            <div class="priority-option-modern low <?php echo $report['priority'] == 'low' ? 'selected' : ''; ?>" data-priority="low">
                                <i class="fas fa-thermometer-empty fa-2x"></i>
                                <div><strong>I ulët</strong></div>
                                <small>Jo urgjent</small>
                            </div>
                            <div class="priority-option-modern medium <?php echo $report['priority'] == 'medium' ? 'selected' : ''; ?>" data-priority="medium">
                                <i class="fas fa-thermometer-half fa-2x"></i>
                                <div><strong>Mesatar</strong></div>
                                <small>Rregullojmë së shpejti</small>
                            </div>
                            <div class="priority-option-modern high <?php echo $report['priority'] == 'high' ? 'selected' : ''; ?>" data-priority="high">
                                <i class="fas fa-thermometer-three-quarters fa-2x"></i>
                                <div><strong>I lartë</strong></div>
                                <small>Kërkon vëmendje</small>
                            </div>
                            <div class="priority-option-modern urgent <?php echo $report['priority'] == 'urgent' ? 'selected' : ''; ?>" data-priority="urgent">
                                <i class="fas fa-thermometer-full fa-2x"></i>
                                <div><strong>Urgjent</strong></div>
                                <small>Rrezik për jetën</small>
                            </div>
                        </div>
                        <input type="radio" class="d-none" name="priority" value="low" id="priority_low" <?php echo $report['priority'] == 'low' ? 'checked' : ''; ?>>
                        <input type="radio" class="d-none" name="priority" value="medium" id="priority_medium" <?php echo $report['priority'] == 'medium' ? 'checked' : ''; ?>>
                        <input type="radio" class="d-none" name="priority" value="high" id="priority_high" <?php echo $report['priority'] == 'high' ? 'checked' : ''; ?>>
                        <input type="radio" class="d-none" name="priority" value="urgent" id="priority_urgent" <?php echo $report['priority'] == 'urgent' ? 'checked' : ''; ?>>
                    </div>

                    <!-- Adresa dhe Harta -->
                    <div class="form-group-modern" data-aos="fade-up" data-aos-delay="300">
                        <label class="form-label-modern">
                            <i class="fas fa-map-marker-alt"></i>
                            Adresa
                        </label>
                        <input type="text" class="form-control-modern" id="address" name="address" 
                               value="<?php echo htmlspecialchars($report['address']); ?>" 
                               required placeholder="Shkruani adresën...">
                    </div>

                    <div class="form-group-modern" data-aos="fade-up" data-aos-delay="350">
                        <div id="map" class="map-container-modern"></div>
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i> Klikoni në hartë për të ndryshuar vendndodhjen ose tërhiqni shenjuesin.
                        </small>
                    </div>

                    <div class="row" data-aos="fade-up" data-aos-delay="400">
                        <div class="col-md-6">
                            <div class="form-group-modern">
                                <label class="form-label-modern">
                                    <i class="fas fa-latitude"></i>
                                    Gjerësia gjeografike
                                </label>
                                <input type="number" step="any" class="form-control-modern" id="latitude" name="latitude" 
                                       value="<?php echo $report['latitude']; ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group-modern">
                                <label class="form-label-modern">
                                    <i class="fas fa-longitude"></i>
                                    Gjatësia gjeografike
                                </label>
                                <input type="number" step="any" class="form-control-modern" id="longitude" name="longitude" 
                                       value="<?php echo $report['longitude']; ?>" readonly>
                            </div>
                        </div>
                    </div>

                    <!-- Fotot ekzistuese -->
                    <?php if ($existing_images->num_rows > 0): ?>
                        <div class="form-group-modern" data-aos="fade-up" data-aos-delay="450">
                            <label class="form-label-modern">
                                <i class="fas fa-images"></i>
                                Fotot ekzistuese
                            </label>
                            <div class="images-grid">
                                <?php 
                                $existing_images->data_seek(0);
                                while($image = $existing_images->fetch_assoc()): 
                                ?>
                                    <div class="image-item">
                                        <img src="../<?php echo $image['image_path']; ?>" alt="Foto">
                                        <div class="image-actions">
                                            <button type="button" class="image-btn view" onclick="window.open('../<?php echo $image['image_path']; ?>', '_blank')" title="Shiko">
                                                <i class="fas fa-eye"></i>
                                            </button>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('A jeni i sigurt që dëshironi ta fshini këtë foto?');">
                                                <input type="hidden" name="delete_image" value="<?php echo $image['id']; ?>">
                                                <button type="submit" class="image-btn delete" title="Fshi">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Foto të reja -->
                    <div class="form-group-modern" data-aos="fade-up" data-aos-delay="500">
                        <label class="form-label-modern">
                            <i class="fas fa-cloud-upload-alt"></i>
                            Shto foto të reja
                        </label>
                        <input type="file" class="form-control-modern" id="new_images" name="new_images[]" 
                               accept="image/jpeg,image/png,image/gif" multiple>
                        <small class="text-muted d-block mt-2">
                            <i class="fas fa-info-circle"></i> Formate të lejuara: JPG, PNG, GIF. 
                            Madhësia maksimale: 5MB për foto. Maksimumi 5 foto gjithsej.
                        </small>
                        <div id="photoLimitWarning" class="text-danger mt-2"></div>
                    </div>

                    <!-- Parapamja e fotove të reja -->
                    <div class="form-group-modern" data-aos="fade-up" data-aos-delay="550">
                        <label class="form-label-modern">
                            <i class="fas fa-eye"></i>
                            Parapamja e fotove të reja
                        </label>
                        <div id="imagePreview" class="preview-grid"></div>
                    </div>

                    <!-- Butonat -->
                    <div class="action-buttons" data-aos="fade-up" data-aos-delay="600">
                        <a href="my-reports.php" class="btn-modern btn-secondary-modern">
                            <i class="fas fa-times"></i>
                            Anulo
                        </a>
                        <button type="submit" class="btn-modern btn-warning-modern">
                            <i class="fas fa-save"></i>
                            Ruaj Ndryshimet
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize AOS
        AOS.init({
            duration: 800,
            once: true,
            offset: 100
        });

        // Map initialization
        const lat = <?php echo $report['latitude']; ?>;
        const lng = <?php echo $report['longitude']; ?>;
        
        const map = L.map('map').setView([lat, lng], 15);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);
        
        const marker = L.marker([lat, lng], {
            draggable: true
        }).addTo(map);
        
        marker.on('dragend', function(e) {
            const latlng = marker.getLatLng();
            updateCoordinates(latlng);
            reverseGeocode(latlng);
        });
        
        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            updateCoordinates(e.latlng);
            reverseGeocode(e.latlng);
        });
        
        function updateCoordinates(latlng) {
            document.getElementById('latitude').value = latlng.lat.toFixed(6);
            document.getElementById('longitude').value = latlng.lng.toFixed(6);
        }
        
        function reverseGeocode(latlng) {
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${latlng.lat}&lon=${latlng.lng}`)
                .then(response => response.json())
                .then(data => {
                    if (data.display_name) {
                        document.getElementById('address').value = data.display_name;
                    }
                })
                .catch(error => console.error('Geocoding error:', error));
        }
        
        // Priority selection
        document.querySelectorAll('.priority-option-modern').forEach(option => {
            option.addEventListener('click', function() {
                const priority = this.getAttribute('data-priority');
                document.querySelectorAll('.priority-option-modern').forEach(opt => {
                    opt.classList.remove('selected');
                });
                this.classList.add('selected');
                document.getElementById('priority_' + priority).checked = true;
            });
        });
        
        // Image preview for new images
        document.getElementById('new_images').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const files = Array.from(this.files);
            const warningEl = document.getElementById('photoLimitWarning');
            
            preview.innerHTML = '';
            warningEl.textContent = '';
            
            const existingImagesCount = <?php echo $existing_images->num_rows; ?>;
            
            if (files.length + existingImagesCount > 5) {
                warningEl.textContent = 'Totali i fotove (ekzistuese + të reja) nuk mund të kalojë 5!';
                this.value = '';
                return;
            }
            
            files.forEach((file, index) => {
                if (!file.type.startsWith('image/')) {
                    warningEl.textContent = 'Formati i skedarit nuk lejohet. Lejohen vetëm foto.';
                    this.value = '';
                    preview.innerHTML = '';
                    return;
                }
                
                if (file.size > 5 * 1024 * 1024) {
                    warningEl.textContent = `Fotoja "${file.name}" është më e madhe se 5MB.`;
                    this.value = '';
                    preview.innerHTML = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'preview-item';
                    
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.title = file.name;
                    
                    div.appendChild(img);
                    preview.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
        });

        // Form validation
        document.getElementById('editForm').addEventListener('submit', function(e) {
            let isValid = true;
            const title = document.getElementById('title').value.trim();
            const description = document.getElementById('description').value.trim();
            const category = document.getElementById('category_id').value;
            const address = document.getElementById('address').value.trim();

            if (!title) {
                alert('Titulli është i detyrueshëm!');
                isValid = false;
            } else if (!description) {
                alert('Përshkrimi është i detyrueshëm!');
                isValid = false;
            } else if (!category) {
                alert('Kategoria është e detyrueshme!');
                isValid = false;
            } else if (!address) {
                alert('Adresa është e detyrueshme!');
                isValid = false;
            }

            if (!isValid) {
                e.preventDefault();
            }
        });
    });
    </script>
</body>
</html>