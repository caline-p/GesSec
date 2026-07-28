<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Personnel';
$activePage = 'personnel';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$search = trim($_GET['search'] ?? '');
$filtSt = $_GET['statut'] ?? '';
$filtCt = $_GET['contrat'] ?? '';
$perPage = 15;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$where  = ["1=1"];
$params = [];
if ($search) { 
    $where[] = "(nom LIKE ? OR prenom LIKE ? OR poste LIKE ? OR matricule LIKE ?)"; 
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]); 
}
if ($filtSt) { $where[] = "statut = ?"; $params[] = $filtSt; }
if ($filtCt) { $where[] = "type_contrat = ?"; $params[] = $filtCt; }

$sql = "SELECT * FROM personnel WHERE " . implode(' AND ', $where);

$total = $db->prepare("SELECT COUNT(*) FROM ($sql) x"); 
$total->execute($params); 
$total = (int)$total->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

$stmt = $db->prepare("$sql ORDER BY nom, prenom LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$personnel = $stmt->fetchAll();

// Statistiques
$stats = $db->query("
    SELECT 
        COUNT(*) AS total,
        SUM(statut='actif')   AS actifs,
        SUM(statut='inactif') AS inactifs,
        SUM(type_contrat='CDI')       AS cdi,
        SUM(type_contrat='CDD')       AS cdd,
        SUM(type_contrat='vacataire') AS vacataires,
        SUM(type_contrat='stage')     AS stagiaires
    FROM personnel
")->fetch(PDO::FETCH_ASSOC);

// Pour les filtres de contrat
$contrats = ['CDI' => 'CDI', 'CDD' => 'CDD', 'vacataire' => 'Vacataire', 'stage' => 'Stage'];
?>

<style>
/* ====================================================================
   PERSONNEL — Design system dédié
   ==================================================================== */
:root {
  --pe-primary:   #1B3A6B;
  --pe-primary-l: #2E6DB4;
  --pe-green:     #10B981;
  --pe-orange:    #F59E0B;
  --pe-red:       #EF4444;
  --pe-purple:    #8B5CF6;
  --pe-gray:      #6B7280;
  --pe-gray-l:    #F3F4F6;
}

.pe-page { animation: peFadeIn .35s ease-out; }
@keyframes peFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── HERO ─── */
.pe-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27, 58, 107, .2);
}
.pe-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.pe-hero-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 24px; flex-wrap: wrap;
}
.pe-hero-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.pe-hero-text p {
  margin: 0; font-size: 13px; color: rgba(255,255,255,.75);
  max-width: 520px;
}
.pe-hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.pe-hero-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 8px 14px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 80px;
}
.pe-hero-stat-value { font-size: 18px; font-weight: 800; line-height: 1; }
.pe-hero-stat-label {
  font-size: 10px; color: rgba(255,255,255,.75);
  margin-top: 3px; text-transform: uppercase; letter-spacing: .04em;
}

/* ─── Chips contrats ─── */
.pe-chips {
  display: flex; gap: 6px; flex-wrap: wrap;
  background: #fff;
  padding: 8px;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  margin-bottom: 16px;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.pe-chip {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 7px 13px;
  border-radius: 8px;
  text-decoration: none;
  color: #1F2937;
  font-size: 12.5px; font-weight: 600;
  background: #F3F4F6;
  border: 1.5px solid transparent;
  transition: all .15s;
  white-space: nowrap;
}
.pe-chip:hover { background: #E5E7EB; transform: translateY(-1px); }
.pe-chip.is-active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.3);
}
.pe-chip-count {
  background: rgba(0,0,0,.08);
  padding: 1px 7px;
  border-radius: 10px;
  font-size: 10.5px; font-weight: 700;
}
.pe-chip.is-active .pe-chip-count {
  background: rgba(255,255,255,.25);
  color: #fff;
}

