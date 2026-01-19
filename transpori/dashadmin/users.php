<?php
// Start session first
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../auth.php');
    exit;
}

require_once __DIR__ . '/../dashuser/database.php';

// Handle user verification
if (isset($_GET['verify'])) {
    $user_id = $_GET['verify'];
    
    try {
        $stmt = $conn->prepare("UPDATE members SET is_verified = TRUE WHERE id = :id");
        $stmt->execute([':id' => $user_id]);
        
        $_SESSION['message'] = "Utilisateur vérifié avec succès";
        $_SESSION['message_type'] = "success";
    } catch(Exception $e) {
        $_SESSION['message'] = "Erreur lors de la vérification de l'utilisateur : " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
    
    header("Location: users.php");
    exit;
}

// Handle user status toggle
if (isset($_GET['toggle_status'])) {
    $user_id = $_GET['user_id'];
    
    try {
        // Get current status
        $stmt = $conn->prepare("SELECT is_active FROM members WHERE id = :id");
        $stmt->execute([':id' => $user_id]);
        $user = $stmt->fetch();
        
        if ($user) {
            $new_status = $user['is_active'] ? FALSE : TRUE;
            $stmt = $conn->prepare("UPDATE members SET is_active = :status WHERE id = :id");
            $stmt->execute([':status' => $new_status, ':id' => $user_id]);
            
            $status_text = $new_status ? "activé" : "désactivé";
            $_SESSION['message'] = "Utilisateur $status_text avec succès";
            $_SESSION['message_type'] = "success";
        }
    } catch(Exception $e) {
        $_SESSION['message'] = "Erreur lors de la mise à jour du statut de l'utilisateur : " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
    
    header("Location: users.php");
    exit;
}

// Handle delete user
if (isset($_GET['delete'])) {
    $user_id = $_GET['user_id'];
    
    try {
        $stmt = $conn->prepare("DELETE FROM members WHERE id = :id");
        $stmt->execute([':id' => $user_id]);
        
        $_SESSION['message'] = "Utilisateur supprimé avec succès";
        $_SESSION['message_type'] = "success";
    } catch(Exception $e) {
        $_SESSION['message'] = "Erreur lors de la suppression de l'utilisateur : " . $e->getMessage();
        $_SESSION['message_type'] = "error";
    }
    
    header("Location: users.php");
    exit;
}

// Get all users
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

$query = "SELECT * FROM members WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (first_name LIKE :search OR last_name LIKE :search OR email LIKE :search)";
    $params[':search'] = "%$search%";
}

if (!empty($status_filter)) {
    if ($status_filter == 'active') {
        $query .= " AND is_active = TRUE";
    } elseif ($status_filter == 'inactive') {
        $query .= " AND is_active = FALSE";
    } elseif ($status_filter == 'verified') {
        $query .= " AND is_verified = TRUE";
    } elseif ($status_filter == 'unverified') {
        $query .= " AND is_verified = FALSE";
    }
}

$query .= " ORDER BY created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs | Transpori Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
</head>
<body>
    
    <!-- Sidebar Toggle Button for Mobile -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Navigation -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content Area -->
    <main class="main-content">
        
        <!-- Header -->
        <div class="dashboard-header">
            <h1 class="text-3xl font-extrabold">Gestion des Utilisateurs</h1>
            <div class="flex items-center gap-4">
                <span class="text-white/70"><?php echo count($users); ?> utilisateurs</span>
                <a href="?export=csv" class="btn btn-sm">
                    <i class="fas fa-download mr-2"></i> Exporter
                </a>
            </div>
        </div>

        <!-- Message Display -->
        <?php if(isset($_SESSION['message'])): ?>
        <div class="glass-card p-4 mb-6 <?php echo $_SESSION['message_type'] == 'success' ? 'bg-green-500/20' : 'bg-red-500/20'; ?>">
            <div class="flex justify-between items-center">
                <span><?php echo $_SESSION['message']; ?></span>
                <button onclick="this.parentElement.parentElement.remove()" class="text-white/70 hover:text-white">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
        <?php 
            unset($_SESSION['message']);
            unset($_SESSION['message_type']);
        endif; 
        ?>

        <!-- Filters -->
        <div class="glass-card p-6 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-white/70 mb-2">Rechercher</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                           class="admin-input" placeholder="Rechercher des utilisateurs...">
                </div>
                <div>
                    <label class="block text-sm font-medium text-white/70 mb-2">Filtrer</label>
                    <select name="status" class="admin-select">
                        <option value="">Tous les Utilisateurs</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Actif</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactif</option>
                        <option value="verified" <?php echo $status_filter == 'verified' ? 'selected' : ''; ?>>Vérifié</option>
                        <option value="unverified" <?php echo $status_filter == 'unverified' ? 'selected' : ''; ?>>Non vérifié</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="btn flex-1">Filtrer</button>
                    <a href="users.php" class="btn btn-outline">Effacer</a>
                </div>
            </form>
        </div>

        <!-- User Statistics -->
        <?php
        $active_count = $conn->query("SELECT COUNT(*) FROM members WHERE is_active = TRUE")->fetchColumn();
        $verified_count = $conn->query("SELECT COUNT(*) FROM members WHERE is_verified = TRUE")->fetchColumn();
        $total_count = $conn->query("SELECT COUNT(*) FROM members")->fetchColumn();
        ?>
        <div class="grid grid-cols-3 gap-4 mb-6">
            <div class="glass-card p-4 text-center">
                <div class="text-2xl font-bold text-green-500 mb-1"><?php echo $active_count; ?></div>
                <div class="text-sm text-white/70">Utilisateurs Actifs</div>
            </div>
            <div class="glass-card p-4 text-center">
                <div class="text-2xl font-bold text-blue-500 mb-1"><?php echo $verified_count; ?></div>
                <div class="text-sm text-white/70">Vérifié</div>
            </div>
            <div class="glass-card p-4 text-center">
                <div class="text-2xl font-bold text-primary mb-1"><?php echo $total_count; ?></div>
                <div class="text-sm text-white/70">Utilisateurs Total</div>
            </div>
        </div>

        <!-- Users Table -->
        <div class="glass-card p-0">
            <div class="overflow-x-auto">
                <table class="glass-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Rejoint le</th>
                            <th>Statut</th>
                            <th>Vérifié</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td class="font-mono"><?php echo $user['id']; ?></td>
                            <td>
                                <div class="font-semibold"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></div>
                                <div class="text-xs text-white/50">ID: <?php echo $user['id']; ?></div>
                            </td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <?php if($user['is_active']): ?>
                                <span class="status-badge status-active">Actif</span>
                                <?php else: ?>
                                <span class="status-badge status-inactive">Inactif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if($user['is_verified']): ?>
                                <span class="status-badge status-verified">Vérifié</span>
                                <?php else: ?>
                                <span class="status-badge status-unverified">Non vérifié</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="flex gap-2">
                                    <?php if(!$user['is_verified']): ?>
                                    <a href="users.php?verify=<?php echo $user['id']; ?>" 
                                       class="text-success hover:text-green-400" 
                                       title="Vérifier">
                                        <i class="fas fa-check-circle"></i>
                                    </a>
                                    <?php endif; ?>
                                    
                                    <a href="users.php?toggle_status=1&user_id=<?php echo $user['id']; ?>"
                                       class="text-primary hover:text-primary-dark"
                                       title="<?php echo $user['is_active'] ? 'Désactiver' : 'Activer'; ?>">
                                        <i class="fas fa-power-off"></i>
                                    </a>
                                    
                                    <a href="users.php?delete=1&user_id=<?php echo $user['id']; ?>" 
                                       onclick="return confirm('Supprimer l\'utilisateur <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?> ?')"
                                       class="text-red-500 hover:text-red-700"
                                       title="Supprimer">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                    
                                    <button onclick="showUserDetails(<?php echo $user['id']; ?>)"
                                            class="text-blue-400 hover:text-blue-300"
                                            title="Voir Détails">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        
                        <?php if(empty($users)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-8 text-white/50">
                                <i class="fas fa-users text-3xl mb-2"></i>
                                <div>Aucun utilisateur trouvé</div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </main>

    <!-- User Details Modal -->
    <div id="user-modal" class="fixed inset-0 z-[1000] hidden items-center justify-center p-4 bg-black/60 backdrop-blur-sm">
        <div class="glass-card max-w-2xl w-full">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold text-primary" id="user-modal-title">Détails de l'Utilisateur</h3>
                <button onclick="closeUserModal()" class="text-white/80 hover:text-white">
                    <i class="fas fa-times text-2xl"></i>
                </button>
            </div>
            <div id="user-modal-body">
                <!-- Dynamic content will be loaded here -->
            </div>
        </div>
    </div>

    <script src="dashscript.js"></script>
    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('active');
    }
    
    function showUserDetails(userId) {
        fetch(`../dashuser/ajax/get_user.php?id=${userId}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const user = data.user;
                    document.getElementById('user-modal-title').textContent = `${user.first_name} ${user.last_name} (#${user.id})`;
                    
                    document.getElementById('user-modal-body').innerHTML = `
                        <div class="space-y-4">
                            <div class="flex items-center gap-4 mb-6">
                                <div class="w-16 h-16 bg-primary/20 rounded-full flex items-center justify-center">
                                    <i class="fas fa-user text-2xl text-primary"></i>
                                </div>
                                <div>
                                    <h4 class="text-lg font-bold">${user.first_name} ${user.last_name}</h4>
                                    <p class="text-white/70">${user.email}</p>
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div class="bg-white/5 p-3 rounded">
                                    <div class="text-sm text-white/50">Membre Depuis</div>
                                    <div class="font-semibold">${new Date(user.created_at).toLocaleDateString()}</div>
                                </div>
                                <div class="bg-white/5 p-3 rounded">
                                    <div class="text-sm text-white/50">Rapports Soumis</div>
                                    <div class="font-semibold">${user.report_count}</div>
                                </div>
                                <div class="bg-white/5 p-3 rounded">
                                    <div class="text-sm text-white/50">Expériences Partagées</div>
                                    <div class="font-semibold">${user.experience_count}</div>
                                </div>
                                <div class="bg-white/5 p-3 rounded">
                                    <div class="text-sm text-white/50">Statut</div>
                                    <div class="font-semibold">${user.is_active ? 'Actif' : 'Désactivé'}</div>
                                </div>
                            </div>
                            
                            <div class="flex justify-end gap-3 pt-4 border-t border-white/10">
                                <button onclick="closeUserModal()" class="btn btn-outline">Fermer</button>
                                <a href="users.php?toggle_status=1&user_id=${user.id}" class="btn bg-primary">
                                    ${user.is_active ? 'Désactiver l\'Utilisateur' : 'Activer l\'Utilisateur'}
                                </a>
                            </div>
                        </div>
                    `;
                    document.getElementById('user-modal').style.display = 'flex';
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(err => alert('Network error: ' + err));
    }
    
    function closeUserModal() {
        document.getElementById('user-modal').style.display = 'none';
    }
    </script>

</body>
</html>