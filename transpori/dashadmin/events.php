<?php
// C:\xampp\htdocs\PFA\transpori\dashadmin\events.php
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

$success_message = '';
$error_message = '';

// Handle Create Event
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $event_date = $_POST['event_date'];
    $event_time = $_POST['event_time'];
    $location = trim($_POST['location']);
    $image_url = trim($_POST['image_url']);
    
    if ($title && $event_date) {
        try {
            $stmt = $conn->prepare("INSERT INTO events (title, description, event_date, event_time, location, image_url, created_by, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$title, $description, $event_date, $event_time, $location, $image_url, $_SESSION['admin_id'] ?? 1]);
            $success_message = "Événement créé avec succès !";
        } catch (PDOException $e) {
            $error_message = "Erreur lors de la création de l'événement : " . $e->getMessage();
        }
    } else {
        $error_message = "Le Titre et la Date sont obligatoires.";
    }
}

// Handle Delete Event
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    try {
        $stmt = $conn->prepare("DELETE FROM events WHERE id = ?");
        $stmt->execute([$id]);
        $success_message = "Événement supprimé avec succès !";
    } catch (PDOException $e) {
        $error_message = "Erreur lors de la suppression de l'événement : " . $e->getMessage();
    }
}

// Fetch Events
$events = $conn->query("SELECT * FROM events ORDER BY event_date DESC")->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Transpori | Gestion des Événements</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
</head>
<body>
    
    <!-- Sidebar Toggle -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content">
        
        <div class="dashboard-header">
            <div>
                <h1 class="text-3xl font-extrabold">Gestion des Événements</h1>
                <p class="text-white/70">Créer et gérer les événements communautaires à venir</p>
            </div>
            <button onclick="document.getElementById('addEventModal').classList.remove('hidden')" class="btn bg-primary hover:bg-primary/80">
                <i class="fas fa-plus mr-2"></i> Ajouter un Événement
            </button>
        </div>

        <?php if ($success_message): ?>
        <div class="p-4 mb-6 rounded-lg bg-green-500/10 border border-green-500/20 text-green-400">
            <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($success_message); ?>
        </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
        <div class="p-4 mb-6 rounded-lg bg-red-500/10 border border-red-500/20 text-red-400">
            <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error_message); ?>
        </div>
        <?php endif; ?>

        <!-- Events List -->
        <div class="glass-card">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-white/10 text-white/70">
                            <th class="p-4">Événement</th>
                            <th class="p-4">Date et Heure</th>
                            <th class="p-4">Lieu</th>
                            <th class="p-4">Statut</th>
                            <th class="p-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($events)): ?>
                            <tr>
                                <td colspan="5" class="p-8 text-center text-white/50">Aucun événement trouvé.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($events as $event): ?>
                            <tr class="border-b border-white/5 hover:bg-white/5">
                                <td class="p-4 font-semibold"><?php echo htmlspecialchars($event['title']); ?></td>
                                <td class="p-4">
                                    <div class="text-sm"><?php echo date('M d, Y', strtotime($event['event_date'])); ?></div>
                                    <div class="text-xs text-white/50"><?php echo date('h:i A', strtotime($event['event_time'])); ?></div>
                                </td>
                                <td class="p-4 text-sm"><?php echo htmlspecialchars($event['location']); ?></td>
                                <td class="p-4">
                                    <?php if ($event['event_date'] >= date('Y-m-d')): ?>
                                        <span class="px-2 py-1 rounded text-xs bg-green-500/20 text-green-400">À Venir</span>
                                    <?php else: ?>
                                        <span class="px-2 py-1 rounded text-xs bg-gray-500/20 text-gray-400">Passé</span>
                                    <?php endif; ?>
                                </td>
                                <td class="p-4 text-right">
                                    <a href="?delete=<?php echo $event['id']; ?>" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet événement ?');" class="text-red-400 hover:text-red-300 ml-3" title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <!-- Add Event Modal -->
    <div id="addEventModal" class="fixed inset-0 bg-black/80 hidden items-center justify-center z-50 backdrop-blur-sm">
        <div class="bg-[#1e293b] border border-white/10 rounded-xl p-6 max-w-lg w-full m-4 shadow-2xl">
            <h2 class="text-2xl font-bold mb-6">Créer un Nouvel Événement</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create">
                
                <div class="mb-4">
                    <label class="block text-sm text-white/70 mb-1">Titre de l'Événement *</label>
                    <input type="text" name="title" required class="w-full bg-white/5 border border-white/10 rounded p-2 text-white focus:outline-none focus:border-primary">
                </div>

                <div class="grid grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm text-white/70 mb-1">Date *</label>
                        <input type="date" name="event_date" required class="w-full bg-white/5 border border-white/10 rounded p-2 text-white focus:outline-none focus:border-primary">
                    </div>
                    <div>
                        <label class="block text-sm text-white/70 mb-1">Heure</label>
                        <input type="time" name="event_time" class="w-full bg-white/5 border border-white/10 rounded p-2 text-white focus:outline-none focus:border-primary">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="block text-sm text-white/70 mb-1">Lieu</label>
                    <input type="text" name="location" class="w-full bg-white/5 border border-white/10 rounded p-2 text-white focus:outline-none focus:border-primary">
                </div>

                <div class="mb-4">
                    <label class="block text-sm text-white/70 mb-1">URL de l'Image (Optionnel)</label>
                    <input type="text" name="image_url" placeholder="https://..." class="w-full bg-white/5 border border-white/10 rounded p-2 text-white focus:outline-none focus:border-primary">
                </div>

                <div class="mb-6">
                    <label class="block text-sm text-white/70 mb-1">Description</label>
                    <textarea name="description" rows="3" class="w-full bg-white/5 border border-white/10 rounded p-2 text-white focus:outline-none focus:border-primary"></textarea>
                </div>

                <div class="flex justify-end gap-3">
                    <button type="button" onclick="document.getElementById('addEventModal').classList.add('hidden')" class="px-4 py-2 rounded border border-white/20 text-white/70 hover:bg-white/5">Annuler</button>
                    <button type="submit" class="px-4 py-2 rounded bg-primary hover:bg-primary/80 text-white font-semibold">Créer l'Événement</button>
                </div>
            </form>
        </div>
    </div>

    <script src="dashscript.js"></script>
    <script>
    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }
    </script>
</body>
</html>
