<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Apprenants';
$activePage = 'apprenants';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();

// Filtres
$search   = trim($_GET['search'] ?? '');
$filtStat = $_GET['statut'] ?? '';
$filtFil  = $_GET['filiere'] ?? '';
$isPrint  = isset($_GET['print']);

// Pagination
$perPage = 15;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$where  = ["1=1"];
$params = [];
if ($search) { 
    $where[] = "(a.nom LIKE ? OR a.prenom LIKE ? OR a.matricule LIKE ? OR a.lieu_naissance LIKE ? OR a.telephone LIKE ?)"; 
    $params = array_merge($params, ["%$search%","%$search%","%$search%","%$search%","%$search%"]); 
}
if ($filtStat){ $where[] = "a.statut = ?"; $params[] = $filtStat; }
if ($filtFil) { $where[] = "a.filiere_id = ?"; $params[] = $filtFil; }

// Sous-requête pour compter les inscriptions actives
$sql = "SELECT a.*,
               (SELECT COUNT(*) FROM inscriptions i INNER JOIN offres_formation of2 ON of2.id=i.offre_id WHERE i.apprenant_id=a.id) AS nb_inscriptions,
               (SELECT GROUP_CONCAT(DISTINCT f2.code SEPARATOR ', ') FROM inscriptions i2 INNER JOIN offres_formation of3 ON of3.id=i2.offre_id INNER JOIN filieres f2 ON f2.id=of3.filiere_id WHERE i2.apprenant_id=a.id) AS formations
        FROM apprenants a 
        WHERE ".implode(' AND ',$where);
$total = $db->prepare("SELECT COUNT(*) FROM ($sql) x"); 
$total->execute($params); 
$total = $total->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

// Fetch
if ($isPrint) {
    $stmt = $db->prepare("$sql ORDER BY a.nom, a.prenom");
    $stmt->execute($params);
    $apprenants = $stmt->fetchAll();
} else {
    $stmt = $db->prepare("$sql ORDER BY a.created_at DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params);
    $apprenants = $stmt->fetchAll();
}

$filieres = $db->query("SELECT * FROM filieres ORDER BY nom")->fetchAll();
$selectedFiliere = null;
foreach ($filieres as $f) {
    if ($f['id'] == $filtFil) { $selectedFiliere = $f; break; }
}

// Stats globales
$stats = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(statut='inscrit') AS inscrits,
        SUM(statut='diplome') AS diplomes,
        SUM(statut='suspendu') AS suspendus,
        SUM(statut='abandonne') AS abandonnes
    FROM apprenants
")->fetch(PDO::FETCH_ASSOC);

// Group by filiere pour impression
$groupedByFil = [];
if ($isPrint) {
    foreach ($apprenants as $a) {
        $filiere = $a['formations'] ?: 'Sans formation';
        $groupedByFil[$filiere][] = $a;
    }
}
?>
<style>
/* ====================================================================
   APPRENANTS — Design system dédié
   ==================================================================== */
:root {
  --app-primary:   #1B3A6B;
  --app-primary-l: #2E6DB4;
  --app-green:     #16A34A;
  --app-orange:    #E67E22;
  --app-blue:      #2563EB;
  --app-red:       #DC2626;
  --app-gray:      #6B7280;
  --app-gray-l:    #F3F4F6;
}

.app-page { animation: appFadeIn .35s ease-out; }
@keyframes appFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── Header gradient ─── */
.app-header {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 100%);
  border-radius: 14px;
  padding: 22px 28px;
  margin-bottom: 20px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 4px 24px rgba(27, 58, 107, .15);
}
.app-header::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 90% 20%, rgba(255,255,255,.18) 0%, transparent 50%),
    radial-gradient(circle at 10% 90%, rgba(46,109,180,.4) 0%, transparent 50%);
}
.app-header-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 20px; flex-wrap: wrap;
}
.app-header-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.app-header-text p {
  margin: 0; font-size: 13px; color: rgba(255,255,255,.7);
  max-width: 520px;
}
.app-header-stats {
  display: flex; gap: 10px; flex-wrap: wrap;
}
.app-header-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 8px 12px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 76px;
}
.app-header-stat-value {
  font-size: 18px; font-weight: 800; line-height: 1;
}
.app-header-stat-label {
  font-size: 10px; color: rgba(255,255,255,.75);
  margin-top: 3px; text-transform: uppercase; letter-spacing: .04em;
}

