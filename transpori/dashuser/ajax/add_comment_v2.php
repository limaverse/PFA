<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\ajax\add_comment_v2.php
session_start();
require_once '../database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $parent_id = $_POST['parent_id'] ?? 0;
    $parent_type = $_POST['parent_type'] ?? 'experience'; // 'experience' or 'article'
    $content = $_POST['comment'] ?? '';
    $user_id = $_SESSION['user_id'] ?? 0;
    
    if (!$user_id) {
        echo json_encode(['success' => false, 'error' => 'Please log in to comment']);
        exit;
    }
    
    if (empty($content) || empty($parent_id)) {
        echo json_encode(['success' => false, 'error' => 'Comment cannot be empty']);
        exit;
    }
    
    $allowed_types = ['experience', 'article'];
    if (!in_array($parent_type, $allowed_types)) {
        echo json_encode(['success' => false, 'error' => 'Invalid content type']);
        exit;
    }
    
    try {
        // Insert comment
        $stmt = $conn->prepare("
            INSERT INTO comments (member_id, content, parent_type, parent_id, is_approved) 
            VALUES (?, ?, ?, ?, TRUE)
        ");
        $stmt->execute([$user_id, $content, $parent_type, $parent_id]);
        
        // Update comments count in parent table
        $table = ($parent_type === 'experience') ? 'experiences' : 'articles';
        $stmt = $conn->prepare("UPDATE {$table} SET comments_count = comments_count + 1 WHERE id = ?");
        $stmt->execute([$parent_id]);
        
        echo json_encode(['success' => true]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
}
?>
