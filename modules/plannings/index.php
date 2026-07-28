<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Plannings';
$activePage = 'plannings';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$errors = [];

// =========================================================================
// TRAITEMENT FORMULAIRE
// =========================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'create';
    $titre  = trim($_POST['titre'] ?? '');
    $desc   = trim($_POST['description'] ?? '');
    $type   = $_POST['type'] ?? 'rendez_vous';
    $deb    = $_POST['date_debut'] ?? '';
    $fin    = $_POST['date_fin'] ?: null;
    $lieu   = trim($_POST['lieu'] ?? '');
    $part   = trim($_POST['participant'] ?? '');
    $statut = $_POST['statut'] ?? 'planifie';

    if (!$titre) $errors[] = "Le titre est obligatoire.";
    if (!$deb)   $errors[] = "La date de début est obligatoire.";

    if (empty($errors)) {
        if ($action === 'edit' && ($eid = (int)($_POST['edit_id'] ?? 0))) {
            $db->prepare("UPDATE plannings SET titre=?, description=?, type=?, date_debut=?, date_fin=?, lieu=?, participant=?, statut=? WHERE id=?")
               ->execute([$titre, $desc, $type, $deb, $fin, $lieu, $part, $statut, $eid]);
            setFlash('success', 'Événement modifié.');
        } else {
            $db->prepare("INSERT INTO plannings (titre, description, type, date_debut, date_fin, lieu, participant, statut) VALUES (?, ?, ?, ?, ?, ?, ?, ?)")
               ->execute([$titre, $desc, $type, $deb, $fin, $lieu, $part, $statut]);
            setFlash('success', 'Événement ajouté au planning.');
        }
        header('Location: index.php');
        exit;
    }
}

// =========================================================================
// SUPPRESSION
// =========================================================================
if (isset($_GET['delete'])) {
    $db->prepare("DELETE FROM plannings WHERE id=?")->execute([(int)$_GET['delete']]);
    setFlash('success', 'Événement supprimé.');
    header('Location: index.php');
    exit;
}

// =========================================================================
// EDITION
// =========================================================================
$editItem = null;
if (isset($_GET['edit'])) {
    $stmt = $db->prepare("SELECT * FROM plannings WHERE id=?");
    $stmt->execute([(int)$_GET['edit']]);
    $editItem = $stmt->fetch();
}

// =========================================================================
// NAVIGATION MOIS
// =========================================================================
$mois  = (int)($_GET['mois'] ?? date('n'));
$annee = (int)($_GET['annee'] ?? date('Y'));
$prev  = $mois == 1 ? ['mois' => 12, 'annee' => $annee - 1] : ['mois' => $mois - 1, 'annee' => $annee];
$next  = $mois == 12 ? ['mois' => 1, 'annee' => $annee + 1] : ['mois' => $mois + 1, 'annee' => $annee];

// =========================================================================
// DONNÉES
// =========================================================================
$events = $db->prepare("SELECT * FROM plannings WHERE MONTH(date_debut)=? AND YEAR(date_debut)=? ORDER BY date_debut");
$events->execute([$mois, $annee]);
$events = $events->fetchAll();

$upcoming = $db->query("SELECT * FROM plannings WHERE date_debut >= NOW() ORDER BY date_debut LIMIT 8")->fetchAll();

$stats = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(MONTH(date_debut)=".(int)$mois." AND YEAR(date_debut)=".(int)$annee.") AS ce_mois,
        SUM(date_debut >= NOW() AND statut NOT IN ('annule','effectue')) AS a_venir,
        SUM(statut='effectue') AS effectues,
        SUM(statut='annule') AS annules
    FROM plannings
")->fetch(PDO::FETCH_ASSOC);

$moisNoms = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
$typeColors = [
    'rendez_vous' => '#2E75B6',
    'reunion'     => '#10B981',
    'deplacement' => '#F59E0B',
    'echeance'    => '#EF4444',
];
$typeLabels = [
    'rendez_vous' => '📅 Rendez-vous',
    'reunion'     => '👥 Réunion',
    'deplacement' => '🚗 Déplacement',
    'echeance'    => '⚡ Échéance',
];

