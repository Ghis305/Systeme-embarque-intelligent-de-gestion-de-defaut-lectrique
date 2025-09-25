<?php
$host = "localhost";
$db = "interface_inverseur";
$user = "root";
$pass = ""; // À adapter selon ton Wamp

$conn = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Dernière mesure
$stmt = $conn->query("SELECT * FROM mesures ORDER BY id DESC LIMIT 1");
$mesure = $stmt->fetch(PDO::FETCH_ASSOC);

// Définir les grandeurs (tu peux aussi les inclure depuis un fichier commun)
$grandeurs = [
    "Tension" => ["colonne" => "tension", "unite" => "V"],
    "Courant" => ["colonne" => "courant", "unite" => "A"],
    "Fréquence" => ["colonne" => "frequence", "unite" => "Hz"],
    "Puissance Active" => ["colonne" => "puissance", "unite" => "W"],
    "Puissance Apparente" => ["colonne" => "puissance_apparente", "unite" => "VA"],
    "Puissance Réactive" => ["colonne" => "puissance_reactive", "unite" => "VAR"]
];

foreach ($grandeurs as $nom => $info) {
    $colonne = $info['colonne'];
    $unite = $info['unite'];

    if ($nom == "Puissance Active") {
        $valeur = $mesure['puissance'] ?? 'N/A';
    } elseif ($nom == "Puissance Apparente") {
        $valeur = $mesure['puissance_apparente'] ?? 'N/A';
    } elseif ($nom == "Puissance Réactive") {
        $valeur = $mesure['puissance_reactive'] ?? 'N/A';
    } else {
        $valeur = isset($mesure[$colonne]) ? $mesure[$colonne] : 'N/A';
    }

    echo "<tr>";
    echo "<td>$nom</td>";
    echo "<th class='text-center valeur-dynamique' data-colonne='$colonne'>$valeur</th>";
    echo "<td class='text-center'>$unite</td>";
    echo "</tr>";
}
?>
