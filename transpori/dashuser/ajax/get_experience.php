<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\ajax\get_experience.php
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
        SELECT e.*, 
               CONCAT(m.first_name, ' ', m.last_name) as author_name,
               c.name as category_name
        FROM experiences e
        LEFT JOIN members m ON e.member_id = m.id
        LEFT JOIN categories c ON e.category_id = c.id
        WHERE e.id = ?
    ");
    $stmt->execute([$id]);
    $experience = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($experience) {
        echo json_encode(['success' => true, 'experience' => $experience]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Experience not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
