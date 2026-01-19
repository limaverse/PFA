<?php
// c:\xampp\htdocs\PFA\transpori\dashuser\ajax\get_event.php
require_once __DIR__ . '/../database.php';

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'No ID provided']);
    exit;
}

$id = (int)$_GET['id'];

try {
    $stmt = $conn->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $event = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($event) {
        // Format dates
        $event['formatted_date'] = date('F d, Y', strtotime($event['event_date']));
        $event['formatted_time'] = date('h:i A', strtotime($event['event_time']));
        echo json_encode(['success' => true, 'event' => $event]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Event not found']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
