<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\profile.php
session_start();
require_once 'database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: /PFA/transpori/login...signup/logsign.php?tab=login');
    exit();
}

$user_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Fetch current user data
$stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = $_POST['first_name'] ?? '';
    $last_name = $_POST['last_name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    try {
        // Update basic info
        $stmt = $conn->prepare("UPDATE members SET first_name = ?, last_name = ?, email = ?, phone = ? WHERE id = ?");
        $stmt->execute([$first_name, $last_name, $email, $phone, $user_id]);
        
        // Update session name
        $_SESSION['user_name'] = $first_name . ' ' . $last_name;
        
        // Handle password update if provided
        if (!empty($new_password)) {
            if ($new_password === $confirm_password) {
                $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE members SET password_hash = ? WHERE id = ?");
                $stmt->execute([$password_hash, $user_id]);
            } else {
                $error = "Les mots de passe ne correspondent pas.";
            }
        }
        
        if (empty($error)) {
            $success = "Profil mis à jour avec succès !";
            // Refresh local user data
            $stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        $error = "Erreur de mise à jour du profil : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transpori | Mon Profil</title>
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
                    <a href="profile.php" class="profile-btn active">
                        <div class="profile-avatar">
                            <?php echo substr($_SESSION['user_name'], 0, 2); ?>
                        </div>
                        <span><?php echo htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]); ?></span>
                    </a>
                    <a href="logout.php" class="btn btn-outline">Déconnexion</a>
                </div>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="dashboard-header mb-8">
            <div>
                <h1 class="text-3xl font-extrabold">Mon Profil</h1>
                <p class="text-text-secondary">Gérer vos informations personnelles et votre sécurité</p>
            </div>
        </div>

        <?php if ($success): ?>
            <div class="bg-green-500/20 text-green-400 p-4 rounded-xl border border-green-500/30 mb-6 flex items-center">
                <i class="fas fa-check-circle mr-3"></i> <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-500/20 text-red-400 p-4 rounded-xl border border-red-500/30 mb-6 flex items-center">
                <i class="fas fa-exclamation-circle mr-3"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Profile Info Form -->
            <div class="lg:col-span-2">
                <div class="glass-card">
                    <h2 class="text-xl font-bold mb-6 flex items-center">
                        <i class="fas fa-user-edit mr-3 text-primary"></i>
                        Modifier les Informations Personnelles
                    </h2>
                    <form action="" method="POST" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold mb-2 opacity-80">Prénom</label>
                                <input type="text" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required
                                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold mb-2 opacity-80">Nom</label>
                                <input type="text" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required
                                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition">
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2 opacity-80">Adresse Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required
                                   class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition">
                        </div>

                        <div>
                            <label class="block text-sm font-semibold mb-2 opacity-80">Numéro de Téléphone</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>"
                                   class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition">
                        </div>

                        <hr class="border-white/10 my-8">

                        <h3 class="text-lg font-bold mb-4 flex items-center">
                            <i class="fas fa-lock mr-3 text-secondary"></i>
                            Changer le Mot de Passe
                        </h3>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-semibold mb-2 opacity-80">Nouveau Mot de Passe</label>
                                <input type="password" name="new_password" placeholder="Laisser vide pour conserver l'actuel"
                                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition">
                            </div>
                            <div>
                                <label class="block text-sm font-semibold mb-2 opacity-80">Confirmer le Nouveau Mot de Passe</label>
                                <input type="password" name="confirm_password" placeholder="Confirmer le nouveau mot de passe"
                                       class="w-full bg-white/5 border border-white/10 rounded-xl px-4 py-3 focus:border-primary outline-none transition">
                            </div>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="btn w-full py-4 text-lg">Mettre à Jour le Profil</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Profile Sidebar -->
            <div>
                <div class="glass-card text-center py-12">
                    <div class="w-32 h-32 rounded-full bg-gradient-to-r from-primary to-secondary flex items-center justify-center mx-auto mb-6 border-4 border-white/10 shadow-2xl">
                        <span class="text-5xl font-black text-white"><?php echo substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1); ?></span>
                    </div>
                    <h2 class="text-2xl font-bold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h2>
                    <p class="text-text-secondary mb-8">Membre depuis <?php echo date('M Y', strtotime($user['created_at'])); ?></p>
                    
                    <div class="grid grid-cols-2 gap-4 text-center">
                        <div class="p-4 rounded-xl bg-white/5">
                            <span class="block text-2xl font-bold text-primary"><?php 
                                $stmt = $conn->prepare("SELECT COUNT(*) FROM experiences WHERE member_id = ?");
                                $stmt->execute([$user_id]);
                                echo $stmt->fetchColumn();
                            ?></span>
                            <span class="text-[10px] uppercase font-bold opacity-50">Publications</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white/5">
                            <span class="block text-2xl font-bold text-secondary"><?php 
                                $stmt = $conn->prepare("SELECT COUNT(*) FROM comments WHERE member_id = ?");
                                $stmt->execute([$user_id]);
                                echo $stmt->fetchColumn();
                            ?></span>
                            <span class="text-[10px] uppercase font-bold opacity-50">Commentaires</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="javascript/script.js"></script>
</body>
</html>
