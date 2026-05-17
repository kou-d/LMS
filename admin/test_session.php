<?php
require_once __DIR__ . '/../includes/functions.php';
echo "<h1>Test Session</h1>";
echo "<p>Base URL: " . getBaseUrl() . "</p>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>User ID in Session: " . ($_SESSION['user_id'] ?? 'NULL') . "</p>";
echo "<p>User Role in Session: " . ($_SESSION['role'] ?? 'NULL') . "</p>";
echo "<p>Is Logged In: " . (isLoggedIn() ? 'YES' : 'NO') . "</p>";
echo '<hr><a href="index.php">Go to Dashboard</a>';
?>
