<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Connect to Database
$db_path = __DIR__ . '/../dashuser/database.php';
if (file_exists($db_path)) {
    require_once $db_path;
} else {
    // Fallback if file not found (shouldn't happen based on known structure)
    die("Database connection file not found at $db_path");
}

$is_logged_in = isset($_SESSION['user_id']);
$user_name = $_SESSION['user_name'] ?? '';

// Fetch Emergency Contacts
try {
    $stmt = $conn->prepare("SELECT * FROM emergency_contacts WHERE is_active = 1 ORDER BY id ASC");
    $stmt->execute();
    $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $contacts = [];
}

// Fetch Latest Articles (Resources)
try {
    $stmt = $conn->prepare("
        SELECT a.*, c.name as category_name, c.icon_class 
        FROM articles a 
        LEFT JOIN categories c ON a.category_id = c.id 
        WHERE a.status = 'published' 
        ORDER BY a.published_at DESC LIMIT 3
    ");
    $stmt->execute();
    $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $articles = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transpori | Système de Reporting de Sécurité des Transports</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/PFA/transpori/home/css/transpori css.css">
</head>
<body>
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
                    <?php if ($is_logged_in): ?>
                        <!-- Logged In Navigation -->
                        <li><a href="/PFA/transpori/dashuser/index.php" class="nav-link">Accueil</a></li>
                        <li><a href="/PFA/transpori/dashuser/my-experiences.php" class="nav-link">Mes Expériences</a></li>
                        <li><a href="/PFA/transpori/dashuser/share.php" class="nav-link">Partager Expérience</a></li>
                        <li><a href="/PFA/transpori/dashuser/tips.php" class="nav-link">Articles</a></li>
                        <li><a href="/PFA/transpori/dashuser/emergency.php" class="nav-link">Contacts d'Urgence</a></li>
                    <?php else: ?>
                        <!-- Logged Out Navigation -->
                        <li><a href="#home" class="nav-link scroll-link">Accueil</a></li>
                        <li><a href="#about" class="nav-link scroll-link">À Propos</a></li>
                        <li><a href="#services" class="nav-link scroll-link">Services</a></li>
                        <li><a href="#articles" class="nav-link scroll-link">Articles</a></li>
                        <li><a href="#contact" class="nav-link scroll-link">Contact</a></li>
                    <?php endif; ?>
                </ul>
                <div class="auth-buttons">
                    <?php if ($is_logged_in): ?>
                        <!-- Profile and Logout buttons -->
                        <a href="#" class="profile-btn">
                            <div class="profile-avatar">
                                <?php echo substr($user_name, 0, 2); ?>
                            </div>
                            <span><?php echo htmlspecialchars(explode(' ', $user_name)[0]); ?></span>
                        </a>
                        <a href="/PFA/transpori/dashuser/logout.php" class="btn btn-outline">Déconnexion</a>
                    <?php else: ?>
                        <!-- Login/Signup buttons -->
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=login" class="btn btn-outline">Se Connecter</a>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=signup" class="btn">S'inscrire</a>
                    <?php endif; ?>
                </div>
                <button class="hamburger">
                    <i class="fas fa-bars"></i>
                </button>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section id="home" class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Des Transports Sûrs pour <span style="color: var(--primary);">Tous</span></h1>
                <p>Transpori est une plateforme communautaire pour signaler les incidents de sécurité, partager des expériences et accéder à des ressources pour rendre les transports publics plus sûrs en Tunisie.</p>
                <div class="hero-btns">
                    <?php if ($is_logged_in): ?>
                        <a href="/PFA/transpori/dashuser/share.php" class="btn">Partager une Expérience</a>
                        <a href="/PFA/transpori/dashuser/tips.php" class="btn btn-outline">Voir les Conseils de Sécurité</a>
                    <?php else: ?>
                        <a href="#services" class="btn scroll-link">Signaler un Incident</a>
                        <a href="#articles" class="btn btn-outline scroll-link">Voir les Ressources</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Emergency & Transport Information (Dynamic) -->
    <?php
    $emergency_services = [];
    $transport_info = [];
    foreach ($contacts as $contact) {
        if ($contact['category'] === 'transport') {
            $transport_info[] = $contact;
        } else {
            $emergency_services[] = $contact;
        }
    }
    ?>

    <section class="emergency-contacts">
        <div class="container">
            <?php if (!empty($emergency_services)): ?>
                <div class="section-title">
                    <h2>Services d'Urgence</h2>
                </div>
                <div class="emergency-grid mb-12">
                    <?php foreach ($emergency_services as $contact): ?>
                    <div class="emergency-card">
                        <div class="emergency-icon">
                            <?php 
                                $icon = 'fas fa-phone-alt';
                                if ($contact['category'] == 'green_line') $icon = 'fas fa-shield-alt';
                            ?>
                            <i class="<?php echo $icon; ?>"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($contact['name']); ?></h3>
                        <div class="emergency-number"><?php echo htmlspecialchars($contact['phone_number']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($transport_info)): ?>
                <div class="section-title mt-16">
                    <h2>Informations de Transport</h2>
                </div>
                <div class="emergency-grid">
                    <?php foreach ($transport_info as $contact): ?>
                    <div class="emergency-card transport-info-card">
                        <div class="emergency-icon">
                            <i class="fas fa-bus"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($contact['name']); ?></h3>
                        <div class="emergency-number"><?php echo htmlspecialchars($contact['phone_number']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if (empty($contacts)): ?>
                <p style="text-align:center; width:100%;">Aucune information disponible pour le moment.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- About Section -->
    <section id="about" class="about">
        <div class="container">
            <div class="section-title">
                <h2>À Propos de Transpori</h2>
            </div>
            <div class="about-content">
                <div class="about-text">
                    <h2>Rendre les Transports Plus Sûrs, Ensemble</h2>
                    <p>Transpori est un système de signalement de sécurité des transports conçu pour responsabiliser les citoyens, améliorer les normes de sécurité et créer une responsabilité dans le système de transport public tunisien.</p>
                    <p>Notre plateforme permet aux utilisateurs de signaler des incidents, de partager des expériences, d'accéder aux contacts d'urgence et de rester informés sur la sécurité des transports grâce à des ressources éducatives et à l'engagement communautaire.</p>
                    <?php if (!$is_logged_in): ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=signup" class="btn">Rejoindre Notre Communauté</a>
                    <?php endif; ?>
                </div>
                <div class="about-image">
                    <div class="placeholder-image">
                        <i class="fas fa-bus"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section id="services">
        <div class="container">
            <div class="section-title">
                <h2>Nos Services</h2>
            </div>
            <div class="services-grid">
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h3>Signalement d'Incidents</h3>
                    <p>Signalez les incidents de sécurité et les cas de harcèlement dans les transports publics grâce à notre système sécurisé et anonyme.</p>
                    <?php if ($is_logged_in): ?>
                        <a href="/PFA/transpori/dashuser/share.php" class="btn">Signaler Maintenant</a>
                    <?php else: ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=signup" class="btn">Signaler Maintenant</a>
                    <?php endif; ?>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3>Partager des Expériences</h3>
                    <p>Partagez vos expériences positives et négatives de transport pour aider les autres et favoriser les améliorations.</p>
                    <?php if ($is_logged_in): ?>
                        <a href="/PFA/transpori/dashuser/share.php" class="btn">Partager une Expérience</a>
                    <?php else: ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=signup" class="btn">Partager une Expérience</a>
                    <?php endif; ?>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-chart-bar"></i>
                    </div>
                    <h3>Statistiques de Sécurité</h3>
                    <p>Consultez les statistiques et tendances sur les problèmes de sécurité des transports pour rester informé des défis actuels.</p>
                    <?php if ($is_logged_in): ?>
                        <a href="/PFA/transpori/dashuser/index.php" class="btn">Voir les Statistiques</a>
                    <?php else: ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=signup" class="btn">Voir les Statistiques</a>
                    <?php endif; ?>
                </div>
                <div class="service-card">
                    <div class="service-icon">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h3>Événements Communautaires</h3>
                    <p>Participez aux événements communautaires et aux campagnes de sensibilisation pour promouvoir la sécurité des transports.</p>
                    <?php if ($is_logged_in): ?>
                        <a href="/PFA/transpori/dashuser/index.php" class="btn">Voir les Événements</a>
                    <?php else: ?>
                        <a href="/PFA/transpori/login...signup/logsign.php?tab=signup" class="btn">Voir les Événements</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- Articles Section (Dynamic) -->
    <section id="articles" class="articles">
        <div class="container">
            <div class="section-title">
                <h2>Ressources de Sécurité</h2>
            </div>
            <div class="articles-grid">
                <?php if (!empty($articles)): ?>
                    <?php foreach ($articles as $article): ?>
                    <div class="article-card" onclick="window.location.href='/PFA/transpori/dashuser/article.php?slug=<?php echo $article['slug']; ?>'" style="cursor:pointer;">
                        <div class="article-image" style="background: var(--light-bg); display: flex; align-items: center; justify-center; overflow: hidden;">
                            <?php if ($article['media_type'] === 'image' && !empty($article['media_url'])): ?>
                                <img src="<?php echo htmlspecialchars($article['media_url']); ?>" alt="<?php echo htmlspecialchars($article['title']); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="<?php echo $article['icon_class'] ?? 'fas fa-shield-alt'; ?>" style="font-size: 3rem; color: var(--primary);"></i>
                            <?php endif; ?>
                        </div>
                        <div class="article-content">
                            <h3><?php echo htmlspecialchars($article['title']); ?></h3>
                            <p><?php echo htmlspecialchars(substr($article['excerpt'] ?? strip_tags($article['content']), 0, 100)) . '...'; ?></p>
                            <div class="article-meta">
                                <span><i class="far fa-calendar"></i> <?php echo date('M d, Y', strtotime($article['published_at'] ?? $article['created_at'])); ?></span>
                                <span><i class="far fa-eye"></i> <?php echo $article['views_count'] ?? 0; ?> vues</span>
                            </div>
                            <a href="/PFA/transpori/dashuser/article.php?slug=<?php echo $article['slug']; ?>" class="btn btn-outline">Lire la Suite</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align:center; width:100%;">Aucun article publié pour le moment.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section id="contact">
        <div class="container">
            <div class="section-title">
                <h2>Contactez-Nous</h2>
            </div>
            <div class="contact-content">
                <div class="contact-info">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h3>Localisation</h3>
                            <p>Tunis, Tunisie</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div>
                            <h3>Email</h3>
                            <p>contact@transpori.tn</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div>
                            <h3>Téléphone</h3>
                            <p>+216 12 345 678</p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <h3>Heures de Travail</h3>
                            <p>Lundi - Vendredi: 9:00 - 17:00</p>
                        </div>
                    </div>
                </div>
                <div class="contact-form">
                    <form>
                        <input type="text" placeholder="Votre Nom" required>
                        <input type="email" placeholder="Votre Email" required>
                        <select required>
                            <option value="" disabled selected>Sélectionnez le Type de Demande</option>
                            <option value="report">Signaler un Incident</option>
                            <option value="experience">Partager une Expérience</option>
                            <option value="suggestion">Suggestion</option>
                            <option value="general">Demande Générale</option>
                        </select>
                        <textarea placeholder="Votre Message" required></textarea>
                        <button type="submit" class="btn">Envoyer le Message</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Extra Fun Section -->
    <section class="extra-fun" style="text-align: center; padding: 40px 0; background-color: var(--light-bg);">
        <div class="container" style="display: flex; justify-content: center; gap: 20px; flex-wrap: wrap;">
            <a href="/PFA/transpori/home/survey.php" class="btn btn-primary" style="font-size: 1.1rem; padding: 12px 30px; background-color: var(--secondary); border-color: var(--secondary);">
                <i class="fas fa-file-contract" style="margin-right: 8px;"></i> Formulaire de Rapport de Sécurité
            </a>
            <a href="https://html5.gamedistribution.com/7ccd2c9dd90e415c9c62bf63ccc8c420/?gd_sdk_referrer_url=https://gamedistribution.com/games/train-snake/" target="_blank" class="btn btn-outline" style="font-size: 1.1rem; padding: 12px 30px;">
                <i class="fas fa-gamepad" style="margin-right: 8px;"></i> Si vous vous ennuyez, voici un supplément
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>Transpori</h3>
                    <p>Rendre les transports publics plus sûrs grâce au signalement communautaire, à l'éducation et au plaidoyer.</p>
                </div>
                <div class="footer-column">
                    <h3>Liens Rapides</h3>
                    <ul class="footer-links">
                        <li><a href="#home" class="scroll-link">Accueil</a></li>
                        <li><a href="#about" class="scroll-link">À Propos de Nous</a></li>
                        <li><a href="#services" class="scroll-link">Signaler Incident</a></li>
                        <li><a href="#articles" class="scroll-link">Ressources</a></li>
                        <li><a href="#contact" class="scroll-link">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Services</h3>
                    <ul class="footer-links">
                        <li><a href="#services" class="scroll-link">Signalement d'Incidents</a></li>
                        <li><a href="#services" class="scroll-link">Partage d'Expérience</a></li>
                        <li><a href="#services" class="scroll-link">Statistiques de Sécurité</a></li>
                        <li><a href="#articles" class="scroll-link">Ressources Éducatives</a></li>
                        <li><a href="#services" class="scroll-link">Événements Communautaires</a></li>
                    </ul>
                </div>
                <div class="footer-column">
                    <h3>Newsletter</h3>
                    <p>Abonnez-vous à notre newsletter pour les mises à jour de sécurité et les nouvelles des transports.</p>
                    <form>
                        <input type="email" placeholder="Votre Email" style="width: 100%; padding: 10px; margin-bottom: 10px; border-radius: 5px; border: none;">
                        <button type="submit" class="btn" style="width: 100%;">S'abonner</button>
                    </form>
                </div>
            </div>
            <p class="copyright">&copy; 2025 Transpori. Tous Droits Réservés. | Système de Signalement de Sécurité des Transports</p>
        </div>
    </footer>

    <script src="/PFA/transpori/home/javascript/transpori javascript.js"></script>
</body>
</html>