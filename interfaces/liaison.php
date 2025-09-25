<?php
// Paramètres de connexion à la base de données
$host = "localhost";
$user = "root";  
$password = "";  
$database = "interface_inverseur";  

// Connexion à MySQL
$conn = new mysqli($host, $user, $password, $database);

// Vérifier la connexion
if ($conn->connect_error) {
    die("Erreur de connexion à la base de données : " . $conn->connect_error);
}

// Vérifier si on a reçu les données en GET ou POST
if ($_SERVER["REQUEST_METHOD"] === "POST" || $_SERVER["REQUEST_METHOD"] === "GET") {
    $tension = isset($_REQUEST['tension']) ? floatval($_REQUEST['tension']) : null;
    $courant = isset($_REQUEST['courant']) ? floatval($_REQUEST['courant']) : null;
    $puissance = isset($_REQUEST['puissance']) ? floatval($_REQUEST['puissance']) : null;
    $puissance_reactive = isset($_REQUEST['puissance_reactive']) ? floatval($_REQUEST['puissance_reactive']) : null;
    $facteur_puissance = isset($_REQUEST['facteur_puissance']) ? floatval($_REQUEST['facteur_puissance']) : null;
    $frequence = isset($_REQUEST['frequence']) ? floatval($_REQUEST['frequence']) : null;
    $classe = isset($_REQUEST['classe']) ? intval($_REQUEST['classe']) : null;
    $current_source = isset($_REQUEST['current_source']) ? intval($_REQUEST['current_source']) : null;
    
      // Pour voir les valeurs brutes reçues
       error_log("🔍 Reçu => " . print_r($_REQUEST, true)); 
    // Vérifier si toutes les données nécessaires sont présentes
    if ($tension !== null && $courant !== null && $puissance !== null && 
        $puissance_reactive !== null && $facteur_puissance !== null && 
        $frequence !== null && $classe !== null && $current_source !== null) {

        // Requête SQL pour insérer les données
        $sql = "INSERT INTO mesures (tension, courant, puissance, puissance_reactive, facteur_puissance, frequence, classe, current_source)
                VALUES ('$tension', '$courant', '$puissance', '$puissance_reactive', '$facteur_puissance', '$frequence', '$classe', '$current_source')";

        if ($conn->query($sql) === TRUE) {
            echo "Données enregistrées avec succès !";
        } else {
            echo "Erreur SQL : " . $conn->error;
        }
    } else {
        echo "Données incomplètes reçues !";
    }
} else {
    echo "Requête non autorisée, utilisez GET ou POST.";
}

// Fermer la connexion
$conn->close();
?> 






