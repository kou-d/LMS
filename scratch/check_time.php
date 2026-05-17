<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../config/database.php';
echo "PHP Time: " . date('Y-m-d H:i:s') . "\n";
echo "MySQL Time: " . $pdo->query("SELECT NOW()")->fetchColumn() . "\n";
echo "PHP Default Timezone: " . date_default_timezone_get() . "\n";
