<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login...signup/logsign.php?tab=login');
    exit;
}

require_once __DIR__ . '/../dashuser/database.php';

// Fetch Statistics
try {
    $total_users = (int)$conn->query("SELECT COUNT(*) FROM members")->fetchColumn();
    $total_experiences = (int)$conn->query("SELECT COUNT(*) FROM experiences")->fetchColumn();
    $total_articles = (int)$conn->query("SELECT COUNT(*) FROM articles")->fetchColumn();
    $total_comments = (int)$conn->query("SELECT COUNT(*) FROM comments")->fetchColumn();
    $total_likes = (int)$conn->query("SELECT COUNT(*) FROM likes")->fetchColumn();
    
    // Breakdown by experience type
    $type_stats = $conn->query("SELECT experience_type, COUNT(*) as count FROM experiences GROUP BY experience_type")->fetchAll(PDO::FETCH_ASSOC);
    $types = [];
    foreach ($type_stats as $s) {
        $types[$s['experience_type']] = $s['count'];
    }
    
} catch (Exception $e) {
    $total_users = $total_experiences = $total_articles = $total_comments = $total_likes = 0;
    $types = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Transpori | Statistiques</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        a { text-decoration: none; }
    </style>
</head>
<body class="bg-[#0f172a] text-white">
    
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <?php include 'sidebar.php'; ?>

    <main class="main-content p-4 md:p-8">
        <div class="container-fluid">
            <div class="flex justify-between items-center mb-12">
                <div>
                    <h2 class="text-3xl font-extrabold mb-2">Statistiques & Analyses</h2>
                    <p class="text-text-secondary">Aperçu complet depuis le début de Transpori</p>
                </div>
            </div>

            <!-- Stats Overview -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
                <div class="glass-card p-6 text-center border-t-4 border-blue-500">
                    <h3 class="text-4xl font-black text-blue-500 mb-2"><?php echo number_format($total_users); ?></h3>
                    <p class="text-text-secondary uppercase tracking-wider text-xs font-bold">Utilisateurs Totaux</p>
                </div>
                <div class="glass-card p-6 text-center border-t-4 border-purple-500">
                    <h3 class="text-4xl font-black text-purple-500 mb-2"><?php echo number_format($total_experiences + $total_articles); ?></h3>
                    <p class="text-text-secondary uppercase tracking-wider text-xs font-bold">Publications Totales</p>
                </div>
                <div class="glass-card p-6 text-center border-t-4 border-green-500">
                    <h3 class="text-4xl font-black text-green-500 mb-2"><?php echo number_format($total_comments); ?></h3>
                    <p class="text-text-secondary uppercase tracking-wider text-xs font-bold">Commentaires Totaux</p>
                </div>
                <div class="glass-card p-6 text-center border-t-4 border-red-500">
                    <h3 class="text-4xl font-black text-red-500 mb-2"><?php echo number_format($total_likes); ?></h3>
                    <p class="text-text-secondary uppercase tracking-wider text-xs font-bold">J'aime Totaux</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Content Breakdown -->
                <div class="glass-card p-8">
                    <h4 class="text-xl font-bold mb-8 flex items-center">
                        <i class="fas fa-chart-pie mr-3 text-secondary"></i>
                        Répartition des Expériences
                    </h4>
                    <div class="space-y-6">
                        <?php 
                        $exp_types = [
                            'positive' => ['label' => 'Positive', 'color' => 'bg-green-500', 'icon' => 'fa-smile'],
                            'negative' => ['label' => 'Négative', 'color' => 'bg-red-500', 'icon' => 'fa-frown'],
                            'suggestion' => ['label' => 'Suggestions', 'color' => 'bg-blue-500', 'icon' => 'fa-lightbulb']
                        ];
                        
                        foreach ($exp_types as $key => $info):
                            $count = $types[$key] ?? 0;
                            $perc = $total_experiences > 0 ? ($count / $total_experiences) * 100 : 0;
                        ?>
                        <div>
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-semibold flex items-center">
                                    <i class="fas <?php echo $info['icon']; ?> mr-2 opacity-50"></i>
                                    <?php echo $info['label']; ?>
                                </span>
                                <span class="text-sm font-bold"><?php echo $count; ?> (<?php echo round($perc); ?>%)</span>
                            </div>
                            <div class="w-100 bg-white/5 rounded-full h-2">
                                <div class="<?php echo $info['color']; ?> h-2 rounded-full" style="width: <?php echo $perc; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Latest Growth -->
                <div class="glass-card p-8">
                    <h4 class="text-xl font-bold mb-8 flex items-center">
                        <i class="fas fa-history mr-3 text-accent"></i>
                        Volume de Contenu Récent
                    </h4>
                    <div class="flex flex-col justify-center items-center h-48 opacity-50 italic">
                        <i class="fas fa-chart-line text-5xl mb-4"></i>
                        <p>Suivi d'activité en temps réel actif</p>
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
