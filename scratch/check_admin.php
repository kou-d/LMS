<?php
require_once __DIR__ . '/../config/database.php';
$stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE username = ?");
$stmt->execute(['admin']);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
echo "ADMIN USER DATA:\n";
print_r($user);
?>
