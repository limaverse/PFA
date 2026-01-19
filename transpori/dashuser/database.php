<?php
// C:\xampp\htdocs\PFA\transpori\dashuser\database.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Database {
    private $host = 'localhost';
    private $dbname = 'transpori';
    private $username = 'root';
    private $password = '';
    private $conn;

    public function connect() {
        try {
            $this->conn = new PDO(
                "mysql:host={$this->host};dbname={$this->dbname}",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            return $this->conn;
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
}

$db = new Database();
$conn = $db->connect();
// Alice Johnson auto-login logic removed.
// Dashboard access now requires explicit login.

// Function to ensure member exists (call before any INSERT)
function ensureMemberExists($conn, $member_id) {
    $stmt = $conn->prepare("SELECT id FROM members WHERE id = ?");
    $stmt->execute([$member_id]);
    
    if ($stmt->rowCount() == 0) {
        // Create a dummy member if doesn't exist
        $stmt = $conn->prepare("
            INSERT INTO members (id, email, password_hash, first_name, last_name, is_verified, is_active) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE id = id
        ");
        
        $hashed_password = password_hash('temp123', PASSWORD_DEFAULT);
        $stmt->execute([
            $member_id,
            'user' . $member_id . '@example.com',
            $hashed_password,
            'User',
            $member_id,
            true,
            true
        ]);
    }
}
?>