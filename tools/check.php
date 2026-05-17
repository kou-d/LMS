<?php
require 'c:/xampp/htdocs/qltv/config/database.php';
$stmt1 = $pdo->query('SELECT * FROM books LIMIT 1');
print_r($stmt1->fetchAll(PDO::FETCH_ASSOC));

$stmt2 = $pdo->query('SELECT * FROM book_copies LIMIT 1');
print_r($stmt2->fetchAll(PDO::FETCH_ASSOC));
