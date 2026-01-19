<?php
// C:\xampp\htdocs\PFA\transpori\home\survey.php
session_start();
require_once '../dashuser/database.php';

// Fetch the active survey
$stmt = $conn->query("SELECT * FROM surveys WHERE is_active = TRUE LIMIT 1");
$survey = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$survey) {
    die("Aucun rapport de sécurité actif pour le moment. Veuillez vérifier plus tard.");
}

// Fetch questions for this survey
$stmt = $conn->prepare("SELECT * FROM survey_questions WHERE survey_id = ? ORDER BY order_priority ASC, id ASC");
$stmt->execute([$survey['id']]);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$message = '';

// Handle Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn->beginTransaction();

        // 1. Create Response
        $member_id = $_SESSION['user_id'] ?? null;
        $visitor_ip = $_SERVER['REMOTE_ADDR'];
        
        $stmt = $conn->prepare("INSERT INTO survey_responses (survey_id, member_id, visitor_ip) VALUES (?, ?, ?)");
        $stmt->execute([$survey['id'], $member_id, $visitor_ip]);
        $response_id = $conn->lastInsertId();

        // 2. Save Answers
        foreach ($questions as $q) {
            $answer = '';
            $q_id = $q['id'];
            $field_name = 'q_' . $q_id;

            if ($q['question_type'] === 'checkbox') {
                if (isset($_POST[$field_name]) && is_array($_POST[$field_name])) {
                    $answer = implode(', ', $_POST[$field_name]);
                }
            } else if ($q['question_text'] === 'Télécharger photo/vidéo (optionnel)') {
                // Handle file upload
                if (isset($_FILES[$field_name]) && $_FILES[$field_name]['error'] === UPLOAD_ERR_OK) {
                    $upload_dir = __DIR__ . '/../uploads/surveys/';
                    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
                    
                    $file_name = time() . '_' . basename($_FILES[$field_name]['name']);
                    if (move_uploaded_file($_FILES[$field_name]['tmp_name'], $upload_dir . $file_name)) {
                        $answer = '/PFA/transpori/uploads/surveys/' . $file_name;
                    }
                }
            } else {
                $answer = $_POST[$field_name] ?? '';
            }

            if ($answer !== '') {
                $stmt = $conn->prepare("INSERT INTO survey_answers (response_id, question_id, answer_value) VALUES (?, ?, ?)");
                $stmt->execute([$response_id, $q_id, $answer]);
            }
        }

        $conn->commit();
        $message = '<div class="alert alert-success mt-4">Merci ! Votre rapport de sécurité a été soumis avec succès. Votre voix aide à construire une Tunisie plus sûre.</div>';
        $submitted = true;
    } catch (Exception $e) {
        $conn->rollBack();
        $message = '<div class="alert alert-danger mt-4">Erreur lors de la soumission du rapport : ' . $e->getMessage() . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($survey['title']); ?> | Transpori</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #0066cc;
            --secondary: #ff9900;
            --dark: #1a1a1a;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #f8fafc;
            min-height: 100vh;
            padding-bottom: 50px;
        }
        .survey-card {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            overflow: hidden;
        }
        .survey-header {
            background: linear-gradient(90deg, var(--primary), #004d99);
            padding: 40px;
            text-align: center;
        }
        .survey-body {
            padding: 40px;
        }
        .form-label {
            font-weight: 600;
            margin-bottom: 12px;
            color: #e2e8f0;
        }
        .form-control, .form-select {
            background: rgba(15, 23, 42, 0.5);
            border: 1px solid var(--glass-border);
            color: #fff;
            padding: 12px 16px;
            border-radius: 10px;
        }
        .form-control:focus, .form-select:focus {
            background: rgba(15, 23, 42, 0.8);
            border-color: var(--primary);
            color: #fff;
            box-shadow: 0 0 0 4px rgba(0, 102, 204, 0.2);
        }
        .btn-submit {
            background: var(--secondary);
            border: none;
            padding: 15px 30px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-radius: 12px;
            transition: all 0.3s ease;
            width: 100%;
            margin-top: 20px;
        }
        .btn-submit:hover {
            background: #e68a00;
            transform: translateY(-2px);
            box-shadow: 0 10px 20px -5px rgba(255, 153, 0, 0.4);
        }
        .back-link {
            text-decoration: none;
            color: #94a3b8;
            font-weight: 500;
            transition: color 0.3s;
        }
        .back-link:hover {
            color: #fff;
        }
        .section-divider {
            height: 1px;
            background: var(--glass-border);
            margin: 40px 0;
        }
        .question-group {
            margin-bottom: 30px;
        }
        .form-check {
            margin-bottom: 10px;
        }
        .form-check-input {
            background-color: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.2);
        }
        .form-check-input:checked {
            background-color: var(--secondary);
            border-color: var(--secondary);
        }
        .rating-group {
            display: flex;
            gap: 15px;
            justify-content: center;
        }
        .rating-item {
            cursor: pointer;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--glass-border);
            border-radius: 50%;
            transition: all 0.2s;
        }
        .rating-item:hover, .rating-item.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #fff;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <a href="transpori.php" class="back-link mb-4 d-inline-block">
                <i class="fas fa-arrow-left me-2"></i> Retour à Transpori
            </a>

            <div class="survey-card">
                <div class="survey-header">
                    <h1 class="display-6 fw-bold"><?php echo htmlspecialchars($survey['title']); ?></h1>
                    <p class="lead opacity-75 mb-0"><?php echo htmlspecialchars($survey['description']); ?></p>
                </div>

                <div class="survey-body">
                    <?php if (isset($submitted) && $submitted): ?>
                        <div class="text-center py-5">
                            <i class="fas fa-check-circle text-success" style="font-size: 5rem; margin-bottom: 20px;"></i>
                            <?php echo $message; ?>
                            <a href="transpori.php" class="btn btn-outline-light mt-4 px-5 btn-lg">Retour à la Page d'Accueil</a>
                        </div>
                    <?php else: ?>
                        <?php echo $message; ?>
                        
                        <form method="POST" enctype="multipart/form-data">
                            <?php foreach ($questions as $index => $q): ?>
                                <?php 
                                    $field_name = 'q_' . $q['id'];
                                    $options = explode(',', $q['options']);
                                ?>

                                <!-- Layout Sections Visual Divider -->
                                <?php if (in_array($q['question_text'], ['Mode de transport principal utilisé', 'Expériences positives (Sélectionnez tout ce qui s\'applique)', 'Décrivez ce qui s\'est passé en détail', 'Pouvons-nous vous contacter pour un suivi ?'])): ?>
                                    <div class="section-divider"></div>
                                <?php endif; ?>

                                <div class="question-group">
                                    <label class="form-label">
                                        <?php echo htmlspecialchars($q['question_text']); ?>
                                        <?php if ($q['is_required']): ?><span class="text-danger">*</span><?php endif; ?>
                                    </label>

                                    <?php if ($q['question_type'] === 'text'): ?>
                                        <?php if (strpos($q['options'], 'Paragraph') !== false): ?>
                                            <textarea name="<?php echo $field_name; ?>" class="form-control" rows="4" <?php echo $q['is_required'] ? 'required' : ''; ?>></textarea>
                                        <?php elseif ($q['question_text'] === 'Date de l\'expérience'): ?>
                                            <input type="date" name="<?php echo $field_name; ?>" class="form-control" <?php echo $q['is_required'] ? 'required' : ''; ?>>
                                        <?php elseif ($q['question_text'] === 'Télécharger photo/vidéo (optionnel)'): ?>
                                            <input type="file" name="<?php echo $field_name; ?>" class="form-control" accept="image/*,video/*">
                                        <?php else: ?>
                                            <input type="text" name="<?php echo $field_name; ?>" class="form-control" <?php echo $q['is_required'] ? 'required' : ''; ?>>
                                        <?php endif; ?>

                                    <?php elseif ($q['question_type'] === 'radio'): ?>
                                        <div class="d-flex flex-wrap gap-3">
                                            <?php foreach ($options as $opt): ?>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="<?php echo $field_name; ?>" id="<?php echo $field_name . '_' . urlencode($opt); ?>" value="<?php echo htmlspecialchars($opt); ?>" <?php echo $q['is_required'] ? 'required' : ''; ?>>
                                                    <label class="form-check-label" for="<?php echo $field_name . '_' . urlencode($opt); ?>">
                                                        <?php echo htmlspecialchars($opt); ?>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                    <?php elseif ($q['question_type'] === 'checkbox'): ?>
                                        <div class="row">
                                            <?php foreach ($options as $opt): ?>
                                                <div class="col-md-6 mb-2">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="<?php echo $field_name; ?>[]" id="<?php echo $field_name . '_' . urlencode($opt); ?>" value="<?php echo htmlspecialchars($opt); ?>">
                                                        <label class="form-check-label" for="<?php echo $field_name . '_' . urlencode($opt); ?>">
                                                            <?php echo htmlspecialchars($opt); ?>
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>

                                    <?php elseif ($q['question_type'] === 'select'): ?>
                                        <select name="<?php echo $field_name; ?>" class="form-select" <?php echo $q['is_required'] ? 'required' : ''; ?>>
                                            <option value="" disabled selected>Sélectionnez une option</option>
                                            <?php foreach ($options as $opt): ?>
                                                <option value="<?php echo htmlspecialchars($opt); ?>"><?php echo htmlspecialchars($opt); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    
                                    <?php elseif ($q['question_type'] === 'rating'): ?>
                                        <div class="rating-group">
                                            <?php for($i=1; $i<=5; $i++): ?>
                                                <div class="rating-item" onclick="selectRating('<?php echo $field_name; ?>', <?php echo $i; ?>, this)">
                                                    <?php echo $i; ?>
                                                </div>
                                            <?php endfor; ?>
                                            <input type="hidden" name="<?php echo $field_name; ?>" id="input_<?php echo $field_name; ?>" <?php echo $q['is_required'] ? 'required' : ''; ?>>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>

                            <div class="mt-5 p-4 bg-primary bg-opacity-10 rounded-3 border border-primary border-opacity-20 text-center text-sm opacity-75">
                                <p class="mb-2"><i class="fas fa-shield-alt me-2 text-primary"></i> Contacts d'urgence : Police <strong>197</strong> | Protection Civile <strong>198</strong> | Anti-Corruption <strong>1899</strong></p>
                                <p class="mb-0">Merci d'aider à construire ensemble une Tunisie plus sûre. 🚌🇹🇳</p>
                            </div>

                            <button type="submit" class="btn btn-submit btn-lg">Soumettre le Rapport de Sécurité</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function selectRating(fieldName, val, el) {
        document.getElementById('input_' + fieldName).value = val;
        const items = el.parentElement.querySelectorAll('.rating-item');
        items.forEach(item => item.classList.remove('active'));
        el.classList.add('active');
    }
</script>

</body>
</html>
