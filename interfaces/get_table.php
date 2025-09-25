<?php
// get_table.php

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "interface_inverseur");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// Récupération de la dernière mesure
$sql = "SELECT * FROM mesures ORDER BY date_enregistrement DESC LIMIT 1";
$result = $conn->query($sql);
$mesure = $result->fetch_assoc();

$grandeurs = [
    "Tension" => ["colonne" => "tension", "unite" => "V"],
    "Courant" => ["colonne" => "courant", "unite" => "A"],
    "Puissance Active" => ["colonne" => "puissance", "unite" => "W"],
    "Puissance Apparente" => ["colonne" => "puissance", "unite" => "VA"],
    "Puissance Réactive" => ["colonne" => "puissance_reactive", "unite" => "VAR"],
    "Facteur de Puissance" => ["colonne" => "facteur_puissance", "unite" => ""],
    "Fréquence" => ["colonne" => "frequence", "unite" => "Hz"]
];

echo '<table class="table table-white table-hover" style="width: 100%;">';
echo '<thead>
  <tr>
    <th style="background-color: #1775F1; color: white;">GRANDEUR</th>
    <th style="background-color: #1775F1; color: white;" class="text-center">VALEUR</th>
    <th style="background-color: #1775F1; color: white;" class="text-center">UNITÉ</th>
  </tr>
</thead><tbody>';

foreach ($grandeurs as $nom => $info) {
    $colonne = $info['colonne'];
    $unite = $info['unite'];
    $valeur = isset($mesure[$colonne]) ? $mesure[$colonne] : 'N/A';
    echo "<tr>";
    echo "<td>$nom</td>";
    echo "<th class='text-center'>$valeur</th>";
    echo "<td class='text-center'>$unite</td>";
    echo "</tr>";
}

echo '</tbody></table>';
$conn->close();
?>
