<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=marvel_wms;charset=utf8mb4', 'root', '');
$stmt = $pdo->query("SELECT DISTINCT nhomHang, COUNT(*) as count FROM mat_hang GROUP BY nhomHang");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
