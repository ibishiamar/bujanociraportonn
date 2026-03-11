<?php
// forgot-password.php
session_start();

// Përfshi PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\SMTP;

require __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/src/SMTP.php';

// Lidhja me databazën 
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bujanoc_raporton";

// Krijo lidhjen
$conn = new mysqli($servername, $username, $password, $dbname);

// Kontrollo lidhjen
if ($conn->connect_error) {
    die("Lidhja dështoi: " . $conn->connect_error);
}

// Proceso formën kur dërgohet
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, $_POST['email'] ?? '');
    
    // Validimi bazik
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        
        // Kontrollo nëse email-i ekziston në databazë
        $sql = "SELECT id, full_name FROM users WHERE email = '$email'";
        $result = $conn->query($sql);
        
        if ($result->num_rows > 0) {
            // Email-i ekziston, krijo token-in
            $user = $result->fetch_assoc();
            $user_id = $user['id'];
            $full_name = $user['full_name'];
            $token = bin2hex(random_bytes(50));
            
            // Ruaj token-in në databazë (vlefshëm për 24 orë)
            $expiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
            $sql = "INSERT INTO password_resets (user_id, token, expiry) VALUES ('$user_id', '$token', '$expiry')";
            
            if ($conn->query($sql) === TRUE) {
                
                // Dërgo email-in
                $mail = new PHPMailer(true);
                
                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'amaribishi13@gmail.com';
                    $mail->Password   = 'rgqznjjpftyetoxs';
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    
                    // Recipients
                    $mail->setFrom('amaribishi13@gmail.com', 'Bujanoci Reporter');
                    $mail->addAddress($email, $full_name);
                    
                    // Content
                    $mail->isHTML(true);
                    $mail->Subject = 'Rikupero fjalekalimin tend';
                    
                    // Linku i rikuperimit
                    $reset_link = "http://localhost/BujanociRaporton/pages/reset-password.php?token=" . $token;
                    
                    // Body i email-it
                    $mail->Body = "
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body { font-family: Arial, sans-serif; line-height: 1.6; }
                            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                            .header { background: #0d6efd; color: white; padding: 20px; text-align: center; }
                            .content { padding: 30px; background: #f8f9fa; }
                            .button { 
                                background: #0d6efd; 
                                color: white; 
                                padding: 12px 30px; 
                                text-decoration: none; 
                                border-radius: 5px; 
                                display: inline-block;
                                margin: 20px 0;
                            }
                            .footer { text-align: center; padding: 20px; color: #6c757d; }
                        </style>
                    </head>
                    <body>
                        <div class='container'>
                            <div class='header'>
                                <h2>Rikupero Fjalëkalimin</h2>
                            </div>
                            <div class='content'>
                                <p>Përshëndetje {$full_name},</p>
                                <p>Keni kërkuar të rikuperoni fjalëkalimin tuaj në Bujanoci Reporter.</p>
                                <p>Klikoni butonin më poshtë për të vendosur fjalëkalimin e ri:</p>
                                <div style='text-align: center;'>
                                    <a href='{$reset_link}' class='button'>Rikupero Fjalëkalimin</a>
                                </div>
                                <p>Nëse butoni nuk funksionon, kopjoni këtë link në browser:</p>
                                <p>{$reset_link}</p>
                                <p><strong>Linku skadon pas 24 orësh.</strong></p>
                                <p>Nëse nuk keni kërkuar rikuperim, injoroni këtë email.</p>
                            </div>
                            <div class='footer'>
                                <p>&copy; 2026 Bujanoci Reporter. Të gjitha të drejtat e rezervuara.</p>
                            </div>
                        </div>
                    </body>
                    </html>
                    ";
                    
                    $mail->AltBody = "Përshëndetje {$full_name},\n\nKeni kërkuar të rikuperoni fjalëkalimin tuaj. Klikoni këtë link: {$reset_link}\n\nLinku skadon pas 24 orësh.";
                    
                    $mail->send();
                    $success = "Email-i u dërgua me sukses! Kontrollo inbox-in tënd.";
                } catch (Exception $e) {
                    $error = "Email-i nuk u dërgua. Gabim: " . $mail->ErrorInfo;
                }
            } else {
                $error = "Gabim në databazë: " . $conn->error;
            }
        } else {
            // Për siguri, trego të njëjtin mesazh edhe nëse email-i nuk ekziston
            $success = "Nëse email-i ekziston në sistemin tonë, do të pranoni udhëzimet për rikuperim.";
        }
    } else {
        $error = "Ju lutem shkruani një email të vlefshëm.";
    }
}
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rikupero Fjalëkalimin | Bujanoci Reporter</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        /* Animated Background */
        .circles {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            z-index: 0;
        }

        .circles li {
            position: absolute;
            display: block;
            list-style: none;
            width: 20px;
            height: 20px;
            background: rgba(255, 255, 255, 0.1);
            animation: animate 25s linear infinite;
            bottom: -150px;
            border-radius: 50%;
        }

        .circles li:nth-child(1) {
            left: 25%;
            width: 80px;
            height: 80px;
            animation-delay: 0s;
        }

        .circles li:nth-child(2) {
            left: 10%;
            width: 20px;
            height: 20px;
            animation-delay: 2s;
            animation-duration: 12s;
        }

        .circles li:nth-child(3) {
            left: 70%;
            width: 20px;
            height: 20px;
            animation-delay: 4s;
        }

        .circles li:nth-child(4) {
            left: 40%;
            width: 60px;
            height: 60px;
            animation-delay: 0s;
            animation-duration: 18s;
        }

        .circles li:nth-child(5) {
            left: 65%;
            width: 20px;
            height: 20px;
            animation-delay: 0s;
        }

        .circles li:nth-child(6) {
            left: 75%;
            width: 110px;
            height: 110px;
            animation-delay: 3s;
        }

        .circles li:nth-child(7) {
            left: 35%;
            width: 150px;
            height: 150px;
            animation-delay: 7s;
        }

        .circles li:nth-child(8) {
            left: 50%;
            width: 25px;
            height: 25px;
            animation-delay: 15s;
            animation-duration: 45s;
        }

        .circles li:nth-child(9) {
            left: 20%;
            width: 15px;
            height: 15px;
            animation-delay: 2s;
            animation-duration: 35s;
        }

        .circles li:nth-child(10) {
            left: 85%;
            width: 150px;
            height: 150px;
            animation-delay: 0s;
            animation-duration: 11s;
        }

        @keyframes animate {
            0% {
                transform: translateY(0) rotate(0deg);
                opacity: 1;
                border-radius: 50%;
            }
            100% {
                transform: translateY(-1000px) rotate(720deg);
                opacity: 0;
                border-radius: 50%;
            }
        }

        /* Main Container */
        .forgot-container {
            width: 100%;
            max-width: 480px;
            position: relative;
            z-index: 10;
            animation: fadeInUp 0.8s ease-out;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Card */
        .forgot-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 30px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* Header */
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 30px;
            text-align: center;
            border-bottom: none;
            position: relative;
            overflow: hidden;
        }

        .card-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from {
                transform: rotate(0deg);
            }
            to {
                transform: rotate(360deg);
            }
        }

        .header-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
            color: white;
            border: 3px solid rgba(255, 255, 255, 0.5);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(255, 255, 255, 0.7);
            }
            70% {
                box-shadow: 0 0 0 15px rgba(255, 255, 255, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(255, 255, 255, 0);
            }
        }

        .card-header h2 {
            color: white;
            font-weight: 700;
            font-size: 28px;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.2);
        }

        .card-header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            margin: 0;
        }

        /* Card Body */
        .card-body {
            padding: 40px;
        }

        /* Form Groups */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 10px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #764ba2;
            font-size: 18px;
            transition: all 0.3s;
            z-index: 1;
        }

        .form-control {
            width: 100%;
            height: 55px;
            padding: 10px 15px 10px 50px;
            border: 2px solid #e0e0e0;
            border-radius: 15px;
            font-size: 15px;
            transition: all 0.3s;
            background: white;
        }

        .form-control:focus {
            border-color: #764ba2;
            box-shadow: 0 0 0 4px rgba(118, 75, 162, 0.1);
            outline: none;
        }

        .form-control.valid {
            border-color: #10b981;
        }

        .form-control.invalid {
            border-color: #ef4444;
        }

        /* Submit Button */
        .btn-reset {
            width: 100%;
            padding: 16px 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 15px;
            font-weight: 600;
            font-size: 16px;
            letter-spacing: 0.5px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
            margin-top: 30px;
        }

        .btn-reset::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .btn-reset:hover::before {
            width: 300px;
            height: 300px;
        }

        .btn-reset:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 35px rgba(102, 126, 234, 0.4);
        }

        .btn-reset:active {
            transform: translateY(0);
        }

        .btn-reset i {
            font-size: 18px;
            transition: all 0.3s;
        }

        .btn-reset:hover i {
            transform: translateX(5px) rotate(360deg);
        }

        .btn-reset.loading {
            pointer-events: none;
            opacity: 0.8;
        }

        .btn-reset.loading span {
            visibility: hidden;
        }

        .btn-reset.loading::after {
            content: "";
            position: absolute;
            width: 20px;
            height: 20px;
            top: 50%;
            left: 50%;
            margin-left: -10px;
            margin-top: -10px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 0.8s infinite linear;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        /* Alert Messages */
        .alert {
            border-radius: 15px;
            padding: 15px 20px;
            margin-bottom: 25px;
            border: none;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(-20px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .alert-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        .alert i {
            font-size: 20px;
        }

        /* Info Box */
        .info-box {
            background: linear-gradient(135deg, #667eea10 0%, #764ba210 100%);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: flex-start;
            gap: 15px;
            border: 1px solid rgba(118, 75, 162, 0.2);
            animation: glow 2s ease-in-out infinite;
        }

        @keyframes glow {
            0%, 100% {
                box-shadow: 0 0 0 0 rgba(118, 75, 162, 0.3);
            }
            50% {
                box-shadow: 0 0 20px 0 rgba(118, 75, 162, 0.3);
            }
        }

        .info-box i {
            font-size: 24px;
            color: #764ba2;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 100% {
                transform: translateY(0);
            }
            50% {
                transform: translateY(-5px);
            }
        }

        .info-box p {
            margin: 0;
            color: #333;
            font-size: 14px;
            line-height: 1.6;
        }

        .info-box strong {
            color: #764ba2;
            display: block;
            margin-bottom: 5px;
            font-size: 16px;
        }

        /* Back Link */
        .back-link {
            text-align: center;
            margin-top: 25px;
        }

        .back-link a {
            color: #666;
            text-decoration: none;
            font-size: 14px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-link a:hover {
            color: #764ba2;
        }

        .back-link a i {
            transition: all 0.3s;
        }

        .back-link a:hover i {
            transform: translateX(-5px);
        }

        /* Email Validation */
        .validation-message {
            font-size: 12px;
            margin-top: 5px;
            padding-left: 15px;
            display: flex;
            align-items: center;
            gap: 5px;
            animation: fadeIn 0.3s ease;
        }

        .validation-message.valid {
            color: #10b981;
        }

        .validation-message.invalid {
            color: #ef4444;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-5px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Responsive */
        @media (max-width: 576px) {
            .card-body {
                padding: 30px 20px;
            }

            .card-header {
                padding: 30px 20px;
            }

            .card-header h2 {
                font-size: 24px;
            }

            .header-icon {
                width: 60px;
                height: 60px;
                font-size: 30px;
            }

            .info-box {
                padding: 15px;
            }
        }

        /* Floating Labels */
        .floating-label {
            position: absolute;
            left: 50px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            font-size: 15px;
            transition: all 0.3s ease;
            pointer-events: none;
            background: transparent;
        }

        .form-control:focus ~ .floating-label,
        .form-control:not(:placeholder-shown) ~ .floating-label {
            top: 0;
            left: 15px;
            font-size: 11px;
            padding: 0 5px;
            background: white;
            color: #764ba2;
            font-weight: 500;
            border-radius: 5px;
            transform: translateY(-50%);
        }

        .form-control::placeholder {
            color: transparent;
        }

        /* Success Animation */
        .success-animation {
            display: flex;
            justify-content: center;
            margin-bottom: 20px;
        }

        .checkmark {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: block;
            stroke-width: 2;
            stroke: #fff;
            stroke-miterlimit: 10;
            box-shadow: inset 0px 0px 0px #10b981;
            animation: fill 0.4s ease-in-out 0.4s forwards, scale 0.3s ease-in-out 0.9s both;
        }

        .checkmark__circle {
            stroke-dasharray: 166;
            stroke-dashoffset: 166;
            stroke-width: 2;
            stroke-miterlimit: 10;
            stroke: #10b981;
            fill: none;
            animation: stroke 0.6s cubic-bezier(0.65, 0, 0.45, 1) forwards;
        }

        .checkmark__check {
            transform-origin: 50% 50%;
            stroke-dasharray: 48;
            stroke-dashoffset: 48;
            animation: stroke 0.3s cubic-bezier(0.65, 0, 0.45, 1) 0.8s forwards;
        }

        @keyframes stroke {
            100% {
                stroke-dashoffset: 0;
            }
        }

        @keyframes scale {
            0%, 100% {
                transform: none;
            }
            50% {
                transform: scale3d(1.1, 1.1, 1);
            }
        }

        @keyframes fill {
            100% {
                box-shadow: inset 0px 0px 0px 30px #10b981;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background -->
    <ul class="circles">
        <li></li>
        <li></li>
        <li></li>
        <li></li>
        <li></li>
        <li></li>
        <li></li>
        <li></li>
        <li></li>
        <li></li>
    </ul>

    <div class="forgot-container">
        <div class="forgot-card">
            <div class="card-header">
                <div class="header-icon">
                    <i class="fas fa-key"></i>
                </div>
                <h2>Rikupero Fjalëkalimin</h2>
                <p>Futni email-in tuaj për të marrë linkun e rikuperimit</p>
            </div>

            <div class="card-body">
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success">
                        <div class="success-animation">
                            <svg class="checkmark" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 52 52">
                                <circle class="checkmark__circle" cx="26" cy="26" r="25" fill="none"/>
                                <path class="checkmark__check" fill="none" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
                            </svg>
                        </div>
                        <span><?php echo $success; ?></span>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i>
                        <span><?php echo $error; ?></span>
                    </div>
                <?php endif; ?>
                
                <div class="info-box">
                    <i class="fas fa-info-circle"></i>
                    <div>
                        <strong>Si funksionon?</strong>
                        <p>Do t'ju dërgojmë një email me linkun për të ndryshuar fjalëkalimin tuaj. Linku është i vlefshëm për 24 orë. Kontrolloni edhe dosjen Spam nëse nuk e gjeni email-in në inbox.</p>
                    </div>
                </div>
                
                <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="forgotForm">
                    <div class="form-group">
                        <label class="form-label">EMAIL ADRESA</label>
                        <div class="input-wrapper">
                            <i class="fas fa-envelope input-icon"></i>
                            <input type="email" class="form-control" id="email" name="email" 
                                   placeholder="shkruani@email.com" required 
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                            <span class="floating-label">shkruani@email.com</span>
                        </div>
                        <div class="validation-message" id="emailValidation"></div>
                    </div>
                    
                    <button type="submit" class="btn-reset" id="submitBtn">
                        <i class="fas fa-paper-plane"></i>
                        <span>Dërgo linkun e rikuperimit</span>
                    </button>
                    
                    <div class="back-link">
                        <a href="login.php">
                            <i class="fas fa-arrow-left"></i>
                            Kthehu te faqja e kyçjes
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Email validation
        const emailInput = document.getElementById('email');
        const emailValidation = document.getElementById('emailValidation');
        const submitBtn = document.getElementById('submitBtn');
        const form = document.getElementById('forgotForm');

        emailInput.addEventListener('input', function() {
            const email = this.value;
            const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email.length > 0) {
                if (emailPattern.test(email)) {
                    this.classList.add('valid');
                    this.classList.remove('invalid');
                    emailValidation.innerHTML = '<i class="fas fa-check-circle"></i> Email valid';
                    emailValidation.className = 'validation-message valid';
                } else {
                    this.classList.add('invalid');
                    this.classList.remove('valid');
                    emailValidation.innerHTML = '<i class="fas fa-exclamation-circle"></i> Email jo valid';
                    emailValidation.className = 'validation-message invalid';
                }
            } else {
                this.classList.remove('valid', 'invalid');
                emailValidation.innerHTML = '';
            }
        });

        // Form submission
        form.addEventListener('submit', function(e) {
            submitBtn.classList.add('loading');
            
            // Allow form to submit normally
            setTimeout(function() {
                submitBtn.classList.remove('loading');
            }, 5000);
        });

        // Auto hide alerts after 10 seconds
        setTimeout(function() {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.style.display = 'none', 500);
            });
        }, 10000);

        // Floating labels effect
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
        });
    </script>
</body>
</html>