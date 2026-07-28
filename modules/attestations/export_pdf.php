<?php
/**
 * export_pdf.php — Génération PDF des attestations (DomPDF)
 * GestiSec IFP-3IA — 2 modèles, réservés aux apprenants IFP-3IA :
 *   - attestation_formation : Attestation de fin de formation
 *   - certificat_scolarite  : Certificat de scolarité
 */

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

requireLogin();

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(404); exit('Attestation introuvable.'); }

// ── 1. Récupération ──────────────────────────────────────────
$stmt = $db->prepare(
    "SELECT att.*, ap.matricule, ap.date_naissance, ap.lieu_naissance, f.nom AS filiere_nom
     FROM attestation att
     LEFT JOIN apprenants ap ON ap.id = att.apprenant_id
     LEFT JOIN filieres f    ON f.id  = ap.filiere_id
     WHERE att.id = ?"
);
$stmt->execute([$id]);
$att = $stmt->fetch();
if (!$att) { http_response_code(404); exit('Attestation introuvable (id='.$id.').'); }

$type = $att['type'] ?? 'attestation_formation';

// ── Année académique : celle enregistrée sur le document si présente,
//    sinon l'année active courante (pour les anciens documents) ─────
$anneeAcademique = $att['annee_academique'] ?: null;
if (!$anneeAcademique) {
    $anneeRow = $db->query(
        "SELECT libelle FROM annees_academiques WHERE statut = 'Active' ORDER BY id DESC LIMIT 1"
    )->fetch();
    $anneeAcademique = $anneeRow['libelle'] ?? date('Y') . '-' . (date('Y') + 1);
}

// ── 2. Données ───────────────────────────────────────────────
$nom        = strtoupper(trim($att['name'] ?? ''));
if (!$nom)   $nom = 'INCONNU';
$specialty  = $att['filiere_nom']    ?? '';
$startDate  = $att['start_date']     ?? null;
$endDate    = $att['end_date']       ?? null;
$birthDate  = $att['date_naissance'] ?? null;
$birthPlace = $att['lieu_naissance'] ?? '..........';
$matricule  = $att['matricule']      ?? '..........';

function fmtD($v): string {
    $v = trim((string)$v);
    if (!$v || $v === '0000-00-00') return '..........';
    if (preg_match('#\d{2}/\d{2}/\d{4}#', $v)) return $v;
    $ts = strtotime($v);
    return $ts ? date('d/m/Y', $ts) : $v;
}

$data = [
    'nom'        => $nom,
    'dNais'      => $birthDate,
    'birthPlace' => $birthPlace ?: '..........',
    'dDebut'     => $startDate,
    'dFin'       => $endDate,
    'specialty'  => $specialty,
    'matricule'  => $matricule ?: '..........',
    'annee'      => $anneeAcademique,
    'signataireNom'   => $att['signataire_nom']   ?? '',
    'signataireTitre' => $att['signataire_titre'] ?? '',
];

// ── 3. Images ────────────────────────────────────────────────
$assets = realpath(__DIR__ . '/../../assets') . '/';

function b64img(string $path, string $mime = 'image/png'): string {
    return file_exists($path)
        ? 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path))
        : '';
}

$img = [
    'frame'   => b64img($assets . 'cert_frame.png'),
    'logoIFP' => b64img($assets . 'ifp_border_top.png'),
    'phone'   => b64img($assets . 'cert_logo_ifp.png'),
    'qr'      => b64img($assets . 'cert_phone.png'),
    'entete'  => b64img($assets . 'entete.PNG'),
];

// ── 4. Formatage dates ───────────────────────────────────────
function formatDateFR(?string $date): string {
    if (!$date || $date === '0000-00-00') return '..........';
    $ts = strtotime($date);
    if (!$ts) return $date;
    $mois = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    $jour = date('d', $ts);
    $moisNum = (int)date('m', $ts) - 1;
    $annee = date('Y', $ts);
    return $jour . ' ' . $mois[$moisNum] . ' ' . $annee;
}

