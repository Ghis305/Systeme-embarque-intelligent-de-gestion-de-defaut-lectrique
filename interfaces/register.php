<?php
header('Content-Type: text/plain');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "interface_inverseur";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $establishment_name = $_POST['establishment_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $password = password_hash($_POST['password'] ?? '', PASSWORD_DEFAULT);
        $address = $_POST['address'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $identification = $_POST['identification'] ?? '';
        $verification_code = sprintf("%06d", mt_rand(100000, 999999));

        if (empty($establishment_name) || empty($email) || empty($_POST['password']) || 
            empty($address) || empty($phone) || empty($identification)) {
            echo "error";
            exit;
        }

        $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $count = $stmt->fetchColumn();

        if ($count > 0) {
            echo "email_exists";
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO users (establishment_name, email, password, address, phone, identification, verification_code) 
            VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$establishment_name, $email, $password, $address, $phone, $identification, $verification_code]);

        echo "success";
        exit;
    }
} catch(PDOException $e) {
    echo "error";
    exit;
}

$conn = null;
?>