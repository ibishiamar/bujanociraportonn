<?php
@session_start();
?>

<!-- navigation.php -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top">
    <div class="container">
        <a class="navbar-brand" href="">
            <i class="fas fa-flag"></i> BujanocRaporton
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                
                <?php if(isset($_SESSION['user_id'])): ?>
                    <?php if(isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="../pages/dashboard.php">Dashboard</a>
                        </li>
                    <?php endif; ?>
                   
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> 
                            <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Llogaria'; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="../admin/profile.php">Profili</a></li>
                            <li><a class="dropdown-item" href="../pages/my-reports.php">Raportet e Mia</a></li>
                             <li><a class="dropdown-item" href="../welocme2.php">Kryefaqja</a></li>
                            <?php if(isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="../admin/categories.php">Menaxho Kategoritë</a></li>
                                <li><a class="dropdown-item" href="../admin/departments.php">Menaxho Departamentet</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="../pages/logout.php"><i class="fas fa-sign-out-alt"></i> Dil</a></li>
                        </ul>
                    </li>
                    
                <?php else: ?>
                  
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>