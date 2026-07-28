<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Gestion du Courrier';
$activePage = 'courrier';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();

$search   = trim($_GET['search'] ?? '');
$filtType = $_GET['type'] ?? '';
$filtStat = $_GET['statut'] ?? '';
$filtPrio = $_GET['priorite'] ?? '';
$perPage  = 15;
$page     = max(1, (int)($_GET['page'] ?? 1));
$offset   = ($page - 1) * $perPage;

$where  = ["1=1"];
$params = [];
if ($search)   { 
    $where[] = "(c.objet LIKE ? OR c.reference LIKE ? OR c.expediteur LIKE ? OR c.destinataire LIKE ?)"; 
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]); 
}
if ($filtType) { $where[] = "c.type = ?"; $params[] = $filtType; }
if ($filtStat) { $where[] = "c.statut = ?"; $params[] = $filtStat; }
if ($filtPrio) { $where[] = "c.priorite = ?"; $params[] = $filtPrio; }

$sql = "SELECT c.*, p.nom AS agent_nom, p.prenom AS agent_prenom 
        FROM courriers c 
        LEFT JOIN personnel p ON c.affecte_a = p.id 
        WHERE " . implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM ($sql) x"); 
$total->execute($params); 
$total = (int)$total->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $db->prepare("$sql ORDER BY c.created_at DESC LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$courriers = $stmt->fetchAll();

// =========================================================================
// STATISTIQUES
// =========================================================================
$stats = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(type='entrant')     AS entrants,
        SUM(type='sortant')     AS sortants,
        SUM(statut='recu')      AS recus,
        SUM(statut='en_traitement') AS en_cours,
        SUM(statut='traite')    AS traites,
        SUM(statut='archive')   AS archives,
        SUM(priorite='urgente' AND statut NOT IN ('traite','archive')) AS urgents
    FROM courriers
")->fetch(PDO::FETCH_ASSOC);

// =========================================================================
// FILTRES ACTIFS (compteurs)
// =========================================================================
$counts = [
    'all'     => $stats['total'],
    'entrant' => $stats['entrants'],
    'sortant' => $stats['sortants'],
];

// =========================================================================
// DONNÉES POUR FILTRES
// =========================================================================
$personnel = $db->query("SELECT id, nom, prenom FROM personnel WHERE statut='actif' ORDER BY nom")->fetchAll();
?>

<style>
/* ====================================================================
   COURRIER — Design system dédié
   ==================================================================== */
:root {
  --c-primary:   #1B3A6B;
  --c-primary-l: #2E6DB4;
  --c-green:     #10B981;
  --c-orange:    #F59E0B;
  --c-red:       #EF4444;
  --c-purple:    #8B5CF6;
  --c-gray:      #6B7280;
  --c-gray-l:    #F3F4F6;
}

.cr-page { animation: crFadeIn .35s ease-out; }
@keyframes crFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── HERO ─── */
.cr-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27, 58, 107, .2);
}
.cr-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.cr-hero::after {
  content: '';
  position: absolute; right: -50px; top: -50px;
  width: 240px; height: 240px; border-radius: 50%;
  background: rgba(255,255,255,.04);
  pointer-events: none;
}
.cr-hero-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 24px; flex-wrap: wrap;
}
.cr-hero-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.cr-hero-text p {
  margin: 0; font-size: 13px; color: rgba(255,255,255,.75);
  max-width: 520px;
}
.cr-hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.cr-hero-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 8px 12px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 80px;
}
.cr-hero-stat-value { font-size: 18px; font-weight: 800; line-height: 1; }
.cr-hero-stat-value.warn { color: #FCA5A5; }
.cr-hero-stat-label {
  font-size: 10px; color: rgba(255,255,255,.75);
  margin-top: 3px; text-transform: uppercase; letter-spacing: .04em;
}

/* ─── TABS par type ─── */
.cr-tabs {
  display: flex; gap: 4px; flex-wrap: wrap;
  background: #fff;
  padding: 6px;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  margin-bottom: 16px;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.cr-tab {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 9px 14px;
  border-radius: 8px;
  text-decoration: none;
  color: #1F2937;
  font-size: 12.5px; font-weight: 600;
  background: transparent;
  border: 1.5px solid transparent;
  transition: all .15s;
  white-space: nowrap;
}
.cr-tab:hover { background: #F3F4F6; }
.cr-tab.is-active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.3);
}
.cr-tab-count {
  background: rgba(0,0,0,.08);
  padding: 1px 7px;
  border-radius: 10px;
  font-size: 10.5px; font-weight: 700;
}
.cr-tab.is-active .cr-tab-count {
  background: rgba(255,255,255,.25);
  color: #fff;
}

/* ─── Alerte urgents ─── */
.cr-alert {
  background: linear-gradient(90deg, #FEF2F2 0%, #FEE2E2 100%);
  border: 1px solid #FECACA;
  border-left: 4px solid #EF4444;
  border-radius: 10px;
  padding: 12px 16px;
  margin-bottom: 16px;
  display: flex; align-items: center; gap: 12px;
  animation: crSlideDown .25s ease-out;
}
@keyframes crSlideDown {
  from { opacity: 0; transform: translateY(-4px); }
  to   { opacity: 1; transform: translateY(0); }
}
.cr-alert-icon {
  width: 36px; height: 36px;
  background: #EF4444; color: #fff;
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 2px 8px rgba(239, 68, 68, .3);
  animation: crPulse 1.5s ease-in-out infinite;
}
@keyframes crPulse {
  0%, 100% { box-shadow: 0 2px 8px rgba(239, 68, 68, .3); }
  50%      { box-shadow: 0 2px 14px rgba(239, 68, 68, .6); }
}
.cr-alert-content { flex: 1; min-width: 200px; }
.cr-alert-content strong { display: block; color: #991B1B; font-size: 13px; margin-bottom: 2px; }
.cr-alert-content span { font-size: 11.5px; color: #B91C1C; }
.cr-alert-action {
  background: #fff;
  color: #991B1B;
  border: 1.5px solid #EF4444;
  padding: 6px 12px;
  border-radius: 7px;
  font-size: 12px; font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  transition: all .15s;
}
.cr-alert-action:hover { background: #EF4444; color: #fff; }

/* ─── Toolbar ─── */
.cr-toolbar {
  display: flex; gap: 12px; align-items: center;
  flex-wrap: wrap; margin-bottom: 16px;
}
.cr-search {
  position: relative;
  flex: 1; min-width: 240px; max-width: 360px;
}
.cr-search-icon {
  position: absolute; left: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--c-gray);
  pointer-events: none;
}
.cr-search input {
  width: 100%; padding: 10px 12px 10px 38px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  transition: all .18s;
}
.cr-search input:focus {
  outline: none;
  border-color: var(--c-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}
.cr-search input::placeholder { color: #9CA3AF; }

.cr-select {
  padding: 10px 12px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  cursor: pointer;
  transition: all .18s;
  min-width: 130px;
}
.cr-select:focus {
  outline: none;
  border-color: var(--c-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}

.cr-btn {
  display: inline-flex; align-items: center; gap: 7px;
  padding: 10px 14px;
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
.cr-btn:hover { background: #F9FAFB; border-color: #D1D5DB; transform: translateY(-1px); }
.cr-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.cr-btn-primary:hover { box-shadow: 0 4px 14px rgba(27,58,107,.4); }
.cr-btn-clear {
  color: var(--c-gray);
  text-decoration: none;
  font-size: 12px;
  padding: 8px;
}

/* ─── Bandeau filtres actifs ─── */
.cr-filters-active {
  display: flex; align-items: center; gap: 8px;
  flex-wrap: wrap;
  padding: 10px 14px;
  background: #F0F9FF;
  border: 1px solid #BAE6FD;
  border-radius: 10px;
  margin-bottom: 14px;
  font-size: 12.5px;
  color: #0C4A6E;
}
.cr-filter-tag {
  display: inline-flex; align-items: center; gap: 4px;
  background: #fff;
  border: 1px solid #BAE6FD;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 11.5px;
  font-weight: 600;
  color: #0369A1;
}
.cr-filter-tag a { color: inherit; text-decoration: none; margin-left: 2px; }

/* ─── Card tableau ─── */
.cr-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  margin-bottom: 16px;
}
.cr-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.cr-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.cr-card-title::before {
  content: '';
  width: 3px; height: 16px;
  background: var(--c-primary);
  border-radius: 2px;
}
.cr-card-sub {
  font-size: 12px; color: var(--c-gray);
}
.cr-card-sub strong { color: #1F2937; font-weight: 700; }

/* ─── Tableau ─── */
.cr-table { width: 100%; border-collapse: collapse; }
.cr-table thead th {
  text-align: left;
  padding: 11px 16px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--c-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
  white-space: nowrap;
}
.cr-table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background .12s;
}
.cr-table tbody tr:hover { background: #FAFBFC; }
.cr-table tbody tr:last-child { border-bottom: none; }
.cr-table td {
  padding: 12px 16px;
  font-size: 13px;
  color: #1F2937;
  vertical-align: middle;
}

/* Remplace l'ancienne .cr-mono par ces versions */
.cr-mono {
  display: inline-block;
  font-family: 'SF Mono', Monaco, 'Courier New', monospace;
  font-size: 11px;
  background: var(--c-primary);
  color: #fff;
  padding: 4px 10px;
  border-radius: 5px;
  font-weight: 700;
  letter-spacing: .02em;
  white-space: nowrap;        /* ← empêche le passage à la ligne */
  overflow: hidden;            /* ← cache le débordement */
  text-overflow: ellipsis;     /* ← ajoute "..." si trop long */
  max-width: 100%;             /* ← limite à la largeur du parent */
  vertical-align: middle;
}

/* Conteneur pour que la cellule s'adapte */
.cr-ref-cell {
  max-width: 140px;
  min-width: 100px;
}


.cr-type {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 11px; font-weight: 700;
}
.cr-type-in  { background: #DBEAFE; color: #1E40AF; }
.cr-type-out { background: #F3E8FF; color: #6B21A8; }

.cr-objet {
  font-weight: 500;
  color: #1F2937;
  max-width: 280px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.cr-objet-meta {
  font-size: 11px; color: var(--c-gray);
  margin-top: 2px;
  display: flex; align-items: center; gap: 4px;
}

.cr-contact {
  display: flex; flex-direction: column; gap: 2px;
  font-size: 12.5px;
}
.cr-contact-name { font-weight: 600; color: #1F2937; }
.cr-contact-role { font-size: 11px; color: var(--c-gray); }

.cr-date {
  display: flex; flex-direction: column; gap: 1px;
  font-size: 12px;
}
.cr-date-main { color: #1F2937; font-weight: 500; }
.cr-date-sub  { color: var(--c-gray); font-size: 10.5px; }

/* ─── Badges ─── */
.cr-badge {
  display: inline-flex; align-items: center; gap: 3px;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 10.5px; font-weight: 700;
  letter-spacing: .02em;
}
.cr-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.cr-badge-green  { background: #DCFCE7; color: #166534; }
.cr-badge-orange { background: #FED7AA; color: #9A3412; }
.cr-badge-gray   { background: #F3F4F6; color: #4B5563; }
.cr-badge-red    { background: #FECACA; color: #991B1B; }
.cr-badge-purple { background: #E9D5FF; color: #6B21A8; }

.cr-badge-prio-urgente {
  background: #EF4444; color: #fff;
  animation: crShake 2s ease-in-out infinite;
}
@keyframes crShake {
  0%, 100% { transform: translateX(0); }
  10%, 30%, 50%, 70%, 90% { transform: translateX(-1px); }
  20%, 40%, 60%, 80%      { transform: translateX(1px); }
}

/* ─── Actions ─── */
.cr-actions { display: flex; gap: 4px; align-items: center; }
.cr-icon-btn {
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
.cr-icon-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.cr-icon-btn.view:hover   { border-color: var(--c-primary-l); color: var(--c-primary-l); }
.cr-icon-btn.edit:hover   { border-color: var(--c-blue); color: var(--c-blue); }
.cr-icon-btn.delete:hover { border-color: var(--c-red); color: var(--c-red); background: #FEF2F2; }
.cr-icon-btn.assign:hover { border-color: var(--c-purple); color: var(--c-purple); }
.cr-icon-btn.archive:hover { border-color: var(--c-gray); color: var(--c-gray); }

/* ─── Empty state ─── */
.cr-empty {
  padding: 50px 20px;
  text-align: center;
  color: var(--c-gray);
}
.cr-empty-icon {
  width: 64px; height: 64px;
  margin: 0 auto 14px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  color: var(--c-gray);
}
.cr-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.cr-empty p { margin: 0 0 16px; font-size: 13px; }

/* ─── Pagination ─── */
.cr-pagination {
  display: flex; gap: 4px; justify-content: center;
  margin-top: 18px;
  flex-wrap: wrap;
}
.cr-page-link {
  min-width: 34px; height: 34px;
  display: inline-flex; align-items: center; justify-content: center;
  padding: 0 10px;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  border-radius: 7px;
  text-decoration: none;
  color: #1F2937;
  font-size: 12.5px; font-weight: 600;
  transition: all .15s;
}
.cr-page-link:hover { border-color: var(--c-primary-l); color: var(--c-primary-l); }
.cr-page-link.active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 6px rgba(27,58,107,.3);
}

/* ─── Lignes urgentes (highlight) ─── */
.cr-row-urgent {
  background: linear-gradient(90deg, rgba(254,242,242,.4) 0%, transparent 100%);
}
.cr-row-urgent:hover { background: linear-gradient(90deg, rgba(254,242,242,.7) 0%, #FAFBFC 100%) !important; }

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .cr-hero-stats { width: 100%; justify-content: space-between; }
  .cr-hero-stat { flex: 1; min-width: 0; padding: 8px 6px; }
  .cr-toolbar { flex-direction: column; align-items: stretch; }
  .cr-search, .cr-select { max-width: 100%; }
  .cr-table thead { display: none; }
  .cr-table tbody tr { display: block; padding: 10px; border-bottom: 1px solid #E5E7EB; }
  .cr-table td { display: flex; justify-content: space-between; padding: 5px 0; border: none; gap: 10px; }
  .cr-table td::before { content: attr(data-label); font-weight: 700; color: var(--c-gray); font-size: 10.5px; text-transform: uppercase; flex-shrink: 0; }
  .cr-actions { justify-content: flex-end; }
}
</style>

<div class="cr-page">

  <!-- ═══ HERO ═══ -->
  <div class="cr-hero">
    <div class="cr-hero-content">
      <div class="cr-hero-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
            <polyline points="22,6 12,13 2,6"/>
          </svg>
          Registre du courrier
        </h1>
        <p>Suivi et traitement des courriers entrants et sortants.</p>
      </div>
      <div class="cr-hero-stats">
        <div class="cr-hero-stat">
          <div class="cr-hero-stat-value"><?= (int)$stats['total'] ?></div>
          <div class="cr-hero-stat-label">Total</div>
        </div>
        <div class="cr-hero-stat">
          <div class="cr-hero-stat-value"><?= (int)$stats['entrants'] ?></div>
          <div class="cr-hero-stat-label">Entrants</div>
        </div>
        <div class="cr-hero-stat">
          <div class="cr-hero-stat-value"><?= (int)$stats['sortants'] ?></div>
          <div class="cr-hero-stat-label">Sortants</div>
        </div>
        <?php if ((int)$stats['urgents'] > 0): ?>
        <div class="cr-hero-stat" style="border-color:rgba(252,165,165,.4)">
          <div class="cr-hero-stat-value warn"><?= (int)$stats['urgents'] ?></div>
          <div class="cr-hero-stat-label">Urgents</div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ═══ ALERTE URGENTS ═══ -->
  <?php if ((int)$stats['urgents'] > 0): ?>
  <div class="cr-alert">
    <div class="cr-alert-icon">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
        <line x1="12" y1="9" x2="12" y2="13"/>
        <line x1="12" y1="17" x2="12.01" y2="17"/>
      </svg>
    </div>
    <div class="cr-alert-content">
      <strong><?= (int)$stats['urgents'] ?> courrier<?= $stats['urgents']>1?'s':'' ?> urgent<?= $stats['urgents']>1?'s':'' ?> en attente</strong>
      <span>Ces courriers marqués "urgent" nécessitent un traitement prioritaire.</span>
    </div>
    <a href="?priorite=urgente&statut=recu" class="cr-alert-action">
      Traiter maintenant →
    </a>
  </div>
  <?php endif; ?>

  <!-- ═══ TABS TYPE ═══ -->
  <div class="cr-tabs">
    <a href="?" class="cr-tab <?= !$filtType ? 'is-active' : '' ?>">
      📂 Tous
      <span class="cr-tab-count"><?= (int)$stats['total'] ?></span>
    </a>
    <a href="?type=entrant" class="cr-tab <?= $filtType==='entrant' ? 'is-active' : '' ?>">
      ⬇️ Entrants
      <span class="cr-tab-count"><?= (int)$stats['entrants'] ?></span>
    </a>
    <a href="?type=sortant" class="cr-tab <?= $filtType==='sortant' ? 'is-active' : '' ?>">
      ⬆️ Sortants
      <span class="cr-tab-count"><?= (int)$stats['sortants'] ?></span>
    </a>
  </div>

  <!-- ═══ BANDEAU FILTRES ACTIFS ═══ -->
  <?php if ($search || $filtStat || $filtPrio): ?>
  <div class="cr-filters-active">
    <strong>Filtres :</strong>
    <?php if ($search): ?>
      <span class="cr-filter-tag">🔍 « <?= clean($search) ?> »
        <a href="?<?= http_build_query(array_merge($_GET, ['search'=>''])) ?>">✕</a>
      </span>
    <?php endif; ?>
    <?php if ($filtStat): ?>
      <span class="cr-filter-tag">📊 <?= clean(ucfirst(str_replace('_',' ',$filtStat))) ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['statut'=>''])) ?>">✕</a>
      </span>
    <?php endif; ?>
    <?php if ($filtPrio): ?>
      <span class="cr-filter-tag">⚡ <?= clean(ucfirst($filtPrio)) ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['priorite'=>''])) ?>">✕</a>
      </span>
    <?php endif; ?>
    <a href="?" class="cr-btn-clear" style="margin-left:auto">↻ Tout effacer</a>
  </div>
  <?php endif; ?>

  <!-- ═══ TOOLBAR ═══ -->
  <div class="cr-toolbar">
    <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1">
      <div class="cr-search">
        <span class="cr-search-icon">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
        </span>
        <input type="text" name="search" 
               placeholder="Rechercher (objet, référence, expéditeur...)" 
               value="<?= clean($search) ?>">
      </div>

      <select name="statut" class="cr-select" onchange="this.form.submit()">
        <option value="">Tous statuts</option>
        <option value="recu"          <?= $filtStat==='recu'?'selected':'' ?>>📥 Reçu</option>
        <option value="en_traitement" <?= $filtStat==='en_traitement'?'selected':'' ?>>⏳ En traitement</option>
        <option value="traite"        <?= $filtStat==='traite'?'selected':'' ?>>✓ Traité</option>
        <option value="archive"       <?= $filtStat==='archive'?'selected':'' ?>>📦 Archivé</option>
      </select>

      <select name="priorite" class="cr-select" onchange="this.form.submit()">
        <option value="">Toutes priorités</option>
        <option value="urgente" <?= $filtPrio==='urgente'?'selected':'' ?>>🔥 Urgente</option>
        <option value="normale" <?= $filtPrio==='normale'?'selected':'' ?>>📋 Normale</option>
      </select>

      <?php if ($filtType): ?>
        <input type="hidden" name="type" value="<?= $filtType ?>">
      <?php endif; ?>

      <button type="submit" class="cr-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
        </svg>
        Filtrer
      </button>
    </form>

    <a href="create.php" class="cr-btn cr-btn-primary">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
      </svg>
      Nouveau courrier
    </a>
  </div>

  <!-- ═══ TABLEAU ═══ -->
  <div class="cr-card">
    <div class="cr-card-header">
      <h2 class="cr-card-title">
        <?php
        $titre = 'Registre complet';
        if ($filtType === 'entrant') $titre = 'Courriers entrants';
        elseif ($filtType === 'sortant') $titre = 'Courriers sortants';
        echo $titre;
        ?>
      </h2>
      <span class="cr-card-sub"><strong><?= $total ?></strong> résultat<?= $total>1?'s':'' ?></span>
    </div>

    <?php if (empty($courriers)): ?>
      <div class="cr-empty">
        <div class="cr-empty-icon">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
            <polyline points="22,6 12,13 2,6"/>
          </svg>
        </div>
        <h3>Aucun courrier trouvé</h3>
        <p>Aucun courrier ne correspond à ces critères de recherche.</p>
        <a href="create.php" class="cr-btn cr-btn-primary">+ Enregistrer un courrier</a>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="cr-table">
        <thead>
          <tr>
            <th>Référence</th>
            <th>Type</th>
            <th>Objet</th>
            <th><?= $filtType === 'sortant' ? 'Destinataire' : 'Expéditeur' ?></th>
            <th>Date</th>
            <th>Priorité</th>
            <th>Statut</th>
            <th>Agent</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $sMap = [
            'recu'          => 'cr-badge-blue',
            'en_traitement' => 'cr-badge-orange',
            'traite'        => 'cr-badge-green',
            'archive'       => 'cr-badge-gray'
        ];
        $sLbl = [
            'recu'          => '📥 Reçu',
            'en_traitement' => '⏳ En cours',
            'traite'        => '✓ Traité',
            'archive'       => '📦 Archivé'
        ];
        $pMap = [
            'normale'        => 'cr-badge-gray',
            'urgente'        => 'cr-badge-prio-urgente',
            'confidentielle' => 'cr-badge-purple'
        ];
        
        foreach ($courriers as $c): 
          $isUrgent = ($c['priorite'] === 'urgente' && !in_array($c['statut'], ['traite', 'archive']));
          $contact  = $c['type'] === 'entrant' ? ($c['expediteur'] ?? '') : ($c['destinataire'] ?? '');
        ?>
          <tr class="<?= $isUrgent ? 'cr-row-urgent' : '' ?>">
            <td data-label="Réf." class="cr-ref-cell">
              <span class="cr-mono"><?= clean($c['reference']) ?></span>
            </td>


            <td data-label="Type">
              <?php if ($c['type'] === 'entrant'): ?>
                <span class="cr-type cr-type-in">⬇ Entrant</span>
              <?php else: ?>
                <span class="cr-type cr-type-out">⬆ Sortant</span>
              <?php endif; ?>
            </td>

            <td data-label="Objet">
              <div class="cr-objet" title="<?= clean($c['objet']) ?>"><?= clean($c['objet']) ?></div>
              <?php if (!empty($c['description'])): ?>
                <div class="cr-objet-meta"><?= clean(mb_strimwidth($c['description'], 0, 50, '…')) ?></div>
              <?php endif; ?>
            </td>

            <td data-label="<?= $c['type'] === 'sortant' ? 'Destinataire' : 'Expéditeur' ?>">
              <div class="cr-contact">
                <span class="cr-contact-name"><?= clean($contact ?: '—') ?></span>
              </div>
            </td>

            <td data-label="Date">
              <div class="cr-date">
                <span class="cr-date-main"><?= dateFR($c['date_courrier']) ?></span>
                <span class="cr-date-sub">Reçu <?= date('d/m/Y', strtotime($c['created_at'])) ?></span>
              </div>
            </td>

            <td data-label="Priorité">
              <span class="cr-badge <?= $pMap[$c['priorite']] ?? 'cr-badge-gray' ?>">
                <?= ucfirst($c['priorite']) ?>
              </span>
            </td>

            <td data-label="Statut">
              <span class="cr-badge <?= $sMap[$c['statut']] ?? 'cr-badge-gray' ?>">
                <?= $sLbl[$c['statut']] ?? $c['statut'] ?>
              </span>
            </td>

            <td data-label="Agent">
              <?php if (!empty($c['agent_nom'])): ?>
                <div class="cr-contact">
                  <span class="cr-contact-name"><?= clean($c['agent_prenom'].' '.$c['agent_nom']) ?></span>
                </div>
              <?php else: ?>
                <span style="color:var(--c-gray);font-size:12px">Non assigné</span>
              <?php endif; ?>
            </td>

            <td data-label="Actions" style="text-align:right">
              <div class="cr-actions">
                <a href="show.php?id=<?= $c['id'] ?>" class="cr-icon-btn view" title="Voir le détail">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                  </svg>
                </a>
                <a href="edit.php?id=<?= $c['id'] ?>" class="cr-icon-btn edit" title="Modifier">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                  </svg>
                </a>
                <a href="assign.php?id=<?= $c['id'] ?>" class="cr-icon-btn assign" title="Assigner à un agent">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                    <circle cx="8.5" cy="7" r="4"/>
                    <line x1="20" y1="8" x2="20" y2="14"/>
                    <line x1="23" y1="11" x2="17" y2="11"/>
                  </svg>
                </a>
                <a href="delete.php?id=<?= $c['id'] ?>" class="cr-icon-btn delete" 
                   onclick="return confirm('Supprimer ce courrier ?')" title="Supprimer">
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
    <div class="cr-pagination">
      <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>" class="cr-page-link">‹</a>
      <?php endif; ?>

      <?php
      $start = max(1, $page - 2);
      $end   = min($pages, $page + 2);
      if ($start > 1) {
          echo '<a class="cr-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => 1])).'">1</a>';
          if ($start > 2) echo '<span class="cr-page-link" style="border:none;background:none">…</span>';
      }
      for ($i = $start; $i <= $end; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
           class="cr-page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor;
      if ($end < $pages) {
          if ($end < $pages - 1) echo '<span class="cr-page-link" style="border:none;background:none">…</span>';
          echo '<a class="cr-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => $pages])).'">'.$pages.'</a>';
      }
      ?>

      <?php if ($page < $pages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>" class="cr-page-link">›</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
