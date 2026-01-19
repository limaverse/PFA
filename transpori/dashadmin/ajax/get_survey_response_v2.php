<?php
// C:\xampp\htdocs\PFA\transpori\dashadmin\ajax\get_survey_response_v2.php
require_once '../../dashuser/database.php';

$response_id = $_GET['id'] ?? 0;

if (!$response_id) {
    echo "Invalid ID";
    exit;
}

// Fetch answers with question text
$stmt = $conn->prepare("
    SELECT q.question_text, a.answer_value 
    FROM survey_answers a 
    JOIN survey_questions q ON a.question_id = q.id 
    WHERE a.response_id = ? 
    ORDER BY q.order_priority ASC, q.id ASC
");
$stmt->execute([$response_id]);
$answers = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$answers) {
    echo "No data found for this report.";
    exit;
}
?>

<div class="list-group list-group-flush bg-transparent">
    <?php foreach ($answers as $row): ?>
        <div class="list-group-item bg-transparent text-white border-secondary py-3">
            <h6 class="text-info fw-bold mb-1"><?php echo htmlspecialchars($row['question_text']); ?></h6>
            <?php if (strpos($row['answer_value'], '/PFA/transpori/uploads/surveys/') !== false): ?>
                <div class="mt-2">
                    <?php if (preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $row['answer_value'])): ?>
                        <img src="<?php echo htmlspecialchars($row['answer_value']); ?>" class="img-fluid rounded border border-white/20 shadow" style="max-height: 300px;">
                    <?php else: ?>
                        <a href="<?php echo htmlspecialchars($row['answer_value']); ?>" target="_blank" class="btn btn-sm btn-outline-light">
                            <i class="fas fa-file-download me-2"></i> Download Attachment
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p class="mb-0 opacity-75"><?php echo nl2br(htmlspecialchars($row['answer_value'])); ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
