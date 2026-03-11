<?php
session_start();
require_once '../config/database.php';

// Nëse përdoruesi është tashmë i loguar, ridrejto në new-report.php
if (isset($_SESSION['user_id'])) {
    header("Location: new-report.php");
    exit();
}

$error = '';
$success = '';
$form_data = [];

// Përpunimi i formës së regjistrimit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $terms = isset($_POST['terms']);
    
    // Ruaj të dhënat e formës për ri-shfaqje
    $form_data = [
        'username' => $username,
        'email' => $email,
        'full_name' => $full_name,
        'phone' => $phone,
        'address' => $address
    ];
    
    // Validimi
    $errors = [];
    
    if (empty($username)) {
        $errors[] = 'Username është i detyrueshëm.';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username duhet të ketë të paktën 3 karaktere.';
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = 'Username mund të përmbajë vetëm shkronja, numra dhe underscore.';
    }
    
    if (empty($email)) {
        $errors[] = 'Email është i detyrueshëm.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email jo valid.';
    }
    
    if (empty($password)) {
        $errors[] = 'Fjalëkalimi është i detyrueshëm.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Fjalëkalimi duhet të ketë të paktën 8 karaktere.';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors[] = 'Fjalëkalimi duhet të përmbajë të paktën një shkronjë të madhe.';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $errors[] = 'Fjalëkalimi duhet të përmbajë të paktën një shkronjë të vogël.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors[] = 'Fjalëkalimi duhet të përmbajë të paktën një numër.';
    }
    
    if ($password !== $confirm_password) {
        $errors[] = 'Fjalëkalimet nuk përputhen.';
    }
    
    if (!$terms) {
        $errors[] = 'Duhet të pranoni kushtet e përdorimit.';
    }
    
    if (empty($errors)) {
        $conn = getDBConnection();
        
        // Kontrollo nëse username ekziston
        $check_username = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check_username->bind_param("s", $username);
        $check_username->execute();
        $check_username->store_result();
        
        if ($check_username->num_rows > 0) {
            $errors[] = 'Ky username është tashmë në përdorim.';
        }
        $check_username->close();
        
        // Kontrollo nëse email ekziston
        if (empty($errors)) {
            $check_email = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check_email->bind_param("s", $email);
            $check_email->execute();
            $check_email->store_result();
            
            if ($check_email->num_rows > 0) {
                $errors[] = 'Ky email është tashmë në përdorim.';
            }
            $check_email->close();
        }
        
        if (empty($errors)) {
            // Krijo përdoruesin e ri
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $user_type = 'citizen';
            $created_at = date('Y-m-d H:i:s');
            
            $insert_query = "INSERT INTO users (username, email, password, full_name, phone, address, user_type, created_at, is_active) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)";
            $insert_stmt = $conn->prepare($insert_query);
            $insert_stmt->bind_param("ssssssss", $username, $email, $hashed_password, $full_name, $phone, $address, $user_type, $created_at);
            
            if ($insert_stmt->execute()) {
                $user_id = $insert_stmt->insert_id;
                
                // Krijo session automatikisht pas regjistrimit
                $_SESSION['user_id'] = $user_id;
                $_SESSION['username'] = $username;
                $_SESSION['user_type'] = $user_type;
                $_SESSION['full_name'] = $full_name;
                $_SESSION['user_email'] = $email;
                
                $insert_stmt->close();
                closeDBConnection($conn);
                
                // Ridrejto direkt në new-report.php
                header("Location: new-report.php?welcome=1");
                exit();
            } else {
                $errors[] = 'Gabim në regjistrim. Ju lutem provoni përsëri.';
            }
            $insert_stmt->close();
        }
        
        closeDBConnection($conn);
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Regjistrohu - BujanocRaporton</title>
    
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
            --gradient-success: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            --gradient-danger: linear-gradient(135deg, #f72585 0%, #b5179e 100%);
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
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-y: auto;
        }

        body::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: float 60s linear infinite;
            opacity: 0.3;
        }

        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }

        .register-container {
            width: 100%;
            max-width: 1300px;
            position: relative;
            z-index: 2;
            margin: 40px 0;
        }

        .register-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            display: flex;
            min-height: 800px;
            position: relative;
        }

        .register-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(90deg, var(--primary), var(--accent-color));
            z-index: 3;
        }

        /* Left Side - Modern Design */
        .register-left {
            flex: 1.2;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 60px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .register-left::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 30px 30px;
            animation: float 30s linear infinite;
            opacity: 0.2;
        }

        .register-left::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 200px;
            background: linear-gradient(to top, rgba(0,0,0,0.2), transparent);
        }

        .welcome-badge {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            padding: 10px 25px;
            border-radius: 50px;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 40px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            font-size: 1rem;
            font-weight: 500;
            position: relative;
            z-index: 2;
            width: fit-content;
        }

        .welcome-badge i {
            color: #fff;
            font-size: 1.2rem;
        }

        .left-title {
            font-size: 3.2rem;
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.2;
            position: relative;
            z-index: 2;
        }

        .left-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 50px;
            max-width: 500px;
            position: relative;
            z-index: 2;
            line-height: 1.6;
        }

        .benefits-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 40px;
            position: relative;
            z-index: 2;
        }

        .benefit-item {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-sm);
            padding: 20px;
            transition: var(--transition);
        }

        .benefit-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.2);
        }

        .benefit-icon {
            width: 50px;
            height: 50px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 15px;
        }

        .benefit-text h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .benefit-text p {
            font-size: 0.85rem;
            opacity: 0.8;
            margin: 0;
        }

        .stats-container {
            display: flex;
            gap: 40px;
            position: relative;
            z-index: 2;
        }

        .stat-item {
            text-align: left;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 800;
            display: block;
            line-height: 1.2;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
        }

        /* Right Side - Modern Form */
        .register-right {
            flex: 0.8;
            padding: 60px 50px;
            background: white;
            position: relative;
            overflow-y: auto;
            max-height: 800px;
        }

        .register-right::-webkit-scrollbar {
            width: 8px;
        }

        .register-right::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .register-right::-webkit-scrollbar-thumb {
            background: var(--primary);
            border-radius: 4px;
        }

        .register-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .register-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 2rem;
            box-shadow: var(--shadow);
        }

        .register-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .register-subtitle {
            color: var(--gray);
            font-size: 0.95rem;
        }

        /* Modern Step Indicator */
        .step-indicator-modern {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            position: relative;
        }

        .step-line {
            position: absolute;
            top: 25px;
            left: 0;
            right: 0;
            height: 3px;
            background: #e9ecef;
            z-index: 1;
        }

        .step-modern {
            text-align: center;
            flex: 1;
            position: relative;
            z-index: 2;
        }

        .step-number-modern {
            width: 50px;
            height: 50px;
            background: white;
            border: 3px solid #e9ecef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--gray);
            transition: var(--transition);
        }

        .step-modern.active .step-number-modern {
            border-color: var(--primary);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: scale(1.1);
            box-shadow: var(--shadow);
        }

        .step-modern.completed .step-number-modern {
            border-color: var(--success);
            background: var(--gradient-success);
            color: white;
        }

        .step-label-modern {
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--gray);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .step-modern.active .step-label-modern {
            color: var(--primary);
        }

        /* Form Sections */
        .form-section-modern {
            display: none;
            animation: fadeIn 0.5s ease-out;
        }

        .form-section-modern.active {
            display: block;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Modern Form Elements */
        .form-group-modern {
            margin-bottom: 25px;
        }

        .form-label-modern {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            color: var(--dark);
        }

        .form-label-modern i {
            color: var(--primary);
            margin-right: 8px;
        }

        .input-group-modern {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray);
            z-index: 3;
            transition: var(--transition);
        }

        .form-control-modern {
            width: 100%;
            padding: 15px 15px 15px 50px;
            border: 2px solid #e9ecef;
            border-radius: var(--radius-sm);
            font-size: 0.95rem;
            transition: var(--transition);
            background: white;
        }

        .form-control-modern:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-control-modern:focus + .input-icon {
            color: var(--primary);
        }

        .password-container {
            position: relative;
        }

        .eye-toggle-modern {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--gray);
            z-index: 3;
            transition: var(--transition);
            background: none;
            border: none;
        }

        .eye-toggle-modern:hover {
            color: var(--primary);
        }

        /* Password Strength */
        .password-strength-modern {
            margin-top: 10px;
            height: 5px;
            background: #e9ecef;
            border-radius: 5px;
            overflow: hidden;
        }

        .strength-bar {
            height: 100%;
            width: 0;
            transition: all 0.3s;
        }

        .requirements-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
            margin-top: 15px;
        }

        .requirement-modern {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            color: var(--gray);
        }

        .requirement-modern i {
            font-size: 0.9rem;
        }

        .requirement-modern.met {
            color: var(--success);
        }

        .requirement-modern.met i {
            color: var(--success);
        }

        /* Summary Card Modern */
        .summary-card-modern {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--radius-sm);
            padding: 25px;
            margin-bottom: 25px;
        }

        .summary-item-modern {
            display: flex;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }

        .summary-item-modern:last-child {
            border-bottom: none;
        }

        .summary-label-modern {
            width: 120px;
            font-weight: 600;
            color: var(--gray);
        }

        .summary-value-modern {
            flex: 1;
            color: var(--dark);
            font-weight: 500;
        }

        /* Modern Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }

        .btn-modern {
            flex: 1;
            padding: 15px 25px;
            border: none;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.95rem;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-modern:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .btn-primary-modern {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary-modern:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        .btn-secondary-modern {
            background: #e9ecef;
            color: var(--dark);
            border: 2px solid transparent;
        }

        .btn-secondary-modern:hover:not(:disabled) {
            background: #dee2e6;
            transform: translateY(-3px);
        }

        .btn-success-modern {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
        }

        .btn-success-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow);
        }

        /* Modern Alerts */
        .alert-modern {
            padding: 15px 20px;
            border-radius: var(--radius-sm);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
        }

        .alert-danger-modern {
            background: linear-gradient(135deg, #fee2e2 0%, #fecaca 100%);
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }

        .alert-success-modern {
            background: linear-gradient(135deg, #dcfce7 0%, #bbf7d0 100%);
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }

        .alert-info-modern {
            background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%);
            color: #2563eb;
            border-left: 4px solid #2563eb;
        }

        /* Links */
        .login-link-modern {
            text-align: center;
            margin-top: 25px;
        }

        .login-link-modern a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .login-link-modern a:hover {
            color: var(--secondary);
            text-decoration: underline;
        }

        .back-link-modern {
            text-align: center;
            margin-top: 15px;
        }

        .back-link-modern a {
            color: var(--gray);
            text-decoration: none;
            font-size: 0.9rem;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-link-modern a:hover {
            color: var(--primary);
        }

        /* Responsive */
        @media (max-width: 992px) {
            .register-card {
                flex-direction: column;
                max-width: 600px;
                margin: 0 auto;
            }

            .register-left {
                padding: 40px;
            }

            .register-right {
                padding: 40px;
                max-height: none;
            }

            .left-title {
                font-size: 2.5rem;
            }

            .benefits-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .benefits-grid {
                grid-template-columns: 1fr;
            }

            .requirements-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }

            .step-label-modern {
                display: none;
            }

            .step-number-modern {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }
        }

        @media (max-width: 576px) {
            .register-left,
            .register-right {
                padding: 30px 20px;
            }

            .left-title {
                font-size: 2rem;
            }

            .stats-container {
                flex-direction: column;
                gap: 20px;
            }

            .summary-item-modern {
                flex-direction: column;
                gap: 5px;
            }

            .summary-label-modern {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-card">
            <!-- Left Side - Modern Design -->
            <div class="register-left">
                <div class="welcome-badge">
                    <i class="fas fa-flag"></i>
                    <span>BujanocRaporton</span>
                </div>
                
                <h1 class="left-title">Bashkohuni me<br>komunitetin tonë</h1>
                <p class="left-subtitle">Raportoni problemet dhe ndihmoni në përmirësimin e qytetit</p>
                
                <div class="benefits-grid">
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="benefit-text">
                            <h4>Raporto probleme</h4>
                            <p>Njoftoni autoritetet për problemet në lagjen tuaj</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="benefit-text">
                            <h4>Ndjek progresin</h4>
                            <p>Shikoni statusin e raporteve tuaja në kohë reale</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="benefit-text">
                            <h4>Bashkëpunoni</h4>
                            <p>Bashkohuni me qytetarë të tjerë për një qytet më të mirë</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="benefit-text">
                            <h4>Fitoni pikë</h4>
                            <p>Ngjituni në rangun e kontribuesve më aktivë</p>
                        </div>
                    </div>
                </div>
                
                <div class="stats-container">
                    <div class="stat-item">
                        <span class="stat-number">500+</span>
                        <span class="stat-label">Përdorues aktiv</span>
                    </div>
                    <div class="stat-item">
                        <span class="stat-number">1000+</span>
                        <span class="stat-label">Raporte të zgjidhura</span>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Modern Form -->
            <div class="register-right">
                <div class="register-header">
                    <div class="register-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h2 class="register-title">Krijo llogari të re</h2>
                    <p class="register-subtitle">Plotësoni të dhënat për të filluar menjëherë</p>
                </div>
                
                <?php if($error): ?>
                    <div class="alert-modern alert-danger-modern">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>
                
                <!-- Modern Step Indicator -->
                <div class="step-indicator-modern">
                    <div class="step-line"></div>
                    <div class="step-modern active" data-step="1">
                        <div class="step-number-modern">1</div>
                        <div class="step-label-modern">Llogaria</div>
                    </div>
                    <div class="step-modern" data-step="2">
                        <div class="step-number-modern">2</div>
                        <div class="step-label-modern">Profili</div>
                    </div>
                    <div class="step-modern" data-step="3">
                        <div class="step-number-modern">3</div>
                        <div class="step-label-modern">Konfirmo</div>
                    </div>
                </div>
                
                <form method="POST" action="" id="registerForm">
                    <!-- Step 1: Account Information -->
                    <div class="form-section-modern active" id="section-1">
                        <div class="form-group-modern">
                            <label class="form-label-modern">
                                <i class="fas fa-user"></i>
                                Username
                            </label>
                            <div class="input-group-modern">
                                <div class="input-icon">
                                    <i class="fas fa-user"></i>
                                </div>
                                <input type="text" class="form-control-modern" 
                                       id="username" name="username" 
                                       value="<?php echo htmlspecialchars($form_data['username'] ?? ''); ?>"
                                       placeholder="Shkruani username" required>
                            </div>
                            <small class="text-muted">Minimumi 3 karaktere, vetëm shkronja, numra dhe _</small>
                        </div>
                        
                        <div class="form-group-modern">
                            <label class="form-label-modern">
                                <i class="fas fa-envelope"></i>
                                Email
                            </label>
                            <div class="input-group-modern">
                                <div class="input-icon">
                                    <i class="fas fa-envelope"></i>
                                </div>
                                <input type="email" class="form-control-modern" 
                                       id="email" name="email" 
                                       value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                                       placeholder="shkruani@email.com" required>
                            </div>
                        </div>
                        
                        <div class="form-group-modern">
                            <label class="form-label-modern">
                                <i class="fas fa-lock"></i>
                                Fjalëkalimi
                            </label>
                            <div class="password-container">
                                <div class="input-group-modern">
                                    <div class="input-icon">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <input type="password" class="form-control-modern" 
                                           id="password" name="password" 
                                           placeholder="Shkruani fjalëkalimin" required>
                                </div>
                                <button type="button" class="eye-toggle-modern" id="togglePassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            
                            <div class="password-strength-modern">
                                <div class="strength-bar" id="passwordStrength"></div>
                            </div>
                            
                            <div class="requirements-grid">
                                <div class="requirement-modern not-met" id="reqLength">
                                    <i class="fas fa-circle"></i> 8+ karaktere
                                </div>
                                <div class="requirement-modern not-met" id="reqUppercase">
                                    <i class="fas fa-circle"></i> A-Z
                                </div>
                                <div class="requirement-modern not-met" id="reqLowercase">
                                    <i class="fas fa-circle"></i> a-z
                                </div>
                                <div class="requirement-modern not-met" id="reqNumber">
                                    <i class="fas fa-circle"></i> 0-9
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group-modern">
                            <label class="form-label-modern">
                                <i class="fas fa-lock"></i>
                                Konfirmo fjalëkalimin
                            </label>
                            <div class="password-container">
                                <div class="input-group-modern">
                                    <div class="input-icon">
                                        <i class="fas fa-lock"></i>
                                    </div>
                                    <input type="password" class="form-control-modern" 
                                           id="confirm_password" name="confirm_password" 
                                           placeholder="Konfirmo fjalëkalimin" required>
                                </div>
                                <button type="button" class="eye-toggle-modern" id="toggleConfirmPassword">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                            <div class="form-text" id="passwordMatch"></div>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="button" class="btn-modern btn-secondary-modern" disabled>
                                <i class="fas fa-arrow-left"></i> Kthehu
                            </button>
                            <button type="button" class="btn-modern btn-primary-modern next-step" data-next="2">
                                Vazhdo <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 2: Profile Information -->
                    <div class="form-section-modern" id="section-2">
                        <div class="form-group-modern">
                            <label class="form-label-modern">
                                <i class="fas fa-id-card"></i>
                                Emri i plotë (opsional)
                            </label>
                            <div class="input-group-modern">
                                <div class="input-icon">
                                    <i class="fas fa-id-card"></i>
                                </div>
                                <input type="text" class="form-control-modern" 
                                       id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($form_data['full_name'] ?? ''); ?>"
                                       placeholder="Shkruani emrin dhe mbiemrin">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-phone"></i>
                                        Telefoni (opsional)
                                    </label>
                                    <div class="input-group-modern">
                                        <div class="input-icon">
                                            <i class="fas fa-phone"></i>
                                        </div>
                                        <input type="tel" class="form-control-modern" 
                                               id="phone" name="phone" 
                                               value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>"
                                               placeholder="+381 xx xxx xxx">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="form-group-modern">
                                    <label class="form-label-modern">
                                        <i class="fas fa-map-marker-alt"></i>
                                        Adresa (opsional)
                                    </label>
                                    <div class="input-group-modern">
                                        <div class="input-icon">
                                            <i class="fas fa-map-marker-alt"></i>
                                        </div>
                                        <input type="text" class="form-control-modern" 
                                               id="address" name="address" 
                                               value="<?php echo htmlspecialchars($form_data['address'] ?? ''); ?>"
                                               placeholder="Shkruani adresën">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="button" class="btn-modern btn-secondary-modern prev-step" data-prev="1">
                                <i class="fas fa-arrow-left"></i> Kthehu
                            </button>
                            <button type="button" class="btn-modern btn-primary-modern next-step" data-next="3">
                                Vazhdo <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Step 3: Confirmation -->
                    <div class="form-section-modern" id="section-3">
                        <div class="summary-card-modern">
                            <div class="summary-item-modern">
                                <span class="summary-label-modern">Username:</span>
                                <span class="summary-value-modern" id="summary-username">-</span>
                            </div>
                            <div class="summary-item-modern">
                                <span class="summary-label-modern">Email:</span>
                                <span class="summary-value-modern" id="summary-email">-</span>
                            </div>
                            <div class="summary-item-modern">
                                <span class="summary-label-modern">Emri i plotë:</span>
                                <span class="summary-value-modern" id="summary-fullname">-</span>
                            </div>
                            <div class="summary-item-modern">
                                <span class="summary-label-modern">Telefoni:</span>
                                <span class="summary-value-modern" id="summary-phone">-</span>
                            </div>
                            <div class="summary-item-modern">
                                <span class="summary-label-modern">Adresa:</span>
                                <span class="summary-value-modern" id="summary-address">-</span>
                            </div>
                        </div>
                        
                        <div class="alert-modern alert-info-modern">
                            <i class="fas fa-info-circle"></i>
                            <div>
                                Pas regjistrimit, do të dërgoheni direkt për të raportuar problemin tuaj të parë!
                            </div>
                        </div>
                        
                        <div class="form-check mb-4">
                            <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                            <label class="form-check-label" for="terms">
                                Kam lexuar dhe pranoj <a href="terms.php">kushtet e përdorimit</a>
                            </label>
                        </div>
                        
                        <div class="action-buttons">
                            <button type="button" class="btn-modern btn-secondary-modern prev-step" data-prev="2">
                                <i class="fas fa-arrow-left"></i> Kthehu
                            </button>
                            <button type="submit" class="btn-modern btn-success-modern">
                                <i class="fas fa-check"></i> Regjistrohu dhe vazhdo
                            </button>
                        </div>
                    </div>
                </form>
                
                <div class="login-link-modern">
                    <p>Keni tashmë llogari? <a href="login.php">Hyni këtu</a></p>
                </div>
                
                <div class="back-link-modern">
                    <a href="../welcome.php">
                        <i class="fas fa-home"></i> Kthehu në faqen kryesore
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    
    <script>
    AOS.init({
        duration: 800,
        once: true,
        offset: 100
    });

    document.addEventListener('DOMContentLoaded', function() {
        // Step navigation
        const steps = document.querySelectorAll('.step-modern');
        const sections = document.querySelectorAll('.form-section-modern');
        const nextButtons = document.querySelectorAll('.next-step');
        const prevButtons = document.querySelectorAll('.prev-step');
        
        nextButtons.forEach(button => {
            button.addEventListener('click', function() {
                const nextStep = this.getAttribute('data-next');
                const currentStep = nextStep - 1;
                
                if (validateStep(currentStep)) {
                    goToStep(nextStep);
                }
            });
        });
        
        prevButtons.forEach(button => {
            button.addEventListener('click', function() {
                const prevStep = this.getAttribute('data-prev');
                goToStep(prevStep);
            });
        });
        
        function goToStep(step) {
            // Update steps
            steps.forEach(s => {
                const stepNum = parseInt(s.getAttribute('data-step'));
                if (stepNum < step) {
                    s.classList.add('completed');
                    s.classList.remove('active');
                } else if (stepNum == step) {
                    s.classList.add('active');
                    s.classList.remove('completed');
                } else {
                    s.classList.remove('active', 'completed');
                }
            });
            
            // Update sections
            sections.forEach(s => {
                s.classList.remove('active');
            });
            document.getElementById('section-' + step).classList.add('active');
            
            // Update summary for step 3
            if (step == 3) {
                updateSummary();
            }
        }
        
        // Password toggle
        setupPasswordToggle('togglePassword', 'password');
        setupPasswordToggle('toggleConfirmPassword', 'confirm_password');
        
        function setupPasswordToggle(toggleId, inputId) {
            const toggle = document.getElementById(toggleId);
            const input = document.getElementById(inputId);
            
            if (toggle && input) {
                toggle.addEventListener('click', function() {
                    const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
                    input.setAttribute('type', type);
                    this.querySelector('i').classList.toggle('fa-eye');
                    this.querySelector('i').classList.toggle('fa-eye-slash');
                });
            }
        }
        
        // Password strength checker
        const passwordInput = document.getElementById('password');
        const strengthBar = document.getElementById('passwordStrength');
        
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            let strength = 0;
            
            const requirements = {
                length: password.length >= 8,
                uppercase: /[A-Z]/.test(password),
                lowercase: /[a-z]/.test(password),
                number: /[0-9]/.test(password)
            };
            
            if (requirements.length) strength += 25;
            if (requirements.uppercase) strength += 25;
            if (requirements.lowercase) strength += 25;
            if (requirements.number) strength += 25;
            
            strengthBar.style.width = strength + '%';
            
            if (strength <= 25) {
                strengthBar.style.backgroundColor = '#dc2626';
            } else if (strength <= 50) {
                strengthBar.style.backgroundColor = '#f97316';
            } else if (strength <= 75) {
                strengthBar.style.backgroundColor = '#eab308';
            } else {
                strengthBar.style.backgroundColor = '#22c55e';
            }
            
            updateRequirement('reqLength', requirements.length);
            updateRequirement('reqUppercase', requirements.uppercase);
            updateRequirement('reqLowercase', requirements.lowercase);
            updateRequirement('reqNumber', requirements.number);
        });
        
        function updateRequirement(id, met) {
            const element = document.getElementById(id);
            if (element) {
                const icon = element.querySelector('i');
                if (met) {
                    element.classList.remove('not-met');
                    element.classList.add('met');
                    icon.classList.remove('fa-circle');
                    icon.classList.add('fa-check-circle');
                } else {
                    element.classList.remove('met');
                    element.classList.add('not-met');
                    icon.classList.remove('fa-check-circle');
                    icon.classList.add('fa-circle');
                }
            }
        }
        
        // Password match checker
        const confirmInput = document.getElementById('confirm_password');
        const matchText = document.getElementById('passwordMatch');
        
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirm = confirmInput.value;
            
            if (confirm === '') {
                matchText.textContent = '';
            } else if (password === confirm) {
                matchText.textContent = '✓ Fjalëkalimet përputhen';
                matchText.style.color = '#22c55e';
            } else {
                matchText.textContent = '✗ Fjalëkalimet nuk përputhen';
                matchText.style.color = '#dc2626';
            }
        }
        
        passwordInput.addEventListener('input', checkPasswordMatch);
        confirmInput.addEventListener('input', checkPasswordMatch);
        
        // Update summary
        function updateSummary() {
            document.getElementById('summary-username').textContent = 
                document.getElementById('username').value || '-';
            document.getElementById('summary-email').textContent = 
                document.getElementById('email').value || '-';
            document.getElementById('summary-fullname').textContent = 
                document.getElementById('full_name').value || '-';
            document.getElementById('summary-phone').textContent = 
                document.getElementById('phone').value || '-';
            document.getElementById('summary-address').textContent = 
                document.getElementById('address').value || '-';
        }
        
        // Step validation
        function validateStep(step) {
            let valid = true;
            
            if (step == 1) {
                const username = document.getElementById('username').value;
                const email = document.getElementById('email').value;
                const password = passwordInput.value;
                const confirm = confirmInput.value;
                
                if (username.length < 3) {
                    alert('Username duhet të ketë të paktën 3 karaktere!');
                    valid = false;
                } else if (!email.includes('@')) {
                    alert('Shkruani një email valid!');
                    valid = false;
                } else if (password.length < 8) {
                    alert('Fjalëkalimi duhet të ketë të paktën 8 karaktere!');
                    valid = false;
                } else if (password !== confirm) {
                    alert('Fjalëkalimet nuk përputhen!');
                    valid = false;
                }
            }
            
            return valid;
        }
        
        // Form submission validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const terms = document.getElementById('terms');
            if (!terms.checked) {
                e.preventDefault();
                alert('Ju lutem pranoni kushtet e përdorimit!');
            }
        });
    });
    </script>
</body>
</html>