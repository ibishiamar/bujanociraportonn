<?php
// reset-password.php
session_start();
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ndrysho Fjalëkalimin | Bujanoci Reporter</title>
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
        .reset-container {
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
        .reset-card {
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

        /* Toggle Password Visibility */
        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #764ba2;
            cursor: pointer;
            font-size: 18px;
            transition: all 0.3s;
            background: white;
            padding: 5px;
            border-radius: 50%;
        }

        .toggle-password:hover {
            color: #667eea;
        }

        /* Password Strength Meter */
        .strength-meter {
            margin-top: 10px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .strength-bars {
            display: flex;
            gap: 5px;
            margin-bottom: 5px;
        }

        .strength-bar {
            flex: 1;
            height: 5px;
            background: #e0e0e0;
            border-radius: 5px;
            transition: all 0.3s;
        }

        .strength-bar.active:nth-child(1) {
            background: #ef4444;
        }
        .strength-bar.active:nth-child(2) {
            background: #f59e0b;
        }
        .strength-bar.active:nth-child(3) {
            background: #10b981;
        }
        .strength-bar.active:nth-child(4) {
            background: #3b82f6;
        }

        .strength-text {
            font-size: 12px;
            color: #666;
            text-align: right;
        }

        /* Password Requirements */
        .password-requirements {
            background: #f8f9fa;
            border-radius: 15px;
            padding: 15px;
            margin-top: 15px;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .requirement-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #666;
            font-size: 13px;
            transition: all 0.3s;
        }

        .requirement-item:last-child {
            margin-bottom: 0;
        }

        .requirement-item i {
            width: 18px;
            font-size: 14px;
        }

        .requirement-item.valid {
            color: #10b981;
        }

        .requirement-item.valid i {
            color: #10b981;
        }

        .requirement-item.invalid {
            color: #ef4444;
        }

        .requirement-item.invalid i {
            color: #ef4444;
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

        /* Links */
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

        /* Token Info */
        .token-info {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 13px;
            color: #666;
            border-left: 4px solid #10b981;
        }

        .token-info i {
            color: #10b981;
            font-size: 20px;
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
        }

        /* Floating Labels Animation */
        .input-wrapper {
            position: relative;
        }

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

    <div class="reset-container">
        <div class="reset-card">
            <div class="card-header">
                <div class="header-icon">
                    <i class="fas fa-lock"></i>
                </div>
                <h2>Ndrysho Fjalëkalimin</h2>
                <p>Zgjidh një fjalëkalim të ri për llogarinë tënde</p>
            </div>

            <div class="card-body">
                <!-- Token Info (nëse ka token në URL) -->
                <?php if (isset($_GET['token'])): ?>
                <div class="token-info">
                    <i class="fas fa-check-circle"></i>
                    <div>
                        <strong>Token i vlefshëm!</strong><br>
                        Tani mund të ndryshoni fjalëkalimin tuaj.
                    </div>
                </div>
                <?php endif; ?>

                <!-- Success Alert (do të shfaqet kur të ndryshohet fjalëkalimi) -->
                <div class="alert alert-success" id="successAlert" style="display: none;">
                    <i class="fas fa-check-circle"></i>
                    <span>Fjalëkalimi u ndryshua me sukses! Po të ridrejtojmë te faqja e kyçjes...</span>
                </div>

                <!-- Error Alert -->
                <div class="alert alert-danger" id="errorAlert" style="display: none;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span id="errorMessage">Fjalëkalimet nuk përputhen!</span>
                </div>

                <form id="resetForm" method="POST">
                    <!-- Fjalëkalimi i Ri -->
                    <div class="form-group">
                        <label class="form-label">FJALËKALIMI I RI</label>
                        <div class="input-wrapper">
                            <i class="fas fa-lock input-icon"></i>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Shkruani fjalëkalimin e ri" required>
                            <i class="fas fa-eye toggle-password" onclick="togglePassword('password', this)"></i>
                        </div>

                        <!-- Password Strength Meter -->
                        <div class="strength-meter" id="strengthMeter" style="display: none;">
                            <div class="strength-bars">
                                <div class="strength-bar" id="bar1"></div>
                                <div class="strength-bar" id="bar2"></div>
                                <div class="strength-bar" id="bar3"></div>
                                <div class="strength-bar" id="bar4"></div>
                            </div>
                            <div class="strength-text" id="strengthText">Forca e fjalëkalimit</div>
                        </div>

                        <!-- Password Requirements -->
                        <div class="password-requirements" id="passwordRequirements">
                            <div class="requirement-item" id="reqLength">
                                <i class="fas fa-circle"></i>
                                Të paktën 8 karaktere
                            </div>
                            <div class="requirement-item" id="reqUpper">
                                <i class="fas fa-circle"></i>
                                Të paktën një shkronjë të madhe
                            </div>
                            <div class="requirement-item" id="reqLower">
                                <i class="fas fa-circle"></i>
                                Të paktën një shkronjë të vogël
                            </div>
                            <div class="requirement-item" id="reqNumber">
                                <i class="fas fa-circle"></i>
                                Të paktën një numër
                            </div>
                            <div class="requirement-item" id="reqSpecial">
                                <i class="fas fa-circle"></i>
                                Të paktën një karakter special
                            </div>
                        </div>
                    </div>

                    <!-- Konfirmo Fjalëkalimin -->
                    <div class="form-group">
                        <label class="form-label">KONFIRMO FJALËKALIMIN</label>
                        <div class="input-wrapper">
                            <i class="fas fa-check-circle input-icon"></i>
                            <input type="password" class="form-control" id="confirm_password" 
                                   name="confirm_password" placeholder="Konfirmo fjalëkalimin" required>
                            <i class="fas fa-eye toggle-password" onclick="togglePassword('confirm_password', this)"></i>
                        </div>
                        <small id="passwordMatch" class="form-text" style="color: #ef4444; display: none;">
                            Fjalëkalimet nuk përputhen
                        </small>
                    </div>

                    <!-- Hidden token field -->
                    <input type="hidden" name="token" value="<?php echo isset($_GET['token']) ? htmlspecialchars($_GET['token']) : ''; ?>">

                    <button type="submit" class="btn-reset" id="submitBtn">
                        <i class="fas fa-sync-alt"></i>
                        <span>Ndrysho Fjalëkalimin</span>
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
        // Toggle password visibility
        function togglePassword(inputId, icon) {
            const input = document.getElementById(inputId);
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password strength checker
        const password = document.getElementById('password');
        const confirmPassword = document.getElementById('confirm_password');
        const strengthMeter = document.getElementById('strengthMeter');
        const bars = [
            document.getElementById('bar1'),
            document.getElementById('bar2'),
            document.getElementById('bar3'),
            document.getElementById('bar4')
        ];
        const strengthText = document.getElementById('strengthText');

        // Requirement elements
        const reqLength = document.getElementById('reqLength');
        const reqUpper = document.getElementById('reqUpper');
        const reqLower = document.getElementById('reqLower');
        const reqNumber = document.getElementById('reqNumber');
        const reqSpecial = document.getElementById('reqSpecial');

        password.addEventListener('input', function() {
            const val = this.value;
            
            // Show strength meter
            if (val.length > 0) {
                strengthMeter.style.display = 'block';
            } else {
                strengthMeter.style.display = 'none';
            }

            // Check requirements
            const hasLength = val.length >= 8;
            const hasUpper = /[A-Z]/.test(val);
            const hasLower = /[a-z]/.test(val);
            const hasNumber = /[0-9]/.test(val);
            const hasSpecial = /[!@#$%^&*(),.?":{}|<>]/.test(val);

            // Update requirement icons
            updateRequirement(reqLength, hasLength);
            updateRequirement(reqUpper, hasUpper);
            updateRequirement(reqLower, hasLower);
            updateRequirement(reqNumber, hasNumber);
            updateRequirement(reqSpecial, hasSpecial);

            // Calculate strength
            const strength = [hasLength, hasUpper, hasLower, hasNumber, hasSpecial].filter(Boolean).length;
            
            // Update bars
            bars.forEach((bar, index) => {
                bar.classList.remove('active');
                if (index < strength) {
                    bar.classList.add('active');
                }
            });

            // Update strength text
            const strengthLevels = ['Shumë e dobët', 'E dobët', 'Mesatare', 'E fortë', 'Shumë e fortë'];
            strengthText.textContent = 'Forca: ' + strengthLevels[strength];
            
            // Update password field class
            if (val.length > 0) {
                if (strength >= 3) {
                    this.classList.add('valid');
                    this.classList.remove('invalid');
                } else {
                    this.classList.add('invalid');
                    this.classList.remove('valid');
                }
            } else {
                this.classList.remove('valid', 'invalid');
            }

            // Check password match
            checkPasswordMatch();
        });

        function updateRequirement(element, isValid) {
            const icon = element.querySelector('i');
            if (isValid) {
                element.classList.add('valid');
                element.classList.remove('invalid');
                icon.classList.remove('fa-circle');
                icon.classList.add('fa-check-circle');
            } else {
                element.classList.add('invalid');
                element.classList.remove('valid');
                icon.classList.remove('fa-check-circle');
                icon.classList.add('fa-circle');
            }
        }

        confirmPassword.addEventListener('input', checkPasswordMatch);

        function checkPasswordMatch() {
            const matchMsg = document.getElementById('passwordMatch');
            if (confirmPassword.value.length > 0) {
                if (password.value === confirmPassword.value) {
                    matchMsg.style.display = 'none';
                    confirmPassword.classList.add('valid');
                    confirmPassword.classList.remove('invalid');
                } else {
                    matchMsg.style.display = 'block';
                    confirmPassword.classList.add('invalid');
                    confirmPassword.classList.remove('valid');
                }
            } else {
                matchMsg.style.display = 'none';
                confirmPassword.classList.remove('valid', 'invalid');
            }
        }

        // Form submission
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const submitBtn = document.getElementById('submitBtn');
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            // Validate
            if (password !== confirm) {
                showError('Fjalëkalimet nuk përputhen!');
                return;
            }
            
            if (password.length < 8) {
                showError('Fjalëkalimi duhet të ketë të paktën 8 karaktere!');
                return;
            }
            
            // Show loading
            submitBtn.classList.add('loading');
            
            // Hide any previous alerts
            document.getElementById('successAlert').style.display = 'none';
            document.getElementById('errorAlert').style.display = 'none';
            
            // Simulate API call (replace with actual AJAX)
            setTimeout(function() {
                submitBtn.classList.remove('loading');
                
                // Show success message
                document.getElementById('successAlert').style.display = 'flex';
                
                // Redirect to login after 3 seconds
                setTimeout(function() {
                    window.location.href = 'login.php';
                }, 3000);
            }, 2000);
        });

        function showError(message) {
            document.getElementById('errorMessage').textContent = message;
            document.getElementById('errorAlert').style.display = 'flex';
            
            // Auto hide after 5 seconds
            setTimeout(function() {
                document.getElementById('errorAlert').style.display = 'none';
            }, 5000);
        }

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