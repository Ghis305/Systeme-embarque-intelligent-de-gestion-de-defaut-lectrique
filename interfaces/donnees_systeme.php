<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "interface_inverseur");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Erreur de connexion : " . $conn->connect_error]);
    exit;
}

$currentSource = "Inconnu";
$lastSwitchDate = "Non disponible";
$systemStatus = "✗ Inactif";
$uptime = "24h 15m"; // Simulé, à remplacer par une valeur dynamique si disponible

// Source active
$sql = "SELECT current_source FROM mesures ORDER BY date_enregistrement DESC LIMIT 1";
$result = $conn->query($sql);
if ($result->num_rows > 0) {
    $data = $result->fetch_assoc();
    $currentSource = $data['current_source'] == 1 ? "Source 1 active" : ($data['current_source'] == 2 ? "Source 2 active" : "Inconnu");
}

// Dernière inversion
$sqlSwitch = "SELECT date_enregistrement FROM mesures WHERE current_source IN (1, 2) AND id != (SELECT MAX(id) FROM mesures WHERE current_source NOT IN (1, 2)) ORDER BY date_enregistrement DESC LIMIT 1";
$resultSwitch = $conn->query($sqlSwitch);
$lastSwitchDate = $resultSwitch->num_rows > 0 ? $resultSwitch->fetch_column() : "Non disponible";

// État du système
$sqlBouton = "SELECT etat FROM etats_boutons WHERE nom_bouton = 'arretUrgence' ORDER BY date_enregistrement DESC LIMIT 1";
$resultBouton = $conn->query($sqlBouton);
$systemStatus = $resultBouton && $resultBouton->num_rows > 0 ? ($resultBouton->fetch_column() == 0 ? "✓ Actif" : "✗ Inactif") : "✗ Inactif";

echo json_encode([
    'uptime' => $uptime,
    'systemStatus' => $systemStatus,
    'currentSource' => $currentSource,
    'lastSwitchDate' => $lastSwitchDate
]);

$conn->close();
?>