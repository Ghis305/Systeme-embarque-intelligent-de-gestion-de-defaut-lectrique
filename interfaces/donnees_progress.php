<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "interface_inverseur");
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Erreur de connexion : " . $conn->connect_error]);
    exit;
}

// Dernière mesure
$sql = "SELECT * FROM mesures ORDER BY date_enregistrement DESC LIMIT 1";
$result = $conn->query($sql);
$mesure = $result->fetch_assoc() ?? [];

// Seuils max
$sqlSeuils = "SELECT * FROM seuils LIMIT 1";
$resSeuils = $conn->query($sqlSeuils);
$seuil = $resSeuils->fetch_assoc() ?? [];

// Min fixes
$min = [
    'tension' => 0,
    'courant' => 0,
    'puissance' => 0,
    'puissance_reactive' => 0,
    'facteur_puissance' => 0,
    'frequence' => 0
];

// Fonction pour calculer le pourcentage
function calculerProgress($valeur, $min, $max) {
    if ($max == $min) return 0;
    if ($valeur <= $min) return 0;
    if ($valeur >= $max) return 100;
    return (($valeur - $min) / ($max - $min)) * 100;
}

// Calcul des progressions et valeurs
$data = [
    "tension" => calculerProgress($mesure['tension'] ?? 0, $min['tension'], $seuil['tension'] ?? 0),
    "courant" => calculerProgress($mesure['courant'] ?? 0, $min['courant'], $seuil['courant'] ?? 0),
    "puissance" => calculerProgress($mesure['puissance'] ?? 0, $min['puissance'], $seuil['puissance'] ?? 0),
    "facteur_puissance" => calculerProgress($mesure['facteur_puissance'] ?? 0, $min['facteur_puissance'], $seuil['facteur_puissance'] ?? 0),
    "puissance_reactive" => calculerProgress($mesure['puissance_reactive'] ?? 0, $min['puissance_reactive'], $seuil['puissance_reactive'] ?? 0),
    "frequence" => calculerProgress($mesure['frequence'] ?? 0, $min['frequence'], $seuil['frequence'] ?? 0),
    "tension_value" => $mesure['tension'] ?? 'N/A',
    "courant_value" => $mesure['courant'] ?? 'N/A',
    "puissance_value" => $mesure['puissance'] ?? 'N/A',
    "frequence_value" => $mesure['frequence'] ?? 'N/A',
    "facteur_puissance_value" => $mesure['facteur_puissance'] ?? 'N/A',
    "puissance_reactive_value" => $mesure['puissance_reactive'] ?? 'N/A'
];

echo json_encode($data);

$conn->close();
?>