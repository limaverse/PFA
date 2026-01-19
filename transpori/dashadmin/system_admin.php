<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login...signup/logsign.php?tab=login');
    exit;
}

require_once __DIR__ . '/../dashuser/database.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Transpori | Administration Système</title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
    <style>
        /* Fix Bootstrap vs Dashboard conflicts */
        a { text-decoration: none; }
    </style>
</head>
<body class="bg-dark text-white">
    
    <!-- Mobile Toggle -->
    <button class="sidebar-toggle btn btn-primary" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        <div class="container-fluid">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4 dashboard-header">
                <div>
                    <h2 class="fw-bold mb-0">Administration Système</h2>
                    <p class="text-white-50">Gérer les paramètres et la configuration du système</p>
                </div>
                <div class="dropdown">
                    <button class="btn btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-2"></i> Admin
                    </button>
                    <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end">
                        <li><a class="dropdown-item" href="#">Profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="../dashuser/logout.php">Déconnexion</a></li>
                    </ul>
                </div>
            </div>

            <!-- Content Area -->
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="glass-card h-100">
                        <h4 class="mb-3"><i class="fas fa-server me-2 text-primary"></i> État du Serveur</h4>
                        <div class="table-responsive">
                            <table class="table table-dark table-borderless">
                                <tbody>
                                    <tr>
                                        <td>Version PHP</td>
                                        <td class="text-end"><?php echo phpversion(); ?></td>
                                    </tr>
                                    <tr>
                                        <td>Logiciel Serveur</td>
                                        <td class="text-end"><?php echo $_SERVER['SERVER_SOFTWARE']; ?></td>
                                    </tr>
                                    <tr>
                                        <td>État Base de Données</td>
                                        <td class="text-end"><span class="badge bg-success">Connecté</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="glass-card h-100">
                        <h4 class="mb-3"><i class="fas fa-tools me-2 text-warning"></i> Maintenance</h4>
                        <p class="text-white-50 mb-4">Effectuer des tâches de maintenance système de routine.</p>
                        <div class="d-grid gap-2">
                            <button class="btn btn-outline-light"><i class="fas fa-broom me-2"></i> Vider le Cache</button>
                            <button class="btn btn-outline-light"><i class="fas fa-database me-2"></i> Optimiser la Base de Données</button>
                            <button class="btn btn-outline-light"><i class="fas fa-file-alt me-2"></i> Voir les Journaux Système</button>
                        </div>
                    </div>
                </div>

                <div class="col-12">
                     <div class="glass-card">
                        <h4 class="mb-3"><i class="fas fa-sliders-h me-2 text-info"></i> Configuration Globale</h4>
                        <form>
                            <div class="mb-3">
                                <label class="form-label">Nom du Site</label>
                                <input type="text" class="form-control bg-dark text-white border-secondary" value="Transpori">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Mode Maintenance</label>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox">
                                    <label class="form-check-label">Activer le Mode Maintenance</label>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">Enregistrer les Modifications</button>
                        </form>
                     </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="dashscript.js"></script>
    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }
    </script>
</body>
</html>
