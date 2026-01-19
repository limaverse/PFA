<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\article.php
session_start();
require_once 'database.php';

$is_logged_in = isset($_SESSION['user_id']);
$slug = $_GET['slug'] ?? '';

if (empty($slug)) {
    header('Location: tips.php');
    exit;
}

// Fetch article
$stmt = $conn->prepare("
    SELECT a.*, c.name as category_name, c.icon_class 
    FROM articles a 
    JOIN categories c ON a.category_id = c.id 
    WHERE a.slug = ? AND a.status = 'published'
");
$stmt->execute([$slug]);
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    header('Location: tips.php');
    exit;
}

// Format YouTube URL
function getYoutubeEmbedUrl($url) {
    $shortUrlRegex = '/youtu.be\/([a-zA-Z0-9_-]+)\??/i';
    $longUrlRegex = '/youtube.com\/((?:embed)|(?:watch))((?:\?v=)|(?:\/))([a-zA-Z0-9_-]+)/i';

    if (preg_match($shortUrlRegex, $url, $matches)) {
        $youtube_id = $matches[1];
    } else if (preg_match($longUrlRegex, $url, $matches)) {
        $youtube_id = $matches[3];
    } else {
        return $url;
    }
    return 'https://www.youtube.com/embed/' . $youtube_id;
}

// Update views
$conn->prepare("UPDATE articles SET views_count = views_count + 1 WHERE id = ?")->execute([$article['id']]);

