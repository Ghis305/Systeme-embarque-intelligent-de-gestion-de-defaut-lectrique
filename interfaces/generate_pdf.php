<?php
// Inclure la bibliothèque TCPDF
require_once(__DIR__ . '/TCPDF-main/tcpdf.php');

// Récupérer les données envoyées par AJAX
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['rows']) || empty($data['rows'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Aucune donnée à exporter']);
    exit;
}

$rows = $data['rows'];

// Créer une instance de TCP<?php
// Inclure la bibliothèque TCPDF
require_once(__DIR__ . '/TCPDF-main/tcpdf.php');

// Récupérer les données envoyées par AJAX
$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['rows']) || empty($data['rows'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Aucune donnée à exporter']);
    exit;
}

$rows = $data['rows'];

// Créer une instance de TCPDF
$pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);

// Définir les métadonnées du PDF
$pdf->SetCreator('Power Suite');
$pdf->SetAuthor('Power Suite');
$pdf->SetTitle('Logs d\'IA - Power Suite');
$pdf->SetSubject('Exportation des logs d\'IA');

// Supprimer les en-têtes et pieds de page par défaut
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Ajouter une page
$pdf->AddPage();

// Ajouter un titre
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Logs d\'IA - Power Suite', 0, 1, 'C');

// Ajouter la date d'exportation (dynamique ou fixée à l'heure actuelle)
$exportDate = date('d/m/Y H:i', strtotime('2025-05-26 14:29:00 Africa/Lagos')); // 14:29 WAT
// Alternative : $exportDate = date('d/m/Y H:i', strtotime('now Africa/Lagos')); // Pour une date dynamique
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 10, 'Exporté le : ' . $exportDate, 0, 1, 'L');

// Préparer le tableau
$html = '<table border="1" cellpadding="3">
    <thead>
        <tr style="background-color:#007bff;color:#ffffff;font-weight:bold;">
            <th width="150">DATE ET HEURE</th>
            <th width="100">ACTION</th>
            <th width="350">DESCRIPTION</th>
            <th width="70" align="center">CONFIANCE</th>
        </tr>
    </thead>
    <tbody>';

// Ajouter les lignes du tableau
foreach ($rows as $row) {
    $html .= '<tr>';
    $html .= '<td width="150">' . htmlspecialchars($row['date'], ENT_QUOTES, 'UTF-8') . '</td>';
    $html .= '<td width="100" style="color:' . htmlspecialchars($row['actionColor'], ENT_QUOTES, 'UTF-8') . ';">' . htmlspecialchars($row['action'], ENT_QUOTES, 'UTF-8') . '</td>';
    $html .= '<td width="350">' . htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8') . '</td>';
    $html .= '<td width="70" align="center" style="color:' . htmlspecialchars($row['confidenceColor'], ENT_QUOTES, 'UTF-8') . ';">' . htmlspecialchars($row['confidence'], ENT_QUOTES, 'UTF-8') . '</td>';
    $html .= '</tr>';
}

$html .= '</tbody></table>';

// Écrire le tableau dans le PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Envoyer le PDF directement au client (uniquement 'D' pour AJAX)
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="logs-ia.pdf"');
ob_end_clean(); // Nettoyer le buffer de sortie pour éviter des erreurs
$pdf->Output('logs-ia.pdf', 'D');
exit;
?>DF
$pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);

// Définir les métadonnées du PDF
$pdf->SetCreator('Power Suite');
$pdf->SetAuthor('Power Suite');
$pdf->SetTitle('Logs d\'IA - Power Suite');
$pdf->SetSubject('Exportation des logs d\'IA');

// Supprimer les en-têtes et pieds de page par défaut
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Ajouter une page
$pdf->AddPage();

// Ajouter un titre
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Logs d\'IA - Power Suite', 0, 1, 'C');

// Ajouter la date d'exportation (14:15 WAT, 26/05/2025)
$exportDate = '26/05/2025 14:15'; // Fixé manuellement pour correspondre à l'heure actuelle
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 10, 'Exporté le : ' . $exportDate, 0, 1, 'L');

// Préparer le tableau
$html = '<table border="1" cellpadding="3">
    <thead>
        <tr style="background-color:#007bff;color:#ffffff;font-weight:bold;">
            <th width="150">DATE ET HEURE</th>
            <th width="100">ACTION</th>
            <th width="350">DESCRIPTION</th>
            <th width="70" align="center">CONFIANCE</th>
        </tr>
    </thead>
    <tbody>';

// Ajouter les lignes du tableau
foreach ($rows as $row) {
    $html .= '<tr>';
    $html .= '<td width="150">' . htmlspecialchars($row['date']) . '</td>';
    $html .= '<td width="100" style="color:' . $row['actionColor'] . ';">' . htmlspecialchars($row['action']) . '</td>';
    $html .= '<td width="350">' . htmlspecialchars($row['description']) . '</td>';
    $html .= '<td width="70" align="center" style="color:' . $row['confidenceColor'] . ';">' . htmlspecialchars($row['confidence']) . '</td>';
    $html .= '</tr>';
}

$html .= '</tbody></table>';

// Écrire le tableau dans le PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Envoyer le PDF au client
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="logs-ia.pdf"');
$pdf->Output('logs-ia.pdf', 'F');

// Sortie directe (le PDF sera récupéré par AJAX)
ob_end_clean();
$pdf->Output('logs-ia.pdf', 'D');
exit;
?>