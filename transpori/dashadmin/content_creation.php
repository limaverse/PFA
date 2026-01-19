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

$message = '';

// Helper function for slug
function createSlug($str) {
    $str = strtolower(trim($str));
    $str = preg_replace('/[^a-z0-9-]/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $category_id = $_POST['category_id'] ?? '';
    $content = $_POST['content'] ?? '';
    $status = isset($_POST['publish']) ? 'published' : 'draft';
    $author_id = $_SESSION['admin_id'] ?? 1; // Fallback to 1 if not set
    $external_link = $_POST['external_link'] ?? null;
    $media_type = $_POST['media_type'] ?? 'none';
    $media_url = $_POST['media_url'] ?? null;

    // Handle File Upload
    if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/articles/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['media_file']['name']);
        $target_file = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['media_file']['tmp_name'], $target_file)) {
            $media_url = '/PFA/transpori/uploads/articles/' . $file_name;
            // Auto-detect type if not set carefully
            if ($media_type === 'none') {
                $file_type = $_FILES['media_file']['type'];
                if (strpos($file_type, 'image') !== false) $media_type = 'image';
                elseif (strpos($file_type, 'video') !== false) $media_type = 'video';
            }
        }
    }

    if (!empty($title) && !empty($content) && !empty($category_id)) {
        $slug = createSlug($title) . '-' . time(); // Append time to ensure uniqueness
        try {
            $stmt = $conn->prepare("
                INSERT INTO articles (title, slug, content, external_link, media_type, media_url, author_id, category_id, status, excerpt, published_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $excerpt = substr(strip_tags($content), 0, 150);
            $published_at = ($status === 'published') ? date('Y-m-d H:i:s') : null;
            
            $stmt->execute([$title, $slug, $content, $external_link, $media_type, $media_url, $author_id, $category_id, $status, $excerpt, $published_at]);
            $message = '<div class="alert alert-success">Article ' . ($status === 'published' ? 'publié' : 'enregistré comme brouillon') . ' avec succès !</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Erreur : ' . $e->getMessage() . '</div>';
        }
    } else {
        $message = '<div class="alert alert-warning">Veuillez remplir tous les champs obligatoires.</div>';
    }
}

// Fetch Article Categories
try {
    $stmt = $conn->prepare("SELECT id, name FROM categories WHERE type = 'article' AND is_active = 1");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Transpori | Création de Contenu</title>
    <!-- Bootstrap 5 -->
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
                    <h2 class="fw-bold mb-0">Création d'Article</h2>
                    <p class="text-white-50">Créez et publiez des articles de sécurité pour la communauté</p>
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

            <div class="glass-card">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Titre du Contenu</label>
                        <input type="text" name="title" class="form-control bg-dark text-white border-secondary" placeholder="Entrez le titre" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catégorie</label>
                        <select name="category_id" class="form-select bg-dark text-white border-secondary" required>
                            <option value="">Sélectionner une Catégorie</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Corps du Contenu</label>
                        <textarea name="content" class="form-control bg-dark text-white border-secondary" rows="10" placeholder="Écrivez votre contenu ici..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lien de Ressource Externe (Optionnel)</label>
                        <input type="url" name="external_link" class="form-control bg-dark text-white border-secondary" placeholder="https://example.com/plus-d-infos">
                        <div class="form-text text-white-50">Lien vers un site web externe ou une ressource détaillée.</div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Type de Média</label>
                            <select name="media_type" class="form-select bg-dark text-white border-secondary">
                                <option value="none">Aucun Média Principal</option>
                                <option value="image">Image</option>
                                <option value="video">Vidéo (Lien Direct/Téléchargement)</option>
                                <option value="youtube">Vidéo YouTube</option>
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">URL du Média (Optionnel)</label>
                            <input type="text" name="media_url" class="form-control bg-dark text-white border-secondary" placeholder="Collez l'URL de l'image/vidéo/YouTube ici">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Télécharger une Photo ou une Vidéo (Alternative à l'URL)</label>
                        <input type="file" name="media_file" class="form-control bg-dark text-white border-secondary" accept="image/*,video/*">
                        <div class="form-text text-white-50">Téléchargez un fichier directement si vous n'avez pas d'URL.</div>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" name="publish" class="btn btn-primary"><i class="fas fa-paper-plane me-2"></i> Publier Maintenant</button>
                        <button type="submit" name="draft" class="btn btn-outline-secondary">Enregistrer comme Brouillon</button>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="dashscript.js"></script>
    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }
    </script>
</body>
</html>
