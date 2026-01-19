<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\ajax\get_report.php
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
    $stmt = $conn->prepare("
        SELECT r.*, 
               CONCAT(m.first_name, ' ', m.last_name) as user_name,
               m.email as user_email
        FROM reports r
        LEFT JOIN members m ON r.member_id = m.id
        WHERE r.id = ?
    ");
    $stmt->execute([$id]);
    $report = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($report) {
        echo json_encode(['success' => true, 'report' => $report]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Report not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
