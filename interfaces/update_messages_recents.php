<?php
// update_messages_recents.php

// Connexion à la base de données
$conn = new mysqli('localhost', 'root', '', 'interface_inverseur');
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// Récupère le dernier message et son niveau à partir des dernières mesures
$sql = "SELECT m.message, m.niveau 
        FROM mesures AS ms 
        JOIN message_alertes AS m ON ms.classe = m.classe 
        ORDER BY ms.date_enregistrement DESC 
        LIMIT 1";

$result = $conn->query($sql);

if ($result && $row = $result->fetch_assoc()) {
    $message = $row['message'];
    $niveau = $row['niveau'];

    // Vérifie si ce message existe déjà dans messages_recents
    $check = $conn->prepare("SELECT COUNT(*) as total FROM messages_recents WHERE message = ?");
    $check->bind_param("s", $message);
    $check->execute();
    $checkResult = $check->get_result()->fetch_assoc();

    if ($checkResult['total'] == 0) {
        // Insère le message s’il n’existe pas déjà
        $insert = $conn->prepare("INSERT INTO messages_recents (message, niveau) VALUES (?, ?)");
        $insert->bind_param("ss", $message, $niveau);
        $insert->execute();
    }

    // Garde seulement les 2 messages les plus récents
    $conn->query("DELETE FROM messages_recents WHERE id NOT IN (
        SELECT id FROM (SELECT id FROM messages_recents ORDER BY date_enregistrement DESC LIMIT 2) AS temp
    )");
}

$conn->close();
?>
