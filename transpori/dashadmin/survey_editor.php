<?php
// C:\xampp\htdocs\PFA\transpori\dashadmin\survey_editor.php
session_start();
require_once '../dashuser/database.php';

// Check if admin is logged in (using existing logic if any)
// if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

// Fetch the main survey
$stmt = $conn->query("SELECT * FROM surveys LIMIT 1");
$survey = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$survey) {
    die("Aucun sondage trouvé. Veuillez d'abord exécuter setup_survey.php.");
}

$message = '';

// Handle Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_questions'])) {
    try {
        $conn->beginTransaction();
        
        foreach ($_POST['qs'] as $id => $data) {
            $stmt = $conn->prepare("UPDATE survey_questions SET question_text = ?, options = ?, is_required = ? WHERE id = ?");
            $stmt->execute([
                $data['text'],
                $data['options'],
                isset($data['required']) ? 1 : 0,
                $id
            ]);
        }
        
        $conn->commit();
        $message = '<div class="alert alert-success">Questions du sondage mises à jour avec succès !</div>';
    } catch (Exception $e) {
        $conn->rollBack();
        $message = '<div class="alert alert-danger">Erreur : ' . $e->getMessage() . '</div>';
    }
}

// Fetch questions
$stmt = $conn->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY order_priority ASC, id ASC");
$stmt->execute([$survey['id']]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Éditeur de Sondage | Admin Transpori</title>
    <!-- Tailwind for consistency with other admin pages if needed -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
    <style>
        .form-control, .form-select {
            background: rgba(0,0,0,0.4) !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
            color: #fff !important;
        }
        .form-control:focus { background: rgba(0,0,0,0.5) !important; border-color: var(--primary) !important; }
        .sticky-footer {
            position: sticky;
            bottom: 0;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(10px);
            padding: 20px;
            margin: 0 -1.5rem -1.5rem -1.5rem; /* Match main-content padding */
            border-top: 1px solid rgba(255,255,255,0.1);
            z-index: 100;
        }
    </style>
</head>
<body class="dashboard-page">

    <!-- Sidebar Toggle Button for Mobile -->
    <button class="sidebar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <?php include 'sidebar.php'; ?>

    <main class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="text-3xl font-extrabold">Éditeur de Sondage</h1>
                <p class="text-white/50">Gérer les questions pour : <?php echo htmlspecialchars($survey['title']); ?></p>
            </div>
            <a href="survey_results.php" class="btn btn-outline-info">
                <i class="fas fa-chart-pie me-2"></i> Voir les Résultats
            </a>
        </div>

        <?php echo $message; ?>

        <form method="POST">
            <input type="hidden" name="update_questions" value="1">
            
            <?php foreach ($questions as $q): ?>
                <div class="glass-card">
                    <div class="row align-items-center">
                        <div class="col-md-5">
                            <label class="form-label text-white/50 small">Texte de la Question</label>
                            <input type="text" name="qs[<?php echo $q['id']; ?>][text]" class="form-control" value="<?php echo htmlspecialchars($q['question_text']); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label text-white/50 small">Type</label>
                            <div class="form-control-plaintext text-info fw-bold"><?php echo strtoupper($q['question_type']); ?></div>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label text-white/50 small">Options (séparées par une virgule)</label>
                            <?php if ($q['question_type'] !== 'text'): ?>
                                <input type="text" name="qs[<?php echo $q['id']; ?>][options]" class="form-control" value="<?php echo htmlspecialchars($q['options']); ?>">
                            <?php else: ?>
                                <input type="text" name="qs[<?php echo $q['id']; ?>][options]" class="form-control" value="<?php echo htmlspecialchars($q['options']); ?>" placeholder="e.g. Paragraph">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-2 text-center">
                            <div class="form-check form-switch d-inline-block mt-4 text-white">
                                <input class="form-check-input" type="checkbox" name="qs[<?php echo $q['id']; ?>][required]" <?php echo $q['is_required'] ? 'checked' : ''; ?>>
                                <label class="form-check-label">Obligatoire</label>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="sticky-footer text-center">
                <button type="submit" class="btn btn-primary btn-lg px-5 shadow">
                    <i class="fas fa-save me-2"></i> Enregistrer Tous les Changements
                </button>
            </div>
        </form>
    </main>

    <script src="dashscript.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
