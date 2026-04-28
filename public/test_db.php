<?php
require_once __DIR__ . '/../config/database.php';

$db = new Database();
$conn = $db->connect();

if ($conn) {
    echo "<h2 style='color:green'>✅ Koneksi database berhasil!</h2>";
    
    // Test query
    $stmt = $conn->query("SELECT COUNT(*) as total FROM buku");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total buku di database: <strong>" . $result['total'] . "</strong></p>";
    
    $stmt = $conn->query("SELECT COUNT(*) as total FROM users");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total user: <strong>" . $result['total'] . "</strong></p>";
} else {
    echo "<h2 style='color:red'>❌ Koneksi gagal</h2>";
}
?>