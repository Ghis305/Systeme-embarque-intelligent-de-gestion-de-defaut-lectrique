<?php
header('Content-Type: application/json');

// Désactiver la mise en cache
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

$host = "localhost";
$dbname = "interface_inverseur";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Récupérer les messages d'alertes des dernières 24 heures
    $stmt = $pdo->query("
        SELECT m.classe, m.date_enregistrement, a.message, a.niveau
        FROM mesures m
        JOIN message_alertes a ON m.classe = a.classe
        WHERE m.date_enregistrement >= NOW() - INTERVAL 1 DAY
        ORDER BY m.date_enregistrement DESC
    ");
    $alertes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Filtrer les doublons côté serveur
    $alertesFiltrees = [];
    $dernierMessage = null;
    foreach ($alertes as $alerte) {
        if ($alerte['message'] !== $dernierMessage) {
            $alertesFiltrees[] = [
                'message' => $alerte['message'],
                'niveau' => $alerte['niveau'],
                'date_enregistrement' => date('d/m/Y H:i:s', strtotime($alerte['date_enregistrement']))
            ];
            $dernierMessage = $alerte['message'];
        }
    }

    echo json_encode(['alertes' => $alertesFiltrees]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur de connexion à la base de données : ' . $e->getMessage()]);
}
?>