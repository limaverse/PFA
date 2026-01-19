<?php
require_once 'C:/xampp/htdocs/PFA/transpori/dashuser/database.php';

$names = ['SNCFT Info', 'TGM Information', 'Métro Léger'];
$stmt = $conn->prepare("SELECT name, phone_number FROM emergency_contacts WHERE name IN (?, ?, ?)");
$stmt->execute($names);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($results as $row) {
    echo $row['name'] . ": " . $row['phone_number'] . "\n";
}
?>
