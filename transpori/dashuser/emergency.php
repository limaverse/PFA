<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: /PFA/transpori/login...signup/logsign.php?tab=login');
    exit();
}

require_once 'database.php';

$user_name = $_SESSION['user_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transpori | Contacts d'Urgence</title>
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
                    <li><a href="my-experiences.php" class="nav-link">Mes Expériences</a></li>
                    <li><a href="share.php" class="nav-link">Partager Expérience</a></li>
                    <li><a href="events.php" class="nav-link">Événements</a></li>
                    <li><a href="tips.php" class="nav-link">Articles</a></li>
                    <li><a href="emergency.php" class="nav-link active" style="color: #3b82f6;">Contacts d'Urgence</a></li>
                </ul>
                <div class="auth-buttons">
                    <a href="profile.php" class="profile-btn">
                        <div class="profile-avatar">
                            <?php echo substr($user_name, 0, 2); ?>
                        </div>
                        <span><?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?></span>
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
                <h1 class="text-3xl font-extrabold">Contacts d'Urgence</h1>
                <p class="text-text-secondary">Numéros importants pour votre sécurité</p>
            </div>
        </div>
        
        <div class="glass-card mb-6">
            <?php
            // Fetch contacts grouped by category
            try {
                $categories_to_display = [
                    'emergency' => ['title' => 'Services d\'Urgence', 'icon' => 'fas fa-exclamation-triangle', 'color' => 'text-red-400'],
                    'green_line' => ['title' => 'Sécurité & Anti-Corruption', 'icon' => 'fas fa-shield-alt', 'color' => 'text-green-400'],
                    'transport' => ['title' => 'Informations de Transport', 'icon' => 'fas fa-bus', 'color' => 'text-blue-400']
                ];

                foreach ($categories_to_display as $cat_key => $cat_info):
                    $stmt = $conn->prepare("SELECT * FROM emergency_contacts WHERE category = ? AND is_active = 1");
                    $stmt->execute([$cat_key]);
                    $cat_contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (!empty($cat_contacts)):
            ?>
                <div class="mb-8 last:mb-0">
                    <h3 class="text-xl font-bold mb-4 flex items-center">
                        <i class="<?php echo $cat_info['icon']; ?> mr-2 <?php echo $cat_info['color']; ?>"></i>
                        <?php echo $cat_info['title']; ?>
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($cat_contacts as $contact): ?>
                        <div class="p-4 rounded-lg bg-glass-bg border border-glass-border">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h4 class="font-bold text-lg"><?php echo htmlspecialchars($contact['name']); ?></h4>
                                    <?php if ($cat_key == 'emergency'): ?>
                                        <span class="inline-block px-2 py-1 bg-red-500/20 text-red-400 text-xs font-bold rounded mt-1">URGENCE</span>
                                    <?php endif; ?>
                                </div>
                                <button class="text-primary hover:text-primary-dark transition" 
                                        onclick="copyToClipboard('<?php echo $contact['phone_number']; ?>')"
                                        title="Copier le numéro">
                                    <i class="fas fa-copy"></i>
                                </button>
                            </div>
                            
                            <div class="text-2xl font-bold text-primary mb-3"><?php echo htmlspecialchars($contact['phone_number']); ?></div>
                            
                            <p class="text-sm text-text-secondary"><?php echo htmlspecialchars($contact['description']); ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php 
                    endif;
                endforeach;
            } catch (PDOException $e) {
                echo '<p class="text-red-400">Erreur lors du chargement des contacts : ' . htmlspecialchars($e->getMessage()) . '</p>';
            }
            ?>
        </div>

    </main>

    <script>
    function copyToClipboard(text) {
        navigator.clipboard.writeText(text).then(function() {
            alert('Copié dans le presse-papier : ' + text);
        }, function(err) {
            alert('Échec de la copie : ' + err);
        });
    }
    </script>
    
    <script src="/PFA/transpori/home/javascript/transpori javascript.js"></script>
    <script src="javascript/main.js"></script>
</body>
</html>