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

// Handle Add Contact
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = $_POST['name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $category = $_POST['category'] ?? 'emergency';
    $description = $_POST['description'] ?? '';

    if (!empty($name) && !empty($phone)) {
        try {
            $stmt = $conn->prepare("INSERT INTO emergency_contacts (name, phone_number, category, description) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $phone, $category, $description]);
            $message = '<div class="alert alert-success">Contact ajouté avec succès !</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Erreur : ' . $e->getMessage() . '</div>';
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $conn->prepare("DELETE FROM emergency_contacts WHERE id = ?");
        $stmt->execute([$id]);
        $message = '<div class="alert alert-warning">Contact supprimé.</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Erreur lors de la suppression : ' . $e->getMessage() . '</div>';
    }
}

// Fetch all contacts
try {
    $stmt = $conn->query("SELECT * FROM emergency_contacts ORDER BY id DESC");
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $contacts = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Transpori | Contacts d'Urgence</title>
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
                    <h2 class="fw-bold mb-0">Contacts d'Urgence</h2>
                    <p class="text-white-50">Gérer les numéros d'urgence et d'assistance</p>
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
                        <h4 class="mb-3">Ajouter un Contact</h4>
                        <form method="POST">
                            <input type="hidden" name="action" value="add">
                            <div class="mb-3">
                                <label class="form-label">Nom du Service</label>
                                <input type="text" name="name" class="form-control bg-dark text-white border-secondary" placeholder="ex. Police Secours" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Numéro de Téléphone</label>
                                <input type="text" name="phone" class="form-control bg-dark text-white border-secondary" placeholder="ex. 197" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Catégorie</label>
                                <select name="category" class="form-select bg-dark text-white border-secondary">
                                    <option value="emergency">Urgence</option>
                                    <option value="green_line">Ligne Verte</option>
                                    <option value="transport">Transport</option>
                                    <option value="support">Support</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Description (Brève)</label>
                                <textarea name="description" class="form-control bg-dark text-white border-secondary" rows="2"></textarea>
                            </div>
                            <button type="submit" class="btn btn-success w-100">Ajouter le Contact</button>
                        </form>
                    </div>
                </div>
                <div class="col-lg-8">
                    <div class="glass-card">
                        <h4 class="mb-3">Contacts Actifs</h4>
                        <div class="row g-3">
                            <?php if (!empty($contacts)): ?>
                                <?php foreach ($contacts as $contact): ?>
                                <div class="col-md-6">
                                    <div class="p-3 border border-secondary rounded d-flex align-items-center bg-white bg-opacity-10 position-relative">
                                        <?php
                                            $icon = 'fas fa-phone-alt';
                                            $bg = 'bg-primary';
                                            if ($contact['category'] == 'green_line') { $icon = 'fas fa-shield-alt'; $bg = 'bg-success'; }
                                            if ($contact['category'] == 'transport') { $icon = 'fas fa-bus'; $bg = 'bg-info'; }
                                        ?>
                                        <div class="<?php echo $bg; ?> rounded p-3 me-3 text-white">
                                            <i class="<?php echo $icon; ?> fa-lg"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="mb-0 text-truncate" style="max-width: 150px;"><?php echo htmlspecialchars($contact['name']); ?></h5>
                                            <div class="fs-4 fw-bold"><?php echo htmlspecialchars($contact['phone_number']); ?></div>
                                        </div>
                                        <div class="ms-auto d-flex gap-2">
                                            <a href="?delete=<?php echo $contact['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Êtes-vous sûr ?')">
                                                <i class="fas fa-trash"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-center text-white-50 py-4">Aucun contact trouvé dans la base de données.</p>
                            <?php endif; ?>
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
