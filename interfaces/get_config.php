<?php
header('Content-Type: application/json');
$pdo = new PDO('mysql:host=localhost;dbname=interface_inverseur;charset=utf8', 'root', '');

$type = $_GET['type'] ?? 'normal';
$stmt = $pdo->prepare("SELECT grandeur, plage_inferieure, plage_superieure FROM configuration WHERE condition_systeme = ?");
$stmt->execute([$type]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
?>
