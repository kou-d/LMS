<?php
require_once __DIR__ . '/includes/functions.php';
echo "<h1>Library System Diagnosis</h1>";
echo "<pre>";
echo "SESSION DATA:\n";
print_r($_SESSION);
echo "\nCOOKIE DATA:\n";
print_r($_COOKIE);
echo "\nSERVER DATA (Partial):\n";
echo "HTTP_HOST: " . ($_SERVER['HTTP_HOST'] ?? 'N/A') . "\n";
echo "REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'N/A') . "\n";
echo "PHP_SELF: " . ($_SERVER['PHP_SELF'] ?? 'N/A') . "\n";
echo "BASE_URL (Detected): " . getBaseUrl() . "\n";
echo "\nAUTH CHECK:\n";
echo "isLoggedIn(): " . (isLoggedIn() ? 'TRUE' : 'FALSE') . "\n";
echo "getCurrentUserRole(): " . (getCurrentUserRole() ?? 'NULL') . "\n";
echo "</pre>";
echo '<hr><a href="admin/index.php">Try going to Admin Dashboard</a>';
?>
