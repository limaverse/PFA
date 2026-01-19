<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\ajax\get_user.php
session_start();
require_once __DIR__ . '/../database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing ID']);
    exit;
}

$id = (int)$_GET['id'];

try {
    // Basic user info
    $stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Counts for statistics
        $report_count = $conn->prepare("SELECT COUNT(*) FROM reports WHERE member_id = ?");
        $report_count->execute([$id]);
        $user['report_count'] = $report_count->fetchColumn();

        $exp_count = $conn->prepare("SELECT COUNT(*) FROM experiences WHERE member_id = ?");
        $exp_count->execute([$id]);
        $user['experience_count'] = $exp_count->fetchColumn();

        echo json_encode(['success' => true, 'user' => $user]);
    } else {
        echo json_encode(['success' => false, 'message' => 'User not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
