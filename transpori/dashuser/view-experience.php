<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\view-experience.php
session_start();
require_once 'database.php';

if (!isset($_GET['id'])) {
    header('Location: index.php');
    exit;
}

$is_logged_in = isset($_SESSION['user_id']);
$id = (int)$_GET['id'];

// Fetch experience
$stmt = $conn->prepare("
    SELECT e.*, m.first_name, m.last_name, c.name as category_name
    FROM experiences e 
    JOIN members m ON e.member_id = m.id 
    LEFT JOIN categories c ON e.category_id = c.id 
    WHERE e.id = ? AND (e.is_public = TRUE OR e.member_id = ?)
");
$stmt->execute([$id, $_SESSION['user_id'] ?? 0]);
$experience = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$experience) {
    header('Location: index.php');
    exit;
}

// Fetch comments
$stmt = $conn->prepare("
    SELECT c.*, m.first_name, m.last_name 
    FROM comments c 
    JOIN members m ON c.member_id = m.id 
    WHERE c.parent_type = 'experience' AND c.parent_id = ? AND c.is_approved = TRUE
    ORDER BY c.created_at DESC
");
$stmt->execute([$id]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($experience['title']); ?> | Transpori</title>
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
                    <li><a href="index.php" class="nav-link">Accueil</a></li>
                    <li><a href="my-experiences.php" class="nav-link">Mes Expériences</a></li>
                    <li><a href="share.php" class="nav-link">Partager Expérience</a></li>
                    <li><a href="events.php" class="nav-link">Événements</a></li>
                    <li><a href="tips.php" class="nav-link">Articles</a></li>
                    <li><a href="emergency.php" class="nav-link">Contacts d'Urgence</a></li>
                </ul>
                <div class="auth-buttons">
                    <?php if ($is_logged_in): ?>
                        <a href="profile.php" class="profile-btn">
                            <div class="profile-avatar">
                                <?php echo substr($_SESSION['user_name'], 0, 2); ?>
                            </div>
                            <span><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                        </a>
                        <a href="logout.php" class="btn btn-outline">Déconnexion</a>
                    <?php else: ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=login" class="btn btn-outline">Connexion</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="max-w-4xl mx-auto">
            <a href="index.php" class="inline-flex items-center text-primary hover:underline mb-8">
                <i class="fas fa-arrow-left mr-2"></i> Retour au Flux
            </a>

            <div class="glass-card p-10">
                <div class="flex items-center mb-6">
                    <span class="status-badge status-<?php echo htmlspecialchars($experience['experience_type']); ?> mr-4">
                        <?php echo htmlspecialchars($experience['experience_type']); ?>
                    </span>
                    <span class="text-text-secondary text-sm">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        <?php echo date('M d, Y', strtotime($experience['created_at'])); ?>
                    </span>
                </div>

                <h1 class="text-4xl font-extrabold mb-6"><?php echo htmlspecialchars($experience['title']); ?></h1>
                
                <div class="flex items-center mb-8 pb-8 border-b border-white/10">
                    <div class="w-12 h-12 rounded-full bg-primary/20 flex items-center justify-center mr-4 font-bold text-primary">
                        <?php echo substr($experience['first_name'], 0, 1) . substr($experience['last_name'], 0, 1); ?>
                    </div>
                    <div>
                        <div class="font-bold text-lg"><?php echo htmlspecialchars($experience['first_name'] . ' ' . $experience['last_name']); ?></div>
                        <div class="text-sm text-text-secondary">Membre de la Communauté</div>
                    </div>
                </div>

                <div class="text-xl text-text leading-relaxed mb-8">
                    <?php echo nl2br(htmlspecialchars($experience['content'])); ?>
                </div>

                <?php if (!empty($experience['location'])): ?>
                <div class="flex items-center text-text-secondary mb-10">
                    <i class="fas fa-map-marker-alt mr-2 text-red-500"></i>
                    <span><?php echo htmlspecialchars($experience['location']); ?></span>
                </div>
                <?php endif; ?>

                <div class="flex items-center gap-6">
                    <button class="action-btn like-btn flex items-center gap-2 px-6 py-3 rounded-xl bg-white/5 hover:bg-white/10 transition" data-id="<?php echo $experience['id']; ?>">
                        <i class="fas fa-thumbs-up"></i>
                        <span id="like-count"><?php echo $experience['likes_count']; ?> J'aime</span>
                    </button>
                    <div class="text-text-secondary">
                        <i class="fas fa-comments mr-2"></i>
                        <?php echo count($comments); ?> commentaires
                    </div>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="mt-12">
                <h2 class="text-2xl font-bold mb-8">Commentaires</h2>

                <?php if ($is_logged_in): ?>
                    <div class="glass-card mb-8">
                        <form id="comment-form" class="space-y-4">
                            <input type="hidden" name="experience_id" value="<?php echo $experience['id']; ?>">
                            <textarea name="comment" placeholder="Ajouter un commentaire..." 
                                      class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition min-h-[120px]"></textarea>
                            <button type="submit" class="btn w-full">Publier le Commentaire</button>
                        </form>
                    </div>
                <?php endif; ?>

                <div class="space-y-6">
                    <?php if (empty($comments)): ?>
                        <p class="text-center text-text-secondary opacity-50 py-8">Aucun commentaire pour l'instant.</p>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <div class="glass-card p-6">
                                <div class="flex items-center mb-4">
                                    <div class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center mr-3 font-bold">
                                        <?php echo substr($comment['first_name'], 0, 1) . substr($comment['last_name'], 0, 1); ?>
                                    </div>
                                    <div class="font-bold"><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?></div>
                                    <div class="ml-auto text-xs opacity-50"><?php echo date('M d, Y', strtotime($comment['created_at'])); ?></div>
                                </div>
                                <p class="text-text-secondary"><?php echo nl2br(htmlspecialchars($comment['content'])); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <script>
    // AJAX for likes
    document.querySelector('.like-btn').addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        const likeBtn = this;
        
        fetch('ajax/like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, type: 'experience' })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('like-count').textContent = data.newCount + ' J\'aime';
                likeBtn.querySelector('i').classList.toggle('text-primary');
            }
        });
    });

    // AJAX for comments
    const commentForm = document.getElementById('comment-form');
    if (commentForm) {
        commentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('parent_type', 'experience');
            formData.append('parent_id', formData.get('experience_id'));

            fetch('ajax/add_comment_v2.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.error);
                }
            });
        });
    }
    </script>
</body>
</html>
