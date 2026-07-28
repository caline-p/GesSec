<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Gestion des Attestations';
$activePage = 'attestations';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();

/* ── Filtre par type de document ────────────────────────────────────────
   Le module ne gère plus que les apprenants IFP-3IA. Les "onglets" filtrent
   désormais sur le type de document délivré :
     - tous
     - attestation_formation : Attestation de fin de formation
     - certificat_scolarite  : Certificat de scolarité
*/
$allowed = ['tous', 'attestation_formation', 'certificat_scolarite'];
$tab     = in_array($_GET['tab'] ?? '', $allowed, true) ? $_GET['tab'] : 'tous';

$search  = trim($_GET['search'] ?? '');
$perPage = 15;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

/* ── Configuration par onglet ─────────────────────────────────────────── */
$tabConfig = [
    'tous' => [
        'label'      => 'Tous les documents',
        'subtitle'   => 'Attestations et certificats délivrés aux apprenants IFP-3IA',
        'color'      => 'blue',
        'where'      => "1=1",
        'btn_label'  => 'Nouvelle attestation',
    ],
    'attestation_formation' => [
        'label'      => 'Attestations de fin de formation',
        'subtitle'   => 'Documents délivrés en fin de cursus',
        'color'      => 'blue',
        'where'      => "att.type = 'attestation_formation'",
        'btn_label'  => 'Nouvelle attestation',
    ],
    'certificat_scolarite' => [
        'label'      => 'Certificats de scolarité',
        'subtitle'   => "Documents attestant de l'inscription régulière",
        'color'      => 'purple',
        'where'      => "att.type = 'certificat_scolarite'",
        'btn_label'  => 'Nouveau certificat',
    ],
];

$cfg = $tabConfig[$tab];

$docTypeLabels = [
    'attestation_formation' => ['label' => 'Attestation de formation', 'class' => 'att-badge-blue'],
    'certificat_scolarite'  => ['label' => 'Certificat de scolarité',  'class' => 'att-badge-purple'],
];

/* ── Requête principale ──────────────────────────────────────────────── */
$params = [];
$searchClause = '';
if ($search) {
    $searchClause = " AND (att.name LIKE ? OR f.nom LIKE ? OR ap.matricule LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}

$sql = "SELECT att.*, ap.matricule, ap.lieu_naissance, f.nom AS filiere_nom
        FROM attestation att
        LEFT JOIN apprenants ap ON ap.id = att.apprenant_id
        LEFT JOIN filieres f   ON f.id  = ap.filiere_id
        WHERE att.apprenant_id IS NOT NULL AND {$cfg['where']}{$searchClause}";

$countStmt = $db->prepare("SELECT COUNT(*) FROM ($sql) x");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $db->prepare("$sql ORDER BY att.id DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$attestations = $stmt->fetchAll();

/* ── Compteurs par onglet ────────────────────────────────────────────── */
$counts = [];
foreach ($tabConfig as $key => $c) {
    $cstmt = $db->prepare("SELECT COUNT(*) FROM attestation att WHERE att.apprenant_id IS NOT NULL AND {$c['where']}");
    $cstmt->execute();
    $counts[$key] = (int)$cstmt->fetchColumn();
}
$totalAll = $counts['tous'];

/* ── Stats du mois ────────────────────────────────────────────────────── */
try {
    $statsMois = $db->query("
        SELECT COUNT(DISTINCT att.id) AS nb 
        FROM attestation att
        WHERE att.apprenant_id IS NOT NULL
          AND MONTH(att.created_at) = MONTH(NOW()) 
          AND YEAR(att.created_at) = YEAR(NOW())
    ")->fetch(PDO::FETCH_ASSOC);

    if (!$statsMois) {
        $statsMois = ['nb' => 0];
    }
} catch (Exception $e) {
    error_log("Stats mois error: " . $e->getMessage());
    $statsMois = ['nb' => 0];
}
?>

<style>
/* ====================================================================
   ATTESTATIONS — Design system dédié
   ==================================================================== */
:root {
  --att-blue:   #2E6DB4;
  --att-blue-d: #1B3A6B;
  --att-green:  #16A34A;
  --att-orange: #E67E22;
  --att-purple: #7C3AED;
  --att-gray:   #6B7280;
}

.att-page {
  animation: attFadeIn .35s ease-out;
}
@keyframes attFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── Header avec gradient ─── */
.att-header {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 100%);
  border-radius: 14px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 4px 24px rgba(27, 58, 107, .15);
}
.att-header::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 90% 30%, rgba(255,255,255,.18) 0%, transparent 50%),
    radial-gradient(circle at 10% 80%, rgba(46,109,180,.4) 0%, transparent 50%);
}
.att-header::after {
  content: '';
  position: absolute; right: -40px; top: -40px;
  width: 200px; height: 200px; border-radius: 50%;
  background: rgba(255,255,255,.04);
  pointer-events: none;
}
.att-header-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 20px; flex-wrap: wrap;
}
.att-header-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.att-header-text h1 svg { opacity: .9; }
.att-header-text p {
  margin: 0; font-size: 13px; color: rgba(255,255,255,.7);
  max-width: 520px;
}
.att-header-stats {
  display: flex; gap: 18px;
}
.att-header-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 10px 16px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 88px;
}
.att-header-stat-value {
  font-size: 22px; font-weight: 800; line-height: 1;
}
.att-header-stat-label {
  font-size: 10.5px; color: rgba(255,255,255,.75);
  margin-top: 4px; text-transform: uppercase; letter-spacing: .04em;
}

