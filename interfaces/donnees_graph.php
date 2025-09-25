<?php
$conn = new mysqli("localhost", "root", "", "interface_inverseur");

// Vérifie la connexion
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de connexion à la base de données']);
    exit;
}

// Récupère les données
$sql = "SELECT date_enregistrement, tension, courant, puissance, puissance_reactive, facteur_puissance, frequence 
        FROM mesures 
        ORDER BY date_enregistrement ASC";
$result = $conn->query($sql);

$tension = $courant = $puissance = $puissance_reactive = $facteur_puissance = $frequence = [];

while ($row = $result->fetch_assoc()) {
    $timestamp = strtotime($row['date_enregistrement']) * 1000; // Convert to milliseconds for ApexCharts

    $tension[] = [$timestamp, floatval($row['tension'])];
    $courant[] = [$timestamp, floatval($row['courant'])];
    $puissance[] = [$timestamp, floatval($row['puissance'])];
    $puissance_reactive[] = [$timestamp, floatval($row['puissance_reactive'])];
    $facteur_puissance[] = [$timestamp, floatval($row['facteur_puissance'])];
    $frequence[] = [$timestamp, floatval($row['frequence'])];
}

$conn->close();

// Return data as JSON
header('Content-Type: application/json');
echo json_encode([
    'tension' => $tension,
    'courant' => $courant,
    'puissance' => $puissance,
    'puissance_reactive' => $puissance_reactive,
    'facteur_puissance' => $facteur_puissance,
    'frequence' => $frequence
]);
?>