<?php
header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$query = $data['query'] ?? '';

if (!$query) {
    echo json_encode(['response' => 'Aucune question fournie.']);
    exit;
}

$apiKey = "a2dd257d-09d8-4a76-9096-6bdce832b214"; // Clé que tu as fournie
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.kluster.ai/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    'messages' => [
        ['role' => 'system', 'content' => 'You are a helpful assistant.'],
        ['role' => 'user', 'content' => $query]
    ],
    'model' => 'meta-llama/Llama-4-Maverick-17B-128E-Instruct-FP8', // Exemple de modèle
    'stream' => false,
    'temperature' => 0.7
]));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey
]);

$certPath = 'C:/wamp64/www/interfaces/cacert.pem';
curl_setopt($ch, CURLOPT_CAINFO, $certPath);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

$response = curl_exec($ch);
if (curl_errno($ch)) {
    $error = 'Erreur lors de l\'appel à l\'API : ' . curl_error($ch);
    error_log($error);
    echo json_encode(['response' => $error]);
} else {
    $result = json_decode($response, true);
    if (isset($result['choices'][0]['message']['content'])) {
        echo json_encode(['response' => $result['choices'][0]['message']['content']]);
    } else {
        error_log('Réponse API brute : ' . $response); // Débogage
        echo json_encode(['response' => 'Désolé, je n’ai pas compris votre demande.']);
    }
}
curl_close($ch);
?>