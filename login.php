<?php
session_start();
require_once '../config/database.php';

// Nëse përdoruesi është tashmë i loguar, ridrejto në new-report
if (isset($_SESSION['user_id'])) {
    header("Location: new-report.php");
    exit();
}

$error = '';
$success = '';

// Kontrollo nëse ka mesazh suksesi nga regjistrimi
if (isset($_GET['registered']) && $_GET['registered'] == 1) {
    $success = 'Regjistrimi u krye me sukses! Tani mund të kyçeni.';
}

// Kontrollo nëse ka redirect për në new-report
$redirect_to_new_report = isset($_GET['redirect']) && $_GET['redirect'] == 'new-report';

// Përpunimi i formës së hyrjes
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username_email = trim($_POST['username_email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    // Validimi
    if (empty($username_email) || empty($password)) {
        $error = 'Ju lutem plotësoni të gjitha fushat.';
    } else {
        $conn = getDBConnection();
        
        // Kontrollo nëse është email apo username
        if (filter_var($username_email, FILTER_VALIDATE_EMAIL)) {
            $query = "SELECT * FROM users WHERE email = ? AND is_active = 1";
        } else {
            $query = "SELECT * FROM users WHERE username = ? AND is_active = 1";
        }
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $username_email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verifiko passwordin
            if (password_verify($password, $user['password'])) {
                // Krijo session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_type'] = $user['user_type'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                
                // Përditëso kohën e fundit të hyrjes
                $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
                $update_stmt = $conn->prepare($update_query);
                $update_stmt->bind_param("i", $user['id']);
                $update_stmt->execute();
                $update_stmt->close();
                
                // Remember me cookie
                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $expiry = time() + (30 * 24 * 60 * 60); // 30 ditë
                    
                    setcookie('remember_token', $token, $expiry, '/');
                    
                    $token_query = "UPDATE users SET remember_token = ?, token_expiry = FROM_UNIXTIME(?) WHERE id = ?";
                    $token_stmt = $conn->prepare($token_query);
                    $token_stmt->bind_param("sii", $token, $expiry, $user['id']);
                    $token_stmt->execute();
                    $token_stmt->close();
                }
                
                $stmt->close();
                closeDBConnection($conn);
                
                // Ridrejto në new-report.php
                if (isset($_GET['redirect']) && $_GET['redirect'] == 'new-report') {
                    header("Location: new-report.php?welcome=1");
                } else {
                    header("Location: new-report.php");
                }
                exit();
            } else {
                $error = 'Username/Email ose Password i gabuar.';
            }
        } else {
            $error = 'Username/Email ose Password i gabuar.';
        }
        
        $stmt->close();
        closeDBConnection($conn);
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hyrje - BujanocRaporton</title>
    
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

        .login-container {
            width: 100%;
            max-width: 1300px;
            position: relative;
            z-index: 2;
        }

        .login-card {
            background: white;
            border-radius: var(--radius);
            box-shadow: var(--shadow-lg);
            overflow: hidden;
            display: flex;
            min-height: 700px;
            position: relative;
        }

        .login-card::before {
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
        .login-left {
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

        .login-left::before {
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

        .login-left::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 200px;
            background: linear-gradient(to top, rgba(0,0,0,0.2), transparent);
        }

        .logo-container {
            position: relative;
            z-index: 2;
            margin-bottom: 40px;
        }

        .logo-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 2.5rem;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: var(--shadow);
        }

        .logo-title {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 5px;
            letter-spacing: -0.5px;
        }

        .logo-subtitle {
            font-size: 0.9rem;
            opacity: 0.8;
            letter-spacing: 1px;
        }

        .welcome-title {
            font-size: 2.8rem;
            font-weight: 800;
            margin-bottom: 20px;
            line-height: 1.2;
            position: relative;
            z-index: 2;
        }

        .welcome-text {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 40px;
            opacity: 0.9;
            max-width: 500px;
            position: relative;
            z-index: 2;
        }

        .features-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            position: relative;
            z-index: 2;
        }

        .feature-item {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: var(--radius-sm);
            padding: 20px;
            transition: var(--transition);
        }

        .feature-item:hover {
            transform: translateY(-5px);
            background: rgba(255, 255, 255, 0.2);
        }

        .feature-icon {
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 15px;
        }

        .feature-text h4 {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .feature-text p {
            font-size: 0.85rem;
            opacity: 0.8;
            margin: 0;
        }

        /* Right Side - Modern Form */
        .login-right {
            flex: 0.8;
            padding: 60px 50px;
            background: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
        }

        .login-right::before {
            content: '';
            position: absolute;
            top: 20px;
            right: 20px;
            width: 150px;
            height: 150px;
            background: radial-gradient(circle, rgba(67, 97, 238, 0.05) 0%, transparent 70%);
            border-radius: 50%;
        }

        .login-header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            z-index: 2;
        }

        .login-icon {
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

        .login-title {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 10px;
        }

        .login-subtitle {
            color: var(--gray);
            font-size: 0.95rem;
        }

        /* Modern Form Elements */
        .form-group-modern {
            margin-bottom: 25px;
            position: relative;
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

        .form-control-modern.is-invalid {
            border-color: var(--danger);
        }

        .password-container {
            position: relative;
        }

        .password-toggle-modern {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--gray);
            cursor: pointer;
            z-index: 3;
            transition: var(--transition);
        }

        .password-toggle-modern:hover {
            color: var(--primary);
        }

        /* Form Options */
        .form-options-modern {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .form-check-modern {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .form-check-input-modern {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: var(--primary);
        }

        .form-check-label-modern {
            cursor: pointer;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .forgot-link-modern {
            color: var(--primary);
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
        }

        .forgot-link-modern:hover {
            color: var(--secondary);
            text-decoration: underline;
        }

        /* Modern Buttons */
        .btn-login-modern {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 30px;
        }

        .btn-login-modern:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-lg);
        }

        .btn-login-modern:active {
            transform: translateY(0);
        }

        /* Divider */
        .divider-modern {
            text-align: center;
            position: relative;
            margin: 30px 0;
        }

        .divider-modern::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e9ecef;
        }

        .divider-text-modern {
            display: inline-block;
            padding: 0 15px;
            background: white;
            color: var(--gray);
            font-size: 0.9rem;
            position: relative;
        }

        /* Register Link */
        .register-link-modern {
            text-align: center;
            margin-top: 20px;
        }

        .register-text-modern {
            color: var(--gray);
            margin-bottom: 15px;
            font-size: 0.95rem;
        }

        .btn-register-modern {
            display: inline-block;
            padding: 12px 35px;
            border: 2px solid var(--primary);
            border-radius: 50px;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-register-modern:hover {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            transform: translateY(-3px);
            box-shadow: var(--shadow);
            border-color: transparent;
        }

        /* Back Home Link */
        .back-home-modern {
            text-align: center;
            margin-top: 30px;
        }

        .back-home-link-modern {
            color: var(--gray);
            text-decoration: none;
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .back-home-link-modern:hover {
            color: var(--primary);
        }

        /* Modern Alerts */
        .alert-modern {
            border-radius: var(--radius-sm);
            border: none;
            padding: 15px 20px;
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

        /* Error Message */
        .error-message-modern {
            color: var(--danger);
            font-size: 0.85rem;
            margin-top: 5px;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .login-card {
                flex-direction: column;
                max-width: 550px;
                margin: 0 auto;
            }
            
            .login-left {
                padding: 50px 40px;
                border-radius: var(--radius) var(--radius) 0 0;
            }
            
            .login-right {
                padding: 50px 40px;
                border-radius: 0 0 var(--radius) var(--radius);
            }

            .welcome-title {
                font-size: 2.2rem;
            }

            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .features-grid {
                grid-template-columns: 1fr;
            }

            .form-options-modern {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }
        }

        @media (max-width: 576px) {
            .login-left,
            .login-right {
                padding: 40px 25px;
            }
            
            .welcome-title {
                font-size: 2rem;
            }
            
            .login-title {
                font-size: 1.8rem;
            }

            .logo-icon {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <!-- Left Side - Modern Design -->
            <div class="login-left">
                <div class="logo-container">
                    <div class="logo-icon">
                        <i class="fas fa-flag"></i>
                    </div>
                    <h1 class="logo-title">BujanocRaporton</h1>
                    <p class="logo-subtitle">Platforma e qytetarëve për ndryshim</p>
                </div>
                
                <h2 class="welcome-title">Mirë se vini përsëri!</h2>
                <p class="welcome-text">
                    Hyni në llogarinë tuaj për të kontribuar në përmirësimin e qytetit.
                    Bashkohuni me komunitetin tonë për një Bujanoc më të mirë.
                </p>
                
                <div class="features-grid">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Raporto çdo problem</h4>
                            <p>Me saktësi të lartë në çdo vend të qytetit</p>
                        </div>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Ndjekje në kohë reale</h4>
                            <p>Monitoroni statusin e raporteve tuaja</p>
                        </div>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-trophy"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Fitoni pikë dhe shpërblime</h4>
                            <p>Ngjituni në rangun e kontribuesve aktivë</p>
                        </div>
                    </div>
                    
                    <div class="feature-item">
                        <div class="feature-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="feature-text">
                            <h4>Komunitet aktiv</h4>
                            <p>Bëhuni pjesë e ndryshimit pozitiv</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Side - Modern Form -->
            <div class="login-right">
                <div class="login-header">
                    <div class="login-icon">
                        <i class="fas fa-sign-in-alt"></i>
                    </div>
                    <h2 class="login-title">Hyrje në Llogari</h2>
                    <p class="login-subtitle">Shkruani kredencialet tuaja për të vazhduar</p>
                </div>
                
                <?php if($error): ?>
                    <div class="alert-modern alert-danger-modern">
                        <i class="fas fa-exclamation-circle"></i>
                        <div><?php echo $error; ?></div>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert-modern alert-success-modern">
                        <i class="fas fa-check-circle"></i>
                        <div><?php echo $success; ?></div>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="<?php echo $redirect_to_new_report ? '?redirect=new-report' : ''; ?>" id="loginForm">
                    <div class="form-group-modern">
                        <label class="form-label-modern">
                            <i class="fas fa-user"></i>
                            Username ose Email
                        </label>
                        <div class="input-group-modern">
                            <div class="input-icon">
                                <i class="fas fa-user"></i>
                            </div>
                            <input type="text" class="form-control-modern" 
                                   id="username_email" name="username_email" 
                                   value="<?php echo isset($_POST['username_email']) ? htmlspecialchars($_POST['username_email']) : ''; ?>"
                                   placeholder="Shkruani username ose email" required>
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
                            <button type="button" class="password-toggle-modern" id="togglePassword">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="form-options-modern">
                        <label class="form-check-modern">
                            <input class="form-check-input-modern" type="checkbox" 
                                   id="remember" name="remember" <?php echo isset($_POST['remember']) ? 'checked' : ''; ?>>
                            <span class="form-check-label-modern">Më mbaj mend</span>
                        </label>
                        <a href="forgot-password.php" class="forgot-link-modern">
                            Harruat fjalëkalimin?
                        </a>
                    </div>
                    
                    <button type="submit" class="btn-login-modern">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Hyr në Llogari</span>
                    </button>
                    
                    <div class="divider-modern">
                        <span class="divider-text-modern">Ose vazhdoni me</span>
                    </div>
                    
                    <div class="register-link-modern">
                        <p class="register-text-modern">Nuk keni llogari ende?</p>
                        <a href="register.php" class="btn-register-modern">
                            <i class="fas fa-user-plus"></i>
                            Krijo Llogari të Re
                        </a>
                    </div>
                    
                    <div class="back-home-modern">
                        <a href="../welcome.php" class="back-home-link-modern">
                            <i class="fas fa-arrow-left"></i>
                            <span>Kthehu në faqen kryesore</span>
                        </a>
                    </div>
                </form>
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
        // Toggle password visibility
        const togglePassword = document.getElementById('togglePassword');
        const password = document.getElementById('password');
        const eyeIcon = togglePassword.querySelector('i');
        
        if (togglePassword && password) {
            togglePassword.addEventListener('click', function() {
                const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
                password.setAttribute('type', type);
                
                if (type === 'password') {
                    eyeIcon.classList.remove('fa-eye-slash');
                    eyeIcon.classList.add('fa-eye');
                } else {
                    eyeIcon.classList.remove('fa-eye');
                    eyeIcon.classList.add('fa-eye-slash');
                }
            });
        }
        
        // Form validation
        const form = document.getElementById('loginForm');
        const usernameEmailInput = document.getElementById('username_email');
        const passwordInput = document.getElementById('password');
        
        if (form) {
            form.addEventListener('submit', function(e) {
                let isValid = true;
                
                resetErrors();
                
                if (!usernameEmailInput.value.trim()) {
                    showError(usernameEmailInput, 'Ju lutem shkruani username ose email');
                    isValid = false;
                }
                
                if (!passwordInput.value) {
                    showError(passwordInput, 'Ju lutem shkruani fjalëkalimin');
                    isValid = false;
                }
                
                if (!isValid) {
                    e.preventDefault();
                }
            });
        }
        
        function showError(input, message) {
            const formGroup = input.closest('.form-group-modern');
            input.classList.add('is-invalid');
            
            const existingError = formGroup.querySelector('.error-message-modern');
            if (existingError) {
                existingError.remove();
            }
            
            const errorDiv = document.createElement('div');
            errorDiv.className = 'error-message-modern';
            errorDiv.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
            formGroup.appendChild(errorDiv);
        }
        
        function resetErrors() {
            const errorMessages = document.querySelectorAll('.error-message-modern');
            errorMessages.forEach(msg => msg.remove());
            
            const invalidInputs = document.querySelectorAll('.is-invalid');
            invalidInputs.forEach(input => input.classList.remove('is-invalid'));
        }

        // Add floating animation to icons
        const icons = document.querySelectorAll('.feature-icon, .login-icon, .logo-icon');
        icons.forEach((icon, index) => {
            icon.style.animation = `float 3s ease-in-out ${index * 0.2}s infinite`;
        });
    });
    </script>
</body>
</html>