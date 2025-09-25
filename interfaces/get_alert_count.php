<?php
header('Content-Type: application/json');

$host = "localhost";
$dbname = "interface_inverseur";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Compter les alertes nouvelles
    $stmt = $pdo->query("SELECT COUNT(*) FROM messages_recents WHERE is_new = 1");
    $count = $stmt->fetchColumn();

    echo json_encode(['count' => $count]);
} catch (PDOException $e) {
    echo json_encode(['count' => 0, 'error' => $e->getMessage()]);
}
?>