<?php
require 'c:/xampp/htdocs/qltv/config/database.php';

$q = "Lap trinh"; // Based on title "Lap trinh PHP co ban"
$likeQ = "%{$q}%";

$stmt_copies = $pdo->prepare("
    SELECT b.id as book_id, b.title, b.book_code, b.cover_image,
           bc.id as copy_id, bc.barcode, bc.status
    FROM book_copies bc
    JOIN books b ON bc.book_id = b.id
    WHERE bc.status = 'AVAILABLE' 
      AND (b.title LIKE ? OR b.book_code LIKE ? OR bc.barcode LIKE ?)
    LIMIT 20
");
$stmt_copies->execute([$likeQ, $likeQ, $likeQ]);
$copies = $stmt_copies->fetchAll(PDO::FETCH_ASSOC);

print_r($copies);