/* ─── Filtres rapides (chips) ─── */
.app-chips {
  display: flex; gap: 6px; flex-wrap: wrap;
  margin-bottom: 16px;
  background: #fff;
  padding: 8px;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.app-chip {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 13px;
  border-radius: 8px;
  text-decoration: none;
  color: #1F2937;
  font-size: 12.5px;
  font-weight: 600;
  background: #F3F4F6;
  border: 1.5px solid transparent;
  transition: all .15s;
  white-space: nowrap;
}
.app-chip:hover {
  background: #E5E7EB;
  transform: translateY(-1px);
}
.app-chip.is-active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  color: #fff;
  border-color: transparent;
  box-shadow: 0 2px 8px rgba(27,58,107,.3);
}
.app-chip-count {
  background: rgba(0,0,0,.08);
  padding: 1px 7px;
  border-radius: 10px;
  font-size: 10.5px;
  font-weight: 700;
}
.app-chip.is-active .app-chip-count {
  background: rgba(255,255,255,.25);
  color: #fff;
}

/* ─── Toolbar ─── */
.app-toolbar {
  display: flex; gap: 12px; align-items: center;
  flex-wrap: wrap; margin-bottom: 16px;
}
.app-search {
  position: relative;
  flex: 1; min-width: 240px; max-width: 360px;
}
.app-search-icon {
  position: absolute; left: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--app-gray);
  pointer-events: none;
}
.app-search input {
  width: 100%; padding: 10px 12px 10px 38px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  transition: all .18s;
}
.app-search input:focus {
  outline: none;
  border-color: var(--app-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}
.app-search input::placeholder { color: #9CA3AF; }

.app-select {
  padding: 10px 12px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  cursor: pointer;
  transition: all .18s;
  min-width: 140px;
}
.app-select:focus {
  outline: none;
  border-color: var(--app-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}

.app-btn {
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
.app-btn:hover { background: #F9FAFB; border-color: #D1D5DB; transform: translateY(-1px); }
.app-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.app-btn-primary:hover { box-shadow: 0 4px 14px rgba(27,58,107,.4); }
.app-btn-green {
  background: linear-gradient(90deg, #16A34A, #22C55E);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(22,163,74,.25);
}
.app-btn-clear {
  color: var(--app-gray);
  text-decoration: none;
  font-size: 12px;
  padding: 8px;
}

/* ─── Card tableau ─── */
.app-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  margin-bottom: 16px;
}
.app-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.app-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.app-card-title::before {
  content: '';
  width: 3px; height: 16px;
  background: var(--app-primary);
  border-radius: 2px;
}
.app-card-sub {
  font-size: 12px; color: var(--app-gray);
  font-weight: 500;
}
.app-card-sub strong { color: #1F2937; font-weight: 700; }

/* ─── Tableau ─── */
.app-table { width: 100%; border-collapse: collapse; }
.app-table thead th {
  text-align: left;
  padding: 11px 16px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--app-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
  white-space: nowrap;
}
.app-table tbody tr {
  transition: background .12s;
  border-bottom: 1px solid #F3F4F6;
}
.app-table tbody tr:hover { background: #FAFBFC; }
.app-table tbody tr:last-child { border-bottom: none; }
.app-table td {
  padding: 12px 16px;
  font-size: 13px;
  color: #1F2937;
  vertical-align: middle;
}

.app-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px;
  background: #F3F4F6;
  padding: 2px 6px;
  border-radius: 4px;
  color: var(--app-primary);
  font-weight: 600;
}

.app-user {
  display: flex; align-items: center; gap: 10px;
}
.app-avatar {
  width: 34px; height: 34px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700;
  color: #fff;
  background: linear-gradient(135deg, #2E6DB4, #1B3A6B);
  flex-shrink: 0;
  letter-spacing: -.02em;
}
.app-user-info { display: flex; flex-direction: column; min-width: 0; }
.app-user-name { font-weight: 600; font-size: 13px; }
.app-user-email { font-size: 11px; color: var(--app-gray); margin-top: 1px; }
.app-muted { color: var(--app-gray); font-size: 12px; }

.app-filiere {
  display: inline-flex; align-items: center; gap: 6px;
  font-size: 12px; font-weight: 500;
  color: #1F2937;
}
.app-filiere-code {
  background: #DBEAFE;
  color: #1E40AF;
  padding: 1px 6px;
  border-radius: 4px;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: .02em;
}

.app-date { font-size: 12px; color: #1F2937; }
.app-date-small { font-size: 11px; color: var(--app-gray); margin-top: 1px; }

/* ─── Badges statut ─── */
.app-badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 9px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .02em;
}
.app-badge-green  { background: #DCFCE7; color: #166534; }
.app-badge-orange { background: #FED7AA; color: #9A3412; }
.app-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.app-badge-gray   { background: #F3F4F6; color: #4B5563; }
.app-badge-red    { background: #FECACA; color: #991B1B; }

/* ─── Actions ─── */
.app-actions { display: flex; gap: 4px; align-items: center; }
.app-icon-btn {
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
.app-icon-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.app-icon-btn.view:hover   { border-color: var(--app-primary-l); color: var(--app-primary-l); }
.app-icon-btn.edit:hover   { border-color: var(--app-blue); color: var(--app-blue); }
.app-icon-btn.delete:hover { border-color: var(--app-red); color: var(--app-red); background: #FEF2F2; }

/* ─── Empty state ─── */
.app-empty {
  padding: 50px 20px;
  text-align: center;
}
.app-empty-icon {
  width: 64px; height: 64px;
  margin: 0 auto 14px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  color: var(--app-gray);
}
.app-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.app-empty p { margin: 0 0 16px; color: var(--app-gray); font-size: 13px; }

/* ─── Pagination ─── */
.app-pagination {
  display: flex; gap: 4px; justify-content: center;
  margin-top: 18px;
  flex-wrap: wrap;
}
.app-page-link {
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
.app-page-link:hover { border-color: var(--app-primary-l); color: var(--app-primary-l); }
.app-page-link.active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 6px rgba(27,58,107,.3);
}

/* ─── Filtres actifs (bandeau) ─── */
.app-filters-active {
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
.app-filter-tag {
  display: inline-flex; align-items: center; gap: 4px;
  background: #fff;
  border: 1px solid #BAE6FD;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 11.5px;
  font-weight: 600;
  color: #0369A1;
}
.app-filter-tag button {
  background: none; border: none;
  color: #0369A1; cursor: pointer;
  font-size: 13px; padding: 0;
  margin-left: 2px;
  line-height: 1;
}

/* ─── Print layout ─── */
@media print {
  .sidebar, .topbar, .no-print, .app-page { display: none !important; }
  .main { margin-left: 0 !important; padding: 0 !important; }
  body { background: #fff !important; }
}

.print-layout { display: none; }
.print-header { text-align: center; margin-bottom: 20px; }
.print-header img { max-width: 100%; height: auto; }
.print-title { font-size: 18px; font-weight: bold; color: #1F3864; margin: 10px 0; }
.print-subtitle { font-size: 12px; font-style: italic; color: #6B6B6B; margin-bottom: 20px; }
.print-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
.print-table th, .print-table td { border: 1px solid #ccc; padding: 8px; text-align: left; font-size: 10px; }
.print-table th { background-color: #2E75B6; color: white; text-align: center; }
.print-table tr:nth-child(even) { background-color: #EBF3FB; }
.print-table tr:nth-child(odd)  { background-color: #ffffff; }
.print-section-title { font-size: 14px; font-weight: bold; color: #1F3864; margin: 20px 0 10px 0; padding: 5px 0; border-bottom: 1px solid #ccc; }
.print-total { text-align: right; font-weight: bold; background-color: #1F3864; color: white; padding: 10px; margin: 20px 0; }
.print-footer { text-align: center; font-size: 10px; font-style: italic; color: #969696; margin-top: 30px; }

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .app-header-stats { width: 100%; justify-content: space-between; }
  .app-header-stat { flex: 1; min-width: 0; }
  .app-toolbar { flex-direction: column; align-items: stretch; }
  .app-search, .app-select { max-width: 100%; }
  .app-table thead { display: none; }
  .app-table tbody tr { display: block; padding: 12px; border-bottom: 1px solid #E5E7EB; }
  .app-table td { display: flex; justify-content: space-between; padding: 6px 0; border: none; }
  .app-table td::before { content: attr(data-label); font-weight: 600; color: var(--app-gray); font-size: 11px; }
  .app-actions { justify-content: flex-end; }
}
</style>

<div class="app-page">

  <!-- ═══ HEADER ═══ -->
  <div class="app-header">
    <div class="app-header-content">
      <div class="app-header-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
          </svg>
          Gestion des apprenants
        </h1>
        <p>Fiches d'identité, inscriptions aux formations, suivi des scolarités et paiements.</p>
      </div>
      <div class="app-header-stats">
        <div class="app-header-stat">
          <div class="app-header-stat-value"><?= (int)$stats['total'] ?></div>
          <div class="app-header-stat-label">Total</div>
        </div>
        <div class="app-header-stat" style="border-color:rgba(34,197,94,.4)">
          <div class="app-header-stat-value" style="color:#86efac"><?= (int)$stats['inscrits'] ?></div>
          <div class="app-header-stat-label">Inscrits</div>
        </div>
        <div class="app-header-stat" style="border-color:rgba(59,130,246,.4)">
          <div class="app-header-stat-value" style="color:#93c5fd"><?= (int)$stats['diplomes'] ?></div>
          <div class="app-header-stat-label">Diplômés</div>
        </div>
        <div class="app-header-stat" style="border-color:rgba(245,158,11,.4)">
          <div class="app-header-stat-value" style="color:#fcd34d"><?= (int)$stats['suspendus'] + (int)$stats['abandonnes'] ?></div>
          <div class="app-header-stat-label">Inactifs</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ TOOLBAR ═══ -->
  <div class="app-toolbar">
    <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1">
      <div class="app-search">
        <span class="app-search-icon">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
        </span>
        <input type="text" name="search" placeholder="Rechercher (nom, matricule, téléphone...)" 
               value="<?= clean($search) ?>">
      </div>

      <select name="statut" class="app-select" onchange="this.form.submit()">
        <option value="">Tous statuts</option>
        <option value="en_attente" <?= $filtStat==='en_attente'?'selected':'' ?>>En attente</option>
        <option value="inscrit"   <?= $filtStat==='inscrit'?'selected':'' ?>>Inscrit</option>
        <option value="suspendu"  <?= $filtStat==='suspendu'?'selected':'' ?>>Suspendu</option>
        <option value="diplome"   <?= $filtStat==='diplome'?'selected':'' ?>>Diplômé</option>
        <option value="abandonne" <?= $filtStat==='abandonne'?'selected':'' ?>>Abandonné</option>
      </select>

      <button type="submit" class="app-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
        </svg>
        Filtrer
      </button>
    </form>

    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a href="?print=1&search=<?= urlencode($search) ?>&statut=<?= urlencode($filtStat) ?>" 
         class="app-btn" target="_blank" onclick="window.open(this.href); return false;">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polyline points="6 9 6 2 18 2 18 9"/>
          <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
          <rect x="6" y="14" width="12" height="8"/>
        </svg>
        Imprimer
      </a>
      <a href="create.php" class="app-btn app-btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nouvel apprenant
      </a>
    </div>
  </div>

  <!-- ═══ BANDEAU FILTRES ACTIFS ═══ -->
  <?php if ($search || $filtStat): ?>
  <div class="app-filters-active">
    <strong>Filtres actifs :</strong>
    <?php if ($search): ?>
      <span class="app-filter-tag">🔍 « <?= clean($search) ?> »
        <a href="?<?= http_build_query(array_merge($_GET, ['search'=>''])) ?>" style="color:inherit;text-decoration:none">✕</a>
      </span>
    <?php endif; ?>
    <?php if ($filtStat): ?>
      <span class="app-filter-tag">📊 <?= clean(ucfirst($filtStat)) ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['statut'=>''])) ?>" style="color:inherit;text-decoration:none">✕</a>
      </span>
    <?php endif; ?>
    <a href="?" class="app-btn-clear" style="margin-left:auto">↻ Tout effacer</a>
  </div>
  <?php endif; ?>

  <!-- ═══ TABLEAU ═══ -->
  <div class="app-card">
    <div class="app-card-header">
      <h2 class="app-card-title">Liste des apprenants</h2>
      <div class="app-card-sub">
        <strong><?= $total ?></strong> résultat<?= $total>1?'s':'' ?>
      </div>
    </div>

    <?php if (empty($apprenants)): ?>
      <div class="app-empty">
        <div class="app-empty-icon">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
          </svg>
        </div>
        <h3>Aucun apprenant trouvé</h3>
        <p>Aucun apprenant ne correspond à ces critères de recherche.</p>
        <a href="?" class="app-btn app-btn-primary">↻ Réinitialiser les filtres</a>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="app-table">
        <thead>
          <tr>
            <th>Matricule</th>
            <th>Apprenant</th>
            <th>Contact</th>
            <th>Formations</th>
            <th>Inscriptions</th>
            <th>Statut</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($apprenants as $a): 
            $initiales = mb_strtoupper(mb_substr($a['prenom'] ?? '', 0, 1) . mb_substr($a['nom'] ?? '', 0, 1));
        ?>
          <tr>
            <td data-label="Matricule">
              <span class="app-mono"><?= clean($a['matricule']) ?></span>
            </td>

            <td data-label="Apprenant">
              <div class="app-user">
                <div class="app-avatar"><?= clean($initiales) ?></div>
                <div class="app-user-info">
                  <span class="app-user-name"><?= clean($a['nom'].' '.$a['prenom']) ?></span>
                  <?php if ($a['email']): ?>
                    <span class="app-user-email"><?= clean($a['email']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </td>

            <td data-label="Contact" class="app-muted">
              <?= clean($a['telephone'] ?? '—') ?>
              <?php if ($a['telephone_parent']): ?>
                <br><span style="font-size:10px">Parent: <?= clean($a['telephone_parent']) ?></span>
              <?php endif; ?>
            </td>

            <td data-label="Formations">
              <?php if ($a['formations']): ?>
                <span class="app-filiere-code"><?= clean($a['formations']) ?></span>
              <?php else: ?>
                <span class="app-muted">—</span>
              <?php endif; ?>
            </td>

            <td data-label="Inscriptions">
              <span class="app-badge <?= (int)$a['nb_inscriptions'] > 0 ? 'app-badge-blue' : 'app-badge-gray' ?>">
                <?= (int)$a['nb_inscriptions'] ?> inscription<?= (int)$a['nb_inscriptions'] > 1 ? 's' : '' ?>
              </span>
            </td>

            <td data-label="Statut">
              <?php
              $map = [
                  'en_attente' => ['label' => 'En attente', 'class' => 'app-badge-orange'],
                  'inscrit'    => ['label' => 'Inscrit',    'class' => 'app-badge-green'],
                  'suspendu'   => ['label' => 'Suspendu',   'class' => 'app-badge-orange'],
                  'diplome'    => ['label' => 'Diplômé',    'class' => 'app-badge-blue'],
                  'abandonne'  => ['label' => 'Abandonné',  'class' => 'app-badge-gray'],
              ];
              $info = $map[$a['statut']] ?? ['label' => $a['statut'], 'class' => 'app-badge-gray'];
              ?>
              <span class="app-badge <?= $info['class'] ?>"><?= clean($info['label']) ?></span>
            </td>

            <td data-label="Actions" style="text-align:right">
              <div class="app-actions">
                <a href="show.php?id=<?= $a['id'] ?>" class="app-icon-btn view" title="Voir la fiche">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                  </svg>
                </a>
                <a href="inscrire.php?id=<?= $a['id'] ?>" class="app-icon-btn view" title="Inscrire à une formation" style="color:#16A34A">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
                  </svg>
                </a>
                <a href="edit.php?id=<?= $a['id'] ?>" class="app-icon-btn edit" title="Modifier">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                  </svg>
                </a>
                <a href="delete.php?id=<?= $a['id'] ?>" class="app-icon-btn delete" 
                   onclick="return confirm('Supprimer cet apprenant ?')" title="Supprimer">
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
    <div class="app-pagination">
      <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>" class="app-page-link">‹</a>
      <?php endif; ?>

      <?php
      $start = max(1, $page - 2);
      $end   = min($pages, $page + 2);
      if ($start > 1) {
          echo '<a class="app-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => 1])).'">1</a>';
          if ($start > 2) echo '<span class="app-page-link" style="border:none;background:none">…</span>';
      }
      for ($i = $start; $i <= $end; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
           class="app-page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor;
      if ($end < $pages) {
          if ($end < $pages - 1) echo '<span class="app-page-link" style="border:none;background:none">…</span>';
          echo '<a class="app-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => $pages])).'">'.$pages.'</a>';
      }
      ?>

      <?php if ($page < $pages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>" class="app-page-link">›</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<!-- ═══ PRINT LAYOUT ═══ -->
<div class="print-layout">
  <div class="print-header">
    <img src="../../assets/entete.PNG" alt="Header">
    <div class="print-title">Liste complète des apprenants</div>
    <div class="print-subtitle">
      Édité le <?= date('d/m/Y à H:i') ?> — <?= count($apprenants) ?> apprenant(s)
    </div>
  </div>

  <?php foreach ($groupedByFil as $filiere => $apprenantsList): ?>
  <div class="print-section">
    <div class="print-section-title">► <?= clean($filiere) ?> (<?= count($apprenantsList) ?>)</div>
    <table class="print-table">
      <thead>
        <tr>
          <th>Matricule</th>
          <th>Nom</th>
          <th>Prénom</th>
          <th>Téléphone</th>
          <th>Formations</th>
          <th>Statut</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($apprenantsList as $a): ?>
        <tr>
          <td style="text-align: center;"><?= clean($a['matricule']) ?></td>
          <td><?= clean($a['nom']) ?></td>
          <td><?= clean($a['prenom']) ?></td>
          <td><?= clean($a['telephone'] ?? '—') ?></td>
          <td><?= clean($a['formations'] ?? '—') ?></td>
          <td style="text-align: center;"><?= clean(ucfirst($a['statut'])) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endforeach; ?>

  <div class="print-total">TOTAL : <?= count($apprenants) ?> apprenant(s)</div>
  <div class="print-footer">Document généré par Secrétariat Numérique — Centre de Formation Professionnelle</div>
</div>

<script>
<?php if ($isPrint): ?>
window.onload = function() {
  setTimeout(() => window.print(), 300);
};
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>