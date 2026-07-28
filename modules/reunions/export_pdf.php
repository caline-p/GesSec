<?php
// modules/reunions/export_pdf.php — Exporter les réunions en PDF
// Supporte l'export complet (toutes les réunions) ou une réunion unique (?single=ID)

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();

// ── Mode : réunion unique ──────────────────────────────────
if (isset($_GET['single'])) {
    $id = (int)$_GET['single'];
    $stmt = $db->prepare("SELECT * FROM reunions WHERE id = ?");
    $stmt->execute([$id]);
    $reunion = $stmt->fetch();
    $reunions = $reunion ? [$reunion] : [];
    $filename = 'Reunion_' . date('Y-m-d') . '.pdf';
    $title    = 'Fiche de réunion';
} else {
    // ── Mode : export complet ────────────────────────────────
    $reunions = $db->query("SELECT * FROM reunions ORDER BY date_reunion DESC")->fetchAll();
    $filename = 'Reunions_' . date('Y-m-d') . '.pdf';
    $title    = 'Agenda des réunions';
}

// Créer le PDF
require_once __DIR__ . '/../../config/pdf.php';
$pdf = new PDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT);
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);
$pdf->SetMargins(15, 50, 15);
$pdf->SetAutoPageBreak(TRUE, 20);

// Watermark
$headerImage = __DIR__ . '/../../assets/entete.PNG';
$pdf->setWatermarkImage($headerImage, 0.06);

// Première page
$pdf->AddPage();

// En-tête établissement
if (file_exists($headerImage)) {
    $pdf->Image($headerImage, 15, 15, 190, 32);
}
$pdf->SetY(50);

// Titre
$pdf->SetFont('helvetica', 'B', 14);
$pdf->SetTextColor(31, 56, 100);
$pdf->Cell(0, 8, $title, 0, 1, 'C');
$pdf->Ln(6);

if (empty($reunions)) {
    $pdf->SetFont('helvetica', '', 10);
    $pdf->SetTextColor(107, 107, 107);
    $pdf->Cell(0, 6, 'Aucune réunion à exporter.', 0, 1, 'C');
} else {
    // ── Tableau des réunions ───────────────────────────────
    $pdf->SetFont('helvetica', 'B', 9);
    $pdf->SetFillColor(46, 117, 182);
    $pdf->SetTextColor(255, 255, 255);

    $headers = ['Titre', 'Date', 'Lieu', 'Statut', 'CR'];
    $w = [50, 25, 40, 25, 35];

    for ($i = 0; $i < count($headers); $i++) {
        $pdf->Cell($w[$i], 7, $headers[$i], 1, 0, 'C', TRUE);
    }
    $pdf->Ln();

    $pdf->SetFont('helvetica', '', 8);
    $pdf->SetTextColor(0, 0, 0);
    $fill = FALSE;

    foreach ($reunions as $r) {
        $pdf->SetFillColor($fill ? 235 : 255, $fill ? 243 : 255, $fill ? 251 : 255);
        $pdf->Cell($w[0], 7, substr($r['titre'], 0, 25), 1, 0, 'L', $fill);
        $pdf->Cell($w[1], 7, date('d/m/Y', strtotime($r['date_reunion'])), 1, 0, 'C', $fill);
        $pdf->Cell($w[2], 7, substr($r['lieu'] ?? '—', 0, 18), 1, 0, 'L', $fill);
        $pdf->Cell($w[3], 7, ucfirst(str_replace('_', ' ', $r['statut'])), 1, 0, 'C', $fill);
        $cr = !empty($r['compte_rendu']) ? '✓ Oui' : '— Non';
        $pdf->Cell($w[4], 7, $cr, 1, 1, 'C', $fill);
        $fill = !$fill;
    }

    // Total
    $pdf->SetFont('helvetica', 'B', 8);
    $pdf->SetTextColor(107, 107, 107);
    $pdf->Ln(4);
    $pdf->Cell(0, 5, 'Total : ' . count($reunions) . ' réunion(s)', 0, 1);
}

// Télécharger
$pdf->Output($filename, 'D');
?>