<?php 
session_start();
require_once '../config/database.php';

// Kontrollo nëse përdoruesi është i loguar
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=new-report");
    exit();
}

$conn = getDBConnection();

// Merr kategoritë nga databaza
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);

// Nëse nuk ka kategori në databazë, shtoji ato
if ($categories_result->num_rows == 0) {
    $default_categories = [
        ['name' => 'Rrugë dhe Infrastrukturë', 'description' => 'Probleme me rrugët, trotuaret, shenjat rrugore', 'icon' => 'fa-road', 'color' => '#4361ee'],
        ['name' => 'Ndriçim Publik', 'description' => 'Probleme me ndriçimin e rrugëve, parkut, hapësirave publike', 'icon' => 'fa-lightbulb', 'color' => '#ffc107'],
        ['name' => 'Ujësjellës dhe Kanalizim', 'description' => 'Rrjedhje uji, bllokime kanalizimi, probleme me ujë të pijshëm', 'icon' => 'fa-tint', 'color' => '#17a2b8'],
        ['name' => 'Mbeturina dhe Pastërti', 'description' => 'Grumbullime mbeturinash, deponi ilegale, pastrimi i qytetit', 'icon' => 'fa-trash', 'color' => '#28a745'],
        ['name' => 'Parqe dhe Hapësira të Gjelbra', 'description' => 'Mirëmbajtja e parqeve, pemëve, lulishteve', 'icon' => 'fa-tree', 'color' => '#20c997'],
        ['name' => 'Ndërtime Pa Leje', 'description' => 'Ndërtime ilegale, shkelje të lejeve të ndërtimit', 'icon' => 'fa-building', 'color' => '#dc3545'],
        ['name' => 'Trafik dhe Parkim', 'description' => 'Probleme me trafikun, parkim të ndaluar, sinjalistikë', 'icon' => 'fa-car', 'color' => '#fd7e14'],
        ['name' => 'Zhurma dhe Ndotje', 'description' => 'Zhurma e tepërt, ndotje e ajrit, ndotje akustike', 'icon' => 'fa-volume-up', 'color' => '#6f42c1'],
        ['name' => 'Kafshë endacake', 'description' => 'Probleme me kafshë endacake, strehimore', 'icon' => 'fa-paw', 'color' => '#795548'],
        ['name' => 'Transport Publik', 'description' => 'Probleme me autobusët, stacionet, oraret', 'icon' => 'fa-bus', 'color' => '#007bff'],
        ['name' => 'Shëndetësi', 'description' => 'Probleme në institucionet shëndetësore', 'icon' => 'fa-hospital', 'color' => '#e83e8c'],
        ['name' => 'Arsim', 'description' => 'Probleme në shkolla, kopshte, institucione arsimore', 'icon' => 'fa-graduation-cap', 'color' => '#20c997'],
        ['name' => 'Siguri', 'description' => 'Probleme të sigurisë, ndriçim, patrullim', 'icon' => 'fa-shield-alt', 'color' => '#343a40'],
        ['name' => 'Emergjenca', 'description' => 'Situata emergjente, rrezike', 'icon' => 'fa-ambulance', 'color' => '#dc3545'],
        // Kategori të reja
        [
            'name' => 'Ujërat e Zeza dhe Kanale',
            'description' => 'Probleme me kanalet e ujërave të zeza, erë e keqe, derdhje',
            'icon' => 'fa-water',
            'color' => '#0d6efd'
        ],
        [
            'name' => 'Trotuare dhe Shtigje',
            'description' => 'Trotuare të dëmtuara, shtigje të bllokuara, pengesa për këmbësorë',
            'icon' => 'fa-walking',
            'color' => '#6c757d'
        ],
        [
            'name' => 'Godina të Braktisura',
            'description' => 'Objekte të rrënuara, rrezik shembjeje, ndërtesa të braktisura',
            'icon' => 'fa-warehouse',
            'color' => '#343a40'
        ],
        [
            'name' => 'Sinjalistikë Rrugore',
            'description' => 'Shenja rrugore të dëmtuara, të munguara ose të pavlefshme',
            'icon' => 'fa-sign',
            'color' => '#ffc107'
        ],
        [
            'name' => 'Bari i Keq dhe Bimësi',
            'description' => 'Bimësi e egër, bar i lartë, degë pemësh që pengojnë',
            'icon' => 'fa-leaf',
            'color' => '#198754'
        ],
        [
            'name' => 'Ndërprerje e Shërbimeve',
            'description' => 'Ndërprerje e rrymës, ujit, ngrohjes ose internetit',
            'icon' => 'fa-bolt',
            'color' => '#ffc107'
        ],
        [
            'name' => 'Aksidente dhe Rreziqe',
            'description' => 'Aksidente trafiku, rreziqe të menjëhershme, situata të rrezikshme',
            'icon' => 'fa-exclamation-triangle',
            'color' => '#dc3545'
        ],
        [
            'name' => 'Vandalizëm',
            'description' => 'Grafite, dëmtime të pronës publike, shkatërrime',
            'icon' => 'fa-spray-can',
            'color' => '#6f42c1'
        ],
        [
            'name' => 'Sport dhe Rekreacion',
            'description' => 'Probleme me terrenet sportive, pajisje të dëmtuara, fusha loje',
            'icon' => 'fa-futbol',
            'color' => '#20c997'
        ],
        [
            'name' => 'Treg dhe Tregti',
            'description' => 'Tregti ilegale, shitje në rrugë, probleme me tezgat',
            'icon' => 'fa-store',
            'color' => '#fd7e14'
        ],
        [
            'name' => 'Furnizim me Ujë',
            'description' => 'Mungesë uji, presion i ulët, cilësi e dobët e ujit',
            'icon' => 'fa-faucet',
            'color' => '#0dcaf0'
        ],
        [
            'name' => 'Menaxhimi i Mbeturinave',
            'description' => 'Kontejnerë të tejmbushur, mbeturina të pa grumbulluara, riciklim',
            'icon' => 'fa-dumpster',
            'color' => '#198754'
        ],
        [
            'name' => 'Ura dhe Nënkalime',
            'description' => 'Dëmtime në ura, nënkalime të pabanueshme, mungesë ndriçimi',
            'icon' => 'fa-bridge',
            'color' => '#8b4513'
        ],
        [
            'name' => 'Ndihmë Sociale',
            'description' => 'Probleme sociale, persona në nevojë, strehim',
            'icon' => 'fa-hand-holding-heart',
            'color' => '#e83e8c'
        ]
    ];
    
    foreach ($default_categories as $cat) {
        $insert = $conn->prepare("INSERT INTO categories (name, description, icon, color) VALUES (?, ?, ?, ?)");
        $insert->bind_param("ssss", $cat['name'], $cat['description'], $cat['icon'], $cat['color']);
        $insert->execute();
    }
    
    $categories_result = $conn->query($categories_query);
}

