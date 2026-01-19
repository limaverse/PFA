<?php
require_once 'C:/xampp/htdocs/PFA/transpori/dashuser/database.php';

$stmt = $conn->query("SELECT name, is_active FROM emergency_contacts");
while($row = $stmt->fetch()) {
    echo $row['name'] . " (Active: " . $row['is_active'] . ")\n";
}
?>
