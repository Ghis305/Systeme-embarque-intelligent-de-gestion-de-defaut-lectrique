<?php
$host = 'localhost';
$dbname = 'interface_inverseur';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $period = isset($_GET['period']) ? $_GET['period'] : 'today';
    $timeFilter = isset($_GET['timeFilter']) ? $_GET['timeFilter'] : null;

    // Définir la période de filtrage
    $dateCondition = '';
    if ($period === 'today') {
        $dateCondition = "DATE(date_enregistrement) = CURDATE()";
    } elseif ($period === 'week') {
        $dateCondition = "date_enregistrement >= DATE_SUB(CURDATE(), INTERVAL 1 WEEK)";
    } elseif ($period === 'month') {
        $dateCondition = "date_enregistrement >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
    }

    // Ajouter un filtre temporel si spécifié
    $timeCondition = '';
    if ($timeFilter) {
        if ($timeFilter === 'hour') {
            $timeCondition = " AND DATE_FORMAT(date_enregistrement, '%Y-%m-%d %H:00:00') = DATE_FORMAT(date_enregistrement, '%Y-%m-%d %H:00:00')";
        } elseif ($timeFilter === 'minute') {
            $timeCondition = " AND DATE_FORMAT(date_enregistrement, '%Y-%m-%d %H:%i:00') = DATE_FORMAT(date_enregistrement, '%Y-%m-%d %H:%i:00')";
        } elseif ($timeFilter === 'second') {
            $timeCondition = " AND DATE_FORMAT(date_enregistrement, '%Y-%m-%d %H:%i:%s') = DATE_FORMAT(date_enregistrement, '%Y-%m-%d %H:%i:%s')";
        } elseif ($timeFilter === '30min') {
            $timeCondition = " AND DATE_FORMAT(date_enregistrement, '%i') IN ('00', '30')";
        }
    }

    $query = "SELECT date_enregistrement, classe, ROUND(RAND() * (100-85) + 85) as confidence 
              FROM mesures 
              WHERE $dateCondition $timeCondition 
              ORDER BY date_enregistrement DESC";
    $stmt = $pdo->query($query);
    $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les données en JSON
    header('Content-Type: application/json');
    echo json_encode($logs);
} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>