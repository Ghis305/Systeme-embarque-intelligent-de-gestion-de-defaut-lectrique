<?php
// Connexion à la base de données
$host = "localhost";
$dbname = "interface_inverseur";
$username = "root";
$password = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Requête pour récupérer les états des boutons
    $stmt = $pdo->query("SELECT nom_bouton, etat FROM etats_boutons");
    $etatsBoutons = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Retourner les états des boutons sous forme de JSON
    echo json_encode($etatsBoutons);
} catch (PDOException $e) {
    echo json_encode(["error" => "Erreur de connexion : " . $e->getMessage()]);
    exit();
}
?>