/* ─── Toolbar ─── */
.pe-toolbar {
  display: flex; gap: 12px; align-items: center;
  flex-wrap: wrap; margin-bottom: 16px;
}
.pe-search {
  position: relative;
  flex: 1; min-width: 240px; max-width: 360px;
}
.pe-search-icon {
  position: absolute; left: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--pe-gray);
  pointer-events: none;
}
.pe-search input {
  width: 100%; padding: 10px 12px 10px 38px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  transition: all .18s;
}
.pe-search input:focus {
  outline: none;
  border-color: var(--pe-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}
.pe-search input::placeholder { color: #9CA3AF; }
.pe-select {
  padding: 10px 12px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  cursor: pointer;
  transition: all .18s;
  min-width: 140px;
}
.pe-select:focus {
  outline: none;
  border-color: var(--pe-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}

.pe-btn {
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
.pe-btn:hover { background: #F9FAFB; border-color: #D1D5DB; transform: translateY(-1px); }
.pe-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.pe-btn-primary:hover { box-shadow: 0 4px 14px rgba(27,58,107,.4); }
.pe-btn-clear {
  color: var(--pe-gray);
  text-decoration: none;
  font-size: 12px;
  padding: 8px;
}

/* ─── Filtres actifs ─── */
.pe-filters-active {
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
.pe-filter-tag {
  display: inline-flex; align-items: center; gap: 4px;
  background: #fff;
  border: 1px solid #BAE6FD;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 11.5px; font-weight: 600;
  color: #0369A1;
}

/* ─── Card tableau ─── */
.pe-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  margin-bottom: 16px;
}
.pe-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.pe-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.pe-card-title::before {
  content: '';
  width: 3px; height: 16px;
  background: var(--pe-primary);
  border-radius: 2px;
}
.pe-card-sub { font-size: 12px; color: var(--pe-gray); }
.pe-card-sub strong { color: #1F2937; font-weight: 700; }

/* ─── Tableau ─── */
.pe-table { width: 100%; border-collapse: collapse; }
.pe-table thead th {
  text-align: left;
  padding: 11px 16px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--pe-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
  white-space: nowrap;
}
.pe-table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background .12s;
}
.pe-table tbody tr:hover { background: #FAFBFC; }
.pe-table tbody tr:last-child { border-bottom: none; }
.pe-table td {
  padding: 12px 16px;
  font-size: 13px;
  color: #1F2937;
  vertical-align: middle;
}

.pe-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px;
  background: var(--pe-primary);
  color: #fff;
  padding: 3px 8px;
  border-radius: 5px;
  font-weight: 700;
  letter-spacing: .02em;
  white-space: nowrap;
  display: inline-block;
}

.pe-user {
  display: flex; align-items: center; gap: 10px;
}
.pe-avatar {
  width: 34px; height: 34px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700;
  color: #fff;
  background: linear-gradient(135deg, #2E6DB4, #1B3A6B);
  flex-shrink: 0;
  letter-spacing: -.02em;
}
.pe-user-info { display: flex; flex-direction: column; min-width: 0; }
.pe-user-name { font-weight: 600; font-size: 13px; }
.pe-user-email { font-size: 11px; color: var(--pe-gray); margin-top: 1px; }
.pe-muted { color: var(--pe-gray); font-size: 12px; }

.pe-poste {
  display: flex; align-items: center; gap: 5px;
  font-weight: 500;
  color: #1F2937;
}
.pe-poste svg { color: var(--pe-primary-l); flex-shrink: 0; }

/* ─── Badges ─── */
.pe-badge {
  display: inline-flex; align-items: center; gap: 3px;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 10.5px; font-weight: 700;
  letter-spacing: .02em;
  white-space: nowrap;
}
.pe-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.pe-badge-green  { background: #DCFCE7; color: #166534; }
.pe-badge-orange { background: #FED7AA; color: #9A3412; }
.pe-badge-purple { background: #E9D5FF; color: #6B21A8; }
.pe-badge-gray   { background: #F3F4F6; color: #4B5563; }
.pe-badge-red    { background: #FECACA; color: #991B1B; }

.pe-conge {
  display: inline-flex; align-items: center; gap: 4px;
  font-weight: 700; font-size: 13px;
}
.pe-conge.ok  { color: var(--pe-green); }
.pe-conge.low { color: var(--pe-red); }
.pe-conge.zero { color: var(--pe-gray); }

.pe-phone {
  display: inline-flex; align-items: center; gap: 4px;
  font-size: 12px; color: #1F2937;
}
.pe-phone svg { color: var(--pe-gray); }

/* ─── Actions (CORRIGÉES) ─── */
.pe-actions-cell {
  width: 130px !important;
  min-width: 130px !important;
  max-width: 140px !important;
  text-align: right !important;
  white-space: nowrap !important;
  padding: 8px 16px !important;
}
.pe-actions {
  display: inline-flex;
  gap: 4px;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: nowrap;
}
.pe-action-form {
  display: inline-flex !important;
  margin: 0 !important;
  padding: 0 !important;
  line-height: 0;
}
.pe-icon-btn {
  width: 30px !important;
  min-width: 30px !important;
  max-width: 30px !important;
  height: 30px !important;
  min-height: 30px !important;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  border-radius: 7px;
  cursor: pointer;
  transition: all .15s;
  text-decoration: none;
  color: #6B7280;
  padding: 0;
  font: inherit;
  line-height: 0;
  flex-shrink: 0;
}
.pe-icon-btn:hover { 
  transform: translateY(-1px); 
  box-shadow: 0 2px 6px rgba(0,0,0,.08); 
}
.pe-icon-btn.view:hover    { border-color: var(--pe-primary-l); color: var(--pe-primary-l); }
.pe-icon-btn.edit:hover    { border-color: var(--pe-blue); color: var(--pe-blue); }
.pe-icon-btn.conge:hover   { border-color: var(--pe-orange); color: var(--pe-orange); }
.pe-icon-btn.delete:hover  { border-color: var(--pe-red); color: var(--pe-red); background: #FEF2F2; }
.pe-icon-btn svg {
  width: 14px !important;
  height: 14px !important;
  flex-shrink: 0;
  display: block;
}

/* ─── Empty state ─── */
.pe-empty {
  padding: 50px 20px;
  text-align: center;
  color: var(--pe-gray);
}
.pe-empty-icon {
  width: 64px; height: 64px;
  margin: 0 auto 14px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
}
.pe-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.pe-empty p { margin: 0 0 16px; font-size: 13px; }

/* ─── Pagination ─── */
.pe-pagination {
  display: flex; gap: 4px; justify-content: center;
  margin-top: 18px;
  flex-wrap: wrap;
}
.pe-page-link {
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
.pe-page-link:hover { border-color: var(--pe-primary-l); color: var(--pe-primary-l); }
.pe-page-link.active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 6px rgba(27,58,107,.3);
}

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .pe-hero-stats { width: 100%; justify-content: space-between; }
  .pe-hero-stat { flex: 1; min-width: 0; padding: 8px 6px; }
  .pe-toolbar { flex-direction: column; align-items: stretch; }
  .pe-search, .pe-select { max-width: 100%; }
  .pe-table thead { display: none; }
  .pe-table tbody tr { display: block; padding: 10px; border-bottom: 1px solid #E5E7EB; }
  .pe-table td { display: flex; justify-content: space-between; padding: 5px 0; border: none; gap: 10px; }
  .pe-table td::before { content: attr(data-label); font-weight: 700; color: var(--pe-gray); font-size: 10.5px; text-transform: uppercase; flex-shrink: 0; }
  .pe-actions { justify-content: flex-end; }
  .pe-actions-cell { width: 100% !important; min-width: 0 !important; }
}
</style>

<div class="pe-page">

  <!-- ═══ HERO ═══ -->
  <div class="pe-hero">
    <div class="pe-hero-content">
      <div class="pe-hero-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
          </svg>
          Gestion du personnel
        </h1>
        <p>Liste des agents, contrats et soldes de congés.</p>
      </div>
      <div class="pe-hero-stats">
        <div class="pe-hero-stat">
          <div class="pe-hero-stat-value"><?= (int)$stats['total'] ?></div>
          <div class="pe-hero-stat-label">Total</div>
        </div>
        <div class="pe-hero-stat">
          <div class="pe-hero-stat-value"><?= (int)$stats['actifs'] ?></div>
          <div class="pe-hero-stat-label">Actifs</div>
        </div>
        <div class="pe-hero-stat">
          <div class="pe-hero-stat-value"><?= (int)$stats['cdi'] ?></div>
          <div class="pe-hero-stat-label">CDI</div>
        </div>
        <div class="pe-hero-stat">
          <div class="pe-hero-stat-value"><?= (int)$stats['vacataires'] ?></div>
          <div class="pe-hero-stat-label">Vacataires</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ CHIPS CONTRATS ═══ -->
  <div class="pe-chips">
    <a href="?" class="pe-chip <?= !$filtCt ? 'is-active' : '' ?>">
      👥 Tous
      <span class="pe-chip-count"><?= (int)$stats['total'] ?></span>
    </a>
    <?php foreach ($contrats as $key => $label):
      $count = (int)$db->query("SELECT COUNT(*) FROM personnel WHERE type_contrat = " . $db->quote($key))->fetchColumn();
    ?>
      <a href="?contrat=<?= $key ?>" class="pe-chip <?= $filtCt === $key ? 'is-active' : '' ?>">
        <?= $label ?>
        <span class="pe-chip-count"><?= $count ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- ═══ BANDEAU FILTRES ACTIFS ═══ -->
  <?php if ($search || $filtSt || $filtCt): ?>
  <div class="pe-filters-active">
    <strong>Filtres :</strong>
    <?php if ($search): ?>
      <span class="pe-filter-tag">🔍 « <?= clean($search) ?> »
        <a href="?<?= http_build_query(array_merge($_GET, ['search'=>''])) ?>" style="color:inherit;text-decoration:none">✕</a>
      </span>
    <?php endif; ?>
    <?php if ($filtSt): ?>
      <span class="pe-filter-tag">📊 <?= clean(ucfirst($filtSt)) ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['statut'=>''])) ?>" style="color:inherit;text-decoration:none">✕</a>
      </span>
    <?php endif; ?>
    <?php if ($filtCt): ?>
      <span class="pe-filter-tag">📄 <?= strtoupper(clean($filtCt)) ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['contrat'=>''])) ?>" style="color:inherit;text-decoration:none">✕</a>
      </span>
    <?php endif; ?>
    <a href="?" class="pe-btn-clear" style="margin-left:auto">↻ Tout effacer</a>
  </div>
  <?php endif; ?>

  <!-- ═══ TOOLBAR ═══ -->
  <div class="pe-toolbar">
    <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1">
      <div class="pe-search">
        <span class="pe-search-icon">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
          </svg>
        </span>
        <input type="text" name="search" 
               placeholder="Rechercher (nom, poste, matricule...)" 
               value="<?= clean($search) ?>">
      </div>

      <select name="statut" class="pe-select" onchange="this.form.submit()">
        <option value="">Tous statuts</option>
        <option value="actif"   <?= $filtSt==='actif'?'selected':'' ?>>✓ Actif</option>
        <option value="inactif" <?= $filtSt==='inactif'?'selected':'' ?>>○ Inactif</option>
      </select>

      <?php if ($filtCt): ?>
        <input type="hidden" name="contrat" value="<?= clean($filtCt) ?>">
      <?php endif; ?>

      <button type="submit" class="pe-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
        </svg>
        Filtrer
      </button>
    </form>

    <a href="create.php" class="pe-btn pe-btn-primary">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
      </svg>
      Nouvel agent
    </a>
  </div>

  <!-- ═══ TABLEAU ═══ -->
  <div class="pe-card">
    <div class="pe-card-header">
      <h2 class="pe-card-title">Liste du personnel</h2>
      <span class="pe-card-sub"><strong><?= $total ?></strong> agent<?= $total>1?'s':'' ?></span>
    </div>

    <?php if (empty($personnel)): ?>
      <div class="pe-empty">
        <div class="pe-empty-icon">
          <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
            <circle cx="12" cy="7" r="4"/>
          </svg>
        </div>
        <h3>Aucun agent trouvé</h3>
        <p>Aucun personnel ne correspond à ces critères de recherche.</p>
        <a href="?" class="pe-btn pe-btn-primary">↻ Réinitialiser les filtres</a>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="pe-table">
        <thead>
          <tr>
            <th>Matricule</th>
            <th>Agent</th>
            <th>Poste</th>
            <th>Département</th>
            <th>Contrat</th>
            <th>Téléphone</th>
            <th>Congés</th>
            <th>Statut</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($personnel as $p): 
            $initiales = mb_strtoupper(mb_substr($p['prenom'] ?? '', 0, 1) . mb_substr($p['nom'] ?? '', 0, 1));
            $solde = (int)($p['solde_conge'] ?? 0);
            $congeClass = $solde > 5 ? 'ok' : ($solde > 0 ? 'low' : 'zero');
        ?>
          <tr>
            <td data-label="Matricule">
              <span class="pe-mono"><?= clean($p['matricule']) ?></span>
            </td>

            <td data-label="Agent">
              <div class="pe-user">
                <div class="pe-avatar"><?= clean($initiales) ?></div>
                <div class="pe-user-info">
                  <span class="pe-user-name"><?= clean($p['nom'].' '.$p['prenom']) ?></span>
                  <?php if (!empty($p['email'])): ?>
                    <span class="pe-user-email"><?= clean($p['email']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </td>

            <td data-label="Poste">
              <span class="pe-poste">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
                  <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
                </svg>
                <?= clean($p['poste']) ?>
              </span>
            </td>

            <td data-label="Département" class="pe-muted">
              <?= !empty($p['departement']) ? clean($p['departement']) : '—' ?>
            </td>

            <td data-label="Contrat">
              <?php
              $contratBadges = [
                  'CDI'       => 'pe-badge-blue',
                  'CDD'       => 'pe-badge-orange',
                  'vacataire' => 'pe-badge-purple',
                  'stage'     => 'pe-badge-gray',
              ];
              $ct = $p['type_contrat'];
              ?>
              <span class="pe-badge <?= $contratBadges[$ct] ?? 'pe-badge-gray' ?>">
                <?= strtoupper(clean($ct)) ?>
              </span>
            </td>

            <td data-label="Téléphone">
              <?php if (!empty($p['telephone'])): ?>
                <span class="pe-phone">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>
                  </svg>
                  <?= clean($p['telephone']) ?>
                </span>
              <?php else: ?>
                <span class="pe-muted">—</span>
              <?php endif; ?>
            </td>

            <td data-label="Congés">
              <span class="pe-conge <?= $congeClass ?>">
                <?php if ($solde > 0): ?>
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                  </svg>
                <?php endif; ?>
                <?= $solde ?> j
              </span>
            </td>

            <td data-label="Statut">
              <?php if ($p['statut'] === 'actif'): ?>
                <span class="pe-badge pe-badge-green">✓ Actif</span>
              <?php else: ?>
                <span class="pe-badge pe-badge-gray">○ Inactif</span>
              <?php endif; ?>
            </td>

            <td data-label="Actions" class="pe-actions-cell">
              <div class="pe-actions">
                <a href="show.php?id=<?= (int)$p['id'] ?>" class="pe-icon-btn view" title="Voir la fiche" aria-label="Voir">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                    <circle cx="12" cy="12" r="3"/>
                  </svg>
                </a>
                <a href="edit.php?id=<?= (int)$p['id'] ?>" class="pe-icon-btn edit" title="Modifier" aria-label="Modifier">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                  </svg>
                </a>
                <a href="conge.php?id=<?= (int)$p['id'] ?>" class="pe-icon-btn conge" title="Gérer les congés" aria-label="Congés">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                    <line x1="16" y1="2" x2="16" y2="6"/>
                    <line x1="8" y1="2" x2="8" y2="6"/>
                    <line x1="3" y1="10" x2="21" y2="10"/>
                  </svg>
                </a>
                <form method="POST" action="?delete=<?= (int)$p['id'] ?>" class="pe-action-form" onsubmit="return confirm('Supprimer cet agent ?')">
                  <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                  <button type="submit" class="pe-icon-btn delete" title="Supprimer" aria-label="Supprimer">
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
    <?php endif; ?>
  </div>

  <!-- ═══ PAGINATION ═══ -->
  <?php if ($pages > 1): ?>
    <div class="pe-pagination">
      <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>" class="pe-page-link">‹</a>
      <?php endif; ?>

      <?php
      $start = max(1, $page - 2);
      $end   = min($pages, $page + 2);
      if ($start > 1) {
          echo '<a class="pe-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => 1])).'">1</a>';
          if ($start > 2) echo '<span class="pe-page-link" style="border:none;background:none">…</span>';
      }
      for ($i = $start; $i <= $end; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
           class="pe-page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor;
      if ($end < $pages) {
          if ($end < $pages - 1) echo '<span class="pe-page-link" style="border:none;background:none">…</span>';
          echo '<a class="pe-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => $pages])).'">'.$pages.'</a>';
      }
      ?>

      <?php if ($page < $pages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>" class="pe-page-link">›</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
