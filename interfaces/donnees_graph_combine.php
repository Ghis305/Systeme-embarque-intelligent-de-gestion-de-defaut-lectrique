<?php
header('Content-Type: application/json');

// Désactiver la mise en cache
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$conn = new mysqli("localhost", "root", "", "interface_inverseur");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Erreur de connexion à la base de données : " . $conn->connect_error]);
    exit;
}

$stmtGraph = $conn->query("SELECT date_enregistrement, tension, puissance FROM mesures WHERE date_enregistrement >= NOW() - INTERVAL 1 HOUR ORDER BY date_enregistrement DESC LIMIT 30");

$graph_dates = [];
$graph_tensions = [];
$graph_puissances = [];

while ($row = $stmtGraph->fetch_assoc()) {
    $graph_dates[] = date('H:i:s', strtotime($row['date_enregistrement']));
    $graph_tensions[] = floatval($row['tension'] ?? 0);
    $graph_puissances[] = floatval($row['puissance'] ?? 0);
}

$graph_dates = array_reverse($graph_dates);
$graph_tensions = array_reverse($graph_tensions);
$graph_puissances = array_reverse($graph_puissances);

echo json_encode([
    'dates' => $graph_dates,
    'tensions' => $graph_tensions,
    'puissances' => $graph_puissances
]);

$conn->close();
?>