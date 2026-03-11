<?php
session_start();
require_once '../config/database.php';

$conn = getDBConnection();

// Filtra dhe parametrat e kërkimit
$category_filter = isset($_GET['category']) ? intval($_GET['category']) : 0;
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$limit = 12; // Raporte për faqe
$offset = ($page - 1) * $limit;

// Merr kategoritë për filter
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = $conn->query($categories_query);

// Krijimi i kushteve të query
$conditions = ["r.status != 'deleted'"];
$params = [];
$types = '';

if ($category_filter > 0) {
    $conditions[] = "r.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

if (!empty($status_filter)) {
    $conditions[] = "r.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($priority_filter)) {
    $conditions[] = "r.priority = ?";
    $params[] = $priority_filter;
    $types .= 's';
}

if (!empty($search_query)) {
    $conditions[] = "(r.title LIKE ? OR r.description LIKE ? OR r.address LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $types .= 'sss';
}

$where_clause = !empty($conditions) ? "WHERE " . implode(" AND ", $conditions) : "";

// Sortimi
switch ($sort_by) {
    case 'oldest':
        $order_by = "r.report_date ASC";
        break;
    case 'priority':
        $order_by = "FIELD(r.priority, 'urgent', 'high', 'medium', 'low'), r.report_date DESC";
        break;
    case 'votes':
        $order_by = "(SELECT COUNT(*) FROM report_votes WHERE report_id = r.id) DESC, r.report_date DESC";
        break;
    default:
        $order_by = "r.report_date DESC";
}

// Numri total i raporteve për pagination
$count_query = "SELECT COUNT(*) as total FROM reports r $where_clause";
$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_reports = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_reports / $limit);
$count_stmt->close();

// Query për raportet
$reports_query = "
    SELECT r.*, c.name as category_name, c.icon as category_icon, c.color as category_color,
           u.username as reporter_username,
           (SELECT COUNT(*) FROM report_votes WHERE report_id = r.id AND vote_type = 'upvote') as upvotes,
           (SELECT COUNT(*) FROM report_images WHERE report_id = r.id) as image_count,
           (SELECT COUNT(*) FROM report_updates WHERE report_id = r.id) as update_count
    FROM reports r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.user_id = u.id
    $where_clause
    ORDER BY $order_by
    LIMIT ? OFFSET ?
";

$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$reports_stmt = $conn->prepare($reports_query);
if (!empty($params)) {
    $reports_stmt->bind_param($types, ...$params);
}
$reports_stmt->execute();
$reports_result = $reports_stmt->get_result();

// Merr statistikat
$stats_query = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved,
        SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected,
        SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent,
        SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high,
        SUM(CASE WHEN priority = 'medium' THEN 1 ELSE 0 END) as medium,
        SUM(CASE WHEN priority = 'low' THEN 1 ELSE 0 END) as low
    FROM reports
    WHERE status != 'deleted'
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raportet - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    

