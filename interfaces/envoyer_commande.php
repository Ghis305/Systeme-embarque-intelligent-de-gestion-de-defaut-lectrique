<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $bouton = $_POST['bouton'];
    $valeur = $_POST['valeur'];

    $url = "http://192.168.1.102/api/update_state";

    // Créer un tableau PHP puis le convertir en JSON
    $data = array(
        'bouton' => $bouton,
        'valeur' => $valeur
    );
    $jsonData = json_encode($data);

    // Initialiser cURL
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

    // Dire que le contenu est du JSON
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Content-Length: ' . strlen($jsonData)
    ));

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo 'Erreur cURL: ' . curl_error($ch);
    }
    curl_close($ch);

    echo $response;
}
?>
