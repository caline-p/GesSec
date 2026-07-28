<?php

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Paiements';
$activePage = 'paiements';
require_once __DIR__ . '/../../includes/header.php';

$db      = getDB();
$search  = trim($_GET['search'] ?? '');
$filtMod = $_GET['mode'] ?? '';
$filtImp = $_GET['filtre'] ?? '';
$perPage = 15;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

// =========================================================================
// TOTAUX
// =========================================================================
$totMois  = (float)$db->query("
    SELECT COALESCE(SUM(montant), 0) FROM paiements 
    WHERE MONTH(date_paiement) = MONTH(NOW()) 
      AND YEAR(date_paiement) = YEAR(NOW())
")->fetchColumn();

$totAnnee = (float)$db->query("
    SELECT COALESCE(SUM(montant), 0) FROM paiements 
    WHERE YEAR(date_paiement) = YEAR(NOW())
")->fetchColumn();

$nbPaiementsMois = (int)$db->query("
    SELECT COUNT(*) FROM paiements 
    WHERE MONTH(date_paiement) = MONTH(NOW()) 
      AND YEAR(date_paiement) = YEAR(NOW())
")->fetchColumn();

// =========================================================================
// TAUX D'ENCAISSEMENT
// =========================================================================
$totalCout = (float)$db->query("
    SELECT COALESCE(SUM(f.cout), 0) 
    FROM apprenants a 
    INNER JOIN filieres f ON a.filiere_id = f.id 
    WHERE a.statut = 'inscrit'
")->fetchColumn();

$totalEncaisse = (float)$db->query("
    SELECT COALESCE(SUM(montant), 0) FROM paiements
")->fetchColumn();

$tauxEncaissement = $totalCout > 0 ? min(100, round(($totalEncaisse / $totalCout) * 100)) : 0;

// =========================================================================
// COMPTEUR IMPAYÉS (CORRIGÉ - compatible MySQL strict)
// =========================================================================
$nbImpayes = (int)$db->query("
    SELECT COUNT(*) FROM (
        SELECT a.id
        FROM apprenants a
        INNER JOIN filieres f ON a.filiere_id = f.id
        LEFT JOIN paiements p ON p.apprenant_id = a.id
        WHERE a.statut = 'inscrit'
        GROUP BY a.id, a.filiere_id, f.cout
        HAVING COALESCE(SUM(p.montant), 0) < f.cout
    ) AS sub
")->fetchColumn();

// =========================================================================
// VUE IMPAYÉS
// =========================================================================
if ($filtImp === 'impayes') {
    $sql = "
        SELECT 
            a.id, 
            a.matricule, 
            a.nom, 
            a.prenom, 
            f.nom AS filiere_nom, 
            f.cout,
            COALESCE(SUM(p.montant), 0) AS total_paye,
            (f.cout - COALESCE(SUM(p.montant), 0)) AS reste
        FROM apprenants a
        INNER JOIN filieres f ON a.filiere_id = f.id
        LEFT JOIN paiements p ON p.apprenant_id = a.id
        WHERE a.statut = 'inscrit'
        GROUP BY a.id, a.matricule, a.nom, a.prenom, f.nom, f.cout
        HAVING reste > 0
        ORDER BY reste DESC
    ";
    $impayes = $db->query($sql)->fetchAll();
} 
// =========================================================================
// VUE NORMALE
// =========================================================================
else {
    $where  = ["1=1"];
    $params = [];
    
    if ($search) { 
        $where[] = "(a.nom LIKE ? OR a.prenom LIKE ? OR p.reference LIKE ?)"; 
        $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]); 
    }
    if ($filtMod) { 
        $where[] = "p.mode_paiement = ?"; 
        $params[] = $filtMod; 
    }

    $sql = "
        SELECT p.*, a.nom, a.prenom, a.matricule, f.nom AS filiere_nom 
        FROM paiements p 
        INNER JOIN apprenants a ON p.apprenant_id = a.id 
        LEFT JOIN filieres f ON a.filiere_id = f.id 
        WHERE " . implode(' AND ', $where);
    
    $total = $db->prepare("SELECT COUNT(*) FROM ($sql) x"); 
    $total->execute($params); 
    $total = (int)$total->fetchColumn();
    $pages = max(1, (int)ceil($total / $perPage));
    
    $stmt = $db->prepare("$sql ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
    $stmt->execute($params); 
    $paiements = $stmt->fetchAll();
}

$modeBadges = [
    'especes'      => ['label' => '💵 Espèces',      'class' => 'pg-badge-green'],
    'mobile_money' => ['label' => '📱 Mobile Money', 'class' => 'pg-badge-blue'],
    'virement'     => ['label' => '🏦 Virement',     'class' => 'pg-badge-purple'],
    'cheque'       => ['label' => '📝 Chèque',       'class' => 'pg-badge-orange'],
];
?>

<style>
/* ====================================================================
   PAIEMENTS — Design system dédié
   ==================================================================== */
:root {
  --pg-primary:   #1B3A6B;
  --pg-primary-l: #2E6DB4;
  --pg-green:     #10B981;
  --pg-orange:    #F59E0B;
  --pg-red:       #EF4444;
  --pg-purple:    #8B5CF6;
  --pg-gray:      #6B7280;
  --pg-gray-l:    #F3F4F6;
}

.pg-page { animation: pgFadeIn .35s ease-out; }
@keyframes pgFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── HERO ─── */
.pg-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27, 58, 107, .2);
}
.pg-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.pg-hero-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 24px; flex-wrap: wrap;
}
.pg-hero-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.pg-hero-text p {
  margin: 0; font-size: 13px; color: rgba(255,255,255,.75);
  max-width: 520px;
}
.pg-hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.pg-hero-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 8px 14px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 88px;
}
.pg-hero-stat-value { font-size: 17px; font-weight: 800; line-height: 1; }
.pg-hero-stat-value-small { font-size: 13px !important; }
.pg-hero-stat-label {
  font-size: 10px; color: rgba(255,255,255,.75);
  margin-top: 3px; text-transform: uppercase; letter-spacing: .04em;
}

/* ─── Tabs vue ─── */
.pg-tabs {
  display: flex; gap: 4px;
  background: #fff;
  padding: 6px;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  margin-bottom: 16px;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.pg-tab {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 9px 16px;
  border-radius: 8px;
  text-decoration: none;
  color: var(--pg-gray);
  font-size: 13px; font-weight: 600;
  transition: all .15s;
}
.pg-tab:hover { background: #F3F4F6; color: #1F2937; }
.pg-tab.is-active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.3);
}
.pg-tab.is-danger.is-active {
  background: linear-gradient(135deg, #DC2626, #B91C1C);
  box-shadow: 0 2px 8px rgba(220,38,38,.3);
}
.pg-tab-count {
  background: rgba(0,0,0,.08);
  padding: 1px 7px;
  border-radius: 10px;
  font-size: 10.5px; font-weight: 700;
}
.pg-tab.is-active .pg-tab-count {
  background: rgba(255,255,255,.25);
  color: #fff;
}

/* ─── Toolbar ─── */
.pg-toolbar {
  display: flex; gap: 12px; align-items: center;
  flex-wrap: wrap; margin-bottom: 16px;
}
.pg-search {
  position: relative;
  flex: 1; min-width: 240px; max-width: 360px;
}
.pg-search-icon {
  position: absolute; left: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--pg-gray);
  pointer-events: none;
}
.pg-search input {
  width: 100%; padding: 10px 12px 10px 38px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  transition: all .18s;
}
.pg-search input:focus {
  outline: none;
  border-color: var(--pg-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}
.pg-select {
  padding: 10px 12px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  cursor: pointer;
  min-width: 150px;
}
.pg-select:focus {
  outline: none;
  border-color: var(--pg-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.1);
}
.pg-btn {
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
.pg-btn:hover { background: #F9FAFB; border-color: #D1D5DB; transform: translateY(-1px); }
.pg-btn-clear { color: var(--pg-gray); text-decoration: none; font-size: 12px; padding: 8px; }

/* ─── Card tableau ─── */
.pg-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  margin-bottom: 16px;
}
.pg-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.pg-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.pg-card-title svg { color: var(--pg-primary-l); }
.pg-card-title.danger { color: #B91C1C; }
.pg-card-sub { font-size: 12px; color: var(--pg-gray); }
.pg-card-sub strong { color: #1F2937; font-weight: 700; }

/* ─── Tableau ─── */
.pg-table { width: 100%; border-collapse: collapse; }
.pg-table thead th {
  text-align: left;
  padding: 11px 16px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--pg-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
  white-space: nowrap;
}
.pg-table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background .12s;
}
.pg-table tbody tr:hover { background: #FAFBFC; }
.pg-table tbody tr:last-child { border-bottom: none; }
.pg-table td {
  padding: 12px 16px;
  font-size: 13px;
  color: #1F2937;
  vertical-align: middle;
}
.pg-table tfoot td {
  padding: 14px 16px;
  background: #F9FAFB;
  font-weight: 800;
  font-size: 13px;
  border-top: 2px solid #1B3A6B;
}

.pg-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px;
  background: var(--pg-primary);
  color: #fff;
  padding: 3px 8px;
  border-radius: 5px;
  font-weight: 700;
  letter-spacing: .02em;
  white-space: nowrap;
  display: inline-block;
}

.pg-user {
  display: flex; align-items: center; gap: 10px;
}
.pg-avatar {
  width: 32px; height: 32px;
  border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700;
  color: #fff;
  background: linear-gradient(135deg, #10B981, #059669);
  flex-shrink: 0;
}
.pg-user-info { display: flex; flex-direction: column; min-width: 0; }
.pg-user-name { font-weight: 600; font-size: 13px; }
.pg-user-mat { font-size: 10.5px; color: var(--pg-gray); font-family: monospace; }

.pg-muted { color: var(--pg-gray); font-size: 12px; }

.pg-amount {
  display: inline-flex; align-items: center; gap: 4px;
  color: var(--pg-green);
  font-weight: 800;
  font-size: 13.5px;
  white-space: nowrap;
}
.pg-amount svg { color: var(--pg-green); }
.pg-amount-reste {
  display: inline-flex; align-items: center; gap: 4px;
  color: var(--pg-red);
  font-weight: 800;
  font-size: 13.5px;
}
.pg-amount-paid {
  display: inline-flex; align-items: center; gap: 4px;
  color: var(--pg-green);
  font-size: 12.5px;
}
.pg-amount-cout {
  color: #1F2937;
  font-weight: 600;
  font-size: 12.5px;
}

.pg-mois {
  display: inline-flex; align-items: center; gap: 4px;
  font-size: 12px; color: #1F2937;
  background: #F3F4F6;
  padding: 2px 8px;
  border-radius: 5px;
  font-weight: 500;
}
.pg-mois svg { color: var(--pg-gray); }

/* ─── Badges ─── */
.pg-badge {
  display: inline-flex; align-items: center; gap: 3px;
  padding: 3px 8px;
  border-radius: 12px;
  font-size: 10.5px; font-weight: 700;
  letter-spacing: .02em;
  white-space: nowrap;
}
.pg-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.pg-badge-green  { background: #DCFCE7; color: #166534; }
.pg-badge-orange { background: #FED7AA; color: #9A3412; }
.pg-badge-purple { background: #E9D5FF; color: #6B21A8; }
.pg-badge-gray   { background: #F3F4F6; color: #4B5563; }
.pg-badge-red    { background: #FECACA; color: #991B1B; }

/* ─── Actions (CORRIGÉES) ─── */
.pg-actions-cell {
  width: 100px !important;
  min-width: 100px !important;
  max-width: 110px !important;
  text-align: right !important;
  white-space: nowrap !important;
  padding: 8px 16px !important;
}
.pg-actions {
  display: inline-flex;
  gap: 4px;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: nowrap;
}
.pg-action-form {
  display: inline-flex !important;
  margin: 0 !important;
  padding: 0 !important;
  line-height: 0;
}
.pg-icon-btn {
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
.pg-icon-btn:hover { 
  transform: translateY(-1px); 
  box-shadow: 0 2px 6px rgba(0,0,0,.08); 
}
.pg-icon-btn.recu:hover    { border-color: var(--pg-primary-l); color: var(--pg-primary-l); }
.pg-icon-btn.delete:hover  { border-color: var(--pg-red); color: var(--pg-red); background: #FEF2F2; }
.pg-icon-btn svg {
  width: 14px !important;
  height: 14px !important;
  flex-shrink: 0;
  display: block;
}

.pg-btn-collect {
  display: inline-flex; align-items: center; gap: 4px;
  background: linear-gradient(90deg, #10B981, #059669);
  color: #fff;
  border: none;
  padding: 6px 12px;
  border-radius: 7px;
  font-size: 12px;
  font-weight: 700;
  text-decoration: none;
  box-shadow: 0 2px 6px rgba(16,185,129,.3);
  transition: all .15s;
}
.pg-btn-collect:hover {
  box-shadow: 0 4px 12px rgba(16,185,129,.5);
  transform: translateY(-1px);
}

/* ─── Empty state ─── */
.pg-empty {
  padding: 50px 20px;
  text-align: center;
  color: var(--pg-gray);
}
.pg-empty-icon {
  width: 64px; height: 64px;
  margin: 0 auto 14px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
}
.pg-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.pg-empty p { margin: 0 0 16px; font-size: 13px; }

/* ─── Pagination ─── */
.pg-pagination {
  display: flex; gap: 4px; justify-content: center;
  margin-top: 18px;
  flex-wrap: wrap;
}
.pg-page-link {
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
.pg-page-link:hover { border-color: var(--pg-primary-l); color: var(--pg-primary-l); }
.pg-page-link.active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 6px rgba(27,58,107,.3);
}

/* ─── Bannière impayés ─── */
.pg-alert {
  background: linear-gradient(90deg, #FEF2F2 0%, #FEE2E2 100%);
  border: 1px solid #FECACA;
  border-left: 4px solid #EF4444;
  border-radius: 10px;
  padding: 14px 18px;
  margin-bottom: 16px;
  display: flex; align-items: center; gap: 12px;
}
.pg-alert-icon {
  width: 38px; height: 38px;
  background: #EF4444; color: #fff;
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.pg-alert-content { flex: 1; }
.pg-alert-content strong { display: block; color: #991B1B; font-size: 13.5px; }
.pg-alert-content span { font-size: 11.5px; color: #B91C1C; }

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .pg-hero-stats { width: 100%; justify-content: space-between; }
  .pg-hero-stat { flex: 1; min-width: 0; padding: 8px 6px; }
  .pg-toolbar { flex-direction: column; align-items: stretch; }
  .pg-search, .pg-select { max-width: 100%; }
  .pg-table thead { display: none; }
  .pg-table tbody tr { display: block; padding: 10px; border-bottom: 1px solid #E5E7EB; }
  .pg-table td { display: flex; justify-content: space-between; padding: 5px 0; border: none; gap: 10px; }
  .pg-table td::before { content: attr(data-label); font-weight: 700; color: var(--pg-gray); font-size: 10.5px; text-transform: uppercase; flex-shrink: 0; }
  .pg-actions { justify-content: flex-end; }
  .pg-actions-cell { width: 100% !important; min-width: 0 !important; }
}
</style>

<div class="pg-page">

  <!-- ═══ HERO ═══ -->
  <div class="pg-hero">
    <div class="pg-hero-content">
      <div class="pg-hero-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="1" x2="12" y2="23"/>
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
          </svg>
          Gestion des paiements
        </h1>
        <p>Suivi des encaissements, modes de paiement et impayés.</p>
      </div>
      <div class="pg-hero-stats">
        <div class="pg-hero-stat">
          <div class="pg-hero-stat-value pg-hero-stat-value-small"><?= money($totMois) ?></div>
          <div class="pg-hero-stat-label">Ce mois</div>
        </div>
        <div class="pg-hero-stat">
          <div class="pg-hero-stat-value"><?= $nbPaiementsMois ?></div>
          <div class="pg-hero-stat-label">Paiements</div>
        </div>
        <div class="pg-hero-stat">
          <div class="pg-hero-stat-value pg-hero-stat-value-small"><?= money($totAnnee) ?></div>
          <div class="pg-hero-stat-label">Année</div>
        </div>
        <div class="pg-hero-stat">
          <div class="pg-hero-stat-value"><?= $tauxEncaissement ?>%</div>
          <div class="pg-hero-stat-label">Encaissé</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ TABS VUE ═══ -->
  <div class="pg-tabs">
    <a href="?" class="pg-tab <?= $filtImp !== 'impayes' ? 'is-active' : '' ?>">
      💰 Tous les paiements
      <span class="pg-tab-count"><?= (int)($total ?? 0) ?></span>
    </a>
    <a href="?filtre=impayes" class="pg-tab is-danger <?= $filtImp === 'impayes' ? 'is-active' : '' ?>">
      ⚠️ Impayés
      <span class="pg-tab-count"><?= $nbImpayes ?></span>
    </a>
  </div>

  <!-- ═══ VUE IMPAYÉS ═══ -->
  <?php if ($filtImp === 'impayes'): ?>
    
    <?php if (!empty($impayes)): ?>
    <div class="pg-alert">
      <div class="pg-alert-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
          <line x1="12" y1="9" x2="12" y2="13"/>
          <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
      </div>
      <div class="pg-alert-content">
        <strong><?= count($impayes) ?> apprenant<?= count($impayes)>1?'s':'' ?> avec un solde impayé</strong>
        <span>Total dû : <strong><?= money(array_sum(array_column($impayes, 'reste'))) ?></strong> — Cliquez sur "Encaisser" pour enregistrer un paiement.</span>
      </div>
    </div>
    <?php endif; ?>

    <div class="pg-card">
      <div class="pg-card-header">
        <h2 class="pg-card-title danger">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"/>
            <line x1="12" y1="8" x2="12" y2="12"/>
            <line x1="12" y1="16" x2="12.01" y2="16"/>
          </svg>
          Liste des impayés
        </h2>
        <a href="?" class="pg-btn">← Retour aux paiements</a>
      </div>

      <?php if (empty($impayes)): ?>
        <div class="pg-empty">
          <div class="pg-empty-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="20 6 9 17 4 12"/>
            </svg>
          </div>
          <h3>Aucun impayé</h3>
          <p>Tous les apprenants sont à jour de leurs paiements ✓</p>
        </div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="pg-table">
          <thead>
            <tr>
              <th>Matricule</th>
              <th>Apprenant</th>
              <th>Filière</th>
              <th>Coût total</th>
              <th>Déjà payé</th>
              <th>Reste dû</th>
              <th style="text-align:right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($impayes as $i): 
              $pct = $i['cout'] > 0 ? round(($i['total_paye'] / $i['cout']) * 100) : 0;
            ?>
            <tr>
              <td data-label="Matricule">
                <span class="pg-mono"><?= clean($i['matricule']) ?></span>
              </td>
              <td data-label="Apprenant">
                <strong><?= clean($i['nom'].' '.$i['prenom']) ?></strong>
                <div style="font-size:10.5px;color:var(--pg-gray);margin-top:2px">
                  <?= $pct ?>% payé
                </div>
              </td>
              <td data-label="Filière" class="pg-muted"><?= clean($i['filiere_nom'] ?? '—') ?></td>
              <td data-label="Coût"><span class="pg-amount-cout"><?= money((float)$i['cout']) ?></span></td>
              <td data-label="Payé"><span class="pg-amount-paid"><?= money((float)$i['total_paye']) ?></span></td>
              <td data-label="Reste"><span class="pg-amount-reste"><?= money((float)$i['reste']) ?></span></td>
              <td data-label="Actions" style="text-align:right">
                <a href="compte.php?apprenant_id=<?= (int)$i['id'] ?>" class="pg-btn-collect" style="background:#fff;color:var(--pg-primary);border:1.5px solid #E5E7EB;margin-right:6px">
                  📅 Échéancier
                </a>
                <a href="create.php?apprenant_id=<?= (int)$i['id'] ?>" class="pg-btn-collect">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="12" y1="1" x2="12" y2="23"/>
                    <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                  </svg>
                  Encaisser
                </a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
          <tfoot>
            <tr>
              <td colspan="5" style="text-align:right; color:var(--pg-gray)">TOTAL IMPAYÉS :</td>
              <td style="color:var(--pg-red)"><?= money(array_sum(array_column($impayes, 'reste'))) ?></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>
      <?php endif; ?>
    </div>

  <!-- ═══ VUE NORMALE ═══ -->
  <?php else: ?>

    <!-- ═══ TOOLBAR ═══ -->
    <div class="pg-toolbar">
      <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1">
        <div class="pg-search">
          <span class="pg-search-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
          </span>
          <input type="text" name="search" 
                 placeholder="Rechercher (nom, référence...)" 
                 value="<?= clean($search) ?>">
        </div>

        <select name="mode" class="pg-select" onchange="this.form.submit()">
          <option value="">Tous modes</option>
          <?php foreach ($modeBadges as $key => $info): ?>
            <option value="<?= $key ?>" <?= $filtMod===$key?'selected':'' ?>><?= $info['label'] ?></option>
          <?php endforeach; ?>
        </select>

        <button type="submit" class="pg-btn">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
          </svg>
          Filtrer
        </button>
        <?php if ($search || $filtMod): ?>
          <a href="?" class="pg-btn-clear">✕ Effacer</a>
        <?php endif; ?>
      </form>

      <a href="create.php" class="pg-btn" style="background:linear-gradient(90deg,#1B3A6B,#2E6DB4);color:#fff;border-color:transparent;box-shadow:0 2px 8px rgba(27,58,107,.25)">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nouveau paiement
      </a>
    </div>

    <!-- ═══ TABLEAU ═══ -->
    <div class="pg-card">
      <div class="pg-card-header">
        <h2 class="pg-card-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="1" x2="12" y2="23"/>
            <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
          </svg>
          Journal des paiements
        </h2>
        <span class="pg-card-sub"><strong><?= $total ?? 0 ?></strong> paiement<?= ($total ?? 0)>1?'s':'' ?></span>
      </div>

      <?php if (empty($paiements)): ?>
        <div class="pg-empty">
          <div class="pg-empty-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
              <line x1="12" y1="1" x2="12" y2="23"/>
              <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
          </div>
          <h3>Aucun paiement</h3>
          <p>Aucun paiement ne correspond à ces critères.</p>
        </div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="pg-table">
          <thead>
            <tr>
              <th>Référence</th>
              <th>Apprenant</th>
              <th>Filière</th>
              <th>Montant</th>
              <th>Mode</th>
              <th>Mois</th>
              <th>Date</th>
              <th style="text-align:right">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($paiements as $p): 
              $mode = $modeBadges[$p['mode_paiement']] ?? ['label' => ucfirst(str_replace('_',' ',$p['mode_paiement'])), 'class' => 'pg-badge-gray'];
            ?>
            <tr>
              <td data-label="Réf.">
                <span class="pg-mono"><?= clean($p['reference']) ?></span>
              </td>

              <td data-label="Apprenant">
                <div class="pg-user">
                  <div class="pg-avatar"><?= clean(mb_strtoupper(mb_substr($p['prenom']??'',0,1).mb_substr($p['nom']??'',0,1))) ?></div>
                  <div class="pg-user-info">
                    <span class="pg-user-name"><?= clean($p['nom'].' '.$p['prenom']) ?></span>
                    <span class="pg-user-mat"><?= clean($p['matricule']) ?></span>
                  </div>
                </div>
              </td>

              <td data-label="Filière" class="pg-muted"><?= clean($p['filiere_nom'] ?? '—') ?></td>

              <td data-label="Montant">
                <span class="pg-amount">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"/>
                  </svg>
                  <?= money((float)$p['montant']) ?>
                </span>
              </td>

              <td data-label="Mode">
                <span class="pg-badge <?= $mode['class'] ?>"><?= $mode['label'] ?></span>
              </td>

              <td data-label="Mois">
                <?php if (!empty($p['mois_concerne'])): ?>
                  <span class="pg-mois">
                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                      <line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                    <?= clean($p['mois_concerne']) ?>
                  </span>
                <?php else: ?>
                  <span class="pg-muted">—</span>
                <?php endif; ?>
              </td>

              <td data-label="Date" class="pg-muted"><?= dateFR($p['date_paiement']) ?></td>

              <td data-label="Actions" class="pg-actions-cell">
                <div class="pg-actions">
                  <a href="compte.php?apprenant_id=<?= (int)$p['apprenant_id'] ?>" class="pg-icon-btn recu" title="Voir l'échéancier" aria-label="Échéancier">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>
                    </svg>
                  </a>
                  <a href="recu.php?id=<?= (int)$p['id'] ?>" class="pg-icon-btn recu" title="Imprimer le reçu" target="_blank" aria-label="Reçu">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                      <polyline points="14 2 14 8 20 8"/>
                      <line x1="9" y1="13" x2="15" y2="13"/>
                      <line x1="9" y1="17" x2="15" y2="17"/>
                    </svg>
                  </a>
                  <form method="POST" action="?delete=<?= (int)$p['id'] ?>" class="pg-action-form" onsubmit="return confirm('Supprimer ce paiement ?')">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">
                    <button type="submit" class="pg-icon-btn delete" title="Supprimer" aria-label="Supprimer">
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
    <?php if (($pages ?? 1) > 1): ?>
      <div class="pg-pagination">
        <?php if ($page > 1): ?>
          <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page-1])) ?>" class="pg-page-link">‹</a>
        <?php endif; ?>

        <?php
        $start = max(1, $page - 2);
        $end   = min($pages, $page + 2);
        if ($start > 1) {
            echo '<a class="pg-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => 1])).'">1</a>';
            if ($start > 2) echo '<span class="pg-page-link" style="border:none;background:none">…</span>';
        }
        for ($i = $start; $i <= $end; $i++): ?>
          <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
             class="pg-page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor;
        if ($end < $pages) {
            if ($end < $pages - 1) echo '<span class="pg-page-link" style="border:none;background:none">…</span>';
            echo '<a class="pg-page-link" href="?'.http_build_query(array_merge($_GET, ['page' => $pages])).'">'.$pages.'</a>';
        }
        ?>

        <?php if ($page < $pages): ?>
          <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page+1])) ?>" class="pg-page-link">›</a>
        <?php endif; ?>
      </div>
    <?php endif; ?>

  <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
