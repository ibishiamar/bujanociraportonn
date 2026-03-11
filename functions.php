<?php
// functions.php
function getCategoryIcon($category_name) {
    $icons = [
        'Rrugë të dëmtuara' => 'road',
        'Ndriçim publik' => 'lightbulb',
        'Mbeturinat' => 'trash',
        'Ujësjellësi/Kanalizimi' => 'water',
        'Kërcënime sigurie' => 'exclamation-triangle',
        'Parkimi' => 'parking',
        'Transporti publik' => 'bus',
        'Të tjera' => 'question-circle'
    ];
    return $icons[$category_name] ?? 'question-circle';
}

function formatDate($date) {
    $months = [
        'Janar', 'Shkurt', 'Mars', 'Prill', 'Maj', 'Qershor',
        'Korrik', 'Gusht', 'Shtator', 'Tetor', 'Nëntor', 'Dhjetor'
    ];
    
    $day = date('j', strtotime($date));
    $month = $months[date('n', strtotime($date)) - 1];
    $year = date('Y', strtotime($date));
    $time = date('H:i', strtotime($date));
    
    return "$day $month $year, $time";
}

function isAdmin() {
    return isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'admin';
}

function isEmployee() {
    return isset($_SESSION['user_type']) && ($_SESSION['user_type'] === 'employee' || $_SESSION['user_type'] === 'admin');
}

function getReportStatusProgress($status) {
    $progress = [
        'pending' => 25,
        'in_progress' => 50,
        'resolved' => 100,
        'rejected' => 0
    ];
    return $progress[$status] ?? 0;
}
?>