</head>
<body>
    <!-- Navigation -->
    <?php include '../includes/navigation.php'; ?>

    <!-- Main Content -->
    <div class="container mt-4 mb-5">
        <!-- Header dhe Statistikat -->
        <div class="row mb-4">
            <div class="col-lg-8">
                <h1 class="display-5 mb-3"><i class="fas fa-list-alt text-primary"></i> Raportet e Qytetit</h1>
                <p class="lead">Ndjekni të gjitha raportet dhe problemet në Bujanoc</p>
            </div>
            <div class="col-lg-4 text-lg-end">
            </div>
        </div>
        
        <!-- Statistikat -->
        <div class="row mb-4">
            <div class="col-md-3 col-6 mb-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h2 class="display-6 text-primary"><?php echo $stats['total']; ?></h2>
                        <p class="text-muted mb-0">Raporte Total</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h2 class="display-6 text-warning"><?php echo $stats['pending']; ?></h2>
                        <p class="text-muted mb-0">Në Pritje</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h2 class="display-6 text-info"><?php echo $stats['in_progress']; ?></h2>
                        <p class="text-muted mb-0">Në Progres</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <h2 class="display-6 text-success"><?php echo $stats['resolved']; ?></h2>
                        <p class="text-muted mb-0">Të Zgjidhura</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Seksioni i Filtrave -->
        <div class="filter-section">
            <h4 class="mb-3"><i class="fas fa-filter"></i> Filtro dhe Kërko</h4>
            
            <!-- Filtra aktiv -->
            <div id="active-filters" class="mb-3">
                <?php if($category_filter > 0 || !empty($status_filter) || !empty($priority_filter) || !empty($search_query)): ?>
                    <p class="mb-2">Filtra aktiv:</p>
                    <?php 
                    // Merr emrin e kategorisë
                    if($category_filter > 0) {
                        $cat_name = '';
                        $categories_result->data_seek(0);
                        while($cat = $categories_result->fetch_assoc()) {
                            if($cat['id'] == $category_filter) {
                                $cat_name = $cat['name'];
                                break;
                            }
                        }
                        echo '<span class="filter-tag">Kategoria: '.htmlspecialchars($cat_name).' 
                              <a href="?'.http_build_query(array_merge($_GET, ['category'=>''])).'" class="close">&times;</a></span>';
                    }
                    
                    if(!empty($status_filter)) {
                        $status_names = [
                            'pending' => 'Në Pritje',
                            'in_progress' => 'Në Progres',
                            'resolved' => 'Të Zgjidhura',
                            'rejected' => 'Refuzuar'
                        ];
                        echo '<span class="filter-tag">Statusi: '.$status_names[$status_filter].' 
                              <a href="?'.http_build_query(array_merge($_GET, ['status'=>''])).'" class="close">&times;</a></span>';
                    }
                    
                    if(!empty($priority_filter)) {
                        $priority_names = [
                            'urgent' => 'Urgjente',
                            'high' => 'Të Larta',
                            'medium' => 'Mesatare',
                            'low' => 'Të Uleta'
                        ];
                        echo '<span class="filter-tag">Prioriteti: '.$priority_names[$priority_filter].' 
                              <a href="?'.http_build_query(array_merge($_GET, ['priority'=>''])).'" class="close">&times;</a></span>';
                    }
                    
                    if(!empty($search_query)) {
                        echo '<span class="filter-tag">Kërkimi: "'.htmlspecialchars($search_query).'" 
                              <a href="?'.http_build_query(array_merge($_GET, ['search'=>''])).'" class="close">&times;</a></span>';
                    }
                    ?>
                    <a href="reports-list.php" class="btn btn-sm btn-outline-danger">
                        <i class="fas fa-times"></i> Fshi të gjithë filtrat
                    </a>
                <?php endif; ?>
            </div>
            
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="category" class="form-label">Kategoria</label>
                    <select name="category" id="category" class="form-select">
                        <option value="">Të gjitha kategoritë</option>
                        <?php 
                        $categories_result->data_seek(0);
                        while($cat = $categories_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="status" class="form-label">Statusi</label>
                    <select name="status" id="status" class="form-select">
                        <option value="">Të gjitha statuset</option>
                        <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Në Pritje</option>
                        <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>Në Progres</option>
                        <option value="resolved" <?php echo $status_filter == 'resolved' ? 'selected' : ''; ?>>Të Zgjidhura</option>
                        <option value="rejected" <?php echo $status_filter == 'rejected' ? 'selected' : ''; ?>>Refuzuar</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="priority" class="form-label">Prioriteti</label>
                    <select name="priority" id="priority" class="form-select">
                        <option value="">Të gjitha prioritetet</option>
                        <option value="urgent" <?php echo $priority_filter == 'urgent' ? 'selected' : ''; ?>>Urgjente</option>
                        <option value="high" <?php echo $priority_filter == 'high' ? 'selected' : ''; ?>>Të Larta</option>
                        <option value="medium" <?php echo $priority_filter == 'medium' ? 'selected' : ''; ?>>Mesatare</option>
                        <option value="low" <?php echo $priority_filter == 'low' ? 'selected' : ''; ?>>Të Uleta</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="sort" class="form-label">Rendit sipas</label>
                    <select name="sort" id="sort" class="form-select">
                        <option value="newest" <?php echo $sort_by == 'newest' ? 'selected' : ''; ?>>Më të rejat</option>
                        <option value="oldest" <?php echo $sort_by == 'oldest' ? 'selected' : ''; ?>>Më të vjetrat</option>
                        <option value="priority" <?php echo $sort_by == 'priority' ? 'selected' : ''; ?>>Prioriteti</option>
                        <option value="votes" <?php echo $sort_by == 'votes' ? 'selected' : ''; ?>>Më të votuarat</option>
                    </select>
                </div>
                
                <div class="col-md-8">
                    <label for="search" class="form-label">Kërko</label>
                    <div class="input-group">
                        <input type="text" name="search" id="search" class="form-control" 
                               placeholder="Kërko sipas titullit, përshkrimit ose adresës..."
                               value="<?php echo htmlspecialchars($search_query); ?>">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
                
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Apliko Filtra
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Lista e Raporteve -->
        <div class="row">
            <?php if($reports_result->num_rows > 0): ?>
                <?php while($report = $reports_result->fetch_assoc()): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="report-card">
                            <div class="card-body">
                                <!-- Header i raportit -->
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <span class="category-badge badge" style="background-color: <?php echo $report['category_color']; ?>;">
                                            <i class="fas fa-<?php echo $report['category_icon']; ?>"></i> <?php echo htmlspecialchars($report['category_name']); ?>
                                        </span>
                                    </div>
                                    <div>
                                        <span class="priority-badge badge bg-<?php echo getPriorityClass($report['priority']); ?>">
                                            <?php echo getPriorityText($report['priority']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <!-- Statusi -->
                                <div class="mb-3">
                                    <span class="status-badge badge bg-<?php echo getStatusClass($report['status']); ?>">
                                        <?php echo getStatusText($report['status']); ?>
                                    </span>
                                </div>
                                
                                <!-- Titulli -->
                                <h5 class="card-title mb-2">
                                    <a href="view-report.php?id=<?php echo $report['id']; ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($report['title']); ?>
                                    </a>
                                </h5>
                                
                                <!-- Përshkrimi i shkurtër -->
                                <p class="card-text report-excerpt mb-3">
                                    <?php echo htmlspecialchars(substr($report['description'], 0, 150)); ?>
                                    <?php if(strlen($report['description']) > 150): ?>...<?php endif; ?>
                                </p>
                                
                                <!-- Metat e dhenave -->
                                <div class="report-meta mb-3">
                                    <div class="mb-1">
                                        <i class="fas fa-map-marker-alt"></i> 
                                        <span title="<?php echo htmlspecialchars($report['address']); ?>">
                                            <?php echo htmlspecialchars(truncateAddress($report['address'], 30)); ?>
                                        </span>
                                    </div>
                                    <div class="mb-1">
                                        <i class="fas fa-user"></i> 
                                        <?php echo htmlspecialchars($report['reporter_username']); ?>
                                    </div>
                                    <div>
                                        <i class="far fa-clock"></i> 
                                        <?php echo timeAgo($report['report_date']); ?>
                                    </div>
                                </div>
                                
                                <!-- Statistika të vogla -->
                                <div class="d-flex justify-content-between align-items-center border-top pt-3">
                                    <div>
                                        <span class="me-3">
                                            <i class="fas fa-thumbs-up text-success"></i> 
                                            <small><?php echo $report['upvotes']; ?></small>
                                        </span>
                                        <span class="me-3">
                                            <i class="fas fa-comment text-info"></i> 
                                            <small><?php echo $report['update_count']; ?></small>
                                        </span>
                                        <span>
                                            <i class="fas fa-image text-warning"></i> 
                                            <small><?php echo $report['image_count']; ?></small>
                                        </span>
                                    </div>
                                    <a href="view-report.php?id=<?php echo $report['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        Shiko më shumë <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="no-results">
                        <i class="fas fa-inbox fa-4x mb-3"></i>
                        <h3>Nuk u gjet asnjë raport</h3>
                        <p class="mb-4">Nuk ka raporte që përputhen me filtrat tuaj. Provoni të ndryshoni filtrat ose krijojeni raportin e parë!</p>
                        <a href="new-report.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-plus-circle"></i> Krijo Raport të Parë
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if($total_pages > 1): ?>
            <nav aria-label="Faqet e raporteve">
                <ul class="pagination justify-content-center">
                    <!-- Butoni prapa -->
                    <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?<?php echo buildPaginationUrl($page - 1); ?>">
                            <i class="fas fa-chevron-left"></i>
                        </a>
                    </li>
                    
                    <!-- Numrat e faqeve -->
                    <?php for($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if($i == 1 || $i == $total_pages || ($i >= $page - 2 && $i <= $page + 2)): ?>
                            <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                <a class="page-link" href="?<?php echo buildPaginationUrl($i); ?>">
                                    <?php echo $i; ?>
                                </a>
                            </li>
                        <?php elseif($i == $page - 3 || $i == $page + 3): ?>
                            <li class="page-item disabled">
                                <span class="page-link">...</span>
                            </li>
                        <?php endif; ?>
                    <?php endfor; ?>
                    
                    <!-- Butoni përpara -->
                    <li class="page-item <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?<?php echo buildPaginationUrl($page + 1); ?>">
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
            
            <!-- Shfaq faqen aktuale -->
            <div class="text-center text-muted mt-2">
                Faqja <?php echo $page; ?> nga <?php echo $total_pages; ?> | 
                Shfaqen <?php echo ($offset + 1); ?> - <?php echo min($offset + $limit, $total_reports); ?> nga <?php echo $total_reports; ?> raporte
            </div>
        <?php endif; ?>
        
        <!-- Shpejtësit e Filtrave -->
        <div class="row mt-5">
            <div class="col-12">
                <h4 class="mb-3">Shpejtësit e Filtrave</h4>
                <div class="d-flex flex-wrap gap-2">
                    <a href="?status=urgent" class="btn btn-outline-danger btn-sm">
                        <i class="fas fa-fire"></i> Raporte Urgjente
                    </a>
                    <a href="?status=pending" class="btn btn-outline-warning btn-sm">
                        <i class="fas fa-clock"></i> Në Pritje
                    </a>
                    <a href="?status=resolved" class="btn btn-outline-success btn-sm">
                        <i class="fas fa-check-circle"></i> Të Zgjidhura
                    </a>
                    <a href="?sort=votes" class="btn btn-outline-info btn-sm">
                        <i class="fas fa-thumbs-up"></i> Më të Votuarat
                    </a>
                    <a href="?priority=high" class="btn btn-outline-danger btn-sm">
                        <i class="fas fa-exclamation-triangle"></i> Prioritete të Larta
                    </a>
                    <a href="reports-list.php" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-redo"></i> Shiko të gjitha
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <?php include '../includes/footer.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="../assets/js/main.js"></script>
    
    <script>
    // Fshi filtrat kur klikohet x
    document.addEventListener('DOMContentLoaded', function() {
        // Animacion për raportet
        const reportCards = document.querySelectorAll('.report-card');
        reportCards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
        
        // Aktivo tooltips
        const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
        tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
        
        // Auto-submit kur ndryshojnë disa select
        const autoSubmitSelects = ['category', 'status', 'priority', 'sort'];
        autoSubmitSelects.forEach(id => {
            const select = document.getElementById(id);
            if(select) {
                select.addEventListener('change', function() {
                    this.form.submit();
                });
            }
        });
    });
    </script>
</body>
</html>

<?php
// Funksione ndihmëse
function getStatusClass($status) {
    switch($status) {
        case 'pending': return 'warning';
        case 'in_progress': return 'info';
        case 'resolved': return 'success';
        case 'rejected': return 'danger';
        default: return 'secondary';
    }
}

function getStatusText($status) {
    $statuses = [
        'pending' => 'Në Pritje',
        'in_progress' => 'Në Progres',
        'resolved' => 'Të Zgjidhura',
        'rejected' => 'Refuzuar'
    ];
    return $statuses[$status] ?? $status;
}

function getPriorityClass($priority) {
    switch($priority) {
        case 'urgent': return 'danger';
        case 'high': return 'warning';
        case 'medium': return 'primary';
        case 'low': return 'success';
        default: return 'secondary';
    }
}

function getPriorityText($priority) {
    $priorities = [
        'urgent' => 'Urgjent',
        'high' => 'I lartë',
        'medium' => 'Mesatar',
        'low' => 'I ulët'
    ];
    return $priorities[$priority] ?? $priority;
}

function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'tani pak';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minuta më parë';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' orë më parë';
    } elseif ($diff < 2592000) {
        $days = floor($diff / 86400);
        return $days . ' ditë më parë';
    } else {
        return date('d.m.Y', $time);
    }
}

function truncateAddress($address, $length = 50) {
    if (strlen($address) <= $length) {
        return $address;
    }
    return substr($address, 0, $length) . '...';
}

function buildPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return http_build_query($params);
}
?>