// Regroupement par jour
$eventsByDay = [];
foreach ($events as $e) {
    $day = (int)date('j', strtotime($e['date_debut']));
    $eventsByDay[$day][] = $e;
}
?>

<style>
/* ====================================================================
   PLANNINGS — Design system dédié
   ==================================================================== */
:root {
  --pl-primary:   #1B3A6B;
  --pl-primary-l: #2E6DB4;
  --pl-green:     #10B981;
  --pl-orange:    #F59E0B;
  --pl-red:       #EF4444;
  --pl-purple:    #8B5CF6;
  --pl-gray:      #6B7280;
  --pl-gray-l:    #F3F4F6;
}

.pl-page { animation: plFadeIn .35s ease-out; }
@keyframes plFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── HERO ─── */
.pl-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27, 58, 107, .2);
}
.pl-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.pl-hero-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 24px; flex-wrap: wrap;
}
.pl-hero-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.pl-hero-text p {
  margin: 0; font-size: 13px; color: rgba(255,255,255,.75);
}
.pl-hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.pl-hero-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 8px 14px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 80px;
}
.pl-hero-stat-value { font-size: 18px; font-weight: 800; line-height: 1; }
.pl-hero-stat-label {
  font-size: 10px; color: rgba(255,255,255,.75);
  margin-top: 3px; text-transform: uppercase; letter-spacing: .04em;
}

/* ─── Layout 2 colonnes ─── */
.pl-layout {
  display: grid;
  grid-template-columns: 1fr 340px;
  gap: 18px;
  align-items: start;
}
@media (max-width: 1024px) {
  .pl-layout { grid-template-columns: 1fr; }
}

/* ─── Navigation mois ─── */
.pl-month-nav {
  display: flex; align-items: center; justify-content: space-between;
  background: #fff;
  border-radius: 12px;
  padding: 12px 18px;
  margin-bottom: 14px;
  border: 1px solid #E5E7EB;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  flex-wrap: wrap;
  gap: 10px;
}
.pl-month-title {
  font-size: 18px;
  font-weight: 800;
  color: var(--pl-primary);
  margin: 0;
  display: flex; align-items: center; gap: 8px;
  letter-spacing: -.01em;
}
.pl-month-title svg { color: var(--pl-primary-l); }
.pl-month-actions { display: flex; gap: 6px; align-items: center; }

.pl-nav-btn {
  display: inline-flex; align-items: center; gap: 5px;
  padding: 7px 12px;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  color: #1F2937;
  border-radius: 8px;
  font-size: 12.5px; font-weight: 600;
  text-decoration: none;
  transition: all .15s;
}
.pl-nav-btn:hover { background: #F3F4F6; border-color: #D1D5DB; transform: translateY(-1px); }
.pl-nav-btn.is-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
}
.pl-nav-btn.is-primary:hover { box-shadow: 0 4px 14px rgba(27,58,107,.4); }

