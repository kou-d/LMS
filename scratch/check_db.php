<?php
require_once 'config/database.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

echo "PHP Time: " . date('Y-m-d H:i:s') . "\n";

$stmt = $pdo->query("SELECT NOW() as mysql_time");
$row = $stmt->fetch();
echo "MySQL Time: " . $row['mysql_time'] . "\n";

echo "\nReservations Table Structure:\n";
$stmt = $pdo->query("DESC reservations");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    print_r($row);
}
?>
