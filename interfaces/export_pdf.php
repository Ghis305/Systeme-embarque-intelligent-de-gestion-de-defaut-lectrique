<?php
require_once(__DIR__ . '/TCPDF-main/tcpdf.php');

// Connexion à la base de données
$conn = new mysqli("localhost", "root", "", "interface_inverseur");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// Récupération de la dernière mesure
$sql = "SELECT * FROM mesures ORDER BY date_enregistrement DESC LIMIT 1";
$result = $conn->query($sql);
$mesure = $result->fetch_assoc() ?? [];

// Liste des grandeurs
$grandeurs = [
    "Tension" => ["colonne" => "tension", "unite" => "V"],
    "Courant" => ["colonne" => "courant", "unite" => "A"],
    "Puissance Active" => ["colonne" => "puissance", "unite" => "W"],
    "Facteur de Puissance" => ["colonne" => "facteur_puissance", "unite" => ""],
    "Puissance Apparente" => ["colonne" => "puissance_apparente", "unite" => "VA"],
    "Puissance Réactive" => ["colonne" => "puissance_reactive", "unite" => "VAR"],
    "Fréquence" => ["colonne" => "frequence", "unite" => "Hz"]
];

// Création du PDF
$pdf = new TCPDF();
$pdf->AddPage();
$pdf->SetFont('helvetica','B',16);
$pdf->Cell(0,10,'Grandeurs Mesurées',0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('helvetica','B',14);
$pdf->Cell(60,10,'Grandeur',1);
$pdf->Cell(40,10,'Valeur',1);
$pdf->Cell(40,10,'Unité',1);
$pdf->Ln();

$pdf->SetFont('helvetica','',12);
foreach ($grandeurs as $nom => $info) {
    $col = $info['colonne'];
    $valeur = $mesure[$col] ?? 'N/A';
    $pdf->Cell(60,10, $nom,1);
    $pdf->Cell(40,10, $valeur,1);
    $pdf->Cell(40,10, $info['unite'],1);
    $pdf->Ln();
}

$pdf->Output('grandeurs_mesurees.pdf', 'I');
exit;
?>
