<?php
require_once 'auth_check.php';
require_once '../config/database.php';

// Vetëm super_admin mund të menaxhojë administratorët
if ($_SESSION['admin_role'] !== 'super_admin') {
    header("Location: dashboard.php?error=unauthorized");
    exit();
}

$conn = getDBConnection();

// Merr të gjithë administratorët
$admins_query = "SELECT * FROM admins ORDER BY role, created_at DESC";
$admins_result = $conn->query($admins_query);

// Përpunimi i veprimeve
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];
        $admin_id = intval($_POST['admin_id']);
        
        if ($action == 'toggle_active') {
            $update_query = "UPDATE admins SET is_active = NOT is_active WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("i", $admin_id);
            $stmt->execute();
            $stmt->close();
        } elseif ($action == 'change_role') {
            $new_role = $_POST['new_role'];
            $update_query = "UPDATE admins SET role = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            $stmt->bind_param("si", $new_role, $admin_id);
            $stmt->execute();
            $stmt->close();
        }
        
        header("Location: manage-admins.php");
        exit();
    }
}

closeDBConnection($conn);
?>

<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menaxho Administratorët - BujanocRaporton</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        body {
            background: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .admin-main {
            margin-left: 260px;
            padding: 20px 30px;
        }
        
        .page-header {
            background: white;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .page-title {
            font-size: 1.8rem;
            color: #1e2b3a;
            margin-bottom: 10px;
        }
        
        .table-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .role-badge {
            padding: 5px 12px;
            border-radius: 30px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .role-super_admin { background: #dc3545; color: white; }
        .role-admin { background: #0d6efd; color: white; }
        .role-moderator { background: #6c757d; color: white; }
        
        .btn-sm {
            padding: 5px 12px;
            border-radius: 8px;
        }
        
        @media (max-width: 992px) {
            .admin-main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    
    <div class="admin-main">
        <div class="page-header">
            <h1 class="page-title"><i class="fas fa-user-shield me-3"></i>Menaxho Administratorët</h1>
            <p class="text-muted">Menaxho të gjithë administratorët dhe moderuesit e sistemit</p>
        </div>
        
        <div class="table-card">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5>Lista e Administratorëve</h5>
                <a href="register.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Shto Administrator
                </a>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Emri</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Roli</th>
                            <th>Statusi</th>
                            <th>Regjistruar</th>
                            <th>Hyrja e Fundit</th>
                            <th>Veprime</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($admin = $admins_result->fetch_assoc()): ?>
                        <tr>
                            <td>#<?php echo $admin['id']; ?></td>
                            <td><?php echo htmlspecialchars($admin['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td>
                                <span class="role-badge role-<?php echo $admin['role']; ?>">
                                    <?php 
                                    if($admin['role'] == 'super_admin') echo 'Super Admin';
                                    elseif($admin['role'] == 'admin') echo 'Admin';
                                    else echo 'Moderator';
                                    ?>
                                </span>
                            </td>
                            <td>
                                <?php if($admin['is_active']): ?>
                                    <span class="badge bg-success">Aktiv</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Joaktiv</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d.m.Y', strtotime($admin['created_at'])); ?></td>
                            <td>
                                <?php if($admin['last_login']): ?>
                                    <?php echo date('d.m.Y H:i', strtotime($admin['last_login'])); ?>
                                <?php else: ?>
                                    <span class="text-muted">Nuk ka hyrë</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($admin['id'] != $_SESSION['admin_id']): ?>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-warning" onclick="changeRole(<?php echo $admin['id']; ?>, '<?php echo $admin['role']; ?>')">
                                            <i class="fas fa-exchange-alt"></i>
                                        </button>
                                        <button class="btn btn-sm btn-<?php echo $admin['is_active'] ? 'danger' : 'success'; ?>" 
                                                onclick="toggleStatus(<?php echo $admin['id']; ?>, <?php echo $admin['is_active'] ? 'true' : 'false'; ?>)">
                                            <i class="fas fa-<?php echo $admin['is_active'] ? 'ban' : 'check'; ?>"></i>
                                        </button>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted"><i class="fas fa-user-check"></i> Ju</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script>
    function toggleStatus(id, currentStatus) {
        if (confirm('A jeni i sigurt që doni të ndryshoni statusin e këtij administratori?')) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.action = 'manage-admins.php';
            
            let actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'toggle_active';
            
            let idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'admin_id';
            idInput.value = id;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    
    function changeRole(id, currentRole) {
        let newRole = prompt('Zgjidhni rolin e ri (super_admin, admin, moderator):', currentRole);
        if (newRole && ['super_admin', 'admin', 'moderator'].includes(newRole)) {
            let form = document.createElement('form');
            form.method = 'POST';
            form.action = 'manage-admins.php';
            
            let actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'change_role';
            
            let idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'admin_id';
            idInput.value = id;
            
            let roleInput = document.createElement('input');
            roleInput.type = 'hidden';
            roleInput.name = 'new_role';
            roleInput.value = newRole;
            
            form.appendChild(actionInput);
            form.appendChild(idInput);
            form.appendChild(roleInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
    </script>
</body>
</html>