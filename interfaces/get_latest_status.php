<?php
// Connexion à la base de données
$host = "localhost";
$user = "root"; 
$pass = "";
$dbname = "interface_inverseur"; 

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die(json_encode(["error" => "Connexion échouée: " . $conn->connect_error]));
}

// Récupérer la dernière mesure
$sql = "SELECT current_source, date_enregistrement FROM mesures ORDER BY date_enregistrement DESC LIMIT 1";
$result = $conn->query($sql);
$latest_measure = $result->fetch_assoc() ?? ['current_source' => '0', 'date_enregistrement' => ''];

$current_source = $latest_measure['current_source'];

// Récupérer la date de la dernière inversion
$last_inversion_date = "Aucune inversion enregistrée";
$sql_all_measures = "SELECT current_source, date_enregistrement FROM mesures ORDER BY date_enregistrement DESC LIMIT 1000";
$result_all_measures = $conn->query($sql_all_measures);

if ($result_all_measures && $result_all_measures->num_rows > 1) {
    $previous_source = null;
    while ($row = $result_all_measures->fetch_assoc()) {
        $current_row_source = $row['current_source'];
        $current_date = $row['date_enregistrement'];
        
        // Débogage : journaliser les valeurs pour vérifier
        error_log("Source actuelle: $current_row_source, Source précédente: $previous_source, Date: $current_date");

        if ($previous_source !== null && $previous_source != $current_row_source && ($current_row_source == '1' || $current_row_source == '2') && ($previous_source == '1' || $previous_source == '2')) {
            $last_inversion_date = $current_date;
            error_log("Inversion détectée à la date: $last_inversion_date");
            break;
        }
        $previous_source = $current_row_source;
    }
}

// Retourner les données en JSON
echo json_encode([
    "current_source" => $current_source,
    "last_inversion_date" => $last_inversion_date
]);
?>