/* ─── Card générique ─── */
.pl-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  margin-bottom: 14px;
}
.pl-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
  background: #F9FAFB;
}
.pl-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.pl-card-title svg { color: var(--pl-primary-l); }
.pl-card-count { font-size: 12px; color: var(--pl-gray); }
.pl-card-count strong { color: #1F2937; font-weight: 700; }
.pl-card-body { padding: 16px; }

/* ─── Tableau ─── */
.pl-table { width: 100%; border-collapse: collapse; }
.pl-table thead th {
  text-align: left;
  padding: 11px 14px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--pl-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
  white-space: nowrap;
}
.pl-table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background .12s;
}
.pl-table tbody tr:hover { background: #FAFBFC; }
.pl-table tbody tr:last-child { border-bottom: none; }
.pl-table td {
  padding: 12px 14px;
  font-size: 13px;
  color: #1F2937;
  vertical-align: middle;
}

/* ─── Cellule date ─── */
.pl-date-cell {
  display: flex; flex-direction: column; gap: 1px;
  text-align: center;
  min-width: 50px;
}
.pl-date-day {
  font-size: 16px; font-weight: 800;
  color: var(--pl-primary);
  line-height: 1;
}
.pl-date-time {
  font-size: 11px; color: var(--pl-gray);
  font-weight: 500;
}
.pl-date-today .pl-date-day { color: var(--pl-red); }
.pl-date-soon .pl-date-day { color: var(--pl-orange); }

/* ─── Type badge ─── */
.pl-type {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 9px;
  border-radius: 12px;
  font-size: 10.5px; font-weight: 700;
  letter-spacing: .02em;
  white-space: nowrap;
}

/* ─── Badges statut ─── */
.pl-badge {
  display: inline-flex; align-items: center; gap: 3px;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 10.5px; font-weight: 700;
  letter-spacing: .02em;
  white-space: nowrap;
}
.pl-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.pl-badge-green  { background: #DCFCE7; color: #166534; }
.pl-badge-red    { background: #FECACA; color: #991B1B; }
.pl-badge-gray   { background: #F3F4F6; color: #4B5563; }

/* ─── Lieu/Participant ─── */
.pl-info {
  display: flex; align-items: center; gap: 4px;
  font-size: 12px;
  color: #1F2937;
  max-width: 140px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.pl-info svg { color: var(--pl-gray); flex-shrink: 0; }
.pl-info-muted { color: var(--pl-gray); font-size: 12px; }

/* ─── Cellule Actions (CORRIGÉE) ─── */
.pl-actions-cell {
  width: 100px !important;
  min-width: 100px !important;
  max-width: 110px !important;
  text-align: right !important;
  white-space: nowrap !important;
  padding: 8px 14px !important;
}
.pl-actions {
  display: inline-flex;
  gap: 4px;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: nowrap;
}
.pl-action-form {
  display: inline-flex !important;
  margin: 0 !important;
  padding: 0 !important;
  line-height: 0;
}
.pl-icon-btn {
  width: 28px !important;
  min-width: 28px !important;
  max-width: 28px !important;
  height: 28px !important;
  min-height: 28px !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  border-radius: 6px;
  cursor: pointer;
  transition: all .15s;
  text-decoration: none;
  color: #6B7280;
  padding: 0;
  font: inherit;
  line-height: 0;
  flex-shrink: 0;
}
.pl-icon-btn:hover { 
  transform: translateY(-1px); 
  box-shadow: 0 2px 6px rgba(0,0,0,.08); 
}
.pl-icon-btn.edit:hover   { border-color: var(--pl-primary-l); color: var(--pl-primary-l); }
.pl-icon-btn.delete:hover { border-color: var(--pl-red); color: var(--pl-red); background: #FEF2F2; }
.pl-icon-btn svg {
  width: 13px !important;
  height: 13px !important;
  flex-shrink: 0;
  display: block;
}

/* ─── Empty state ─── */
.pl-empty {
  padding: 40px 20px;
  text-align: center;
  color: var(--pl-gray);
}
.pl-empty-icon {
  width: 56px; height: 56px;
  margin: 0 auto 12px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
}
.pl-empty p { margin: 0; font-size: 13px; }

/* ─── Formulaire ─── */
.pl-form-group { margin-bottom: 12px; }
.pl-label {
  display: flex; align-items: center;
  font-size: 12px; font-weight: 600;
  color: #1F2937;
  margin-bottom: 5px;
}
.pl-label .req { color: var(--pl-red); margin-left: 2px; }
.pl-input, .pl-select, .pl-textarea {
  width: 100%;
  padding: 9px 11px;
  border: 1.5px solid #E5E7EB;
  border-radius: 8px;
  font-size: 13px;
  font-family: inherit;
  color: #1F2937; background: #fff;
  transition: all .18s;
}
.pl-input:focus, .pl-select:focus, .pl-textarea:focus {
  outline: none;
  border-color: var(--pl-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.12);
}
.pl-textarea { resize: vertical; min-height: 60px; }

.pl-errors {
  background: #FEF2F2;
  border: 1px solid #FECACA;
  border-left: 4px solid #EF4444;
  border-radius: 8px;
  padding: 10px 14px;
  margin-bottom: 12px;
  font-size: 12.5px;
  color: #991B1B;
}
.pl-errors-list { list-style: none; padding: 0; margin: 0; }
.pl-errors-list li { padding-left: 12px; position: relative; }
.pl-errors-list li::before { content: '•'; position: absolute; left: 0; color: var(--pl-red); }

.pl-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 6px;
  padding: 9px 14px;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  color: #1F2937;
  border-radius: 8px;
  font-size: 12.5px; font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  font-family: inherit;
  transition: all .18s;
}
.pl-btn:hover { background: #F9FAFB; }
.pl-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.pl-btn-primary:hover { box-shadow: 0 4px 14px rgba(27,58,107,.4); }

.pl-form-actions { display: flex; gap: 6px; }
.pl-form-mode {
  display: flex; align-items: center; gap: 5px;
  padding: 5px 9px;
  background: #FEF3C7;
  border: 1px solid #FCD34D;
  border-radius: 6px;
  font-size: 11px; color: #78350F; font-weight: 600;
  margin-bottom: 10px;
}

/* ─── Sidebar : Prochains événements ─── */
.pl-upcoming-item {
  display: flex; gap: 10px;
  padding: 10px 14px;
  border-bottom: 1px solid #F3F4F6;
  align-items: flex-start;
  transition: background .12s;
}
.pl-upcoming-item:hover { background: #FAFBFC; }
.pl-upcoming-item:last-child { border-bottom: none; }
.pl-upcoming-date {
  min-width: 42px; text-align: center;
  background: linear-gradient(135deg, #DBEAFE, #BFDBFE);
  border-radius: 8px;
  padding: 4px 6px;
  flex-shrink: 0;
}
.pl-upcoming-date.is-today {
  background: linear-gradient(135deg, #FECACA, #FCA5A5);
}
.pl-upcoming-day {
  font-size: 16px; font-weight: 800;
  color: var(--pl-primary);
  line-height: 1;
}
.pl-upcoming-date.is-today .pl-upcoming-day { color: #991B1B; }
.pl-upcoming-month {
  font-size: 9.5px; font-weight: 600;
  color: var(--pl-gray);
  text-transform: uppercase;
  margin-top: 1px;
}
.pl-upcoming-content { flex: 1; min-width: 0; }
.pl-upcoming-title {
  font-size: 12.5px; font-weight: 600;
  color: #1F2937;
  margin-bottom: 2px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.pl-upcoming-meta {
  font-size: 11px; color: var(--pl-gray);
  display: flex; align-items: center; gap: 4px;
  flex-wrap: wrap;
}

/* ─── Légende types ─── */
.pl-legend {
  display: flex; gap: 12px; flex-wrap: wrap;
  padding: 10px 14px;
  font-size: 11.5px;
  background: #F9FAFB;
  border-top: 1px solid #F3F4F6;
}
.pl-legend-item {
  display: inline-flex; align-items: center; gap: 5px;
  color: var(--pl-gray);
}
.pl-legend-dot {
  width: 10px; height: 10px;
  border-radius: 3px;
}

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .pl-hero-stats { width: 100%; justify-content: space-between; }
  .pl-hero-stat { flex: 1; min-width: 0; padding: 8px 6px; }
  .pl-month-nav { flex-direction: column; align-items: stretch; }
  .pl-month-actions { justify-content: center; flex-wrap: wrap; }
  .pl-table thead { display: none; }
  .pl-table tbody tr { display: block; padding: 10px; border-bottom: 1px solid #E5E7EB; }
  .pl-table td { display: flex; justify-content: space-between; padding: 5px 0; border: none; gap: 10px; }
  .pl-table td::before { content: attr(data-label); font-weight: 700; color: var(--pl-gray); font-size: 10.5px; text-transform: uppercase; flex-shrink: 0; }
  .pl-actions { justify-content: flex-end; }
  .pl-actions-cell { width: 100% !important; min-width: 0 !important; }
}
</style>

<div class="pl-page">

  <!-- ═══ HERO ═══ -->
  <div class="pl-hero">
    <div class="pl-hero-content">
      <div class="pl-hero-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
            <line x1="16" y1="2" x2="16" y2="6"/>
            <line x1="8" y1="2" x2="8" y2="6"/>
            <line x1="3" y1="10" x2="21" y2="10"/>
          </svg>
          Planning & Agenda
        </h1>
        <p>Organisez vos rendez-vous, réunions et échéances.</p>
      </div>
      <div class="pl-hero-stats">
        <div class="pl-hero-stat">
          <div class="pl-hero-stat-value"><?= $moisNoms[$mois] ?></div>
          <div class="pl-hero-stat-label"><?= $annee ?></div>
        </div>
        <div class="pl-hero-stat">
          <div class="pl-hero-stat-value"><?= (int)$stats['ce_mois'] ?></div>
          <div class="pl-hero-stat-label">Ce mois</div>
        </div>
        <div class="pl-hero-stat">
          <div class="pl-hero-stat-value"><?= (int)$stats['a_venir'] ?></div>
          <div class="pl-hero-stat-label">À venir</div>
        </div>
        <div class="pl-hero-stat">
          <div class="pl-hero-stat-value"><?= (int)$stats['effectues'] ?></div>
          <div class="pl-hero-stat-label">Effectués</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ LAYOUT 2 COLONNES ═══ -->
  <div class="pl-layout">

    <!-- ═══ PARTIE GAUCHE : Navigation + Tableau ═══ -->
    <div>

      <!-- Navigation mois -->
      <div class="pl-month-nav">
        <h2 class="pl-month-title">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
            <line x1="16" y1="2" x2="16" y2="6"/>
            <line x1="8" y1="2" x2="8" y2="6"/>
            <line x1="3" y1="10" x2="21" y2="10"/>
          </svg>
          <?= $moisNoms[$mois] ?> <?= $annee ?>
        </h2>
        <div class="pl-month-actions">
          <a href="?mois=<?= $prev['mois'] ?>&annee=<?= $prev['annee'] ?>" class="pl-nav-btn">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"/>
            </svg>
            Précédent
          </a>
          <a href="?" class="pl-nav-btn is-primary">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="3"/>
            </svg>
            Aujourd'hui
          </a>
          <a href="?mois=<?= $next['mois'] ?>&annee=<?= $next['annee'] ?>" class="pl-nav-btn">
            Suivant
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 18 15 12 9 6"/>
            </svg>
          </a>
        </div>
      </div>

      <!-- Événements du mois -->
      <div class="pl-card">
        <div class="pl-card-header">
          <h3 class="pl-card-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
            </svg>
            Événements du mois
          </h3>
          <span class="pl-card-count">
            <strong><?= count($events) ?></strong> événement<?= count($events)>1?'s':'' ?>
          </span>
        </div>

        <?php if (empty($events)): ?>
          <div class="pl-empty">
            <div class="pl-empty-icon">
              <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
              </svg>
            </div>
            <p>Aucun événement ce mois-ci.</p>
          </div>
        <?php else: ?>
        <div class="table-wrap">
          <table class="pl-table">
            <thead>
              <tr>
                <th>Date</th>
                <th>Titre</th>
                <th>Type</th>
                <th>Lieu</th>
                <th>Participant</th>
                <th>Statut</th>
                <th style="text-align:right">Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php
            $sc = [
                'planifie' => 'pl-badge-blue',
                'confirme' => 'pl-badge-green',
                'annule'   => 'pl-badge-red',
                'effectue' => 'pl-badge-gray',
            ];
            $sl = [
                'planifie' => '📅 Planifié',
                'confirme' => '✓ Confirmé',
                'annule'   => '✗ Annulé',
                'effectue' => '✓ Effectué',
            ];
            $today = date('Y-m-d');
            foreach ($events as $e):
              $ts = strtotime($e['date_debut']);
              $isToday = date('Y-m-d', $ts) === $today;
              $isSoon = $ts > time() && $ts < (time() + 86400);
              $dateClass = $isToday ? 'pl-date-today' : ($isSoon ? 'pl-date-soon' : '');
            ?>
            <tr>
              <td data-label="Date">
                <div class="pl-date-cell <?= $dateClass ?>">
                  <span class="pl-date-day"><?= date('d', $ts) ?></span>
                  <span class="pl-date-time"><?= date('H:i', $ts) ?></span>
                </div>
              </td>

              <td data-label="Titre">
                <strong><?= clean($e['titre']) ?></strong>
                <?php if (!empty($e['description'])): ?>
                  <div style="font-size:11px;color:var(--pl-gray);margin-top:2px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= clean($e['description']) ?>">
                    <?= clean(mb_strimwidth($e['description'], 0, 60, '…')) ?>
                  </div>
                <?php endif; ?>
              </td>

              <td data-label="Type">
                <?php $color = $typeColors[$e['type']] ?? '#6B7280'; ?>
                <span class="pl-type" style="background:<?= $color ?>20;color:<?= $color ?>">
                  <?= $typeLabels[$e['type']] ?? $e['type'] ?>
                </span>
              </td>

              <td data-label="Lieu">
                <?php if (!empty($e['lieu'])): ?>
                  <span class="pl-info" title="<?= clean($e['lieu']) ?>">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                      <circle cx="12" cy="10" r="3"/>
                    </svg>
                    <?= clean($e['lieu']) ?>
                  </span>
                <?php else: ?>
                  <span class="pl-info-muted">—</span>
                <?php endif; ?>
              </td>

              <td data-label="Participant">
                <?php if (!empty($e['participant'])): ?>
                  <span class="pl-info">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                      <circle cx="12" cy="7" r="4"/>
                    </svg>
                    <?= clean($e['participant']) ?>
                  </span>
                <?php else: ?>
                  <span class="pl-info-muted">—</span>
                <?php endif; ?>
              </td>

              <td data-label="Statut">
                <span class="pl-badge <?= $sc[$e['statut']] ?? 'pl-badge-gray' ?>">
                  <?= $sl[$e['statut']] ?? $e['statut'] ?>
                </span>
              </td>

              <td data-label="Actions" class="pl-actions-cell">
                <div class="pl-actions">
                  <a href="?edit=<?= (int)$e['id'] ?>&mois=<?= $mois ?>&annee=<?= $annee ?>" 
                     class="pl-icon-btn edit" title="Modifier" aria-label="Modifier">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                    </svg>
                  </a>
                  <form method="POST" action="?delete=<?= (int)$e['id'] ?>&mois=<?= $mois ?>&annee=<?= $annee ?>" 
                        class="pl-action-form" onsubmit="return confirm('Supprimer cet événement ?')">
                    <button type="submit" class="pl-icon-btn delete" title="Supprimer" aria-label="Supprimer">
                      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"/><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                        <path d="M10 11v6M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>
                      </svg>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Légende -->
        <div class="pl-legend">
          <?php foreach ($typeColors as $key => $color): ?>
            <span class="pl-legend-item">
              <span class="pl-legend-dot" style="background:<?= $color ?>"></span>
              <?= $typeLabels[$key] ?>
            </span>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ═══ SIDEBAR : Formulaire + Prochains événements ═══ -->
    <div>
      <!-- Formulaire -->
      <div class="pl-card">
        <div class="pl-card-header">
          <h3 class="pl-card-title">
            <?php if ($editItem): ?>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
              </svg>
              Modifier
            <?php else: ?>
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
              </svg>
              Nouvel événement
            <?php endif; ?>
          </h3>
        </div>
        <div class="pl-card-body">

          <?php if ($editItem): ?>
          <div class="pl-form-mode">
            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
            </svg>
            Édition en cours
          </div>
          <?php endif; ?>

          <?php if ($errors): ?>
          <div class="pl-errors">
            <ul class="pl-errors-list">
              <?php foreach ($errors as $e): ?>
                <li><?= clean($e) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <?php endif; ?>

          <form method="POST">
            <input type="hidden" name="action" value="<?= $editItem ? 'edit' : 'create' ?>">
            <?php if ($editItem): ?>
              <input type="hidden" name="edit_id" value="<?= (int)$editItem['id'] ?>">
            <?php endif; ?>

            <div class="pl-form-group">
              <label class="pl-label" for="titre">Titre <span class="req">*</span></label>
              <input type="text" name="titre" id="titre" class="pl-input"
                     value="<?= clean($editItem['titre'] ?? ($_POST['titre'] ?? '')) ?>" 
                     placeholder="Ex: Réunion direction" required <?= !$editItem ? 'autofocus' : '' ?>>
            </div>

            <div class="pl-form-group">
              <label class="pl-label" for="type">Type</label>
              <select name="type" id="type" class="pl-select">
                <?php foreach ($typeLabels as $v => $l): ?>
                <option value="<?= $v ?>" <?= ($editItem['type'] ?? $_POST['type'] ?? 'rendez_vous') === $v ? 'selected' : '' ?>>
                  <?= $l ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="pl-form-group">
              <label class="pl-label" for="date_debut">Début <span class="req">*</span></label>
              <input type="datetime-local" name="date_debut" id="date_debut" class="pl-input"
                     value="<?= $editItem ? date('Y-m-d\TH:i', strtotime($editItem['date_debut'])) : ($_POST['date_debut'] ?? '') ?>" required>
            </div>

            <div class="pl-form-group">
              <label class="pl-label" for="date_fin">Fin</label>
              <input type="datetime-local" name="date_fin" id="date_fin" class="pl-input"
                     value="<?= ($editItem && $editItem['date_fin']) ? date('Y-m-d\TH:i', strtotime($editItem['date_fin'])) : ($_POST['date_fin'] ?? '') ?>">
            </div>

            <div class="pl-form-group">
              <label class="pl-label" for="lieu">Lieu</label>
              <input type="text" name="lieu" id="lieu" class="pl-input"
                     value="<?= clean($editItem['lieu'] ?? ($_POST['lieu'] ?? '')) ?>" 
                     placeholder="Bureau, salle...">
            </div>

            <div class="pl-form-group">
              <label class="pl-label" for="participant">Participant</label>
              <input type="text" name="participant" id="participant" class="pl-input"
                     value="<?= clean($editItem['participant'] ?? ($_POST['participant'] ?? '')) ?>" 
                     placeholder="Nom ou groupe">
            </div>

            <div class="pl-form-group">
              <label class="pl-label" for="statut">Statut</label>
              <select name="statut" id="statut" class="pl-select">
                <?php foreach (['planifie' => '📅 Planifié', 'confirme' => '✓ Confirmé', 'annule' => '✗ Annulé', 'effectue' => '✓ Effectué'] as $v => $l): ?>
                <option value="<?= $v ?>" <?= ($editItem['statut'] ?? 'planifie') === $v ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="pl-form-group">
              <label class="pl-label" for="description">Description</label>
              <textarea name="description" id="description" class="pl-textarea"
                        placeholder="Détails, ordre du jour..."><?= clean($editItem['description'] ?? ($_POST['description'] ?? '')) ?></textarea>
            </div>

            <div class="pl-form-actions" style="margin-top:14px">
              <button type="submit" class="pl-btn pl-btn-primary" style="flex:1">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="20 6 9 17 4 12"/>
                </svg>
                <?= $editItem ? 'Modifier' : 'Ajouter' ?>
              </button>
              <?php if ($editItem): ?>
                <a href="?" class="pl-btn">Annuler</a>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </div>

      <!-- Prochains événements -->
      <div class="pl-card">
        <div class="pl-card-header">
          <h3 class="pl-card-title">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/>
              <polyline points="12 6 12 12 16 14"/>
            </svg>
            Prochains événements
          </h3>
        </div>
        <?php if (empty($upcoming)): ?>
          <div class="pl-empty">
            <p style="font-size:12px">Aucun événement à venir.</p>
          </div>
        <?php else: ?>
          <?php $today = date('Y-m-d'); foreach ($upcoming as $u):
            $isToday = date('Y-m-d', strtotime($u['date_debut'])) === $today;
          ?>
          <div class="pl-upcoming-item">
            <div class="pl-upcoming-date <?= $isToday ? 'is-today' : '' ?>">
              <div class="pl-upcoming-day"><?= date('d', strtotime($u['date_debut'])) ?></div>
              <div class="pl-upcoming-month"><?= date('M', strtotime($u['date_debut'])) ?></div>
            </div>
            <div class="pl-upcoming-content">
              <div class="pl-upcoming-title" title="<?= clean($u['titre']) ?>">
                <?= clean($u['titre']) ?>
              </div>
              <div class="pl-upcoming-meta">
                🕐 <?= date('H:i', strtotime($u['date_debut'])) ?>
                <?php if (!empty($u['lieu'])): ?>
                  · 📍 <?= clean($u['lieu']) ?>
                <?php endif; ?>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
