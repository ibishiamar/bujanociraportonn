<?php
session_start();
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

$message = '';
$error = '';
$success = '';

// Përpunimi i formës së dërgimit të kodit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_code'])) {
        // Gjenero kod verifikimi
        $verification_code = rand(100000, 999999);
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // Ruaj kodin në databazë
        $update_query = "UPDATE users SET verification_code = ?, verification_expires = ?, email_verified_at = NULL WHERE id = ?";
        $update_stmt = $conn->prepare($update_query);
        $update_stmt->bind_param("ssi", $verification_code, $expires_at, $user_id);
        
        if ($update_stmt->execute()) {
            // Këtu mund të dërgoni email me kodin (për demonstrim, ne e shfaqim kodin)
            // Në prodhim, dërgoni email në $user['email']
            $message = 'Kodi i verifikimit është dërguar në email. Për demonstrim, kodi është: <strong>' . $verification_code . '</strong>';
            $_SESSION['verification_code'] = $verification_code;
            $success = true;
        } else {
            $error = 'Gabim në gjenerimin e kodit. Ju lutem provoni përsëri.';
        }
        $update_stmt->close();
    }
    
    // Përpunimi i verifikimit të kodit
    if (isset($_POST['verify_code'])) {
        $entered_code = trim($_POST['verification_code']);
        
        // Kontrollo kodin nga sesioni (për demonstrim)
        // Në prodhim, kontrollo nga databaza
        if (isset($_SESSION['verification_code']) && $entered_code == $_SESSION['verification_code']) {
            // Verifiko email-in
            $verify_query = "UPDATE users SET email_verified_at = NOW(), verification_code = NULL, verification_expires = NULL WHERE id = ?";
            $verify_stmt = $conn->prepare($verify_query);
            $verify_stmt->bind_param("i", $user_id);
            
            if ($verify_stmt->execute()) {
                $success = 'Email-i juaj është verifikuar me sukses!';
                // Rifresko të dhënat e përdoruesit
                $user['email_verified_at'] = date('Y-m-d H:i:s');
                unset($_SESSION['verification_code']);
            } else {
                $error = 'Gabim në verifikimin. Ju lutem provoni përsëri.';
            }
            $verify_stmt->close();
        } else {
            $error = 'Kodi i verifikimit është i pasaktë. Ju lutem provoni përsëri.';
        }
    }
    
    // Rishikim të dërgohet email
    if (isset($_POST['resend_code'])) {
        // Gjenero kod të ri
        $new_code = rand(100000, 999999);
        $expires_at = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        $resend_query = "UPDATE users SET verification_code = ?, verification_expires = ? WHERE id = ?";
        $resend_stmt = $conn->prepare($resend_query);
        $resend_stmt->bind_param("ssi", $new_code, $expires_at, $user_id);
        
        if ($resend_stmt->execute()) {
            $message = 'Kodi i ri i verifikimit është dërguar. Për demonstrim: <strong>' . $new_code . '</strong>';
            $_SESSION['verification_code'] = $new_code;
            $success = true;
        } else {
            $error = 'Gabim në dërgimin e kodit të ri. Ju lutem provoni përsëri.';
        }
        $resend_stmt->close();
    }
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikoni Email - BujanocRaporton</title>
    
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
            --success-color: #2ecc71;
            --warning-color: #f39c12;
            --danger-color: #e74c3c;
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
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            padding: 20px;
        }
        
        .verification-container {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .verification-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
        }
        
        .verification-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 40px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .verification-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: float 20s linear infinite;
            opacity: 0.3;
        }
        
        @keyframes float {
            0% { transform: translate(0, 0) rotate(0deg); }
            100% { transform: translate(-50px, -50px) rotate(360deg); }
        }
        
        .verification-icon {
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 40px;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }
        
        .verification-title {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        
        .verification-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .verification-body {
            padding: 40px;
        }
        
        .status-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
            border-left: 5px solid var(--primary-color);
        }
        
        .status-icon {
            width: 60px;
            height: 60px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin: 0 auto 20px;
            color: var(--primary-color);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .status-title {
            font-size: 1.3rem;
            font-weight: 600;
            margin-bottom: 10px;
            text-align: center;
        }
        
        .status-text {
            text-align: center;
            color: var(--gray-color);
        }
        
        .verification-form {
            background: #f8f9fa;
            border-radius: var(--border-radius);
            padding: 30px;
            margin-bottom: 30px;
        }
        
        .form-title {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 20px;
            color: var(--dark-color);
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .code-inputs {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin: 30px 0;
        }
        
        .code-input {
            width: 60px;
            height: 70px;
            text-align: center;
            font-size: 2rem;
            font-weight: 600;
            border: 2px solid #dee2e6;
            border-radius: 10px;
            background: white;
            transition: var(--transition);
        }
        
        .code-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
            outline: none;
            transform: translateY(-2px);
        }
        
        .code-input.filled {
            border-color: var(--success-color);
            background: rgba(46, 204, 113, 0.05);
        }
        
        .code-hint {
            text-align: center;
            color: var(--gray-color);
            font-size: 0.9rem;
            margin-top: 10px;
        }
        
        .btn-verify {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 1.1rem;
            width: 100%;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-verify:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.3);
        }
        
        .btn-verify:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }
        
        .btn-resend {
            background: white;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            padding: 12px 25px;
            border-radius: 10px;
            font-weight: 500;
            width: 100%;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .btn-resend:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.2);
        }
        
        .btn-back {
            color: var(--gray-color);
            text-decoration: none;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: var(--transition);
        }
        
        .btn-back:hover {
            color: var(--primary-color);
            transform: translateX(-5px);
        }
        
        .benefits-list {
            margin-top: 30px;
        }
        
        .benefit-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 15px;
        }
        
        .benefit-icon {
            width: 30px;
            height: 30px;
            background: rgba(67, 97, 238, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
            color: var(--primary-color);
        }
        
        .benefit-text {
            flex: 1;
        }
        
        .alert {
            border-radius: 10px;
            border: none;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }
        
        .alert-success {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #16a34a;
            border-left: 4px solid #16a34a;
        }
        
        .alert-info {
            background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
            color: #0284c7;
            border-left: 4px solid #0284c7;
        }
        
        .alert-warning {
            background: linear-gradient(135deg, #fefce8 0%, #fef9c3 100%);
            color: #ca8a04;
            border-left: 4px solid #ca8a04;
        }
        
        .alert-danger {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            color: #dc2626;
            border-left: 4px solid #dc2626;
        }
        
        .timer {
            text-align: center;
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--primary-color);
            margin: 20px 0;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .verification-header {
                padding: 30px 20px;
            }
            
            .verification-body {
                padding: 30px 20px;
            }
            
            .code-input {
                width: 50px;
                height: 60px;
                font-size: 1.8rem;
            }
            
            .verification-icon {
                width: 80px;
                height: 80px;
                font-size: 32px;
            }
            
            .verification-title {
                font-size: 1.6rem;
            }
        }
        
        @media (max-width: 576px) {
            .code-inputs {
                gap: 10px;
            }
            
            .code-input {
                width: 45px;
                height: 55px;
                font-size: 1.6rem;
            }
            
            .verification-form {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="verification-container">
        <div class="verification-card">
            <div class="verification-header">
                <div class="verification-icon">
                    <i class="fas fa-envelope"></i>
                </div>
                <h1 class="verification-title">Verifikoni Email</h1>
                <p class="verification-subtitle">Sigurohuni që të jeni ju që po përdorni llogarinë</p>
            </div>
            
            <div class="verification-body">
                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-circle me-3"></i>
                            <div><?php echo $error; ?></div>
                        </div>
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-check-circle me-3"></i>
                            <div><?php echo $success; ?></div>
                        </div>
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if($message): ?>
                    <div class="alert alert-info alert-dismissible fade show" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-info-circle me-3"></i>
                            <div><?php echo $message; ?></div>
                        </div>
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Status Card -->
                <div class="status-card">
                    <div class="status-icon">
                        <i class="fas <?php echo isset($user['email_verified_at']) ? 'fa-check-circle' : 'fa-envelope-open'; ?>"></i>
                    </div>
                    <h3 class="status-title">
                        <?php if(isset($user['email_verified_at'])): ?>
                            Email-i Juaj është Verifikuar!
                        <?php else: ?>
                            Email-i Juaj Nuk është Verifikuar
                        <?php endif; ?>
                    </h3>
                    <p class="status-text">
                        <?php if(isset($user['email_verified_at'])): ?>
                            <i class="fas fa-check me-2 text-success"></i>
                            Email-i juaj <strong><?php echo htmlspecialchars($user['email']); ?></strong> është verifikuar më 
                            <?php echo date('d/m/Y H:i', strtotime($user['email_verified_at'])); ?>
                        <?php else: ?>
                            <i class="fas fa-exclamation-triangle me-2 text-warning"></i>
                            Email-i juaj <strong><?php echo htmlspecialchars($user['email']); ?></strong> nuk është verifikuar ende
                        <?php endif; ?>
                    </p>
                </div>
                
                <?php if(!isset($user['email_verified_at'])): ?>
                <!-- Verification Form -->
                <div class="verification-form">
                    <h3 class="form-title">Verifikimi me Kod</h3>
                    
                    <?php if(isset($_SESSION['verification_code'])): ?>
                        <form method="POST" action="" id="verifyForm">
                            <div class="mb-4">
                                <p class="text-center mb-3">Shkruani kodin 6-shifror që keni marrë në email</p>
                                
                                <div class="code-inputs">
                                    <?php for($i = 1; $i <= 6; $i++): ?>
                                        <input type="text" 
                                               class="code-input" 
                                               maxlength="1" 
                                               data-index="<?php echo $i; ?>"
                                               oninput="moveToNext(this)"
                                               onkeyup="handleCodeInput(event, this)"
                                               autocomplete="off"
                                               <?php echo $i === 1 ? 'autofocus' : ''; ?>>
                                    <?php endfor; ?>
                                </div>
                                
                                <input type="hidden" name="verification_code" id="verification_code">
                                
                                <div class="code-hint">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Kodi është 6-shifror dhe skadon në 1 orë
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2">
                                <button type="submit" name="verify_code" class="btn-verify" id="verifyBtn" disabled>
                                    <i class="fas fa-check-circle"></i>
                                    <span>Verifiko Kodin</span>
                                </button>
                                
                                <div class="d-flex justify-content-between mt-3">
                                    <button type="submit" name="resend_code" class="btn-resend">
                                        <i class="fas fa-redo"></i>
                                        <span>Dërgo Kodin Përsëri</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="mb-4">Klikoni butonin më poshtë për të dërguar kodin e verifikimit në email-in tuaj</p>
                            
                            <form method="POST" action="" class="d-inline-block">
                                <button type="submit" name="send_code" class="btn-verify">
                                    <i class="fas fa-paper-plane"></i>
                                    <span>Dërgo Kodin e Verifikimit</span>
                                </button>
                            </form>
                            
                            <p class="mt-4 text-muted">
                                <small>
                                    <i class="fas fa-info-circle me-1"></i>
                                    Do të merrni një email me një kod 6-shifror për verifikim
                                </small>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                
                <!-- Benefits of Verification -->
                <div class="benefits-list">
                    <h4 class="mb-3"><i class="fas fa-gift me-2"></i> Përfitimet e Verifikimit</h4>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="benefit-text">
                            <strong>Siguri më e lartë</strong>
                            <p class="mb-0 text-muted">Mbroni llogarinë tuaj nga qasje të paligjshme</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-bell"></i>
                        </div>
                        <div class="benefit-text">
                            <strong>Njoftime të rëndësishme</strong>
                            <p class="mb-0 text-muted">Merrni njoftime për përditësime të raporteve tuaja</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-key"></i>
                        </div>
                        <div class="benefit-text">
                            <strong>Rikthim i lehtë i llogarisë</strong>
                            <p class="mb-0 text-muted">Mund të rivendosni fjalëkalimin nëse harrohet</p>
                        </div>
                    </div>
                    
                    <div class="benefit-item">
                        <div class="benefit-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="benefit-text">
                            <strong>Përfitime shtesë</strong>
                            <p class="mb-0 text-muted">Qasje në të gjitha tiparet e platformës</p>
                        </div>
                    </div>
                </div>
                
                <!-- Back Link -->
                <div class="text-center mt-4">
                    <a href="profile.php" class="btn-back">
                        <i class="fas fa-arrow-left"></i>
                        <span>Kthehu në Profil</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Initialize code inputs
        const codeInputs = document.querySelectorAll('.code-input');
        const hiddenInput = document.getElementById('verification_code');
        const verifyBtn = document.getElementById('verifyBtn');
        
        // Update hidden input when code changes
        function updateVerificationCode() {
            const code = Array.from(codeInputs).map(input => input.value).join('');
            hiddenInput.value = code;
            
            // Enable/disable verify button
            verifyBtn.disabled = code.length !== 6;
        }
        
        // Move to next input automatically
        window.moveToNext = function(input) {
            const maxLength = parseInt(input.getAttribute('maxlength'));
            const currentLength = input.value.length;
            
            if (currentLength >= maxLength) {
                const nextIndex = parseInt(input.getAttribute('data-index'));
                const nextInput = document.querySelector(`.code-input[data-index="${nextIndex + 1}"]`);
                
                if (nextInput) {
                    nextInput.focus();
                }
            }
            
            updateVerificationCode();
            input.classList.toggle('filled', input.value !== '');
        };
        
        // Handle keyboard navigation
        window.handleCodeInput = function(event, input) {
            const key = event.key;
            
            if (key === 'Backspace' || key === 'Delete') {
                if (input.value === '') {
                    const prevIndex = parseInt(input.getAttribute('data-index'));
                    const prevInput = document.querySelector(`.code-input[data-index="${prevIndex - 1}"]`);
                    
                    if (prevInput) {
                        prevInput.focus();
                        prevInput.value = '';
                        prevInput.classList.remove('filled');
                    }
                }
                updateVerificationCode();
            }
            
            // Move to previous on left arrow
            if (key === 'ArrowLeft') {
                const currentIndex = parseInt(input.getAttribute('data-index'));
                const prevInput = document.querySelector(`.code-input[data-index="${currentIndex - 1}"]`);
                
                if (prevInput) {
                    prevInput.focus();
                }
            }
            
            // Move to next on right arrow
            if (key === 'ArrowRight') {
                const currentIndex = parseInt(input.getAttribute('data-index'));
                const nextInput = document.querySelector(`.code-input[data-index="${currentIndex + 1}"]`);
                
                if (nextInput) {
                    nextInput.focus();
                }
            }
        };
        
        // Only allow numbers in code inputs
        codeInputs.forEach(input => {
            input.addEventListener('input', function(e) {
                this.value = this.value.replace(/[^0-9]/g, '');
            });
            
            input.addEventListener('paste', function(e) {
                e.preventDefault();
                const pastedData = e.clipboardData.getData('text');
                const numbers = pastedData.replace(/[^0-9]/g, '');
                
                if (numbers.length === 6) {
                    for (let i = 0; i < 6; i++) {
                        const codeInput = document.querySelector(`.code-input[data-index="${i + 1}"]`);
                        if (codeInput) {
                            codeInput.value = numbers[i];
                            codeInput.classList.add('filled');
                        }
                    }
                    updateVerificationCode();
                }
            });
        });
        
        // Initialize timer for code expiration
        let timeLeft = 3600; // 1 hour in seconds
        
        function updateTimer() {
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            
            // Find timer element and update it
            const timerElement = document.querySelector('.timer');
            if (timerElement) {
                timerElement.innerHTML = `
                    <i class="fas fa-clock me-2"></i>
                    Kodi skadon në: 
                    <span class="text-danger">${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}</span>
                `;
            }
            
            if (timeLeft > 0) {
                timeLeft--;
                setTimeout(updateTimer, 1000);
            } else {
                if (timerElement) {
                    timerElement.innerHTML = `
                        <i class="fas fa-exclamation-triangle me-2 text-danger"></i>
                        <span class="text-danger">Kodi ka skaduar!</span>
                    `;
                }
            }
        }
        
        // Start timer if code has been sent
        <?php if(isset($_SESSION['verification_code'])): ?>
        updateTimer();
        <?php endif; ?>
        
        // Form validation
        const form = document.getElementById('verifyForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                const code = hiddenInput.value;
                
                if (code.length !== 6) {
                    e.preventDefault();
                    alert('Ju lutem plotësoni të gjitha 6 shifrat e kodit!');
                    return false;
                }
                
                if (!/^\d{6}$/.test(code)) {
                    e.preventDefault();
                    alert('Kodi duhet të përmbajë vetëm numra!');
                    return false;
                }
                
                return true;
            });
        }
        
        // Auto-focus first input
        const firstInput = document.querySelector('.code-input[data-index="1"]');
        if (firstInput) {
            firstInput.focus();
        }
    });
    </script>
</body>
</html>