// Merr departamentet
$departments_query = "SELECT * FROM departments ORDER BY name";
$departments_result = $conn->query($departments_query);

$error = '';
$success = '';

// Përpunimi i formës kur dërgohet
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : 0;
    $department_id = isset($_POST['department_id']) && !empty($_POST['department_id']) ? intval($_POST['department_id']) : NULL;
    $address = trim($_POST['address']);
    $latitude = floatval($_POST['latitude']);
    $longitude = floatval($_POST['longitude']);
    $priority = isset($_POST['priority']) ? $_POST['priority'] : 'medium';
    
    $errors = [];
    
    if (empty($title)) $errors[] = "Titulli është i detyrueshëm.";
    if (empty($description)) $errors[] = "Përshkrimi është i detyrueshëm.";
    if (empty($address)) $errors[] = "Adresa është e detyrueshme.";
    if ($category_id <= 0) $errors[] = "Kategoria është e detyrueshme.";
    
    if (empty($errors)) {
        // Ruaj raportin
        $stmt = $conn->prepare("INSERT INTO reports (user_id, category_id, title, description, address, latitude, longitude, priority, status, report_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("iisssdds", $_SESSION['user_id'], $category_id, $title, $description, $address, $latitude, $longitude, $priority);
        
        if ($stmt->execute()) {
            $report_id = $stmt->insert_id;
            
            // Ruaj departamentin nëse është zgjedhur
            if (!empty($department_id)) {
                $dept_stmt = $conn->prepare("INSERT INTO report_departments (report_id, department_id, assigned_date) VALUES (?, ?, NOW())");
                $dept_stmt->bind_param("ii", $report_id, $department_id);
                $dept_stmt->execute();
                $dept_stmt->close();
            }
            
            // Përpunimi i fotove
            if (isset($_FILES['images']) && !empty($_FILES['images']['name'][0])) {
                // Krijo direktoriumin uploads/reports nëse nuk ekziston
                $upload_dir = $_SERVER['DOCUMENT_ROOT'] . '/BujanociRaporton/uploads/reports/';
                
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $uploaded_count = 0;
                
                for ($i = 0; $i < count($_FILES['images']['name']); $i++) {
                    if ($_FILES['images']['error'][$i] === 0) {
                        $file_ext = strtolower(pathinfo($_FILES['images']['name'][$i], PATHINFO_EXTENSION));
                        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
                        
                        if (in_array($file_ext, $allowed_ext)) {
                            if ($_FILES['images']['size'][$i] <= 5 * 1024 * 1024) {
                                // Krijo emër unik për foton
                                $new_filename = $report_id . '_' . time() . '_' . $i . '.' . $file_ext;
                                $file_path = $upload_dir . $new_filename;
                                
                                if (move_uploaded_file($_FILES['images']['tmp_name'][$i], $file_path)) {
                                    // Rruga relative për databazë
                                    $image_path_db = 'uploads/reports/' . $new_filename;
                                    
                                    $image_stmt = $conn->prepare("INSERT INTO report_images (report_id, image_path, uploaded_at) VALUES (?, ?, NOW())");
                                    $image_stmt->bind_param("is", $report_id, $image_path_db);
                                    
                                    if ($image_stmt->execute()) {
                                        $uploaded_count++;
                                    }
                                    $image_stmt->close();
                                }
                            }
                        }
                    }
                }
            }
            
            $success = 'Raporti u dërgua me sukses! Numri i raportit tuaj: #' . $report_id;
            header("Location: new-report.php?success=" . urlencode($success));
            exit();
        } else {
            $error = 'Gabim në ruajtjen e raportit: ' . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = implode("<br>", $errors);
    }
}

if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raporto Problem - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --primary-light: #4895ef;
            --secondary: #3f37c9;
            --success: #10b981;
            --danger: #ef4444;
            --warning: #f59e0b;
            --dark: #111827;
            --light: #f9fafb;
            --gray: #6b7280;
            --gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0,0,0,0.1);
            --radius: 24px;
            --radius-sm: 16px;
            --transition: all 0.2s ease;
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
        }

        .modern-container {
            max-width: 1000px;
            margin: 2rem auto;
            padding: 0 1.5rem;
        }

        .main-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
        }

        .card-header {
            background: var(--gradient);
            padding: 2rem;
            color: white;
        }

        .card-header h2 {
            font-weight: 700;
            font-size: 1.8rem;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .card-body {
            padding: 2.5rem;
        }

        /* Step Indicator */
        .steps {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3rem;
            position: relative;
            padding: 0 1rem;
        }

        .step-connector {
            position: absolute;
            top: 30px;
            left: 60px;
            right: 60px;
            height: 3px;
            background: #e5e7eb;
            z-index: 1;
        }

        .step-connector-fill {
            height: 100%;
            background: var(--gradient);
            transition: width 0.3s ease;
            width: 0%;
        }

        .step-item {
            text-align: center;
            flex: 1;
            position: relative;
            z-index: 2;
        }

        .step-circle {
            width: 60px;
            height: 60px;
            background: white;
            border: 3px solid #e5e7eb;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-weight: 700;
            font-size: 1.3rem;
            color: #9ca3af;
            transition: var(--transition);
            box-shadow: var(--shadow);
        }

        .step-item.active .step-circle {
            border-color: transparent;
            background: var(--gradient);
            color: white;
            transform: scale(1.1);
        }

        .step-label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #9ca3af;
            text-transform: uppercase;
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.95rem;
            color: var(--dark);
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .required-field::after {
            content: "*";
            color: var(--danger);
            margin-left: 4px;
        }

        .form-control, .form-select {
            width: 100%;
            padding: 0.875rem 1.2rem;
            border: 2px solid #e5e7eb;
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            transition: var(--transition);
        }

        .form-control:focus, .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(67, 97, 238, 0.1);
        }

        /* Category Grid */
        .category-search {
            margin-bottom: 1rem;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
            margin: 1.5rem 0;
            max-height: 500px;
            overflow-y: auto;
            padding: 0.5rem;
        }

        .category-card {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: var(--radius-sm);
            padding: 1.2rem;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .category-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--primary);
        }

        .category-card.selected {
            border-color: var(--primary);
            background: #f0f4ff;
        }

        .category-icon {
            font-size: 2.5rem;
            margin-bottom: 0.8rem;
        }

        .category-name {
            font-weight: 600;
            font-size: 1rem;
            color: var(--dark);
        }

        /* Priority Grid */
        .priority-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-top: 0.5rem;
        }

        .priority-card {
            padding: 1.2rem 0.8rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid transparent;
            text-align: center;
            background: white;
            box-shadow: var(--shadow);
        }

        .priority-card.selected {
            border-color: var(--primary);
            background: #f0f4ff;
        }

        .priority-card i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }

        .priority-card[data-priority="low"] i { color: #10b981; }
        .priority-card[data-priority="medium"] i { color: #f59e0b; }
        .priority-card[data-priority="high"] i { color: #ef4444; }
        .priority-card[data-priority="urgent"] i { color: #7f1d1d; }

        /* Map Container */
        .map-wrapper {
            border-radius: var(--radius-sm);
            overflow: hidden;
            border: 2px solid #e5e7eb;
            box-shadow: var(--shadow);
            height: 400px;
        }

        #map {
            height: 100%;
            width: 100%;
            z-index: 1;
        }

        /* Image Preview */
        .preview-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }

        .preview-item {
            position: relative;
            border-radius: var(--radius-sm);
            overflow: hidden;
            aspect-ratio: 1;
            box-shadow: var(--shadow);
        }

        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .preview-remove {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 25px;
            height: 25px;
            background: var(--danger);
            color: white;
            border: none;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 12px;
            opacity: 0;
            transition: var(--transition);
        }

        .preview-item:hover .preview-remove {
            opacity: 1;
        }

        /* Address Suggestions */
        .suggestions-box {
            position: absolute;
            z-index: 1000;
            background: white;
            border: 1px solid #e5e7eb;
            border-radius: var(--radius-sm);
            max-height: 200px;
            overflow-y: auto;
            width: 100%;
            box-shadow: var(--shadow-lg);
            display: none;
        }

        .suggestion-item {
            padding: 0.75rem 1rem;
            cursor: pointer;
            transition: var(--transition);
            border-bottom: 1px solid #f3f4f6;
        }

        .suggestion-item:hover {
            background: #f0f4ff;
            color: var(--primary);
        }

        /* Summary Card */
        .summary-card {
            background: linear-gradient(135deg, #f9fafb 0%, #f3f4f6 100%);
            border-radius: var(--radius-sm);
            padding: 1.5rem;
            border: 1px solid #e5e7eb;
        }

        .summary-row {
            display: flex;
            padding: 0.75rem 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .summary-row:last-child {
            border-bottom: none;
        }

        .summary-label {
            width: 140px;
            font-weight: 600;
            color: var(--gray);
        }

        .summary-value {
            flex: 1;
            color: var(--dark);
        }

        /* Buttons */
        .btn-nav {
            padding: 0.875rem 2rem;
            border-radius: 50px;
            font-weight: 600;
            transition: var(--transition);
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
        }

        .btn-primary {
            background: var(--gradient);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .btn-secondary {
            background: white;
            color: var(--dark);
            border: 2px solid #e5e7eb;
        }

        .btn-success {
            background: #10b981;
            color: white;
            padding: 1rem 3rem;
            font-size: 1.1rem;
        }

        .alert {
            border-radius: var(--radius-sm);
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: none;
        }

        .alert-success {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            border-left: 4px solid #065f46;
        }

        .alert-danger {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #991b1b;
            border-left: 4px solid #991b1b;
        }

        @media (max-width: 768px) {
            .priority-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .category-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            .step-circle {
                width: 45px;
                height: 45px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <?php include '../includes/navigation.php'; ?>

    <div class="modern-container">
        <div class="main-card">
            <div class="card-header">
                <h2>
                    <i class="fas fa-plus-circle"></i>
                    Krijo Raport të Ri
                </h2>
            </div>

            <div class="card-body">
                <!-- Step Indicator -->
                <div class="steps">
                    <div class="step-connector">
                        <div class="step-connector-fill" id="stepProgress" style="width: 0%;"></div>
                    </div>
                    <div class="step-item active" data-step="1">
                        <div class="step-circle">1</div>
                        <div class="step-label">Detajet</div>
                    </div>
                    <div class="step-item" data-step="2">
                        <div class="step-circle">2</div>
                        <div class="step-label">Vendndodhja</div>
                    </div>
                    <div class="step-item" data-step="3">
                        <div class="step-circle">3</div>
                        <div class="step-label">Fotot</div>
                    </div>
                    <div class="step-item" data-step="4">
                        <div class="step-circle">4</div>
                        <div class="step-label">Përmbledhje</div>
                    </div>
                </div>

                <!-- Alerts -->
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle fa-lg"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle fa-lg"></i>
                        <div><?php echo $success; ?></div>
                    </div>
                <?php endif; ?>

                <!-- Form -->
                <form id="reportForm" method="POST" enctype="multipart/form-data">
                    
                    <!-- Seksioni 1: Detajet -->
                    <div class="form-section active" id="section-1">
                        <h4 class="mb-4" style="color: var(--primary); font-weight: 700;">
                            <i class="fas fa-info-circle me-2"></i>
                            Përshkruani problemin
                        </h4>
                        
                        <div class="form-group">
                            <label class="form-label required-field">
                                <i class="fas fa-heading"></i>
                                Titulli i Problemit
                            </label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo isset($title) ? htmlspecialchars($title) : ''; ?>"
                                   placeholder="P.sh. Vrimë e madhe në rrugën kryesore" required maxlength="200">
                        </div>

                        <!-- Category Search and Grid -->
                        <div class="form-group">
                            <label class="form-label required-field">
                                <i class="fas fa-folder"></i>
                                Kategoria
                            </label>
                            <div class="category-search mb-3">
                                <input type="text" class="form-control" id="categorySearch" placeholder="Kërko kategori...">
                            </div>
                            <div class="category-grid" id="categoryGrid">
                                <?php 
                                if ($categories_result && $categories_result->num_rows > 0) {
                                    $categories_result->data_seek(0);
                                    while ($category = $categories_result->fetch_assoc()): 
                                        $icon = !empty($category['icon']) ? $category['icon'] : 'fa-folder';
                                        $color = !empty($category['color']) ? $category['color'] : '#4361ee';
                                        ?>
                                        <div class="category-card" data-category-id="<?php echo $category['id']; ?>" data-category-name="<?php echo htmlspecialchars($category['name']); ?>">
                                            <div class="category-icon">
                                                <i class="fas <?php echo $icon; ?>" style="color: <?php echo $color; ?>"></i>
                                            </div>
                                            <div class="category-name"><?php echo htmlspecialchars($category['name']); ?></div>
                                        </div>
                                    <?php endwhile;
                                } ?>
                            </div>
                            <input type="hidden" name="category_id" id="selected_category" value="">
                        </div>

                        <!-- Department Selection -->
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-building"></i>
                                Departamenti (opsional)
                            </label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">Zgjidhni një departament</option>
                                <?php 
                                if ($departments_result && $departments_result->num_rows > 0) {
                                    $departments_result->data_seek(0);
                                    while ($department = $departments_result->fetch_assoc()): ?>
                                        <option value="<?php echo $department['id']; ?>">
                                            <?php echo htmlspecialchars($department['name']); ?>
                                        </option>
                                    <?php endwhile;
                                } ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required-field">
                                <i class="fas fa-align-left"></i>
                                Përshkrim i Detajuar
                            </label>
                            <textarea class="form-control" id="description" name="description" rows="5" 
                                      placeholder="Përshkruani problemin në detaje..." required maxlength="2000"><?php echo isset($description) ? htmlspecialchars($description) : ''; ?></textarea>
                            <div class="d-flex justify-content-end mt-2">
                                <span class="badge bg-light text-dark" id="charCount">0</span>
                                <span class="text-muted ms-1">/ 2000</span>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required-field">
                                <i class="fas fa-exclamation-triangle"></i>
                                Prioriteti
                            </label>
                            <div class="priority-grid">
                                <div class="priority-card" data-priority="low">
                                    <i class="fas fa-thermometer-empty"></i>
                                    <div><strong>I ulët</strong></div>
                                </div>
                                <div class="priority-card" data-priority="medium">
                                    <i class="fas fa-thermometer-half"></i>
                                    <div><strong>Mesatar</strong></div>
                                </div>
                                <div class="priority-card" data-priority="high">
                                    <i class="fas fa-thermometer-three-quarters"></i>
                                    <div><strong>I lartë</strong></div>
                                </div>
                                <div class="priority-card" data-priority="urgent">
                                    <i class="fas fa-thermometer-full"></i>
                                    <div><strong>Urgjent</strong></div>
                                </div>
                            </div>
                            <input type="radio" class="d-none" name="priority" value="low" id="priority_low">
                            <input type="radio" class="d-none" name="priority" value="medium" id="priority_medium" checked>
                            <input type="radio" class="d-none" name="priority" value="high" id="priority_high">
                            <input type="radio" class="d-none" name="priority" value="urgent" id="priority_urgent">
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn-nav btn-secondary" disabled>
                                <i class="fas fa-arrow-left"></i> Kthehu
                            </button>
                            <button type="button" class="btn-nav btn-primary next-step" data-next="2">
                                Vazhdo <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Seksioni 2: Vendndodhja -->
                    <div class="form-section" id="section-2">
                        <h4 class="mb-4" style="color: var(--primary); font-weight: 700;">
                            <i class="fas fa-map-marker-alt me-2"></i>
                            Vendndodhja e Problemit
                        </h4>
                        
                        <div class="form-group position-relative">
                            <label class="form-label required-field">
                                <i class="fas fa-map-pin"></i>
                                Adresa
                            </label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="address" name="address" 
                                       value="<?php echo isset($address) ? htmlspecialchars($address) : ''; ?>"
                                       placeholder="Shkruani adresën ose klikoni në hartë" required>
                                <button class="btn btn-outline-primary" type="button" id="useMyLocation">
                                    <i class="fas fa-location-dot"></i> Përdor lokacionin tim
                                </button>
                            </div>
                            <div id="addressSuggestions" class="suggestions-box"></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label required-field">
                                <i class="fas fa-globe"></i>
                                Zgjidhni vendndodhjen në hartë
                            </label>
                            <div class="map-wrapper">
                                <div id="map"></div>
                            </div>
                        </div>
                        
                        <div class="location-card p-3 mb-3" style="background: #f0f4ff; border-radius: var(--radius-sm);">
                            <div class="row">
                                <div class="col-md-6">
                                    <strong>Koordinatat:</strong>
                                    <span class="badge bg-white text-dark p-2" id="displayCoords">42.4602, 21.7667</span>
                                </div>
                                <div class="col-md-6">
                                    <strong>Adresa e zgjedhur:</strong>
                                    <span class="badge bg-white text-dark p-2" id="displayAddress">Bujanoc, Serbia</span>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <input type="number" step="any" class="form-control" id="latitude" name="latitude" 
                                       value="42.4602" readonly>
                            </div>
                            <div class="col-md-6">
                                <input type="number" step="any" class="form-control" id="longitude" name="longitude" 
                                       value="21.7667" readonly>
                            </div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn-nav btn-secondary prev-step" data-prev="1">
                                <i class="fas fa-arrow-left"></i> Kthehu
                            </button>
                            <button type="button" class="btn-nav btn-primary next-step" data-next="3">
                                Vazhdo <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Seksioni 3: Fotot -->
                    <div class="form-section" id="section-3">
                        <h4 class="mb-4" style="color: var(--primary); font-weight: 700;">
                            <i class="fas fa-camera me-2"></i>
                            Fotot e Problemit
                        </h4>
                        
                        <div class="form-group">
                            <label class="form-label">
                                <i class="fas fa-cloud-upload-alt"></i>
                                Ngarko Foto (opsionale, max 5 foto)
                            </label>
                            <input type="file" class="form-control" id="images" name="images[]" 
                                   accept="image/jpeg,image/png,image/gif" multiple>
                            <small class="text-muted">Formate: JPG, PNG, GIF. Max 5MB për foto</small>
                            <div id="photoLimitWarning" class="text-danger mt-2"></div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Parapamja e Fotove</label>
                            <div id="imagePreview" class="preview-grid"></div>
                        </div>
                        
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle fa-lg"></i>
                            <div>Fotot ndihmojnë në kuptimin më të mirë të problemit.</div>
                        </div>
                        
                        <div class="d-flex justify-content-between mt-4">
                            <button type="button" class="btn-nav btn-secondary prev-step" data-prev="2">
                                <i class="fas fa-arrow-left"></i> Kthehu
                            </button>
                            <button type="button" class="btn-nav btn-primary next-step" data-next="4">
                                Vazhdo <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Seksioni 4: Përmbledhje -->
                    <div class="form-section" id="section-4">
                        <h4 class="mb-4" style="color: var(--primary); font-weight: 700;">
                            <i class="fas fa-clipboard-check me-2"></i>
                            Përmbledhja e Raportit
                        </h4>
                        
                        <div class="summary-card mb-4">
                            <div class="summary-row">
                                <span class="summary-label">Titulli:</span>
                                <span class="summary-value" id="summary-title">-</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Kategoria:</span>
                                <span class="summary-value" id="summary-category">-</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Prioriteti:</span>
                                <span class="summary-value" id="summary-priority">-</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Adresa:</span>
                                <span class="summary-value" id="summary-address">-</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Koordinatat:</span>
                                <span class="summary-value" id="summary-coords">-</span>
                            </div>
                            <div class="summary-row">
                                <span class="summary-label">Foto:</span>
                                <span class="summary-value" id="summary-photos">0</span>
                            </div>
                        </div>
                        
                        <div class="summary-card mb-4">
                            <div class="summary-label mb-2">Përshkrimi:</div>
                            <div class="p-3 bg-white rounded" id="summary-description" style="border: 1px solid #e5e7eb;">-</div>
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="confirmData" required>
                            <label class="form-check-label" for="confirmData">
                                Konfirmoj që të dhënat janë të sakta
                            </label>
                        </div>
                        
                        <div class="text-center">
                            <button type="submit" class="btn btn-success">
                                <i class="fas fa-paper-plane"></i>
                                Dërgo Raportin
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    
    <script>
    let map, marker;
    const defaultLat = 42.4602;
    const defaultLng = 21.7667;
    let currentStep = 1;
    let searchTimeout;

    document.addEventListener('DOMContentLoaded', function() {
        initMap();
        initPrioritySelection();
        initStepNavigation();
        initImagePreview();
        initCharCounter();
        initSummaryUpdate();
        initAddressSearch();
        initGeolocation();
        initCategorySelection();
        initCategorySearch();
    });

    function initMap() {
        map = L.map('map').setView([defaultLat, defaultLng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);

        marker = L.marker([defaultLat, defaultLng], {draggable: true}).addTo(map);

        marker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            updateCoordinates(pos);
            getAddressFromCoordinates(pos.lat, pos.lng);
        });

        map.on('click', function(e) {
            marker.setLatLng(e.latlng);
            updateCoordinates(e.latlng);
            getAddressFromCoordinates(e.latlng.lat, e.latlng.lng);
        });
    }

    function updateCoordinates(latlng) {
        document.getElementById('latitude').value = latlng.lat.toFixed(6);
        document.getElementById('longitude').value = latlng.lng.toFixed(6);
        document.getElementById('displayCoords').textContent = 
            `${latlng.lat.toFixed(6)}, ${latlng.lng.toFixed(6)}`;
    }

    async function getAddressFromCoordinates(lat, lng) {
        try {
            const response = await fetch(
                `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`
            );
            const data = await response.json();
            if (data.display_name) {
                document.getElementById('address').value = data.display_name;
                document.getElementById('displayAddress').textContent = data.display_name;
            }
        } catch (error) {
            console.error('Error:', error);
        }
    }

    function initAddressSearch() {
        const addressInput = document.getElementById('address');
        const suggestionsDiv = document.getElementById('addressSuggestions');

        addressInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            const query = this.value.trim();
            if (query.length < 3) {
                suggestionsDiv.style.display = 'none';
                return;
            }

            searchTimeout = setTimeout(async () => {
                try {
                    const response = await fetch(
                        `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(query)}&limit=5`
                    );
                    const data = await response.json();
                    
                    suggestionsDiv.innerHTML = '';
                    if (data.length > 0) {
                        data.forEach(item => {
                            const div = document.createElement('div');
                            div.className = 'suggestion-item';
                            div.textContent = item.display_name;
                            div.onclick = function() {
                                addressInput.value = item.display_name;
                                const latlng = { lat: parseFloat(item.lat), lng: parseFloat(item.lon) };
                                marker.setLatLng([latlng.lat, latlng.lng]);
                                map.setView([latlng.lat, latlng.lng], 16);
                                updateCoordinates(latlng);
                                suggestionsDiv.style.display = 'none';
                            };
                            suggestionsDiv.appendChild(div);
                        });
                        suggestionsDiv.style.display = 'block';
                    }
                } catch (error) {
                    console.error('Search error:', error);
                }
            }, 500);
        });

        document.addEventListener('click', function(e) {
            if (!addressInput.contains(e.target)) {
                suggestionsDiv.style.display = 'none';
            }
        });
    }

    function initGeolocation() {
        document.getElementById('useMyLocation').addEventListener('click', function() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const latlng = {
                            lat: position.coords.latitude,
                            lng: position.coords.longitude
                        };
                        marker.setLatLng([latlng.lat, latlng.lng]);
                        map.setView([latlng.lat, latlng.lng], 16);
                        updateCoordinates(latlng);
                        getAddressFromCoordinates(latlng.lat, latlng.lng);
                    },
                    function(error) {
                        alert('Nuk mund të merrej vendndodhja juaj.');
                    }
                );
            }
        });
    }

    function initCategorySelection() {
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.category-card').forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');
                document.getElementById('selected_category').value = this.dataset.categoryId;
                updateSummary();
            });
        });
    }

    function initCategorySearch() {
        const searchInput = document.getElementById('categorySearch');
        const categoryCards = document.querySelectorAll('.category-card');
        
        searchInput.addEventListener('input', function(e) {
            const searchTerm = e.target.value.toLowerCase().trim();
            
            categoryCards.forEach(card => {
                const categoryName = card.querySelector('.category-name').textContent.toLowerCase();
                const categoryIcon = card.querySelector('.category-icon i').className;
                const categoryColor = card.querySelector('.category-icon i').style.color;
                
                if (categoryName.includes(searchTerm) || searchTerm === '') {
                    card.style.display = 'flex';
                    
                    // Highlight the matching text if there's a search term
                    if (searchTerm !== '') {
                        const nameElement = card.querySelector('.category-name');
                        const originalText = nameElement.textContent;
                        const highlightedText = originalText.replace(
                            new RegExp(searchTerm, 'gi'),
                            match => `<span style="background-color: #ffc107; color: #000; padding: 2px 4px; border-radius: 4px;">${match}</span>`
                        );
                        nameElement.innerHTML = highlightedText;
                    } else {
                        // Restore original text
                        const nameElement = card.querySelector('.category-name');
                        nameElement.innerHTML = nameElement.textContent;
                    }
                } else {
                    card.style.display = 'none';
                }
            });
            
            // Show message if no categories found
            const visibleCards = document.querySelectorAll('.category-card[style*="display: flex"]');
            const categoryGrid = document.getElementById('categoryGrid');
            
            // Remove existing no-results message
            const existingMsg = document.getElementById('noCategoryResults');
            if (existingMsg) existingMsg.remove();
            
            if (visibleCards.length === 0 && searchTerm !== '') {
                const noResultsMsg = document.createElement('div');
                noResultsMsg.id = 'noCategoryResults';
                noResultsMsg.className = 'text-center p-4';
                noResultsMsg.style.gridColumn = '1 / -1';
                noResultsMsg.innerHTML = `
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Nuk u gjet asnjë kategori për "${searchTerm}"</h5>
                    <p class="text-muted">Provo me një term tjetër kërkimi</p>
                `;
                categoryGrid.appendChild(noResultsMsg);
            }
        });
    }

    function initPrioritySelection() {
        document.querySelectorAll('.priority-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.priority-card').forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');
                document.getElementById('priority_' + this.dataset.priority).checked = true;
                updateSummary();
            });
        });
        document.querySelector('.priority-card[data-priority="medium"]').classList.add('selected');
    }

    function initStepNavigation() {
        document.querySelectorAll('.next-step').forEach(btn => {
            btn.addEventListener('click', function() {
                if (validateStep(currentStep)) goToStep(this.dataset.next);
            });
        });

        document.querySelectorAll('.prev-step').forEach(btn => {
            btn.addEventListener('click', function() {
                goToStep(this.dataset.prev);
            });
        });
    }

    function validateStep(step) {
        switch(parseInt(step)) {
            case 1:
                if (!document.getElementById('title').value.trim()) {
                    alert('Titulli është i detyrueshëm'); return false;
                }
                if (!document.getElementById('selected_category').value) {
                    alert('Kategoria është e detyrueshme'); return false;
                }
                if (!document.getElementById('description').value.trim()) {
                    alert('Përshkrimi është i detyrueshëm'); return false;
                }
                break;
            case 2:
                if (!document.getElementById('address').value.trim()) {
                    alert('Adresa është e detyrueshme'); return false;
                }
                break;
        }
        return true;
    }

    function goToStep(step) {
        currentStep = parseInt(step);
        document.querySelectorAll('.form-section').forEach(s => s.classList.remove('active'));
        document.getElementById('section-' + step).classList.add('active');
        
        document.querySelectorAll('.step-item').forEach((s, i) => {
            s.classList.remove('active', 'completed');
            if (i + 1 < currentStep) s.classList.add('completed');
            else if (i + 1 === currentStep) s.classList.add('active');
        });
        
        document.getElementById('stepProgress').style.width = ((currentStep - 1) / 3 * 100) + '%';
        
        if (step === '4') updateSummary();
        if (step === '2' && map) setTimeout(() => map.invalidateSize(), 100);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function initImagePreview() {
        document.getElementById('images').addEventListener('change', function(e) {
            const preview = document.getElementById('imagePreview');
            const files = Array.from(this.files);
            const warningEl = document.getElementById('photoLimitWarning');
            
            preview.innerHTML = '';
            warningEl.textContent = '';
            
            if (files.length > 5) {
                warningEl.textContent = 'Mund të zgjidhni maksimumi 5 foto!';
                this.value = '';
                return;
            }
            
            files.forEach((file, index) => {
                if (!file.type.startsWith('image/')) {
                    warningEl.textContent = 'Lejohen vetëm foto!';
                    return;
                }
                if (file.size > 5 * 1024 * 1024) {
                    warningEl.textContent = `Fotoja "${file.name}" është më e madhe se 5MB.`;
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const div = document.createElement('div');
                    div.className = 'preview-item';
                    div.innerHTML = `
                        <img src="${e.target.result}">
                        <button class="preview-remove" onclick="this.parentElement.remove()">
                            <i class="fas fa-times"></i>
                        </button>
                    `;
                    preview.appendChild(div);
                };
                reader.readAsDataURL(file);
            });
            updateSummary();
        });
    }

    function initCharCounter() {
        document.getElementById('description').addEventListener('input', function() {
            document.getElementById('charCount').textContent = this.value.length;
        });
    }

    function initSummaryUpdate() {
        const inputs = ['title', 'address', 'latitude', 'longitude'];
        inputs.forEach(id => {
            document.getElementById(id).addEventListener('input', updateSummary);
        });
    }

    function updateSummary() {
        document.getElementById('summary-title').textContent = document.getElementById('title').value || '-';
        document.getElementById('summary-description').textContent = document.getElementById('description').value || '-';
        document.getElementById('summary-address').textContent = document.getElementById('address').value || '-';
        document.getElementById('summary-coords').textContent = 
            document.getElementById('latitude').value + ', ' + document.getElementById('longitude').value;
        
        const selectedCat = document.querySelector('.category-card.selected');
        document.getElementById('summary-category').textContent = selectedCat ? 
            selectedCat.querySelector('.category-name').textContent : '-';
        
        const priority = document.querySelector('input[name="priority"]:checked');
        const priorityMap = { low: 'I ulët', medium: 'Mesatar', high: 'I lartë', urgent: 'Urgjent' };
        document.getElementById('summary-priority').textContent = priority ? priorityMap[priority.value] : '-';
        
        document.getElementById('summary-photos').textContent = document.getElementById('images').files.length;
    }

    document.getElementById('reportForm').addEventListener('submit', function(e) {
        if (!document.getElementById('confirmData').checked) {
            e.preventDefault();
            alert('Konfirmoni që të dhënat janë të sakta');
        }
    });
    </script>
</body>
</html>