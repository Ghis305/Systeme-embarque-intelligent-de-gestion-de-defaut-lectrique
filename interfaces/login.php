<?php
session_start();

$host = 'localhost';
$dbname = 'interface_inverseur';
$username = 'root';
$password = '';

header('Content-Type: application/json; charset=UTF-8');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $submitted_password = isset($_POST['password']) ? trim($_POST['password']) : '';

        if (empty($email) || empty($submitted_password)) {
            echo json_encode(['status' => 'error', 'message' => 'Veuillez remplir tous les champs.']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($submitted_password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['phone'] = $user['phone'];
            echo json_encode([
                'status' => 'success',
                'redirect' => 'validation_connexion.php?phone=' . urlencode($user['phone'])
            ]);
        } else {
            echo json_encode([
                'status' => 'error',
                'message' => 'Email ou mot de passe incorrect. Veuillez saisir les identifiants corrects.'
            ]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Méthode non autorisée']);
    }
} catch (PDOException $e) {
    echo json_encode(['status' => 'error', 'message' => 'Erreur serveur : ' . $e->getMessage()]);
}
exit;
?>