// Fetch comments
$stmt = $conn->prepare("
    SELECT c.*, m.first_name, m.last_name 
    FROM comments c 
    JOIN members m ON c.member_id = m.id 
    WHERE c.parent_type = 'article' AND c.parent_id = ? AND c.is_approved = TRUE
    ORDER BY c.created_at DESC
");
$stmt->execute([$article['id']]);
$comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['title']); ?> | Transpori</title>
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
                    <li><a href="/PFA/transpori/home/transpori.php" class="nav-link">Home</a></li>
                    <?php if ($is_logged_in): ?>
                        <li><a href="my-experiences.php" class="nav-link">My Experiences</a></li>
                        <li><a href="share.php" class="nav-link">Share Experience</a></li>
                    <?php endif; ?>
                    <li><a href="events.php" class="nav-link">Events</a></li>
                    <li><a href="tips.php" class="nav-link active">Articles</a></li>
                    <li><a href="emergency.php" class="nav-link">Emergency Contacts</a></li>
                </ul>
                <div class="auth-buttons">
                    <?php if ($is_logged_in): ?>
                        <a href="profile.php" class="profile-btn">
                            <div class="profile-avatar">
                                <?php echo substr($_SESSION['user_name'], 0, 2); ?>
                            </div>
                            <span><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                        </a>
                        <a href="logout.php" class="btn btn-outline">Logout</a>
                    <?php else: ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=login" class="btn btn-outline">Login</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="max-w-4xl mx-auto">
            <a href="tips.php" class="inline-flex items-center text-primary hover:underline mb-8">
                <i class="fas fa-arrow-left mr-2"></i> Back to Articles
            </a>

            <div class="glass-card p-10">
                <div class="flex items-center mb-6">
                    <span class="px-3 py-1 rounded-full bg-primary/20 text-primary text-xs font-bold uppercase tracking-wider">
                        <?php echo htmlspecialchars($article['category_name']); ?>
                    </span>
                    <span class="text-text-secondary text-sm ml-4">
                        <i class="fas fa-calendar-alt mr-1"></i>
                        <?php echo date('M d, Y', strtotime($article['published_at'] ?? $article['created_at'])); ?>
                    </span>
                    <span class="text-text-secondary text-sm ml-4">
                        <i class="fas fa-eye mr-1"></i>
                        <?php echo $article['views_count']; ?> views
                    </span>
                </div>

                <h1 class="text-4xl font-extrabold mb-8 leading-tight"><?php echo htmlspecialchars($article['title']); ?></h1>
                
                <?php if ($article['media_type'] !== 'none' && !empty($article['media_url'])): ?>
                <div class="article-media mb-8 rounded-2xl overflow-hidden border border-white/10 shadow-2xl">
                    <?php if ($article['media_type'] === 'image'): ?>
                        <img src="<?php echo htmlspecialchars($article['media_url']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" class="w-full h-auto object-cover">
                    <?php elseif ($article['media_type'] === 'video'): ?>
                        <video controls class="w-full">
                            <source src="<?php echo htmlspecialchars($article['media_url']); ?>" type="video/mp4">
                            Your browser does not support the video tag.
                        </video>
                    <?php elseif ($article['media_type'] === 'youtube'): ?>
                        <div class="aspect-video">
                            <iframe src="<?php echo getYoutubeEmbedUrl($article['media_url']); ?>" 
                                    class="w-full h-full" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen></iframe>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="prose prose-invert max-w-none text-lg text-text-secondary leading-relaxed">
                    <?php echo nl2br($article['content']); ?>
                </div>

                <div class="mt-12 pt-8 border-t border-white/10 flex flex-wrap items-center gap-6">
                    <button class="action-btn like-btn flex items-center gap-2 px-6 py-3 rounded-xl bg-white/5 hover:bg-white/10 transition" data-id="<?php echo $article['id']; ?>">
                        <i class="fas fa-thumbs-up"></i>
                        <span id="like-count"><?php echo $article['likes_count']; ?> likes</span>
                    </button>

                    <?php if (!empty($article['external_link'])): ?>
                        <a href="<?php echo htmlspecialchars($article['external_link']); ?>" target="_blank" 
                           class="flex items-center gap-2 px-6 py-3 rounded-xl bg-secondary/20 hover:bg-secondary/30 text-secondary border border-secondary/30 transition">
                            <i class="fas fa-external-link-alt"></i>
                            <span>External Resource</span>
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="mt-12">
                <h2 class="text-2xl font-bold mb-8 flex items-center">
                    <i class="fas fa-comments mr-3 text-secondary"></i>
                    Comments (<?php echo count($comments); ?>)
                </h2>

                <?php if ($is_logged_in): ?>
                    <div class="glass-card mb-8">
                        <form id="comment-form" class="space-y-4">
                            <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                            <textarea name="comment" placeholder="Share your thoughts..." 
                                      class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition min-h-[120px]"></textarea>
                            <button type="submit" class="btn w-full">Post Comment</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="glass-card text-center py-8 mb-8">
                        <p class="text-text-secondary mb-4">You must be logged in to comment.</p>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=login" class="btn btn-outline inline-block">Login to Comment</a>
                    </div>
                <?php endif; ?>

                <div class="space-y-6">
                    <?php if (empty($comments)): ?>
                        <p class="text-center text-text-secondary opacity-50 py-8">No comments yet. Be the first to say something!</p>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <div class="glass-card p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 rounded-full bg-gradient-to-r from-blue-500 to-purple-500 flex items-center justify-center mr-3 font-bold">
                                            <?php echo substr($comment['first_name'], 0, 1) . substr($comment['last_name'], 0, 1); ?>
                                        </div>
                                        <div>
                                            <div class="font-bold"><?php echo htmlspecialchars($comment['first_name'] . ' ' . $comment['last_name']); ?></div>
                                            <div class="text-[10px] text-text-secondary opacity-60"><?php echo date('M d, Y', strtotime($comment['created_at'])); ?></div>
                                        </div>
                                    </div>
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
        const articleId = this.getAttribute('data-id');
        const likeBtn = this;
        
        fetch('ajax/like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: articleId, type: 'article' })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('like-count').textContent = data.newCount + ' likes';
                const icon = likeBtn.querySelector('i');
                icon.classList.toggle('text-primary');
            } else if (data.error === 'Invalid request' && !<?php echo $is_logged_in ? 'true' : 'false'; ?>) {
                alert('Please log in to like articles');
            }
        });
    });

    // AJAX for comments
    const commentForm = document.getElementById('comment-form');
    if (commentForm) {
        commentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('parent_type', 'article');
            formData.append('parent_id', formData.get('article_id'));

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
