<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\events.php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /PFA/transpori/login...signup/logsign.php?tab=login');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

// GET UPCOMING EVENTS
$stmt = $conn->prepare("
    SELECT * FROM events 
    WHERE is_active = TRUE 
    AND event_date >= CURDATE() 
    ORDER BY event_date ASC, event_time ASC
");
$stmt->execute();
$events = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transpori | Événements</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/PFA/transpori/home/css/transpori css.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .logo-img {
            height: 40px;
            width: auto;
            object-fit: contain;
        }
        .event-card {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .event-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 12px 12px 0 0;
        }
        .event-date-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255, 255, 255, 0.9);
            color: #1e1b4b;
            padding: 0.5rem;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .event-details {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
    </style>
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
                    <li><a href="index.php" class="nav-link">Accueil</a></li>
                    <li><a href="my-experiences.php" class="nav-link">Mes Expériences</a></li>
                    <li><a href="share.php" class="nav-link">Partager Expérience</a></li>
                    <li><a href="events.php" class="nav-link active" style="color: #3b82f6;">Événements</a></li>
                    <li><a href="tips.php" class="nav-link">Articles</a></li>
                    <li><a href="emergency.php" class="nav-link">Contacts d'Urgence</a></li>
                </ul>
                <div class="auth-buttons">
                    <a href="profile.php" class="profile-btn">
                        <div class="profile-avatar">
                            <?php echo substr($_SESSION['user_name'] ?? 'User', 0, 2); ?>
                        </div>
                        <span><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'] ?? 'User')[0]); ?></span>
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
                <h1 class="text-3xl font-extrabold text-white">Événements à Venir</h1>
                <p class="text-text-secondary">Rejoignez les événements communautaires, ateliers et rencontres.</p>
            </div>
            <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): // Optional check if admins can add events here ?>
            <button class="btn">
                <i class="fas fa-plus mr-2"></i> Ajouter un Événement
            </button>
            <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (empty($events)): ?>
                <div class="col-span-full text-center py-12">
                    <div class="inline-block p-6 rounded-full bg-glass-bg mb-4">
                        <i class="fas fa-calendar-times text-4xl text-text-secondary"></i>
                    </div>
                    <h3 class="text-xl font-bold text-white mb-2">Aucun événement à venir</h3>
                    <p class="text-text-secondary">Revenez plus tard pour les rassemblements communautaires et les ateliers de sécurité.</p>
                </div>
            <?php else: ?>
                <?php foreach ($events as $event): ?>
                    <div class="post-card event-card relative overflow-hidden group">
                        <?php if (!empty($event['image_url'])): ?>
                            <img src="<?php echo htmlspecialchars($event['image_url']); ?>" alt="<?php echo htmlspecialchars($event['title']); ?>" class="event-image">
                        <?php else: ?>
                            <!-- Fallback gradient if no image -->
                            <div class="h-48 w-full bg-gradient-to-br from-blue-600 to-purple-600 flex items-center justify-center">
                                <i class="fas fa-calendar-day text-4xl text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>

                        <div class="event-date-badge">
                            <div class="text-sm uppercase tracking-wide"><?php echo date('M', strtotime($event['event_date'])); ?></div>
                            <div class="text-2xl font-bold leading-none"><?php echo date('d', strtotime($event['event_date'])); ?></div>
                        </div>

                        <div class="p-6 event-details">
                            <div class="flex items-center text-sm text-blue-400 mb-2">
                                <i class="fas fa-clock mr-2"></i>
                                <?php echo date('h:i A', strtotime($event['event_time'])); ?>
                            </div>
                            
                            <h3 class="text-xl font-bold text-white mb-2 group-hover:text-blue-400 transition-colors">
                                <?php echo htmlspecialchars($event['title']); ?>
                            </h3>
                            
                            <div class="text-gray-400 text-sm mb-4 flex items-start">
                                <i class="fas fa-map-marker-alt mr-2 mt-1 flex-shrink-0"></i>
                                <span><?php echo htmlspecialchars($event['location']); ?></span>
                            </div>

                            <p class="text-gray-300 text-sm mb-6 line-clamp-3 flex-grow">
                                <?php echo htmlspecialchars(substr($event['description'], 0, 150)) . (strlen($event['description']) > 150 ? '...' : ''); ?>
                            </p>

                            <div class="pt-4 border-t border-gray-700 mt-auto flex justify-between items-center">
                                <div class="text-xs text-gray-500">
                                    <?php if ($event['registered_participants'] > 0): ?>
                                        <i class="fas fa-users mr-1"></i> <?php echo $event['registered_participants']; ?> participants
                                    <?php endif; ?>
                                </div>
                                <button class="btn btn-sm" onclick="showEventDetails(<?php echo $event['id']; ?>)">
                                    Détails
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <!-- Event Details Modal (Reusing existing modal structure logic) -->
    <div id="event-modal" class="modal">
        <div class="modal-content">
            <div id="event-modal-body">
                <!-- Content injected via JS -->
            </div>
        </div>
    </div>

    <script src="/PFA/transpori/home/javascript/transpori javascript.js"></script>
    <script src="javascript/main.js"></script>
    <script>
        // Modal Logic
        const modal = document.getElementById('event-modal');
        
        // Close modal if clicked outside
        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }

        function closeEventModal() {
            modal.style.display = "none";
        }

        function showEventDetails(id) {
            modal.style.display = "flex";
            document.getElementById('event-modal-body').innerHTML = '<div class="loading-spinner"><i class="fas fa-spinner fa-spin"></i> Chargement...</div>';

            fetch('ajax/get_event.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const event = data.event;
                        const imageHtml = event.image_url ? 
                            `<img src="${event.image_url}" alt="${event.title}" class="w-full h-64 object-cover rounded-lg mb-4">` : '';

                        document.getElementById('event-modal-body').innerHTML = `
                            <div class="relative">
                                <button onclick="closeEventModal()" class="absolute top-0 right-0 text-gray-400 hover:text-white">
                                    <i class="fas fa-times text-xl"></i>
                                </button>
                                
                                ${imageHtml}
                                
                                <h2 class="text-2xl font-bold text-blue-400 mb-2">${event.title}</h2>
                                
                                <div class="flex flex-wrap gap-4 text-sm text-gray-300 mb-6">
                                    <div class="flex items-center">
                                        <i class="fas fa-calendar mr-2 text-blue-500"></i>
                                        ${event.formatted_date}
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-clock mr-2 text-blue-500"></i>
                                        ${event.formatted_time}
                                    </div>
                                    <div class="flex items-center">
                                        <i class="fas fa-map-marker-alt mr-2 text-blue-500"></i>
                                        ${event.location}
                                    </div>
                                </div>
                                
                                <div class="prose prose-invert max-w-none text-gray-300 leading-relaxed">
                                    ${event.description.replace(/\n/g, '<br>')}
                                </div>
                                
                                <div class="mt-8 flex justify-center">
                                    <button class="btn btn-primary px-8 py-3" onclick="alert('Fonctionnalité d\'inscription bientôt disponible !')">
                                        S'inscrire à l'Événement
                                    </button>
                                </div>
                            </div>
                        `;
                    } else {
                        document.getElementById('event-modal-body').innerHTML = '<p class="text-red-500">Erreur lors du chargement des détails de l\'événement.</p>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('event-modal-body').innerHTML = '<p class="text-red-500">Erreur lors du chargement des détails de l\'événement.</p>';
                });
        }
    </script>
</body>
</html>
