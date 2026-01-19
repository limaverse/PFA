<?php
// C:\xampp\htdocs\PFA\transpori\dashadmin\survey_results.php
session_start();
require_once '../dashuser/database.php';

// Fetch the main survey
$stmt = $conn->query("SELECT * FROM surveys LIMIT 1");
$survey = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$survey) die("Aucun sondage trouvé.");

// Fetch Total Responses
$stmt = $conn->prepare("SELECT COUNT(*) FROM survey_responses WHERE survey_id = ?");
$stmt->execute([$survey['id']]);
$total_responses = $stmt->fetchColumn();

// Fetch Choice-based stats
$stmt = $conn->prepare("
    SELECT q.id, q.question_text, q.question_type, q.options, a.answer_value, COUNT(*) as count
    FROM survey_questions q
    LEFT JOIN survey_answers a ON q.id = a.question_id
    WHERE q.survey_id = ? AND q.question_type IN ('radio', 'select', 'rating')
    GROUP BY q.id, a.answer_value
    ORDER BY q.order_priority ASC
");
$stmt->execute([$survey['id']]);
$raw_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = [];
foreach ($raw_stats as $row) {
    if (!isset($stats[$row['id']])) {
        $stats[$row['id']] = [
            'text' => $row['question_text'],
            'type' => $row['question_type'],
            'options' => array_map('trim', explode(',', $row['options'])),
            'results' => []
        ];
    }
    if ($row['answer_value']) {
        $stats[$row['id']]['results'][$row['answer_value']] = $row['count'];
    }
}

// Fetch All Responses
$stmt = $conn->prepare("
    SELECT r.*, m.first_name, m.last_name 
    FROM survey_responses r 
    LEFT JOIN members m ON r.member_id = m.id 
    WHERE r.survey_id = ? 
    ORDER BY r.submitted_at DESC
");
$stmt->execute([$survey['id']]);
$responses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Résultats du Sondage | Admin Transpori</title>
    <!-- Tailwind for consistency with other admin pages if needed -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashcss.css?v=<?php echo time(); ?>">
    <style>
        .progress { background-color: rgba(255,255,255,0.1); height: 10px; border-radius: 5px; }
        .progress-bar { background-color: var(--primary); }
        .table-dark { background-color: transparent !important; }
        .table-dark thead th { border-bottom: 2px solid rgba(255,255,255,0.1); }
        .table-dark tbody td { border-bottom: 1px solid rgba(255,255,255,0.05); }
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
                <h1 class="text-3xl font-extrabold">Résultats du Sondage</h1>
                <p class="text-white/50">Total des Soumissions : <span class="text-info"><?php echo $total_responses; ?></span></p>
            </div>
            <a href="survey_editor.php" class="btn btn-outline-warning">
                <i class="fas fa-edit me-2"></i> Modifier les Questions
            </a>
        </div>

        <!-- Stats Summary -->
        <div class="row">
            <?php foreach ($stats as $q_id => $q_data): ?>
                <div class="col-md-6">
                    <div class="glass-card">
                        <h5 class="fw-bold mb-3 text-info"><?php echo htmlspecialchars($q_data['text']); ?></h5>
                        <div class="mt-3">
                            <?php 
                            $max_count = (!empty($q_data['results'])) ? max($q_data['results']) : 1; 
                            foreach ($q_data['options'] as $opt): 
                                $count = $q_data['results'][$opt] ?? 0;
                                $percent = ($total_responses > 0) ? round(($count / $total_responses) * 100) : 0;
                            ?>
                                <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <span class="small"><?php echo htmlspecialchars($opt); ?></span>
                                        <span class="small fw-bold"><?php echo $count; ?> (<?php echo $percent; ?>%)</span>
                                    </div>
                                    <div class="progress">
                                        <div class="progress-bar" role="progressbar" style="width: <?php echo $percent; ?>%"></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- All Submissions -->
        <div class="glass-card mt-4">
            <h4 class="fw-bold mb-4">Soumissions Récentes</h4>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Utilisateur</th>
                            <th>Adresse IP</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($responses as $row): ?>
                            <tr>
                                <td><?php echo date('M d, Y H:i', strtotime($row['submitted_at'])); ?></td>
                                <td><?php echo $row['member_id'] ? htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) : '<span class="text-muted">Visiteur</span>'; ?></td>
                                <td class="font-monospace small"><?php echo $row['visitor_ip']; ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info px-3" onclick="viewDetails(<?php echo $row['id']; ?>)">Voir le Rapport Complet</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($responses)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-white-50">Aucun rapport soumis pour le moment.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

<!-- Modal for details (Simulated for now, could be an AJAX call) -->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content bg-dark text-white border-secondary">
      <div class="modal-header border-secondary">
        <h5 class="modal-title">Détails du Rapport de Sécurité</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div id="modalBody" class="modal-body">
        <!-- Content loaded via JS/PHP -->
        <p class="text-center text-info">Chargement des détails du rapport...</p>
      </div>
    </div>
  </div>
</div>

<script src="dashscript.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
    
    function viewDetails(responseId) {
        modal.show();
        fetch('ajax/get_survey_response_v2.php?id=' + responseId)
            .then(r => r.text())
            .then(html => {
                document.getElementById('modalBody').innerHTML = html;
            });
    }

    function toggleSidebar() {
        document.getElementById('sidebar').classList.toggle('active');
    }
</script>

</body>
</html>
