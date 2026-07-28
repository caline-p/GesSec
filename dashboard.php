<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
$pageTitle  = 'Tableau de bord';
$activePage = 'dashboard';
require_once __DIR__ . '/includes/header.php';

$db = getDB();

// =========================================================================
// STATISTIQUES PRINCIPALES
// =========================================================================
$nbApprenants = (int)$db->query("SELECT COUNT(*) FROM apprenants WHERE statut='inscrit'")->fetchColumn();
$nbPersonnel  = (int)$db->query("SELECT COUNT(*) FROM personnel WHERE statut='actif'")->fetchColumn();
$nbCourriers  = (int)$db->query("SELECT COUNT(*) FROM courriers WHERE statut IN ('recu','en_traitement')")->fetchColumn();
$recettesMois = (float)$db->query("
    SELECT COALESCE(SUM(montant),0) FROM paiements 
    WHERE MONTH(date_paiement)=MONTH(NOW()) 
      AND YEAR(date_paiement)=YEAR(NOW())
")->fetchColumn();

$nbImpayés = (int)$db->query("
    SELECT COUNT(DISTINCT a.id) FROM apprenants a
    JOIN filieres f ON f.id = a.filiere_id
    LEFT JOIN (SELECT apprenant_id, SUM(montant) AS total FROM paiements GROUP BY apprenant_id) p 
        ON p.apprenant_id = a.id
    WHERE a.statut = 'inscrit' AND COALESCE(p.total, 0) < f.prix_mensuel * 12
")->fetchColumn();

// =========================================================================
// STATS SECONDAIRES
// =========================================================================
$recettesMoisPrecedent = (float)$db->query("
    SELECT COALESCE(SUM(montant),0) FROM paiements 
    WHERE MONTH(date_paiement)=MONTH(DATE_SUB(NOW(), INTERVAL 1 MONTH)) 
      AND YEAR(date_paiement)=YEAR(DATE_SUB(NOW(), INTERVAL 1 MONTH))
")->fetchColumn();

$evolution = $recettesMoisPrecedent > 0 
    ? round((($recettesMois - $recettesMoisPrecedent) / $recettesMoisPrecedent) * 100, 1) 
    : 0;

$planningsAujourdHui = (int)$db->query("
    SELECT COUNT(*) FROM plannings 
    WHERE DATE(date_debut) = CURDATE()
")->fetchColumn();

$plannings7j = (int)$db->query("
    SELECT COUNT(*) FROM plannings 
    WHERE date_debut BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)
")->fetchColumn();

// =========================================================================
// LISTINGS
// =========================================================================
$courriers = $db->query("
    SELECT * FROM courriers 
    WHERE statut != 'archive' 
    ORDER BY created_at DESC LIMIT 5
")->fetchAll();

$plannings = $db->query("
    SELECT * FROM plannings 
    WHERE date_debut >= NOW() 
    ORDER BY date_debut ASC LIMIT 5
")->fetchAll();

$paiements = $db->query("
    SELECT p.*, a.nom, a.prenom FROM paiements p
    JOIN apprenants a ON p.apprenant_id = a.id
    ORDER BY p.created_at DESC LIMIT 5
")->fetchAll();

// Taux d'occupation (exemple)
$tauxOccupation = $nbApprenants > 0 ? min(100, round(($nbApprenants / 200) * 100)) : 0;

// Heure actuelle
$heure = (int)date('H');
$salutation = match(true) {
    $heure < 12 => 'Bonjour',
    $heure < 18 => 'Bon après-midi',
    default     => 'Bonsoir',
};
$prenom = $_SESSION['prenom'] ?? $_SESSION['user_prenom'] ?? '';
$nom    = $_SESSION['nom']    ?? $_SESSION['user_nom']    ?? '';
$userName = trim($prenom . ' ' . $nom) ?: 'Utilisateur';
$initialesUser = mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
?>

<style>
/* ====================================================================
   DASHBOARD — Design system pro
   ==================================================================== */
:root {
  --d-primary:   #1B3A6B;
  --d-primary-l: #2E6DB4;
  --d-green:     #10B981;
  --d-orange:    #F59E0B;
  --d-red:       #EF4444;
  --d-purple:    #8B5CF6;
  --d-gray:      #6B7280;
  --d-gray-l:    #F3F4F6;
}

.dash-page { animation: dashFadeIn .4s ease-out; }
@keyframes dashFadeIn {
  from { opacity: 0; transform: translateY(8px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── HERO / Welcome ─── */
.dash-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #1B3A6B 100%);
  border-radius: 16px;
  padding: 28px 32px;
  margin-bottom: 24px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27, 58, 107, .2);
}
.dash-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
    radial-gradient(circle at 15% 80%, rgba(46,109,180,.5) 0%, transparent 50%);
}
.dash-hero::after {
  content: '';
  position: absolute; right: -60px; top: -60px;
  width: 280px; height: 280px; border-radius: 50%;
  background: rgba(255,255,255,.04);
  pointer-events: none;
}
.dash-hero-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 24px; flex-wrap: wrap;
}
.dash-hero-left { display: flex; align-items: center; gap: 16px; }
.dash-hero-avatar {
  width: 56px; height: 56px;
  border-radius: 14px;
  background: rgba(255,255,255,.15);
  display: flex; align-items: center; justify-content: center;
  font-size: 20px; font-weight: 800;
  border: 1.5px solid rgba(255,255,255,.2);
  backdrop-filter: blur(10px);
  letter-spacing: -.02em;
}
.dash-hero-text h1 {
  margin: 0 0 4px; font-size: 24px; font-weight: 800;
  letter-spacing: -.01em;
}
.dash-hero-text p {
  margin: 0; font-size: 13.5px;
  color: rgba(255,255,255,.75);
}
.dash-hero-time {
  text-align: right;
  font-size: 12px;
  color: rgba(255,255,255,.7);
  background: rgba(255,255,255,.1);
  padding: 8px 14px;
  border-radius: 10px;
  border: 1px solid rgba(255,255,255,.15);
  backdrop-filter: blur(10px);
}
.dash-hero-time strong {
  display: block; font-size: 16px; font-weight: 800;
  color: #fff; margin-top: 2px;
}

/* ─── KPI Cards (améliorées) ─── */
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
  margin-bottom: 22px;
}
.kpi-card {
  background: #fff;
  border-radius: 14px;
  padding: 18px 20px;
  border: 1px solid #E5E7EB;
  position: relative;
  overflow: hidden;
  transition: all .2s;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.kpi-card:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 20px rgba(0,0,0,.08);
  border-color: #D1D5DB;
}
.kpi-card::before {
  content: '';
  position: absolute; top: 0; right: 0;
  width: 90px; height: 90px;
  border-radius: 50%;
  background: var(--kpi-accent, #2E6DB4);
  opacity: .08;
  transform: translate(30px, -30px);
}
.kpi-icon {
  width: 38px; height: 38px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  background: var(--kpi-accent, #2E6DB4);
  color: #fff;
  margin-bottom: 12px;
  box-shadow: 0 2px 8px rgba(0,0,0,.1);
}
.kpi-label {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--d-gray);
  text-transform: uppercase;
  letter-spacing: .04em;
  margin-bottom: 6px;
}
.kpi-value {
  font-size: 28px;
  font-weight: 800;
  color: #1F2937;
  line-height: 1.1;
  letter-spacing: -.02em;
}
.kpi-sub {
  font-size: 11.5px;
  color: var(--d-gray);
  margin-top: 6px;
  display: flex; align-items: center; gap: 5px;
}
.kpi-trend {
  display: inline-flex; align-items: center; gap: 3px;
  padding: 2px 7px;
  border-radius: 12px;
  font-size: 10.5px; font-weight: 700;
  margin-left: 4px;
}
.kpi-trend.up   { background: #DCFCE7; color: #166534; }
.kpi-trend.down { background: #FECACA; color: #991B1B; }
.kpi-trend.flat { background: #F3F4F6; color: #6B7280; }
.kpi-bar {
  margin-top: 14px;
  height: 4px;
  background: #F3F4F6;
  border-radius: 2px;
  overflow: hidden;
}
.kpi-fill {
  height: 100%;
  background: var(--kpi-accent, #2E6DB4);
  border-radius: 2px;
  transition: width .6s ease;
}

/* Variantes KPI */
.kpi-card.blue   { --kpi-accent: #2E6DB4; }
.kpi-card.green  { --kpi-accent: #10B981; }
.kpi-card.orange { --kpi-accent: #F59E0B; }
.kpi-card.red    { --kpi-accent: #EF4444; }
.kpi-card.purple { --kpi-accent: #8B5CF6; }

/* ─── Alerte impayés ─── */
.dash-alert {
  background: linear-gradient(90deg, #FFF7ED 0%, #FEF3C7 100%);
  border: 1px solid #FCD34D;
  border-left: 4px solid #F59E0B;
  border-radius: 10px;
  padding: 14px 18px;
  margin-bottom: 20px;
  display: flex; align-items: center; gap: 14px;
  flex-wrap: wrap;
}
.dash-alert-icon {
  width: 40px; height: 40px;
  background: #FBBF24;
  color: #fff;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
  box-shadow: 0 2px 8px rgba(245, 158, 11, .3);
}
.dash-alert-content { flex: 1; min-width: 200px; }
.dash-alert-content strong {
  display: block;
  color: #78350F;
  font-size: 13.5px;
  margin-bottom: 2px;
}
.dash-alert-content span {
  font-size: 12px; color: #92400E;
}
.dash-alert-action {
  background: #fff;
  color: #92400E;
  border: 1.5px solid #F59E0B;
  padding: 7px 14px;
  border-radius: 8px;
  font-size: 12.5px;
  font-weight: 600;
  text-decoration: none;
  white-space: nowrap;
  transition: all .15s;
}
.dash-alert-action:hover {
  background: #F59E0B;
  color: #fff;
}

/* ─── Grid 2 colonnes (Courriers + Agenda) ─── */
.dash-grid-2 {
  display: grid;
  grid-template-columns: 1.6fr 1fr;
  gap: 16px;
  margin-bottom: 18px;
}
@media (max-width: 1024px) {
  .dash-grid-2 { grid-template-columns: 1fr; }
}

/* ─── Cards génériques ─── */
.dash-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  display: flex;
  flex-direction: column;
}
.dash-card-header {
  padding: 14px 18px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 8px;
}
.dash-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.dash-card-title svg { color: var(--d-primary-l); }
.dash-card-action {
  display: inline-flex; align-items: center; gap: 4px;
  font-size: 12px; font-weight: 600;
  color: var(--d-primary-l);
  text-decoration: none;
  padding: 5px 10px;
  border-radius: 6px;
  transition: all .15s;
}
.dash-card-action:hover {
  background: #EFF6FF;
  color: var(--d-primary);
}

/* ─── Tableau compact ─── */
.dash-table {
  width: 100%;
  border-collapse: collapse;
}
.dash-table thead th {
  text-align: left;
  padding: 10px 18px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--d-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
}
.dash-table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background .12s;
}
.dash-table tbody tr:hover { background: #FAFBFC; }
.dash-table tbody tr:last-child { border-bottom: none; }
.dash-table td {
  padding: 11px 18px;
  font-size: 12.5px;
  color: #1F2937;
  vertical-align: middle;
}
.dash-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px;
  color: var(--d-primary);
  font-weight: 600;
}
.dash-text-ellipsis {
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
  max-width: 220px;
}

/* ─── Badges ─── */
.dash-badge {
  display: inline-flex; align-items: center; gap: 3px;
  padding: 2px 8px;
  border-radius: 12px;
  font-size: 10.5px; font-weight: 700;
  letter-spacing: .02em;
}
.dash-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.dash-badge-green  { background: #DCFCE7; color: #166534; }
.dash-badge-orange { background: #FED7AA; color: #9A3412; }
.dash-badge-gray   { background: #F3F4F6; color: #4B5563; }
.dash-badge-red    { background: #FECACA; color: #991B1B; }
.dash-badge-purple { background: #E9D5FF; color: #6B21A8; }

/* ─── Agenda items ─── */
.dash-agenda {
  padding: 4px 0;
  flex: 1;
}
.dash-agenda-item {
  display: flex; gap: 12px;
  padding: 12px 18px;
  border-bottom: 1px solid #F3F4F6;
  align-items: flex-start;
  transition: background .12s;
}
.dash-agenda-item:hover { background: #FAFBFC; }
.dash-agenda-item:last-child { border-bottom: none; }
.dash-agenda-time {
  min-width: 50px;
  font-size: 12px; font-weight: 700;
  color: var(--d-primary-l);
  padding-top: 1px;
}
.dash-agenda-time small {
  display: block;
  font-size: 10px;
  color: var(--d-gray);
  font-weight: 500;
  margin-top: 1px;
}
.dash-agenda-dot {
  width: 8px; height: 8px;
  border-radius: 50%;
  background: var(--d-primary-l);
  margin-top: 5px;
  flex-shrink: 0;
  box-shadow: 0 0 0 3px rgba(46,109,180,.15);
}
.dash-agenda-content { flex: 1; min-width: 0; }
.dash-agenda-title {
  font-size: 13px; font-weight: 600;
  color: #1F2937;
  margin-bottom: 2px;
}
.dash-agenda-meta {
  font-size: 11.5px; color: var(--d-gray);
  display: flex; align-items: center; gap: 4px;
  flex-wrap: wrap;
}

/* ─── Paiements table ─── */
.dash-payment-amount {
  display: inline-flex; align-items: center; gap: 4px;
  color: var(--d-green);
  font-weight: 700;
  font-size: 13px;
}
.dash-payment-mode {
  display: inline-flex; align-items: center; gap: 4px;
  font-size: 11.5px;
  color: #1F2937;
  background: #F3F4F6;
  padding: 2px 7px;
  border-radius: 4px;
  font-weight: 500;
}

/* ─── Empty states ─── */
.dash-empty {
  padding: 40px 20px;
  text-align: center;
  color: var(--d-gray);
}
.dash-empty-icon {
  width: 56px; height: 56px;
  margin: 0 auto 12px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 14px;
  display: flex; align-items: center; justify-content: center;
}
.dash-empty p {
  margin: 0; font-size: 13px;
}

/* ─── Quick stats en bas ─── */
.dash-quickstats {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
  margin-top: 18px;
}
.dash-quickstat {
  display: flex; align-items: center; gap: 12px;
  padding: 14px 16px;
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  transition: all .2s;
}
.dash-quickstat:hover {
  border-color: var(--d-primary-l);
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0,0,0,.05);
}
.dash-quickstat-icon {
  width: 38px; height: 38px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  background: #F3F4F6;
  color: var(--d-primary-l);
  flex-shrink: 0;
}
.dash-quickstat-info { min-width: 0; }
.dash-quickstat-value {
  font-size: 18px; font-weight: 800;
  color: #1F2937;
  line-height: 1.1;
}
.dash-quickstat-label {
  font-size: 11.5px; color: var(--d-gray);
  margin-top: 2px;
}

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .dash-hero { padding: 22px 20px; }
  .dash-hero-content { flex-direction: column; align-items: flex-start; }
  .dash-hero-time { text-align: left; width: 100%; }
  .kpi-grid { grid-template-columns: repeat(2, 1fr); }
  .kpi-value { font-size: 22px; }
}
@media (max-width: 480px) {
  .kpi-grid { grid-template-columns: 1fr; }
  .dash-table thead { display: none; }
  .dash-table tbody tr { display: block; padding: 10px; border-bottom: 1px solid #E5E7EB; }
  .dash-table td { display: flex; justify-content: space-between; padding: 5px 0; border: none; }
  .dash-table td::before { content: attr(data-label); font-weight: 700; color: var(--d-gray); font-size: 10.5px; text-transform: uppercase; }
}
</style>

<div class="dash-page">

  <!-- ═══ HERO / BIENVENUE ═══ -->
  <div class="dash-hero">
    <div class="dash-hero-content">
      <div class="dash-hero-left">
        <div class="dash-hero-avatar"><?= clean($initialesUser ?: 'U') ?></div>
        <div class="dash-hero-text">
          <h1><?= clean($salutation) ?>, <?= clean($prenom ?: $userName) ?> 👋</h1>
          <p>Voici un aperçu de l'activité de votre centre en temps réel.</p>
        </div>
      </div>
      <div class="dash-hero-time">
        <span>Nous sommes le</span>
        <strong><?= date('d/m/Y') ?></strong>
        <span style="display:block;margin-top:4px">Il est <strong style="display:inline"><?= date('H:i') ?></strong></span>
      </div>
    </div>
  </div>

  <!-- ═══ KPI GRID ═══ -->
  <div class="kpi-grid">

    <div class="kpi-card blue">
      <div class="kpi-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
      </div>
      <div class="kpi-label">Apprenants inscrits</div>
      <div class="kpi-value"><?= $nbApprenants ?></div>
      <div class="kpi-sub">Total actifs</div>
      <div class="kpi-bar"><div class="kpi-fill" style="width:<?= $tauxOccupation ?>%"></div></div>
    </div>

    <div class="kpi-card green">
      <div class="kpi-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
          <circle cx="12" cy="7" r="4"/>
        </svg>
      </div>
      <div class="kpi-label">Personnel actif</div>
      <div class="kpi-value"><?= $nbPersonnel ?></div>
      <div class="kpi-sub">Agents en service</div>
      <div class="kpi-bar"><div class="kpi-fill" style="width:60%"></div></div>
    </div>

    <div class="kpi-card orange">
      <div class="kpi-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="1" x2="12" y2="23"/>
          <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
      </div>
      <div class="kpi-label">Recettes du mois</div>
      <div class="kpi-value" style="font-size:20px"><?= money((float)$recettesMois) ?></div>
      <div class="kpi-sub">
        Encaissées ce mois
        <?php if ($evolution != 0): ?>
          <span class="kpi-trend <?= $evolution > 0 ? 'up' : 'down' ?>">
            <?= $evolution > 0 ? '↗' : '↘' ?> <?= abs($evolution) ?>%
          </span>
        <?php endif; ?>
      </div>
      <div class="kpi-bar"><div class="kpi-fill" style="width:55%"></div></div>
    </div>

    <div class="kpi-card red">
      <div class="kpi-icon">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
          <polyline points="22,6 12,13 2,6"/>
        </svg>
      </div>
      <div class="kpi-label">Courriers en attente</div>
      <div class="kpi-value"><?= $nbCourriers ?></div>
      <div class="kpi-sub">À traiter</div>
      <div class="kpi-bar"><div class="kpi-fill" style="width:<?= min(100,$nbCourriers*15) ?>%"></div></div>
    </div>
  </div>

  <!-- ═══ ALERTE IMPAYÉS ═══ -->
  <?php if ($nbImpayés > 0): ?>
  <div class="dash-alert">
    <div class="dash-alert-icon">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/>
        <line x1="12" y1="8" x2="12" y2="12"/>
        <line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
    </div>
    <div class="dash-alert-content">
      <strong><?= $nbImpayés ?> apprenant<?= $nbImpayés > 1 ? 's' : '' ?> avec solde impayé</strong>
      <span>Consultez le module Paiements pour effectuer les relances.</span>
    </div>
    <a href="<?= APP_URL ?>/modules/paiements/index.php?filtre=impayes" class="dash-alert-action">
      Voir les impayés →
    </a>
  </div>
  <?php endif; ?>

  <!-- ═══ COURRIERS + AGENDA ═══ -->
  <div class="dash-grid-2">

    <!-- Courriers récents -->
    <div class="dash-card">
      <div class="dash-card-header">
        <h2 class="dash-card-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
            <polyline points="22,6 12,13 2,6"/>
          </svg>
          Courriers récents
        </h2>
        <a href="<?= APP_URL ?>/modules/courrier/index.php" class="dash-card-action">Voir tout →</a>
      </div>
      <?php if (empty($courriers)): ?>
        <div class="dash-empty">
          <div class="dash-empty-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
              <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
            </svg>
          </div>
          <p>Aucun courrier enregistré.</p>
        </div>
      <?php else: ?>
      <div class="table-wrap">
        <table class="dash-table">
          <thead>
            <tr>
              <th>Référence</th>
              <th>Objet</th>
              <th>Type</th>
              <th>Statut</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($courriers as $c): ?>
            <tr>
              <td data-label="Réf."><span class="dash-mono"><?= clean($c['reference']) ?></span></td>
              <td data-label="Objet">
                <div class="dash-text-ellipsis" title="<?= clean($c['objet']) ?>"><?= clean($c['objet']) ?></div>
              </td>
              <td data-label="Type">
                <?= $c['type']==='entrant' 
                    ? '<span class="dash-badge dash-badge-blue">Entrant</span>' 
                    : '<span class="dash-badge dash-badge-gray">Sortant</span>' ?>
              </td>
              <td data-label="Statut">
                <?php
                $badges = [
                    'recu'          => 'dash-badge-blue',
                    'en_traitement' => 'dash-badge-orange',
                    'traite'        => 'dash-badge-green',
                    'archive'       => 'dash-badge-gray'
                ];
                $labels = [
                    'recu'          => 'Reçu',
                    'en_traitement' => 'En cours',
                    'traite'        => 'Traité',
                    'archive'       => 'Archivé'
                ];
                $cls = $badges[$c['statut']] ?? 'dash-badge-gray';
                $lbl = $labels[$c['statut']] ?? $c['statut'];
                echo '<span class="dash-badge '.$cls.'">'.$lbl.'</span>';
                ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <!-- Agenda du jour -->
    <div class="dash-card">
      <div class="dash-card-header">
        <h2 class="dash-card-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
            <line x1="16" y1="2" x2="16" y2="6"/>
            <line x1="8" y1="2" x2="8" y2="6"/>
            <line x1="3" y1="10" x2="21" y2="10"/>
          </svg>
          Agenda
        </h2>
        <a href="<?= APP_URL ?>/modules/plannings/index.php" class="dash-card-action">Calendrier →</a>
      </div>

      <?php if ($planningsAujourdHui > 0 || $plannings7j > 0): ?>
      <div style="padding:10px 18px;background:#F9FAFB;border-bottom:1px solid #F3F4F6;display:flex;gap:14px;font-size:11.5px">
        <span><strong style="color:var(--d-primary)"><?= $planningsAujourdHui ?></strong> aujourd'hui</span>
        <span style="color:var(--d-gray)">•</span>
        <span><strong style="color:var(--d-primary)"><?= $plannings7j ?></strong> dans les 7 jours</span>
      </div>
      <?php endif; ?>

      <?php if (empty($plannings)): ?>
        <div class="dash-empty">
          <div class="dash-empty-icon">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
              <line x1="16" y1="2" x2="16" y2="6"/>
              <line x1="8" y1="2" x2="8" y2="6"/>
              <line x1="3" y1="10" x2="21" y2="10"/>
            </svg>
          </div>
          <p>Aucun événement prévu.</p>
        </div>
      <?php else: ?>
      <div class="dash-agenda">
        <?php foreach ($plannings as $p): 
          $isToday = date('Y-m-d', strtotime($p['date_debut'])) === date('Y-m-d');
        ?>
        <div class="dash-agenda-item">
          <div class="dash-agenda-time">
            <?= date('H:i', strtotime($p['date_debut'])) ?>
            <small><?= $isToday ? "Aujourd'hui" : dateFR($p['date_debut']) ?></small>
          </div>
          <div class="dash-agenda-dot"></div>
          <div class="dash-agenda-content">
            <div class="dash-agenda-title"><?= clean($p['titre']) ?></div>
            <div class="dash-agenda-meta">
              📅 <?= dateFR($p['date_debut']) ?>
              <?php if (!empty($p['lieu'])): ?>
                · 📍 <?= clean($p['lieu']) ?>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- ═══ DERNIERS PAIEMENTS ═══ -->
  <div class="dash-card" style="margin-bottom:18px">
    <div class="dash-card-header">
      <h2 class="dash-card-title">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="1" x2="12" y2="23"/>
          <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
        Derniers paiements
      </h2>
      <a href="<?= APP_URL ?>/modules/paiements/index.php" class="dash-card-action">Voir tout →</a>
    </div>

    <?php if (empty($paiements)): ?>
      <div class="dash-empty">
        <div class="dash-empty-icon">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
            <rect x="2" y="6" width="20" height="12" rx="2"/>
            <circle cx="12" cy="12" r="2"/>
          </svg>
        </div>
        <p>Aucun paiement enregistré.</p>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="dash-table">
        <thead>
          <tr>
            <th>Référence</th>
            <th>Apprenant</th>
            <th>Montant</th>
            <th>Mode</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($paiements as $p): ?>
          <tr>
            <td data-label="Réf."><span class="dash-mono"><?= clean($p['reference']) ?></span></td>
            <td data-label="Apprenant">
              <div style="font-weight:600"><?= clean($p['prenom'].' '.$p['nom']) ?></div>
            </td>
            <td data-label="Montant">
              <span class="dash-payment-amount">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="20 6 9 17 4 12"/>
                </svg>
                <?= money((float)$p['montant']) ?>
              </span>
            </td>
            <td data-label="Mode">
              <span class="dash-payment-mode">
                <?= ucfirst(str_replace('_',' ',$p['mode_paiement'])) ?>
              </span>
            </td>
            <td data-label="Date"><?= dateFR($p['date_paiement']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>

  <!-- ═══ QUICK STATS ═══ -->
  <div class="dash-quickstats">
    <a href="<?= APP_URL ?>/modules/apprenants/index.php" class="dash-quickstat" style="text-decoration:none">
      <div class="dash-quickstat-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
        </svg>
      </div>
      <div class="dash-quickstat-info">
        <div class="dash-quickstat-value"><?= $nbApprenants ?></div>
        <div class="dash-quickstat-label">Apprenants actifs</div>
      </div>
    </a>

    <a href="<?= APP_URL ?>/modules/paiements/index.php" class="dash-quickstat" style="text-decoration:none">
      <div class="dash-quickstat-icon" style="background:#FEF3C7;color:#F59E0B">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="1" x2="12" y2="23"/>
          <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
        </svg>
      </div>
      <div class="dash-quickstat-info">
        <div class="dash-quickstat-value" style="font-size:15px"><?= money((float)$recettesMois) ?></div>
        <div class="dash-quickstat-label">Recettes du mois</div>
      </div>
    </a>

    <a href="<?= APP_URL ?>/modules/courrier/index.php" class="dash-quickstat" style="text-decoration:none">
      <div class="dash-quickstat-icon" style="background:#FEE2E2;color:#EF4444">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
        </svg>
      </div>
      <div class="dash-quickstat-info">
        <div class="dash-quickstat-value"><?= $nbCourriers ?></div>
        <div class="dash-quickstat-label">Courriers en attente</div>
      </div>
    </a>

    <a href="<?= APP_URL ?>/modules/plannings/index.php" class="dash-quickstat" style="text-decoration:none">
      <div class="dash-quickstat-icon" style="background:#E9D5FF;color:#8B5CF6">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
          <line x1="16" y1="2" x2="16" y2="6"/>
          <line x1="8" y1="2" x2="8" y2="6"/>
        </svg>
      </div>
      <div class="dash-quickstat-info">
        <div class="dash-quickstat-value"><?= $plannings7j ?></div>
        <div class="dash-quickstat-label">Événements 7 jours</div>
      </div>
    </a>
  </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
