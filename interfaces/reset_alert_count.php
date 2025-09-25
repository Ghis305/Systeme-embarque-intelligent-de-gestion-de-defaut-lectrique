<?php
header('Content-Type: application/json');

$host = "localhost";
$dbname = "interface_inverseur";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Marquer toutes les alertes comme non nouvelles
    $stmt = $pdo->query("UPDATE messages_recents SET is_new = 0 WHERE is_new = 1");
    echo json_encode(['status' => 'success']);
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>