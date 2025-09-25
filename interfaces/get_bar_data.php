<?php
header('Content-Type: application/json');

// Connexion à la base de données
$host = "localhost";
$user = "root"; 
$pass = "";
$dbname = "interface_inverseur"; 

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "Connexion échouée: " . $conn->connect_error]));
}

// Récupération des dernières mesures
$sql = "SELECT * FROM mesures ORDER BY date_enregistrement DESC LIMIT 1";
$result = $conn->query($sql);
$mesure = $result->fetch_assoc() ?? [];

// Récupération des seuils
$sql_seuil = "SELECT * FROM seuils LIMIT 1";
$result_seuil = $conn->query($sql_seuil);
$seuil = $result_seuil->fetch_assoc() ?? [];

// Catégories et données à tracer
$categories = ["Tension", "Courant", "Puissance", "Puissance Réactive", "Facteur de Puissance", "Fréquence"];

$mesures = [
    floatval($mesure['tension'] ?? 0),
    floatval($mesure['courant'] ?? 0),
    floatval($mesure['puissance'] ?? 0),
    floatval($mesure['puissance_reactive'] ?? 0),
    floatval($mesure['facteur_puissance'] ?? 0),
    floatval($mesure['frequence'] ?? 0)
];

$seuils = [
    floatval($seuil['tension'] ?? 0),
    floatval($seuil['courant'] ?? 0),
    floatval($seuil['puissance'] ?? 0),
    floatval($seuil['puissance_reactive'] ?? 0),
    floatval($seuil['facteur_puissance'] ?? 0),
    floatval($seuil['frequence'] ?? 0)
];

echo json_encode([
    "categories" => $categories,
    "mesures" => $mesures,
    "seuils" => $seuils
]);
?>