/* ─── Onglets stylés ─── */
.att-tabs {
  display: flex; gap: 6px;
  background: #fff;
  padding: 6px;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  margin-bottom: 18px;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  overflow-x: auto;
}
.att-tab {
  display: inline-flex; align-items: center; gap: 9px;
  padding: 10px 16px;
  border-radius: 8px;
  text-decoration: none;
  color: var(--att-gray);
  font-size: 13px;
  font-weight: 600;
  transition: all .18s;
  white-space: nowrap;
  position: relative;
}
.att-tab:hover {
  background: #F3F4F6;
  color: #1F2937;
}
.att-tab.active {
  color: #fff;
  box-shadow: 0 2px 8px rgba(0,0,0,.1);
}
.att-tab.active.tab-blue   { background: linear-gradient(135deg, #2E6DB4, #1B3A6B); }
.att-tab.active.tab-purple { background: linear-gradient(135deg, #8B5CF6, #7C3AED); }
.att-tab-icon {
  width: 18px; height: 18px;
  display: flex; align-items: center; justify-content: center;
  opacity: .8;
}
.att-tab-badge {
  display: inline-flex; align-items: center; justify-content: center;
  min-width: 22px; height: 20px;
  padding: 0 6px;
  background: rgba(0,0,0,.08);
  border-radius: 10px;
  font-size: 11px; font-weight: 700;
}
.att-tab.active .att-tab-badge {
  background: rgba(255,255,255,.25);
  color: #fff;
}
.att-tab:not(.active) .att-tab-badge { background: #E5E7EB; }

/* ─── Barre d'actions ─── */
.att-toolbar {
  display: flex; gap: 12px; align-items: center;
  flex-wrap: wrap;
  margin-bottom: 18px;
}
.att-search {
  position: relative;
  flex: 1; min-width: 260px; max-width: 420px;
}
.att-search-icon {
  position: absolute; left: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--att-gray);
  pointer-events: none;
}
.att-search input {
  width: 100%; padding: 10px 12px 10px 38px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937;
  background: #fff;
  transition: all .18s;
}
.att-search input:focus {
  outline: none;
  border-color: var(--att-blue);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}
.att-search input::placeholder { color: #9CA3AF; }

.att-btn {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 10px 16px;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  color: #1F2937;
  border-radius: 10px;
  font-size: 13px; font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  font-family: inherit;
  transition: all .18s;
}
.att-btn:hover { background: #F9FAFB; border-color: #D1D5DB; transform: translateY(-1px); }
.att-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.att-btn-primary:hover { box-shadow: 0 4px 14px rgba(27,58,107,.4); }
.att-btn-purple {
  background: linear-gradient(90deg, #7C3AED, #8B5CF6);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(124,58,237,.25);
}
.att-btn-clear {
  color: var(--att-gray);
  text-decoration: none;
  font-size: 12px;
  padding: 8px;
}

/* ─── Tableau ─── */
.att-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  margin-bottom: 16px;
}
.att-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.att-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.att-card-title::before {
  content: '';
  width: 3px; height: 16px;
  background: var(--att-blue);
  border-radius: 2px;
}
.att-card.tab-purple .att-card-title::before { background: var(--att-purple); }
.att-card-count {
  font-size: 12px; font-weight: 500; color: var(--att-gray);
}
.att-card-count strong { color: #1F2937; font-weight: 700; }

.table-wrap { overflow-x: auto; }
.att-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.att-table thead th {
  text-align: left;
  padding: 10px 20px;
  background: #F9FAFB;
  color: var(--att-gray);
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  border-bottom: 1px solid #E5E7EB;
}
.att-table tbody td {
  padding: 12px 20px;
  border-bottom: 1px solid #F3F4F6;
  vertical-align: middle;
}
.att-table tbody tr:last-child td { border-bottom: none; }
.att-table tbody tr:hover { background: #F9FAFB; }

.att-name {
  display: flex; align-items: center; gap: 10px;
  font-weight: 600;
}
.att-avatar {
  width: 32px; height: 32px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700;
  color: #fff;
  flex-shrink: 0;
  letter-spacing: -.02em;
}
.att-avatar.blue   { background: linear-gradient(135deg, #2E6DB4, #1B3A6B); }
.att-avatar.purple { background: linear-gradient(135deg, #8B5CF6, #7C3AED); }
.att-name-text { display: flex; flex-direction: column; }
.att-name-text small {
  font-size: 10.5px; color: var(--att-gray);
  font-weight: 500; margin-top: 1px;
}

.att-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px;
  background: #F3F4F6;
  padding: 2px 6px;
  border-radius: 4px;
  color: var(--att-blue-d);
}
.att-muted { color: var(--att-gray); font-size: 12px; }

.att-date {
  display: inline-flex; align-items: center; gap: 6px;
  font-size: 12px;
  color: #1F2937;
}
.att-date svg { color: var(--att-gray); }
.att-date-sep { color: #D1D5DB; margin: 0 4px; }

/* Badges */
.att-badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 9px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .02em;
}
.att-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.att-badge-purple { background: #E9D5FF; color: #6B21A8; }
.att-badge-gray   { background: #F3F4F6; color: #4B5563; }

/* Boutons d'action */
.att-actions {
  display: flex; gap: 4px; align-items: center;
}
.att-icon-btn {
  width: 30px; height: 30px;
  display: inline-flex; align-items: center; justify-content: center;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  border-radius: 7px;
  cursor: pointer;
  transition: all .15s;
  text-decoration: none;
  color: #6B7280;
}
.att-icon-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.att-icon-btn.edit:hover   { border-color: var(--att-blue); color: var(--att-blue); }
.att-icon-btn.pdf:hover    { border-color: var(--att-green); color: var(--att-green); }
.att-icon-btn.delete:hover { border-color: #DC2626; color: #DC2626; background: #FEF2F2; }

/* Empty state */
.att-empty {
  padding: 50px 20px;
  text-align: center;
}
.att-empty-icon {
  width: 64px; height: 64px;
  margin: 0 auto 14px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  color: var(--att-gray);
}
.att-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.att-empty p { margin: 0 0 16px; color: var(--att-gray); font-size: 13px; }

/* Pagination */
.att-pagination {
  display: flex; gap: 4px; justify-content: center;
  margin-top: 18px;
  flex-wrap: wrap;
}
.att-page-link {
  min-width: 34px; height: 34px;
  display: inline-flex; align-items: center; justify-content: center;
  padding: 0 10px;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  border-radius: 7px;
  text-decoration: none;
  color: #1F2937;
  font-size: 12.5px;
  font-weight: 600;
  transition: all .15s;
}
.att-page-link:hover { border-color: var(--att-blue); color: var(--att-blue); }
.att-page-link.active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 6px rgba(27,58,107,.3);
}

/* Responsive */
@media (max-width: 768px) {
  .att-header-stats { width: 100%; justify-content: space-between; }
  .att-header-stat { flex: 1; min-width: 0; }
  .att-toolbar { flex-direction: column; align-items: stretch; }
  .att-search { max-width: 100%; }
  .att-table thead { display: none; }
  .att-table tbody tr { display: block; padding: 12px; border-bottom: 1px solid #E5E7EB; }
  .att-table td { display: flex; justify-content: space-between; padding: 6px 0; border: none; }
  .att-table td::before { content: attr(data-label); font-weight: 600; color: var(--att-gray); font-size: 11px; }
  .att-actions { justify-content: flex-end; }
}
</style>

<div class="att-page">

  <!-- ═══ HEADER ═══ -->
  <div class="att-header">
    <div class="att-header-content">
      <div class="att-header-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
            <line x1="9" y1="13" x2="15" y2="13"/>
            <line x1="9" y1="17" x2="15" y2="17"/>
          </svg>
          Gestion des attestations
        </h1>
        <p><?= clean($cfg['subtitle']) ?></p>
      </div>
      <div class="att-header-stats">
        <div class="att-header-stat">
          <div class="att-header-stat-value"><?= $totalAll ?></div>
          <div class="att-header-stat-label">Total</div>
        </div>
        <div class="att-header-stat">
          <div class="att-header-stat-value"><?= $statsMois['nb'] ?? 0 ?></div>
          <div class="att-header-stat-label">Ce mois</div>
        </div>
        <div class="att-header-stat">
          <div class="att-header-stat-value"><?= $counts[$tab] ?></div>
          <div class="att-header-stat-label"><?= $tab === 'certificat_scolarite' ? 'Certificats' : ($tab === 'attestation_formation' ? 'Attestations' : 'Documents') ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ ONGLETS ═══ -->
  <div class="att-tabs">
    <?php foreach ($tabConfig as $key => $c): ?>
      <a href="?tab=<?= $key ?>" class="att-tab <?= $tab===$key ? 'active tab-'.$c['color'] : '' ?>">
        <span class="att-tab-icon">
          <?php if ($key === 'certificat_scolarite'): ?>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/>
            </svg>
          <?php elseif ($key === 'attestation_formation'): ?>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>
            </svg>
          <?php else: ?>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
            </svg>
          <?php endif; ?>
        </span>
        <?= clean($c['label']) ?>
        <span class="att-tab-badge"><?= $counts[$key] ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- ═══ TOOLBAR ═══ -->
  <div class="att-toolbar">
    <form method="GET" class="att-search">
      <input type="hidden" name="tab" value="<?= $tab ?>">
      <span class="att-search-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
      </span>
      <input type="text" name="search"
             placeholder="Rechercher (nom, spécialité, matricule)..."
             value="<?= clean($search) ?>">
    </form>

    <?php if ($search): ?>
      <a href="?tab=<?= $tab ?>" class="att-btn-clear">✕ Effacer le filtre</a>
    <?php endif; ?>

    <a href="create.php" class="att-btn att-btn-<?= $cfg['color']==='purple'?'purple':'primary' ?>">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
      </svg>
      <?= clean($cfg['btn_label']) ?>
    </a>
  </div>

  <!-- ═══ TABLEAU ═══ -->
  <div class="att-card tab-<?= $cfg['color'] ?>">
    <div class="att-card-header">
      <h2 class="att-card-title"><?= clean($cfg['label']) ?></h2>
      <div class="att-card-count">
        <strong><?= $total ?></strong> résultat<?= $total>1?'s':'' ?>
        <?php if ($search): ?>
          pour «&nbsp;<em><?= clean($search) ?></em>&nbsp;»
        <?php endif; ?>
      </div>
    </div>

    <?php if (empty($attestations)): ?>
      <div class="att-empty">
        <div class="att-empty-icon">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
            <polyline points="14 2 14 8 20 8"/>
          </svg>
        </div>
        <h3>Aucun document</h3>
        <p>Aucune attestation n'a été enregistrée<?= $search ? ' avec ces critères' : ' pour le moment' ?>.</p>
        <a href="create.php" class="att-btn att-btn-<?= $cfg['color']==='purple'?'purple':'primary' ?>">
          + Créer le premier document
        </a>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="att-table">
        <thead>
          <tr>
            <th>Bénéficiaire</th>
            <th>Matricule</th>
            <th>Filière</th>
            <th>Type de document</th>
            <th>Période de formation</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($attestations as $att): 
          $initiales  = mb_strtoupper(mb_substr($att['name'], 0, 2));
          $docType    = $att['type'] ?? 'attestation_formation';
          $colorClass = $docType === 'certificat_scolarite' ? 'purple' : 'blue';
          $typeInfo   = $docTypeLabels[$docType] ?? ['label' => '—', 'class' => 'att-badge-gray'];
        ?>
          <tr>
            <td data-label="Bénéficiaire">
              <div class="att-name">
                <div class="att-avatar <?= $colorClass ?>"><?= clean($initiales) ?></div>
                <div class="att-name-text">
                  <span><?= clean($att['name']) ?></span>
                  <?php if (!empty($att['lieu_naissance'])): ?>
                    <small>📍 <?= clean($att['lieu_naissance']) ?></small>
                  <?php endif; ?>
                </div>
              </div>
            </td>

            <td data-label="Matricule">
              <?php if (!empty($att['matricule'])): ?>
                <span class="att-mono"><?= clean($att['matricule']) ?></span>
              <?php else: ?>
                <span class="att-muted">—</span>
              <?php endif; ?>
            </td>
            <td data-label="Filière" class="att-muted"><?= clean($att['filiere_nom'] ?? '—') ?></td>

            <td data-label="Type">
              <span class="att-badge <?= $typeInfo['class'] ?>"><?= clean($typeInfo['label']) ?></span>
            </td>

            <td data-label="Période">
              <?php if ($docType === 'attestation_formation'): ?>
              <span class="att-date">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                </svg>
                <?= $att['start_date'] ? dateFR($att['start_date']) : 'N/D' ?>
                <span class="att-date-sep">→</span>
                <?= $att['end_date'] ? dateFR($att['end_date']) : 'N/D' ?>
              </span>
              <?php else: ?>
                <span class="att-muted">—</span>
              <?php endif; ?>
            </td>

            <td data-label="Actions" style="text-align:right">
              <div class="att-actions">
                <a href="edit.php?id=<?= $att['id'] ?>&tab=<?= $tab ?>" 
                   class="att-icon-btn edit" title="Modifier">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                  </svg>
                </a>
                <a href="export_pdf.php?id=<?= $att['id'] ?>" 
                   class="att-icon-btn pdf" title="Télécharger en PDF" target="_blank">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
                  </svg>
                </a>
                <a href="delete.php?id=<?= $att['id'] ?>&tab=<?= $tab ?>" 
                   class="att-icon-btn delete" 
                   onclick="return confirm('Supprimer définitivement cette attestation ?')"
                   title="Supprimer">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                    <path d="M10 11v6M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>
                  </svg>
                </a>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- ═══ PAGINATION ═══ -->
  <?php if ($pages > 1): ?>
    <div class="att-pagination">
      <?php if ($page > 1): ?>
        <a href="?tab=<?= $tab ?>&page=<?= $page-1 ?>&search=<?= urlencode($search) ?>" class="att-page-link">‹</a>
      <?php endif; ?>

      <?php
      $start = max(1, $page - 2);
      $end   = min($pages, $page + 2);
      if ($start > 1) echo '<a class="att-page-link" href="?tab='.$tab.'&page=1&search='.urlencode($search).'">1</a>';
      if ($start > 2) echo '<span class="att-page-link" style="border:none;background:none">…</span>';
      for ($i = $start; $i <= $end; $i++): ?>
        <a href="?tab=<?= $tab ?>&page=<?= $i ?>&search=<?= urlencode($search) ?>"
           class="att-page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor;
      if ($end < $pages - 1) echo '<span class="att-page-link" style="border:none;background:none">…</span>';
      if ($end < $pages) echo '<a class="att-page-link" href="?tab='.$tab.'&page='.$pages.'&search='.urlencode($search).'">'.$pages.'</a>';
      ?>

      <?php if ($page < $pages): ?>
        <a href="?tab=<?= $tab ?>&page=<?= $page+1 ?>&search=<?= urlencode($search) ?>" class="att-page-link">›</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
