<?php
// Temporary script to insert transport contacts
require_once 'C:/xampp/htdocs/PFA/transpori/dashuser/database.php';

$contacts = [
    ['SNCFT Info', '30 100', 'transport', 'Société Nationale des Chemins de Fer Tunisiens'],
    ['TGM Information', '71 447 000', 'transport', 'Tunis-Goulette-Marsa'],
    ['Métro Léger', '71 234 000', 'transport', 'Société des Transports de Tunis (Transtu)']
];

foreach ($contacts as $contact) {
    // Check if exists
    $stmt = $conn->prepare("SELECT id FROM emergency_contacts WHERE name = ?");
    $stmt->execute([$contact[0]]);
    if (!$stmt->fetch()) {
        $stmt = $conn->prepare("INSERT INTO emergency_contacts (name, phone_number, category, description, is_active) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute($contact);
        echo "Inserted: " . $contact[0] . "\n";
    } else {
        echo "Exists: " . $contact[0] . "\n";
    }
}
?>