// ── 5. Construction HTML ─────────────────────────────────────
function buildAttestationHtml(string $type, array $d, array $img): string
{
    $nom = $d['nom']; $dNais = formatDateFR($d['dNais']); $birthPlace = $d['birthPlace'];
    $dDebut = formatDateFR($d['dDebut']); $dFin = formatDateFR($d['dFin']); $specialty = $d['specialty'];
    $matricule = $d['matricule']; $annee = $d['annee'];
    $signataireNom = $d['signataireNom'] ?? ''; $signataireTitre = $d['signataireTitre'] ?? '';
    $watermark = 'IFP-3IA';

    // ═══════════════════════════════════════════════════════════
    // ATTESTATION DE FIN DE FORMATION (paysage, avec bordures)
    // ═══════════════════════════════════════════════════════════
    if ($type === 'attestation_formation') {
        $css = "
        * { margin:0; padding:0; box-sizing:border-box; }
        @page { margin:0; }
        body { font-family: Georgia, serif; color:#1a2e6b; }
        .page { position:relative; width:297mm; height:210mm; overflow:hidden; }
        .frame { position:absolute; top:15mm; left:15mm; width:267mm; height:180mm; }
        .frame-line  { position:absolute; top:15mm; left:15mm; width:267mm; height:180mm; border:1.2px solid #1a2e6b; }
        .frame-line2 { position:absolute; top:18mm; left:18mm; width:261mm; height:174mm; border:1px solid #1a2e6b; }
        .watermark { position:absolute; top:60mm; left:0; width:297mm; text-align:center; white-space:nowrap;
                     font-size:175pt; font-weight:bold; color:#1a2e6b; opacity:0.07;
                     letter-spacing:4pt; transform:rotate(-20deg); }
        .vbox { position:absolute; top:20mm; left:34mm; width:229mm; height:168mm; border-collapse:collapse; }
        .vcell { height:168mm; vertical-align:middle; }
        .header-table { width:100%; border-collapse:collapse; }
        .header-table td { vertical-align:middle; }
        .sep { border:none; border-top:2px solid #1a2e6b; margin:2mm 0; }
        .cert-body { text-align:center; color:#1a2e6b; }
        .footer-table { width:130mm; margin:0 auto; border-collapse:collapse; }
        .footer-table td { vertical-align:bottom; }
        .fait { font-size:10pt; margin-bottom:7mm; white-space:nowrap; position:relative; top:7mm; }
        .fill { display:inline-block; width:20mm; border-bottom:1px solid #1a2e6b; }
        .sig { font-size:13pt; font-style:italic; }
        .ico { width:6mm; height:auto; vertical-align:middle; margin-right:3px; }
        .logo-head { text-align:center; margin-bottom:2mm; }
        .logo-head img { width:30mm; height:auto; vertical-align:middle; margin-right:6mm; }
        .inst-name { display:inline-block; vertical-align:middle; text-align:center; max-width:160mm;
                     font-size:16pt; font-weight:bold; text-transform:uppercase; line-height:1.25; }
        .arrete { text-align:center; font-size:8pt; font-style:italic; font-weight:bold; margin:1.5mm 0 2mm; }
        .qr { width:20mm; height:auto; position:relative; top:7mm; }
        .phone-line { font-size:10pt; font-weight:bold; }
        .cert-title { text-align:center; font-size:26pt; font-weight:bold; text-transform:uppercase;
                      letter-spacing:1pt; border-top:2px solid #1a2e6b; border-bottom:2px solid #1a2e6b;
                      padding:3mm 0; margin:2mm 0 5mm; }
        .cert-body { font-size:14pt; line-height:1.9; }
        ";

        $body = "
        <div class='logo-head'>
          <img src='{$img['logoIFP']}' alt='Logo'>
          <span class='inst-name'>INSTUTUT DE FORMATION PROFESSIONNELLE<br>EN INGENIERIE INFORMATIQUE APPLIQUEE</span>
        </div>
        <hr class='sep'>
        <div class='arrete'>ARRETE/ORDER N&deg;000366/MINFOP/SG/DFOP/SDGSF/CSACD/CSACD/CBAC du/of 10 juin 2025</div>
        <div class='cert-title'>ATTESTATION DE FIN DE FORMATION</div>
        <div class='cert-body'>
          Nous soussignons, IFP-3IA, certifions par la pr&eacute;sente que <b>$nom</b>, n&eacute; le
          <b>$dNais</b> &agrave; <b>$birthPlace</b>, a suivie r&eacute;guli&egrave;rement une formation
          professionnelle au sein de notre institut du <b>$dDebut</b> au <b>$dFin</b> en <b>$specialty</b>.
        </div>
        <div class='cert-body' style='margin-top:5mm;'>
          En foi de quoi, le pr&eacute;sent document lui est d&eacute;livr&eacute; pour servir et valoir ce que de droit.
        </div>";

        $footer = "
        <table class='footer-table'>
          <tr>
            <td style='width:34%'>
              <div class='phone-line'><img class='ico' src='{$img['phone']}' alt='Tel'> 699159058 / 6 52430272</div>
            </td>
            <td style='width:22%; text-align:center;'><img class='qr' src='{$img['qr']}' alt='QR'></td>
            <td style='width:44%; text-align:right;'>
              <div class='fait'>Fait &agrave; Dschang, le <span class='fill'></span></div>
              <div class='sig'>Signature</div>
            </td>
          </tr>
        </table>";

        return "<!DOCTYPE html><html><head><meta charset='UTF-8'><style>$css</style></head><body>
          <div class='page'>
            <div class='frame-line'></div>
            <div class='frame-line2'></div>
            <img class='frame' src='{$img['frame']}'>
            <div class='watermark'>$watermark</div>
            <table class='vbox'><tr><td class='vcell'>$body $footer</td></tr></table>
          </div>
        </body></html>";
    }

    // ═══════════════════════════════════════════════════════════
    // CERTIFICAT DE SCOLARITÉ (portrait, simple, sans bordures)
    // ═══════════════════════════════════════════════════════════
    // ═══════════════════════════════════════════════════════════
// CERTIFICAT DE SCOLARITÉ (portrait, simple, sans bordures)
// ── Fix : texte qui ne se coupe plus à droite ───────────
$css = "
@page { 
  margin: 10mm 6mm; 
}

html, body {
  margin: 0;
  padding: 0;
  width: 210mm;
  overflow: hidden; /* évite le rendu débordant */
}

body { 
  font-family: Georgia, serif; 
  color:#000; 
}

.page { 
  width:210mm; 
  height:297mm; 
  position:relative;
}

.watermark { 
  position:absolute; 
  top:70mm; 
  left:-10mm; 
  width:230mm; 
  text-align:center; 
  white-space:nowrap; 
  font-size:130pt; 
  font-weight:bold; 
  color:#1a2e6b; 
  opacity:0.06;
  letter-spacing:4pt; 
  transform:rotate(-20deg); 
}

.content {
  position:relative;
  width: 198mm; /* 210 - marges approx */
  margin: 0 auto;
}

.header-img {
  text-align:center;
  margin-bottom:7mm;
}

.header-img img {
  max-width: 180mm;
  width: auto;
  height: auto;
  display:block;
  margin: 0 auto;
}

.cert-title { 
  text-align:center; 
  font-size:13.5pt; 
  font-weight:bold; 
  text-transform:uppercase;
  letter-spacing:1pt; 
  margin:7mm 0 4mm; 
}

.cert-body { 
  text-align:justify; 
  color:#000; 
  font-size:9pt;
  line-height:1.35;

  /* clés pour éviter coupure à droite */
  overflow: hidden;
  word-wrap: break-word;
  overflow-wrap: break-word;
  word-break: break-word;
}

.directeur { 
  text-align:right; 
  font-size:9pt; 
  font-weight:bold; 
  margin-top:15mm;
}
";

$signataireNomComplet = $signataireNom ?: 'NKENFACK NKEMBIET Auriol';

$body = "
<div class='content'>
  <div class='header-img'>
    <img src='{$img['entete']}' alt='En-tête' >
  </div>

  <div class='cert-title'>CERTIFICAT DE SCOLARIT&Eacute;</div>

  <div class='cert-body'>
    Je soussign&eacute;, 
    <b>$signataireNomComplet</b>, Directeur de l&rsquo;Institut de Formation Professionnelle
    en Ing&eacute;nierie Informatique Appliqu&eacute;e (IFP-3IA), certifie que <b>$nom</b>, n&eacute;(e) le
    <b>$dNais</b> &agrave; <b>$birthPlace</b>, est inscrit(e) dans notre Institut de Formation Professionnelle
    pour l&rsquo;ann&eacute;e acad&eacute;mique <b>$annee</b> option <b>$specialty</b>,
    matricule <b>$matricule</b>.
  </div>

  <div class='cert-body' style='margin-top:4mm;'>
    En foi de quoi, le pr&eacute;sent document lui est d&eacute;livr&eacute; pour servir &agrave; toutes fins utiles.
  </div>

  <div class='directeur'>
    FAIT A DSCHANG, le<br><br><br>
    LE DIRECTEUR
  </div>
</div>";
}

// ── 6. Génération ────────────────────────────────────────────
$prefix = $type === 'certificat_scolarite' ? 'CERTIF_SCOLARITE_IFP' : 'ATTEST_FORMATION_IFP';
$html = buildAttestationHtml($type, $data, $img);

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', true);
$options->set('defaultFont', 'Georgia');
$options->set('dpi', 150);

$dompdf = new Dompdf($options);
$dompdf->setPaper('A4', $type === 'certificat_scolarite' ? 'portrait' : 'landscape');
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->render();

$filename = $prefix
    . '_' . preg_replace('/[^A-Za-z0-9_]/', '_', substr($nom, 0, 25))
    . '_' . date('Ymd') . '.pdf';

$dompdf->stream($filename, ['Attachment' => true]);
exit;