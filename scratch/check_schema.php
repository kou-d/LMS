<?php
require_once 'config/database.php';
$tables = ['users', 'borrow_transactions', 'borrow_transaction_details', 'book_copies', 'books'];
foreach ($tables as $table) {
    echo "\nTable: $table\n";
    $stmt = $pdo->query("DESCRIBE $table");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "{$row['Field']} - {$row['Type']} - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
    }
}
