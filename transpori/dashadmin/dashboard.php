<?php
// C:\xampp\htdocs\PFA\transpori\dashadmin\dashboard.php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../auth.php');
    exit;
}

// Include the user database connection
require_once __DIR__ . '/../dashuser/database.php';

// Fetch data for dashboard
try {
    $total_users = (int)$conn->query("SELECT COUNT(*) FROM members")->fetchColumn();
    $total_posts = (int)$conn->query("SELECT (SELECT COUNT(*) FROM experiences) + (SELECT COUNT(*) FROM articles)")->fetchColumn();
    $pending_experiences_count = (int)$conn->query("SELECT COUNT(*) FROM experiences WHERE moderation_status = 'pending'")->fetchColumn();
    $pending_articles_count = (int)$conn->query("SELECT COUNT(*) FROM articles WHERE status = 'pending_review'")->fetchColumn();

    // Pending Items for listing
    $pending_experiences = $conn->query("
        SELECT e.*, m.first_name, m.last_name, c.name as category_name 
        FROM experiences e 
        JOIN members m ON e.member_id = m.id 
        LEFT JOIN categories c ON e.category_id = c.id 
        WHERE e.moderation_status = 'pending' 
        ORDER BY e.created_at ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    $pending_articles = $conn->query("
        SELECT a.*, c.name as category_name 
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE a.status = 'pending_review' 
        ORDER BY a.created_at ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $total_users = $total_posts = $pending_experiences_count = $pending_articles_count = 0;
    $pending_experiences = $pending_articles = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transpori | Tableau de Bord Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Link to external CSS -->
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
</head>
<body>
    
    <!-- Sidebar Toggle Button for Mobile -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Navigation -->
    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area -->
    <main class="main-content">
        
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <h1 class="text-3xl font-extrabold">Bon retour, Admin !</h1>
            <div class="relative">
                <button id="profile-menu-btn" class="flex items-center gap-3 p-2 rounded-full bg-white/10 hover:bg-white/20 transition">
                    <img src="https://placehold.co/40x40/8b5cf6/ffffff?text=AD" alt="Admin" class="w-10 h-10 rounded-full border-2 border-secondary">
                    <span class="hidden sm:inline font-semibold">
                        <?php echo isset($_SESSION['admin_name']) ? htmlspecialchars($_SESSION['admin_name']) : 'Administrateur'; ?>
                    </span>
                </button>
            </div>
        </div>

        <!-- Dashboard Stats Cards -->
        <div class="stats-grid mb-8">
            <div class="glass-card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">Utilisateurs Total</h3>
                    <i class="fas fa-users text-2xl text-blue-400"></i>
                </div>
                <p class="text-3xl font-bold mb-2"><?php echo $total_users; ?></p>
                <p class="text-sm opacity-80">Membres de la communauté inscrits</p>
            </div>
            
            <div class="glass-card p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">Total Publications</h3>
                    <i class="fas fa-file-alt text-2xl text-purple-400"></i>
                </div>
                <p class="text-3xl font-bold mb-2"><?php echo $total_posts; ?></p>
                <p class="text-sm opacity-80">Expériences et articles</p>
            </div>

            <div class="glass-card p-6 border-l-4 border-yellow-500">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">Éléments en Attente</h3>
                    <i class="fas fa-clock text-2xl text-yellow-500"></i>
                </div>
                <p class="text-3xl font-bold mb-2"><?php echo ($pending_experiences_count + $pending_articles_count); ?></p>
                <p class="text-sm opacity-80">Nécessitant une modération</p>
            </div>
        </div>

        <!-- Pending Items Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
            <!-- Pending Experiences -->
            <div class="glass-card">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold">Expériences en Attente (<?php echo count($pending_experiences); ?>)</h2>
                    <a href="moderation.php" class="text-primary hover:underline text-sm">Voir Tout</a>
                </div>
                <div class="space-y-4">
                    <?php if (!empty($pending_experiences)): ?>
                        <?php foreach ($pending_experiences as $exp): ?>
                            <div class="p-4 rounded-xl bg-white/5 border border-white/10 hover:bg-white/10 transition">
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="font-bold"><?php echo htmlspecialchars($exp['title']); ?></h3>
                                    <span class="px-2 py-1 rounded text-[10px] font-bold bg-blue-500/20 text-blue-400 uppercase">
                                        <?php echo htmlspecialchars($exp['category_name'] ?? 'Général'); ?>
                                    </span>
                                </div>
                                <p class="text-sm text-text-secondary line-clamp-2 mb-3">
                                    <?php echo htmlspecialchars(substr(strip_tags($exp['content']), 0, 100)) . '...'; ?>
                                </p>
                                <div class="flex justify-between items-center text-xs opacity-60">
                                    <span>Par <?php echo htmlspecialchars($exp['first_name'] . ' ' . $exp['last_name']); ?></span>
                                    <span><?php echo date('M d, Y', strtotime($exp['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-8 opacity-50">
                            <i class="fas fa-check-circle text-3xl mb-3 block"></i>
                            <p>Aucune expérience en attente</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Pending Articles -->
            <div class="glass-card">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-bold">Articles en Attente (<?php echo count($pending_articles); ?>)</h2>
                    <a href="content_creation.php" class="text-primary hover:underline text-sm">Voir Tout</a>
                </div>
                <div class="space-y-4">
                    <?php if (!empty($pending_articles)): ?>
                        <?php foreach ($pending_articles as $art): ?>
                            <div class="p-4 rounded-xl bg-white/5 border border-white/10 hover:bg-white/10 transition">
                                <div class="flex justify-between items-start mb-2">
                                    <h3 class="font-bold"><?php echo htmlspecialchars($art['title']); ?></h3>
                                    <span class="px-2 py-1 rounded text-[10px] font-bold bg-purple-500/20 text-purple-400 uppercase">
                                        <?php echo htmlspecialchars($art['category_name'] ?? 'Article'); ?>
                                    </span>
                                </div>
                                <p class="text-sm text-text-secondary line-clamp-2 mb-3">
                                    <?php echo htmlspecialchars($art['excerpt'] ?? substr(strip_tags($art['content']), 0, 100) . '...'); ?>
                                </p>
                                <div class="flex justify-between items-center text-xs opacity-60">
                                    <span>En Attente de Révision</span>
                                    <span><?php echo date('M d, Y', strtotime($art['created_at'])); ?></span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-8 opacity-50">
                            <i class="fas fa-check-circle text-3xl mb-3 block"></i>
                            <p>Aucun article en attente</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <!-- Link to external JavaScript -->
    <script src="dashscript.js"></script>
    <script>
    // Sidebar toggle functionality
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }
    
    // Auto-close sidebar on mobile when clicking outside
    document.addEventListener('click', function(event) {
        const sidebar = document.getElementById('sidebar');
        const sidebarToggle = document.querySelector('.sidebar-toggle');
        
        if (window.innerWidth <= 1024 && 
            !sidebar.contains(event.target) && 
            !sidebarToggle.contains(event.target) &&
            sidebar.classList.contains('active')) {
            sidebar.classList.remove('active');
        }
    });
    </script>

</body>
</html>