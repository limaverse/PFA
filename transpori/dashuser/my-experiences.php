<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\my-experiences.php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /PFA/transpori/login...signup/logsign.php?tab=login');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$success_message = '';
$error_message = '';

// GET USER'S EXPERIENCES FROM DATABASE
try {
    $stmt = $conn->prepare("
        SELECT e.*, 
               c.name as category_name,
               CASE 
                   WHEN e.status = 'pending' THEN 'En attente de révision'
                   WHEN e.status = 'approved' THEN 'Approuvé'
                   WHEN e.status = 'rejected' THEN 'Rejeté'
                   ELSE 'Inconnu'
               END as status_text,
               CASE e.status
                   WHEN 'pending' THEN 'bg-yellow-500/20 text-yellow-400'
                   WHEN 'approved' THEN 'bg-green-500/20 text-green-400'
                   WHEN 'rejected' THEN 'bg-red-500/20 text-red-400'
                   ELSE 'bg-gray-500/20 text-gray-400'
               END as status_class
        FROM experiences e 
        LEFT JOIN categories c ON e.category_id = c.id 
        WHERE e.member_id = ? 
        ORDER BY e.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $user_experiences = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $e) {
    die("Erreur lors de la récupération des expériences : " . htmlspecialchars($e->getMessage()));
}

// COUNT STATS
$total_experiences = count($user_experiences);
$approved_experiences = count(array_filter($user_experiences, fn($exp) => ($exp['status'] ?? '') == 'approved'));
$pending_experiences = count(array_filter($user_experiences, fn($exp) => ($exp['status'] ?? '') == 'pending'));
$rejected_experiences = count(array_filter($user_experiences, fn($exp) => ($exp['status'] ?? '') == 'rejected'));

// Handle delete request
if (isset($_GET['delete'])) {
    $experience_id = (int)$_GET['delete'];
    
    // Verify ownership
    $stmt = $conn->prepare("SELECT member_id FROM experiences WHERE id = ?");
    $stmt->execute([$experience_id]);
    $exp = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($exp && $exp['member_id'] == $user_id) {
        $stmt = $conn->prepare("DELETE FROM experiences WHERE id = ?");
        $stmt->execute([$experience_id]);
        
        // Redirect to refresh
        header('Location: my-experiences.php?deleted=1');
        exit();
    } else {
        $error_message = "Impossible de supprimer l'expérience.";
    }
}

if (isset($_GET['deleted'])) {
    $success_message = "Expérience supprimée avec succès !";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transpori | Mes Expériences</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/PFA/transpori/home/css/transpori css.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="dashboard-page">
<header>
    <div class="container">
        <nav class="navbar">
                <a href="/PFA/transpori/home/transpori.php" class="logo">
                     <img src="/PFA/transpori/images/transporii.png" 
                         alt="Transpori Logo" 
                         class="logo-img"
                         onmouseover="this.src='/PFA/transpori/images/tp.png'"
                         onmouseout="this.src='/PFA/transpori/images/transporii.png'"
                         style="height: 40px; width: auto; object-fit: contain; transition: all 0.3s ease;">
                </a>
                <ul class="nav-links">
                    <li><a href="index.php" class="nav-link">Accueil</a></li>
                    <li><a href="my-experiences.php" class="nav-link active" style="color: #3b82f6;">Mes Expériences</a></li>
                    <li><a href="share.php" class="nav-link">Partager Expérience</a></li>
                    <li><a href="events.php" class="nav-link">Événements</a></li>
                    <li><a href="tips.php" class="nav-link">Articles</a></li>
                    <li><a href="emergency.php" class="nav-link">Contacts d'Urgence</a></li>
                </ul>
                <div class="auth-buttons">
                    <a href="profile.php" class="profile-btn">
                        <div class="profile-avatar">
                            <?php echo substr($_SESSION['user_name'], 0, 2); ?>
                        </div>
                        <span><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                    </a>
                    <a href="logout.php" class="btn btn-outline">Déconnexion</a>
                </div>
            <button class="hamburger">
                <i class="fas fa-bars"></i>
            </button>
        </nav>
    </div>
</header>

<main class="main-content">
    <div class="dashboard-header">
        <div>
            <h1 class="text-3xl font-extrabold">Mes Expériences</h1>
            <p class="text-text-secondary">Gérez et suivez vos expériences partagées</p>
        </div>
        <button class="btn" onclick="window.location.href='share.php'">
            <i class="fas fa-plus mr-2"></i> Nouvelle Expérience
        </button>
    </div>

    <?php if ($success_message): ?>
    <div class="glass-card bg-green-500/10 border-green-500/20 mb-6">
        <div class="flex items-center">
            <i class="fas fa-check-circle text-green-400 mr-3"></i>
            <div class="text-green-300"><?php echo htmlspecialchars($success_message); ?></div>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
    <div class="glass-card bg-red-500/10 border-red-500/20 mb-6">
        <div class="flex items-center">
            <i class="fas fa-exclamation-circle text-red-400 mr-3"></i>
            <div class="text-red-300"><?php echo htmlspecialchars($error_message); ?></div>
        </div>
    </div>
    <?php endif; ?>

    <div class="glass-card mb-6 p-4">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="text-center p-4 rounded-lg bg-glass-bg border border-glass-border">
                <div class="text-sm text-text-secondary">Total</div>
                <div class="text-2xl font-bold"><?php echo $total_experiences; ?></div>
            </div>
            <div class="text-center p-4 rounded-lg bg-glass-bg border border-glass-border">
                <div class="text-sm text-text-secondary">Approuvé</div>
                <div class="text-2xl font-bold"><?php echo $approved_experiences; ?></div>
            </div>
            <div class="text-center p-4 rounded-lg bg-glass-bg border border-glass-border">
                <div class="text-sm text-text-secondary">En attente</div>
                <div class="text-2xl font-bold"><?php echo $pending_experiences; ?></div>
            </div>
            <div class="text-center p-4 rounded-lg bg-glass-bg border border-glass-border">
                <div class="text-sm text-text-secondary">Rejeté</div>
                <div class="text-2xl font-bold"><?php echo $rejected_experiences; ?></div>
            </div>
        </div>
    </div>

    <div class="space-y-6">
        <?php if (empty($user_experiences)): ?>
            <div class="glass-card p-6 text-center text-text-secondary">
                Vous n'avez pas encore partagé d'expériences. <a href="share.php" class="text-primary">Partagez-en une maintenant</a>.
            </div>
        <?php else: ?>
            <?php foreach ($user_experiences as $experience): ?>
                <div class="glass-card p-4">
                    <div class="flex items-start justify-between">
                        <div>
                            <div class="font-bold"><?php echo htmlspecialchars($experience['title'] ?? 'Sans titre'); ?></div>
                            <div class="text-sm text-text-secondary">
                                <?php echo date('M d, Y', strtotime($experience['created_at'] ?? 'now')); ?>
                                <?php if (!empty($experience['category_name'])): ?> • <?php echo htmlspecialchars($experience['category_name']); ?><?php endif; ?>
                            </div>
                        </div>
                        <div class="<?php echo htmlspecialchars($experience['status_class'] ?? 'bg-gray-500/20 text-gray-400'); ?> px-3 py-1 rounded-full text-sm">
                            <?php echo htmlspecialchars($experience['status_text'] ?? ucfirst($experience['status'] ?? 'unknown')); ?>
                        </div>
                    </div>

                    <div class="mt-3 text-sm text-text-secondary">
                        <?php echo nl2br(htmlspecialchars(substr($experience['content'] ?? '', 0, 300))); ?><?php echo (strlen($experience['content'] ?? '') > 300) ? '...' : ''; ?>
                        <?php if (!empty($experience['location'])): ?>
                        <div class="mt-2 text-sm">
                            <i class="fas fa-map-marker-alt mr-1"></i><?php echo htmlspecialchars($experience['location']); ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-4 flex gap-3">
                        <a href="view-experience.php?id=<?php echo $experience['id']; ?>" class="btn btn-outline">Voir</a>
                        <a href="share.php?edit=<?php echo $experience['id']; ?>" class="btn">Modifier</a>
                        <a href="?delete=<?php echo $experience['id']; ?>" class="btn btn-danger" onclick="return confirm('Supprimer cette expérience ?');">Supprimer</a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>