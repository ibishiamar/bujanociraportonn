<?php
// terms.php
session_start();
?>
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kushtet e Përdorimit | Bujanoci Reporter</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }
        
        body {
            background: #f8fafc;
            min-height: 100vh;
        }
        
        /* Navbar */
        .navbar {
            background: white;
            box-shadow: 0 2px 20px rgba(0,0,0,0.05);
            padding: 15px 0;
        }
        
        .navbar-brand {
            font-weight: 800;
            font-size: 24px;
            color: #0d6efd;
        }
        
        .navbar-brand span {
            color: #0b5ed7;
        }
        
        /* Main Content */
        .terms-container {
            max-width: 1000px;
            margin: 50px auto;
            padding: 0 20px;
        }
        
        /* Header */
        .terms-header {
            text-align: center;
            margin-bottom: 50px;
            animation: fadeInDown 0.8s ease;
        }
        
        .terms-header h1 {
            font-size: 42px;
            font-weight: 800;
            color: #1e293b;
            margin-bottom: 15px;
        }
        
        .terms-header h1 i {
            color: #0d6efd;
            margin-right: 10px;
        }
        
        .terms-header p {
            color: #64748b;
            font-size: 18px;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .last-updated {
            display: inline-block;
            background: #e7f1ff;
            color: #0d6efd;
            padding: 8px 20px;
            border-radius: 30px;
            font-size: 14px;
            font-weight: 500;
            margin-top: 20px;
        }
        
        /* Card Layout */
        .terms-card {
            background: white;
            border-radius: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.08);
            overflow: hidden;
            animation: fadeInUp 0.8s ease;
        }
        
        /* Progress Bar */
        .terms-progress {
            background: linear-gradient(90deg, #0d6efd, #0b5ed7);
            height: 5px;
            width: 0%;
            position: sticky;
            top: 0;
            z-index: 100;
            transition: width 0.3s ease;
        }
        
        /* Tabs Navigation */
        .terms-tabs {
            display: flex;
            border-bottom: 2px solid #f1f5f9;
            padding: 0 30px;
            background: #f8fafc;
            flex-wrap: wrap;
        }
        
        .tab-btn {
            padding: 20px 25px;
            background: none;
            border: none;
            font-weight: 600;
            color: #64748b;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            font-size: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .tab-btn i {
            font-size: 18px;
        }
        
        .tab-btn:hover {
            color: #0d6efd;
        }
        
        .tab-btn.active {
            color: #0d6efd;
        }
        
        .tab-btn.active::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 3px;
            background: #0d6efd;
            border-radius: 3px 3px 0 0;
        }
        
        /* Content */
        .terms-content {
            padding: 40px;
        }
        
        .tab-pane {
            display: none;
            animation: fadeIn 0.5s ease;
        }
        
        .tab-pane.active {
            display: block;
        }
        
        /* Section Styling */
        .terms-section {
            margin-bottom: 40px;
            scroll-margin-top: 100px;
        }
        
        .terms-section h2 {
            font-size: 24px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .terms-section h2 i {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #0d6efd20, #0b5ed720);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0d6efd;
            font-size: 20px;
        }
        
        .terms-section h3 {
            font-size: 18px;
            font-weight: 600;
            color: #334155;
            margin: 25px 0 15px;
        }
        
        .terms-section p {
            color: #475569;
            line-height: 1.8;
            margin-bottom: 20px;
            font-size: 16px;
        }
        
        /* Lists */
        .terms-list {
            list-style: none;
            padding: 0;
        }
        
        .terms-list li {
            color: #475569;
            margin-bottom: 15px;
            padding-left: 30px;
            position: relative;
            line-height: 1.7;
        }
        
        .terms-list li i {
            position: absolute;
            left: 0;
            top: 4px;
            color: #0d6efd;
            font-size: 16px;
        }
        
        /* Numbered List */
        .numbered-list {
            list-style: none;
            counter-reset: item;
            padding: 0;
        }
        
        .numbered-list li {
            counter-increment: item;
            margin-bottom: 15px;
            padding-left: 35px;
            position: relative;
            color: #475569;
            line-height: 1.7;
        }
        
        .numbered-list li::before {
            content: counter(item) ".";
            position: absolute;
            left: 0;
            color: #0d6efd;
            font-weight: 700;
            font-size: 16px;
        }
        
        /* Highlights */
        .highlight-box {
            background: #f8fafc;
            border-radius: 16px;
            padding: 25px;
            margin: 25px 0;
            border-left: 4px solid #0d6efd;
        }
        
        .highlight-box i {
            font-size: 24px;
            color: #0d6efd;
            margin-bottom: 15px;
        }
        
        .highlight-box h4 {
            font-size: 18px;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 10px;
        }
        
        /* Table */
        .terms-table {
            width: 100%;
            border-collapse: collapse;
            margin: 25px 0;
        }
        
        .terms-table th {
            background: #f1f5f9;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #334155;
        }
        
        .terms-table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            color: #475569;
        }
        
        .terms-table tr:hover td {
            background: #f8fafc;
        }
        
        /* Footer Actions */
        .terms-footer {
            padding: 30px 40px;
            background: #f8fafc;
            border-top: 2px solid #f1f5f9;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .accept-btn {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
            color: white;
            border: none;
            border-radius: 12px;
            padding: 14px 35px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .accept-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(13,110,253,0.3);
        }
        
        .print-btn {
            background: white;
            color: #64748b;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px 25px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .print-btn:hover {
            border-color: #0d6efd;
            color: #0d6efd;
        }
        
        /* Quick Nav */
        .quick-nav {
            position: sticky;
            top: 30px;
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .quick-nav h4 {
            font-size: 16px;
            font-weight: 700;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 20px;
        }
        
        .quick-nav ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .quick-nav ul li {
            margin-bottom: 12px;
        }
        
        .quick-nav ul li a {
            color: #475569;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s;
        }
        
        .quick-nav ul li a i {
            font-size: 12px;
            color: #94a3b8;
        }
        
        .quick-nav ul li a:hover {
            color: #0d6efd;
            transform: translateX(5px);
        }
        
        /* Animations */
        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .terms-header h1 {
                font-size: 32px;
            }
            
            .terms-tabs {
                padding: 0 15px;
            }
            
            .tab-btn {
                padding: 15px;
                font-size: 14px;
            }
            
            .terms-content {
                padding: 25px;
            }
            
            .terms-footer {
                flex-direction: column;
                text-align: center;
            }
            
            .quick-nav {
                position: static;
                margin-top: 30px;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-newspaper me-2"></i>
                Bujanoci<span>Reporter</span>
            </a>
            <div class="d-flex gap-3">
                <a href="login.php" class="btn btn-outline-primary rounded-pill px-4">
                    <i class="fas fa-sign-in-alt me-2"></i>Kyçu
                </a>
                <a href="register.php" class="btn btn-primary rounded-pill px-4">
                    <i class="fas fa-user-plus me-2"></i>Regjistrohu
                </a>
            </div>
        </div>
    </nav>

    <div class="terms-container">
        <div class="row">
            <!-- Quick Navigation (Desktop) -->
            <div class="col-lg-3 d-none d-lg-block">
                <div class="quick-nav">
                    <h4><i class="fas fa-compass me-2"></i>Navigim i Shpejtë</h4>
                    <ul>
                        <li><a href="#privacy"><i class="fas fa-chevron-right"></i> Politika e Privatësisë</a></li>
                        <li><a href="#terms"><i class="fas fa-chevron-right"></i> Kushtet e Përdorimit</a></li>
                        <li><a href="#copyright"><i class="fas fa-chevron-right"></i> E Drejta e Autorit</a></li>
                        <li><a href="#community"><i class="fas fa-chevron-right"></i> Rregullat e Komunitetit</a></li>
                        <li><a href="#disclaimer"><i class="fas fa-chevron-right"></i> Përgjegjësitë Ligjore</a></li>
                    </ul>
                </div>
            </div>
            
            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="terms-header">
                    <h1>
                        <i class="fas fa-scale-balanced"></i>
                        Kushtet e Përdorimit
                    </h1>
                    <p>Rregullat dhe udhëzimet për përdorimin e platformës Bujanoci Reporter</p>
                    <div class="last-updated">
                        <i class="fas fa-calendar-alt me-2"></i>
                        Përditësuar së fundmi: 1 Mars 2026
                    </div>
                </div>
                
                <div class="terms-card">
                    <div class="terms-progress" id="progressBar"></div>
                    
                    <!-- Mobile Tabs -->
                    <div class="terms-tabs">
                        <button class="tab-btn active" onclick="showTab('privacy')">
                            <i class="fas fa-shield-halved"></i>
                            Privatësia
                        </button>
                        <button class="tab-btn" onclick="showTab('terms')">
                            <i class="fas fa-file-contract"></i>
                            Kushtet
                        </button>
                        <button class="tab-btn" onclick="showTab('copyright')">
                            <i class="fas fa-copyright"></i>
                            Autorësia
                        </button>
                        <button class="tab-btn" onclick="showTab('community')">
                            <i class="fas fa-users"></i>
                            Komuniteti
                        </button>
                        <button class="tab-btn" onclick="showTab('legal')">
                            <i class="fas fa-gavel"></i>
                            Ligjore
                        </button>
                    </div>
                    
                    <div class="terms-content">
                        <!-- Tab: Privacy -->
                        <div class="tab-pane active" id="privacy">
                            <section class="terms-section" id="privacy-section">
                                <h2><i class="fas fa-shield-halved"></i> Politika e Privatësisë</h2>
                                
                                <div class="highlight-box">
                                    <i class="fas fa-hand-peace"></i>
                                    <h4>Angazhimi ynë për privatësinë tuaj</h4>
                                    <p>Ne respektojmë dhe mbrojmë të dhënat tuaja personale. Ky seksion shpjegon se si mbledhim, përdorim dhe mbrojmë informacionin tuaj.</p>
                                </div>
                                
                                <h3>1. Mbledhja e të Dhënave</h3>
                                <ul class="terms-list">
                                    <li><i class="fas fa-check-circle"></i> <strong>Informacion personal:</strong> Emri, mbiemri, email adresa, numri i telefonit (kur regjistroheni)</li>
                                    <li><i class="fas fa-check-circle"></i> <strong>Të dhëna teknike:</strong> Adresa IP, lloji i shfletuesit, pajisja, lokacioni</li>
                                    <li><i class="fas fa-check-circle"></i> <strong>Të dhëna përdorimi:</strong> Artikujt që lexoni, komentet, reagimet</li>
                                </ul>
                                
                                <h3>2. Përdorimi i të Dhënave</h3>
                                <p>Të dhënat tuaja përdoren për:</p>
                                <ul class="numbered-list">
                                    <li>Personalizimin e përvojës tuaj në platformë</li>
                                    <li>Dërgimin e njoftimeve dhe informatave të rëndësishme</li>
                                    <li>Përmirësimin e shërbimeve tona</li>
                                    <li>Sigurinë dhe parandalimin e mashtrimeve</li>
                                </ul>
                                
                                <h3>3. Cookies dhe Teknologji të Ngjashme</h3>
                                <table class="terms-table">
                                    <tr>
                                        <th>Lloji</th>
                                        <th>Qëllimi</th>
                                        <th>Kohëzgjatja</th>
                                    </tr>
                                    <tr>
                                        <td>Esenciale</td>
                                        <td>Funksionimi bazë i faqes</td>
                                        <td>Sesion</td>
                                    </tr>
                                    <tr>
                                        <td>Preferencat</td>
                                        <td>Mbajtja mend e preferencave</td>
                                        <td>1 vit</td>
                                    </tr>
                                    <tr>
                                        <td>Analitike</td>
                                        <td>Statistika përdorimi</td>
                                        <td>30 ditë</td>
                                    </tr>
                                </table>
                            </section>
                        </div>
                        
                        <!-- Tab: Terms -->
                        <div class="tab-pane" id="terms">
                            <section class="terms-section" id="terms-section">
                                <h2><i class="fas fa-file-contract"></i> Kushtet e Përdorimit</h2>
                                
                                <h3>1. Rregullat Bazë</h3>
                                <ul class="terms-list">
                                    <li><i class="fas fa-check-circle"></i> Duhet të jeni të paktën 16 vjeç për të përdorur platformën</li>
                                    <li><i class="fas fa-check-circle"></i> Përdorni emrin tuaj të vërtetë - pa profile false</li>
                                    <li><i class="fas fa-check-circle"></i> Një person = një llogari</li>
                                </ul>
                                
                                <h3>2. Ndalohet Rreptësisht</h3>
                                <ul class="terms-list">
                                    <li><i class="fas fa-times-circle" style="color: #dc3545;"></i> Postimi i përmbajtjeve të paligjshme</li>
                                    <li><i class="fas fa-times-circle" style="color: #dc3545;"></i> Gjuha e urrejtjes, diskriminimi, ngacmimet</li>
                                    <li><i class="fas fa-times-circle" style="color: #dc3545;"></i> Spam, reklama të paautorizuara</li>
                                    <li><i class="fas fa-times-circle" style="color: #dc3545;"></i> Shpërndarja e viruseve ose malware</li>
                                </ul>
                                
                                <h3>3. Përmbajtja e Gjeneruar nga Përdoruesit</h3>
                                <p>Kur postoni komente ose përmbajtje në platformën tonë:</p>
                                <ul class="numbered-list">
                                    <li>Mbani përgjegjësi për atë që postoni</li>
                                    <li>Na jepni të drejtën të moderojmë përmbajtjen tuaj</li>
                                    <li>Mund të hiqni përmbajtjen tuaj në çdo kohë</li>
                                </ul>
                            </section>
                        </div>
                        
                        <!-- Tab: Copyright -->
                        <div class="tab-pane" id="copyright">
                            <section class="terms-section" id="copyright-section">
                                <h2><i class="fas fa-copyright"></i> E Drejta e Autorit</h2>
                                
                                <div class="highlight-box">
                                    <i class="fas fa-lightbulb"></i>
                                    <h4>Pronësia Intelektuale</h4>
                                    <p>I gjithë materiali i publikuar në Bujanoci Reporter mbrohet nga ligji për të drejtën e autorit.</p>
                                </div>
                                
                                <h3>Përmbajtja Jonë</h3>
                                <ul class="terms-list">
                                    <li><i class="fas fa-copyright"></i> Artikujt, fotografitë dhe videot janë pronë e Bujanoci Reporter</li>
                                    <li><i class="fas fa-copyright"></i> Ndalohet kopjimi pa lejen tonë me shkrim</li>
                                    <li><i class="fas fa-copyright"></i> Mund të shpërndani lidhje, por jo përmbajtjen e plotë</li>
                                </ul>
                                
                                <h3>Përmbajtja e Përdoruesve</h3>
                                <p>Kur postoni komente, ju garantoni se:</p>
                                <ul class="numbered-list">
                                    <li>Keni të drejtën të postoni atë përmbajtje</li>
                                    <li>Nuk shkelni të drejtat e autorit të të tjerëve</li>
                                    <li>Na jepni të drejtën të publikojmë komentin tuaj</li>
                                </ul>
                            </section>
                        </div>
                        
                        <!-- Tab: Community -->
                        <div class="tab-pane" id="community">
                            <section class="terms-section" id="community-section">
                                <h2><i class="fas fa-users"></i> Rregullat e Komunitetit</h2>
                                
                                <h3>Sjellja e Pritshme</h3>
                                <ul class="terms-list">
                                    <li><i class="fas fa-heart" style="color: #dc3545;"></i> Respektoni të gjithë anëtarët e komunitetit</li>
                                    <li><i class="fas fa-heart" style="color: #dc3545;"></i> Diskutoni idetë, jo personalitetet</li>
                                    <li><i class="fas fa-heart" style="color: #dc3545;"></i> Raportoni përmbajtje të papërshtatshme</li>
                                    <li><i class="fas fa-heart" style="color: #dc3545;"></i> Ndihmoni përdoruesit e rinj</li>
                                </ul>
                                
                                <h3>Moderimi</h3>
                                <p>Ekipi ynë moderon përmbajtjen 24/7. Veprimet që mund të ndërmarrim:</p>
                                <ul class="numbered-list">
                                    <li>Heqja e komenteve të papërshtatshme</li>
                                    <li>Paralajmërimi i përdoruesve</li>
                                    <li>Pezullimi i përkohshëm i llogarisë</li>
                                    <li>Bllokimi i përhershëm i llogarisë</li>
                                </ul>
                            </section>
                        </div>
                        
                        <!-- Tab: Legal -->
                        <div class="tab-pane" id="legal">
                            <section class="terms-section" id="legal-section">
                                <h2><i class="fas fa-gavel"></i> Përgjegjësitë Ligjore</h2>
                                
                                <h3>Përgjegjësia e Platformës</h3>
                                <ul class="terms-list">
                                    <li><i class="fas fa-balance-scale"></i> Nuk jemi përgjegjës për përmbajtjen e përdoruesve</li>
                                    <li><i class="fas fa-balance-scale"></i> Bëjmë përpjekje për të siguruar informacion të saktë</li>
                                    <li><i class="fas fa-balance-scale"></i> Nuk garantojmë qasje të pandërprerë</li>
                                </ul>
                                
                                <h3>Ndryshimet e Kushteve</h3>
                                <p>Mund të ndryshojmë këto kushte në çdo kohë. Ndryshimet hyjnë në fuqi menjëherë pas publikimit. Vazhdimi i përdorimit të platformës nënkupton pranimin e kushteve të reja.</p>
                                
                                <h3>Ligji në Fuqi</h3>
                                <p>Këto kushte rregullohen nga ligjet e Republikës së Kosovës. Çdo mosmarrëveshje zgjidhet në gjykatën kompetente në Prishtinë.</p>
                            </section>
                        </div>
                    </div>
                    
                    <div class="terms-footer">
                        <button class="print-btn" onclick="window.print()">
                            <i class="fas fa-print"></i>
                            Printo
                        </button>
                        <div class="d-flex gap-3">
                            <a href="index.php" class="btn btn-outline-secondary rounded-pill px-4">
                                <i class="fas fa-times me-2"></i>
                                Refuzo
                            </a>
                            <button class="accept-btn" onclick="acceptTerms()">
                                <i class="fas fa-check-circle"></i>
                                Prano Kushtet
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Tab switching
        function showTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-pane').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Show selected tab
            document.getElementById(tabName).classList.add('active');
            
            // Add active class to clicked button
            event.target.closest('.tab-btn').classList.add('active');
        }
        
        // Progress bar on scroll
        window.onscroll = function() {
            let winScroll = document.body.scrollTop || document.documentElement.scrollTop;
            let height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
            let scrolled = (winScroll / height) * 100;
            document.getElementById('progressBar').style.width = scrolled + "%";
        };
        
        // Accept terms function
        function acceptTerms() {
            // Here you can add logic to save acceptance in database
            alert('Faleminderit! Keni pranuar kushtet e përdorimit.');
            window.location.href = 'register.php';
        }
        
        // Smooth scroll for quick nav links
        document.querySelectorAll('.quick-nav a').forEach(anchor => {
            anchor.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                document.querySelector(targetId + '-section').scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
        
        // Highlight active section in quick nav
        window.addEventListener('scroll', function() {
            let sections = document.querySelectorAll('.terms-section');
            let navLinks = document.querySelectorAll('.quick-nav a');
            
            sections.forEach((section, index) => {
                const rect = section.getBoundingClientRect();
                if (rect.top <= 100 && rect.bottom >= 100) {
                    navLinks.forEach(link => {
                        link.style.color = '#475569';
                    });
                    if (navLinks[index]) {
                        navLinks[index].style.color = '#0d6efd';
                    }
                }
            });
        });
    </script>
    
    <!-- Footer -->
    <footer class="bg-white mt-5 py-4 border-top">
        <div class="container text-center">
            <p class="text-muted mb-0">
                &copy; 2026 Bujanoci Reporter. Të gjitha të drejtat e rezervuara.
                <a href="terms.php" class="text-primary ms-3">Kushtet e Përdorimit</a>
                <a href="privacy.php" class="text-primary ms-3">Politika e Privatësisë</a>
            </p>
        </div>
    </footer>
</body>
</html>