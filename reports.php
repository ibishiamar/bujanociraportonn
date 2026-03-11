<?php
session_start();
require_once '../config/database.php';

// Kontrollo nëse është admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: ../pages/login.php");
    exit();
}

$conn = getDBConnection();

// Merr të gjitha raportet që presin pranim
$query = "SELECT r.*, u.username, u.full_name, u.email, 
          c.name as category_name, c.color as category_color
          FROM reports r
          LEFT JOIN users u ON r.user_id = u.id
          LEFT JOIN categories c ON r.category_id = c.id
          WHERE r.is_approved = 0 AND r.status != 'rejected'
          ORDER BY 
            CASE WHEN r.priority = 'urgent' THEN 1
                 WHEN r.priority = 'high' THEN 2
                 WHEN r.priority = 'medium' THEN 3
                 ELSE 4
            END,
            r.report_date DESC";

$reports = $conn->query($query);

// Merr statistikat
$stats_query = "SELECT 
    COUNT(*) as total_pending,
    SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent_count,
    SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high_count
    FROM reports 
    WHERE is_approved = 0 AND status != 'rejected'";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pranimi i Raporteve - Admin</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --success: #2ecc71;
            --danger: #e74c3c;
            --warning: #f39c12;
            --dark: #1e2b3a;
        }
        
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-container {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar */
        .admin-sidebar {
            width: 260px;
            background: linear-gradient(135deg, var(--dark) 0%, #0a1a2a 100%);
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }
        
        .sidebar-header {
            padding: 25px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .sidebar-header h3 {
            font-size: 1.3rem;
            margin-bottom: 5px;
        }
        
        .user-info {
            padding: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .user-avatar {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        
        .nav-link.active {
            background: rgba(255,255,255,0.15);
            border-left: 4px solid var(--success);
        }
        
        /* Main Content */
        .admin-content {
            flex: 1;
            margin-left: 260px;
            padding: 30px;
        }
        
        /* Header */
        .content-header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header-title h1 {
            font-size: 1.8rem;
            color: var(--dark);
            margin: 0;
        }
        
        .header-title p {
            color: #6c757d;
            margin: 5px 0 0;
        }
        
        .stats-badge {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            padding: 10px 25px;
            border-radius: 10px;
            text-align: center;
        }
        
        .stats-badge .number {
            font-size: 2rem;
            font-weight: 700;
            line-height: 1;
        }
        
        /* Filter Bar */
        .filter-bar {
            background: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .filter-btn {
            padding: 8px 20px;
            border-radius: 30px;
            border: 1px solid #dee2e6;
            background: white;
            color: #6c757d;
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .filter-btn:hover,
        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
        
        /* Report Cards */
        .report-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border-left: 6px solid transparent;
        }
        
        .report-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .report-card.urgent {
            border-left-color: var(--danger);
        }
        
        .report-card.high {
            border-left-color: var(--warning);
        }
        
        .report-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }
        
        .report-id {
            background: #e9ecef;
            padding: 5px 15px;
            border-radius: 30px;
            font-weight: 600;
        }
        
        .priority-badge {
            padding: 5px 15px;
            border-radius: 30px;
            font-size: 0.8rem;
            font-weight: 600;
            color: white;
        }
        
        .priority-badge.urgent { background: var(--danger); }
        .priority-badge.high { background: var(--warning); }
        .priority-badge.medium { background: var(--primary); }
        .priority-badge.low { background: var(--success); }
        
        .report-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark);
            margin: 15px 0 10px;
        }
        
        .report-meta {
            display: flex;
            gap: 20px;
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .report-meta i {
            margin-right: 5px;
            color: var(--primary);
        }
        
        .report-description {
            color: #4a5568;
            margin-bottom: 20px;
            line-height: 1.6;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            border-top: 1px solid #e9ecef;
            padding-top: 20px;
        }
        
        .btn-action {
            padding: 10px 25px;
            border-radius: 10px;
            font-weight: 500;
            transition: all 0.3s;
            border: none;
        }
        
        .btn-approve {
            background: linear-gradient(135deg, #2ecc71, #27ae60);
            color: white;
        }
        
        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(46, 204, 113, 0.3);
        }
        
        .btn-reject {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }
        
        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.3);
        }
        
        .btn-view {
            background: #6c757d;
            color: white;
        }
        
        /* Modal */
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
            border-radius: 15px 15px 0 0;
            padding: 20px;
        }
        
        .modal-header.reject {
            background: linear-gradient(135deg, var(--danger), #c0392b);
        }
        
        /* Alert */
        .alert {
            border-radius: 10px;
            padding: 15px 20px;
            margin-bottom: 20px;
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 15px;
        }
        
        .empty-state i {
            font-size: 4rem;
            color: #cbd5e0;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .admin-sidebar {
                width: 100%;
                position: static;
                height: auto;
            }
            
            .admin-content {
                margin-left: 0;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .btn-action {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="admin-sidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-city me-2"></i>BujanocRaporton</h3>
                <small>Paneli Administratorit</small>
            </div>
            
            <div class="user-info d-flex align-items-center">
                <div class="user-avatar me-3">
                    <i class="fas fa-user"></i>
                </div>
                <div>
                    <div class="fw-bold">Administrator</div>
                    <small><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?></small>
                </div>
            </div>
            
            <nav class="nav flex-column">
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
                <a class="nav-link active" href="reports.php">
                    <i class="fas fa-check-circle"></i> Pranimi i Raporteve
                    <span class="badge bg-danger ms-auto"><?php echo $stats['total_pending']; ?></span>
                </a>
                <a class="nav-link" href="manage-users.php">
                    <i class="fas fa-users"></i> Përdoruesit
                </a>
                <a class="nav-link" href="manage-categories.php">
                    <i class="fas fa-tags"></i> Kategoritë
                </a>
                <a class="nav-link" href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Shkyçu
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="admin-content">
            <!-- Header -->
            <div class="content-header">
                <div class="header-title">
                    <h1><i class="fas fa-check-circle me-2" style="color: var(--primary);"></i>Pranimi i Raporteve</h1>
                    <p>Shqyrtoni dhe pranoni raportet e dërguara nga qytetarët</p>
                </div>
                <div class="stats-badge">
                    <div class="number"><?php echo $stats['total_pending']; ?></div>
                    <div class="small">Në Pritje</div>
                </div>
            </div>
            
            <!-- Filter Bar -->
            <div class="filter-bar">
                <span class="fw-bold me-2">Filtro:</span>
                <button class="filter-btn active" onclick="filterReports('all')">Të gjitha</button>
                <button class="filter-btn" onclick="filterReports('urgent')">Urgjente (<?php echo $stats['urgent_count']; ?>)</button>
                <button class="filter-btn" onclick="filterReports('high')">Prioritet i Lartë (<?php echo $stats['high_count']; ?>)</button>
                <div class="ms-auto">
                    <input type="text" class="form-control" placeholder="Kërko raporte..." id="searchInput" onkeyup="searchReports()">
                </div>
            </div>
            
            <!-- Alerts -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <i class="fas fa-check-circle me-2"></i>
                    <?php 
                    echo $_SESSION['success'];
                    unset($_SESSION['success']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <!-- Reports List -->
            <div id="reportsList">
                <?php if ($reports && $reports->num_rows > 0): ?>
                    <?php while($report = $reports->fetch_assoc()): 
                        $priority_class = '';
                        $priority_text = '';
                        
                        switch($report['priority']) {
                            case 'urgent':
                                $priority_class = 'urgent';
                                $priority_text = 'URGJENT';
                                break;
                            case 'high':
                                $priority_class = 'high';
                                $priority_text = 'Prioritet i Lartë';
                                break;
                            case 'medium':
                                $priority_class = 'medium';
                                $priority_text = 'Mesatar';
                                break;
                            default:
                                $priority_class = 'low';
                                $priority_text = 'I Ulët';
                        }
                    ?>
                        <div class="report-card <?php echo $priority_class; ?>" data-priority="<?php echo $report['priority']; ?>">
                            <div class="report-header">
                                <div>
                                    <span class="report-id">#<?php echo str_pad($report['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                    <span class="priority-badge <?php echo $priority_class; ?> ms-2">
                                        <i class="fas fa-exclamation-circle"></i> <?php echo $priority_text; ?>
                                    </span>
                                </div>
                                <span class="text-muted">
                                    <i class="far fa-calendar-alt"></i> <?php echo date('d.m.Y H:i', strtotime($report['report_date'])); ?>
                                </span>
                            </div>
                            
                            <h3 class="report-title"><?php echo htmlspecialchars($report['title']); ?></h3>
                            
                            <div class="report-meta">
                                <span><i class="fas fa-user"></i> <?php echo htmlspecialchars($report['full_name'] ?: $report['username']); ?></span>
                                <span><i class="fas fa-folder"></i> <span style="color: <?php echo $report['category_color']; ?>"><?php echo htmlspecialchars($report['category_name']); ?></span></span>
                                <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars(substr($report['address'], 0, 50)) . '...'; ?></span>
                            </div>
                            
                            <div class="report-description">
                                <?php echo nl2br(htmlspecialchars(substr($report['description'], 0, 300))); ?>
                                <?php if (strlen($report['description']) > 300) echo '...'; ?>
                            </div>
                            
                            <div class="action-buttons">
                                <button class="btn-action btn-view" onclick="viewReport(<?php echo $report['id']; ?>)">
                                    <i class="fas fa-eye"></i> Shiko Detajet
                                </button>
                                <button class="btn-action btn-approve" onclick="openApproveModal(<?php echo $report['id']; ?>)">
                                    <i class="fas fa-check"></i> Pranoj
                                </button>
                                <button class="btn-action btn-reject" onclick="openRejectModal(<?php echo $report['id']; ?>)">
                                    <i class="fas fa-times"></i> Refuzoj
                                </button>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>Nuk ka raporte në pritje</h3>
                        <p>Të gjitha raportet janë shqyrtuar.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Modal për Pranim -->
    <div class="modal fade" id="approveModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="approve-report.php">
                    <input type="hidden" name="report_id" id="approve_report_id">
                    <input type="hidden" name="action" value="approve">
                    
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-check-circle me-2"></i>
                            Pranimi i Raportit
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Jeni duke pranuar këtë raport.</p>
                        
                        <div class="mb-3">
                            <label class="form-label">Koment (opsional):</label>
                            <textarea class="form-control" name="admin_comment" rows="3" 
                                      placeholder="Shkruani një koment..."></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check"></i> Konfirmo Pranimin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal për Refuzim -->
    <div class="modal fade" id="rejectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="approve-report.php">
                    <input type="hidden" name="report_id" id="reject_report_id">
                    <input type="hidden" name="action" value="reject">
                    
                    <div class="modal-header reject">
                        <h5 class="modal-title">
                            <i class="fas fa-times-circle me-2"></i>
                            Refuzimi i Raportit
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <p>Shkruani arsyen e refuzimit.</p>
                        
                        <div class="mb-3">
                            <label class="form-label">Arsyeja <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="admin_comment" rows="4" required
                                      placeholder="Shkruani arsyen..."></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Anulo</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="fas fa-times"></i> Konfirmo Refuzimin
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
    function openApproveModal(reportId) {
        document.getElementById('approve_report_id').value = reportId;
        new bootstrap.Modal(document.getElementById('approveModal')).show();
    }
    
    function openRejectModal(reportId) {
        document.getElementById('reject_report_id').value = reportId;
        new bootstrap.Modal(document.getElementById('rejectModal')).show();
    }
    
    function viewReport(reportId) {
        window.location.href = 'view-report.php?id=' + reportId;
    }
    
    function filterReports(priority) {
        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');
        
        const reports = document.querySelectorAll('.report-card');
        reports.forEach(report => {
            if (priority === 'all' || report.dataset.priority === priority) {
                report.style.display = 'block';
            } else {
                report.style.display = 'none';
            }
        });
    }
    
    function searchReports() {
        const searchTerm = document.getElementById('searchInput').value.toLowerCase();
        const reports = document.querySelectorAll('.report-card');
        
        reports.forEach(report => {
            const title = report.querySelector('.report-title').textContent.toLowerCase();
            const description = report.querySelector('.report-description').textContent.toLowerCase();
            
            if (title.includes(searchTerm) || description.includes(searchTerm)) {
                report.style.display = 'block';
            } else {
                report.style.display = 'none';
            }
        });
    }
    </script>
</body>
</html>