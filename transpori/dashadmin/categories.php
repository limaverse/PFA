<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login...signup/logsign.php?tab=login');
    exit;
}

require_once __DIR__ . '/../dashuser/database.php';

$message = '';

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = $_POST['name'] ?? '';
    $description = $_POST['description'] ?? '';
    $type = $_POST['type'] ?? 'report';

    if (!empty($name)) {
        try {
            $stmt = $conn->prepare("INSERT INTO categories (name, description, type, is_active) VALUES (?, ?, ?, 1)");
            $stmt->execute([$name, $description, $type]);
            $message = '<div class="alert alert-success">Catégorie créée avec succès !</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Erreur : ' . $e->getMessage() . '</div>';
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        $message = '<div class="alert alert-warning">Catégorie supprimée.</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Erreur : ' . $e->getMessage() . '</div>';
    }
}

// Fetch categories
$categories = $conn->query("SELECT * FROM categories ORDER BY type, name")->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Transpori | Catégories</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
    <style>
        a { text-decoration: none; }
    </style>
</head>
<body class="bg-dark text-white">
    
    <button class="sidebar-toggle btn btn-primary" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center mb-4 dashboard-header">
                <div>
                    <h2 class="fw-bold mb-0">Gestion des Catégories</h2>
                    <p class="text-white-50">Gérer les catégories de contenu et de rapports</p>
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

            <?php echo $message; ?>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="glass-card">
                        <h4 class="mb-3">Ajouter une Catégorie</h4>
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3">
                                <label class="form-label">Nom</label>
                                <input type="text" name="name" class="form-control bg-dark text-white border-secondary" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="3"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Type</label>
                                <select name="type" class="form-select bg-dark text-white border-secondary">
                                    <option value="report">Type de Rapport</option>
                                    <option value="experience">Expérience Utilisateur</option>
                                    <option value="article">Catégorie Article/Conseil</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Ajouter une Catégorie</button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="glass-card">
                        <h4 class="mb-3">Catégories Existantes</h4>
                        <div class="table-responsive">
                            <table class="table table-dark table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Nom</th>
                                        <th>Type</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($categories)): ?>
                                        <?php foreach ($categories as $cat): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($cat['name']); ?></td>
                                            <td>
                                                <?php
                                                    $badge = 'bg-secondary';
                                                    if ($cat['type'] == 'report') $badge = 'bg-danger';
                                                    if ($cat['type'] == 'article') $badge = 'bg-primary';
                                                    if ($cat['type'] == 'experience') $badge = 'bg-success';
                                                ?>
                                                <span class="badge <?php echo $badge; ?>"><?php echo ucfirst($cat['type']); ?></span>
                                            </td>
                                            <td class="text-white-50 small"><?php echo htmlspecialchars($cat['description']); ?></td>
                                            <td>
                                                <a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('La suppression d\'une catégorie peut affecter les rapports existants. Continuer ?')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="4" class="text-center">Aucune catégorie trouvée.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="dashscript.js"></script>
    <script>
    function toggleSidebar() { document.getElementById('sidebar').classList.toggle('active'); }
    </script>
</body>
</html>
