<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\tips.php
session_start();
require_once 'database.php';

$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? 'Guest';

// Fetch all published articles in the 'Conseils' category
try {
    $stmt = $conn->prepare("
        SELECT a.*, c.icon_class 
        FROM articles a 
        JOIN categories c ON a.category_id = c.id 
        WHERE c.name = 'Conseils' AND a.status = 'published'
        ORDER BY a.published_at DESC
    ");
    $stmt->execute();
    $tips = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $tips = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transpori | Conseils de Sécurité</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/PFA/transpori/home/css/transpori css.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="dashboard-page">
    <!-- Header -->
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
                    <li><a href="/PFA/transpori/home/transpori.php" class="nav-link">Accueil</a></li>
                    <?php if ($is_logged_in): ?>
                        <li><a href="my-experiences.php" class="nav-link">Mes Expériences</a></li>
                        <li><a href="share.php" class="nav-link">Partager Expérience</a></li>
                    <?php endif; ?>
                    <li><a href="events.php" class="nav-link">Événements</a></li>
                    <li><a href="tips.php" class="nav-link active" style="color: #3b82f6;">Articles</a></li>
                    <li><a href="emergency.php" class="nav-link">Contacts d'Urgence</a></li>
                </ul>
                <div class="auth-buttons">
                    <?php if ($is_logged_in): ?>
                        <a href="#" class="profile-btn">
                            <div class="profile-avatar">
                                <?php echo substr($user_name, 0, 2); ?>
                            </div>
                            <span><?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?></span>
                        </a>
                        <a href="logout.php" class="btn btn-outline">Déconnexion</a>
                    <?php else: ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=login" class="btn btn-outline">Connexion</a>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=signup" class="btn">S'inscrire</a>
                    <?php endif; ?>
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
                <h1 class="text-3xl font-extrabold">Conseils de Sécurité</h1>
                <p class="text-text-secondary">Restez en sécurité en utilisant les transports en commun</p>
            </div>
        </div>
        
        <div class="glass-card mb-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if (!empty($tips)): ?>
                    <?php foreach ($tips as $tip): ?>
                    <div class="flex flex-col p-4 rounded-lg bg-glass-bg border border-glass-border hover:border-primary transition group cursor-pointer" onclick="window.location.href='article.php?slug=<?php echo $tip['slug']; ?>'">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 rounded-lg bg-gradient-to-r from-primary to-secondary flex items-center justify-center mr-4">
                                <i class="<?php echo $tip['icon_class'] ?? 'fas fa-lightbulb'; ?> text-white text-xl"></i>
                            </div>
                            <h4 class="font-bold text-lg group-hover:text-primary transition">
                                <?php if ($tip['media_type'] !== 'none'): ?>
                                    <i class="fas <?php echo $tip['media_type'] === 'image' ? 'fa-image' : 'fa-play-circle'; ?> mr-1 text-secondary"></i>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($tip['title']); ?>
                            </h4>
                        </div>
                        <p class="text-text-secondary flex-grow mb-4"><?php echo htmlspecialchars($tip['excerpt'] ?? substr(strip_tags($tip['content']), 0, 100) . '...'); ?></p>
                        
                        <?php if (!empty($tip['external_link'])): ?>
                            <a href="<?php echo htmlspecialchars($tip['external_link']); ?>" target="_blank" class="mt-auto inline-flex items-center text-secondary hover:text-white transition text-xs font-bold uppercase tracking-wider" onclick="event.stopPropagation();">
                                <i class="fas fa-external-link-alt mr-2"></i> Ressource Externe
                            </a>
                        <?php else: ?>
                            <span class="mt-auto text-primary text-xs font-bold uppercase tracking-wider">Lire l'Article <i class="fas fa-arrow-right ml-1"></i></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Fallback items if database is empty - but user wanted dynamic, so I will show a message -->
                    <div class="col-span-full text-center py-8">
                        <p class="text-text-secondary mb-4">Aucun conseil spécifique publié par les administrateurs pour le moment. Voici quelques directives générales :</p>
                    </div>
                    
                    <!-- Keeping original items as fallback for now so the UI isn't empty if DB is fresh -->
                    <div class="flex flex-col p-4 rounded-lg bg-glass-bg border border-glass-border hover:border-primary transition">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 rounded-lg bg-gradient-to-r from-primary to-secondary flex items-center justify-center mr-4">
                                <i class="fas fa-eye text-white text-xl"></i>
                            </div>
                            <h4 class="font-bold text-lg">Restez Alerte</h4>
                        </div>
                        <p class="text-text-secondary flex-grow">Soyez toujours conscient de votre environnement lorsque vous utilisez les transports en commun.</p>
                    </div>
                    <div class="flex flex-col p-4 rounded-lg bg-glass-bg border border-glass-border hover:border-primary transition">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 rounded-lg bg-gradient-to-r from-primary to-secondary flex items-center justify-center mr-4">
                                <i class="fas fa-briefcase text-white text-xl"></i>
                            </div>
                            <h4 class="font-bold text-lg">Sécurisez vos Affaires</h4>
                        </div>
                        <p class="text-text-secondary flex-grow">Gardez vos sacs fermés et devant vous où vous pouvez les voir.</p>
                    </div>
                    <div class="flex flex-col p-4 rounded-lg bg-glass-bg border border-glass-border hover:border-primary transition">
                        <div class="flex items-center mb-4">
                            <div class="w-12 h-12 rounded-lg bg-gradient-to-r from-primary to-secondary flex items-center justify-center mr-4">
                                <i class="fas fa-door-open text-white text-xl"></i>
                            </div>
                            <h4 class="font-bold text-lg">Sorties de Secours</h4>
                        </div>
                        <p class="text-text-secondary flex-grow">Notez l'emplacement des sorties de secours lors de l'embarquement.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="glass-card">
                <h3 class="text-xl font-bold mb-4">Avant de Voyager</h3>
                <ul class="space-y-3">
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Planifiez votre itinéraire à l'avance en utilisant des applications fiables</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Partagez votre itinéraire avec votre famille ou vos amis</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Vérifiez les mises à jour des services et les retards potentiels</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Enregistrez les contacts d'urgence dans votre téléphone</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Chargez votre téléphone et votre batterie externe</span>
                    </li>
                </ul>
            </div>
            
            <div class="glass-card">
                <h3 class="text-xl font-bold mb-4">Pendant le Voyage</h3>
                <ul class="space-y-3">
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Asseyez-vous près du conducteur ou dans des zones bien éclairées</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Gardez vos objets de valeur en sécurité et hors de vue</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Faites confiance à votre instinct - si quelque chose ne va pas, déplacez-vous</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Notez les sorties de secours et l'emplacement des équipements</span>
                    </li>
                    <li class="flex items-start">
                        <i class="fas fa-check text-success mt-1 mr-3"></i>
                        <span class="text-text-secondary">Signalez toute activité suspecte aux autorités</span>
                    </li>
                </ul>
            </div>
        </div>

    </main>

    <script src="/PFA/transpori/home/javascript/transpori javascript.js"></script>
    <script src="javascript/main.js"></script>
</body>
</html>