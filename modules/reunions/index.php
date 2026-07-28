<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/mail_helper.php';
$pageTitle  = 'Réunions';
$activePage = 'reunions';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$errors = [];

// ── Suppression d'une réunion ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    requireCsrfToken();
    $db->prepare("DELETE FROM reunions WHERE id=?")->execute([(int)$_POST['delete_id']]);
    setFlash('success', 'Réunion supprimée.');
    header('Location: index.php');
    exit;
}

// ── Chargement d'une réunion pour édition ──────────────────
$editItem = null;
if (isset($_GET['edit'])) {
    $s = $db->prepare("SELECT * FROM reunions WHERE id=?");
    $s->execute([(int)$_GET['edit']]);
    $editItem = $s->fetch();
}

// ── Enregistrement (création / modification) ───────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['delete_id'])) {
    requireCsrfToken();
    $titre  = trim($_POST['titre'] ?? '');
    $date   = $_POST['date_reunion'] ?? '';
    $lieu   = trim($_POST['lieu'] ?? '');
    $odj    = trim($_POST['ordre_du_jour'] ?? '');
    $cr     = trim($_POST['compte_rendu'] ?? '');
    $statut = $_POST['statut'] ?? 'planifiee';

    if (!$titre) $errors[] = "Le titre est obligatoire.";
    if (!$date)  $errors[] = "La date est obligatoire.";

    if (empty($errors)) {
        if (!empty($_POST['edit_id'])) {
            $db->prepare("UPDATE reunions SET titre=?, date_reunion=?, lieu=?, ordre_du_jour=?, compte_rendu=?, statut=? WHERE id=?")
               ->execute([$titre, $date, $lieu, $odj, $cr, $statut, (int)$_POST['edit_id']]);
            setFlash('success', 'Réunion modifiée avec succès.');
        } else {
            $db->prepare("INSERT INTO reunions (titre, date_reunion, lieu, ordre_du_jour, statut) VALUES (?, ?, ?, ?, ?)")
               ->execute([$titre, $date, $lieu, $odj, $statut]);

            $personnel = $db->query("SELECT email, prenom, nom FROM personnel WHERE email IS NOT NULL AND email != '' LIMIT 20")->fetchAll();
            $dateFormatted  = dateFR($date);
            $heureFormatted = date('H:i', strtotime($date));
            foreach ($personnel as $p) {
                sendReunionNotificationEmail(
                    $p['email'],
                    $p['prenom'],
                    $titre,
                    $dateFormatted,
                    $heureFormatted,
                    $odj ?: 'Non spécifié',
                    $lieu
                );
            }
            setFlash('success', 'Réunion enregistrée avec succès.');
        }
        header('Location: index.php');
        exit;
    }
}

// ── Récupération des réunions avec agrégats participants / décisions ─
$reunions = $db->query("
    SELECT r.*,
           COUNT(rp.id) AS nb_participants,
           SUM(rp.statut_presence='present') AS nb_presents,
           SUM(rp.statut_presence='absent') AS nb_absents,
           COUNT(rd.id) AS nb_decisions,
           SUM(rd.statut='a_faire') AS nb_decisions_a_faire
    FROM reunions r
    LEFT JOIN reunion_participants rp ON rp.reunion_id = r.id
    LEFT JOIN reunion_decisions rd ON rd.reunion_id = r.id
    GROUP BY r.id
    ORDER BY r.date_reunion DESC
")->fetchAll();

// ── Statistiques globales ──────────────────────────────────
$stats = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(statut='planifiee') AS planifiees,
        SUM(statut='tenue')     AS tenues,
        SUM(statut='annulee')   AS annulees,
        SUM(compte_rendu IS NOT NULL AND compte_rendu != '') AS avec_cr
    FROM reunions
")->fetch(PDO::FETCH_ASSOC);

// ── Prochaine réunion planifiée ────────────────────────────
$prochaine = $db->query("
    SELECT * FROM reunions
    WHERE statut='planifiee' AND date_reunion >= NOW()
    ORDER BY date_reunion ASC LIMIT 1
")->fetch();

// ── Filtrage par statut ────────────────────────────────────
$filtStat = $_GET['statut'] ?? '';
if ($filtStat) {
    $reunions = array_filter($reunions, fn($r) => $r['statut'] === $filtStat);
}

// ── Recherche par titre / lieu / ordre du jour ─────────────
$search = trim($_GET['q'] ?? '');
if ($search !== '') {
    $searchLower = strtolower($search);
    $reunions = array_filter($reunions, function ($r) use ($searchLower) {
        return strpos(strtolower($r['titre']), $searchLower) !== false
            || strpos(strtolower($r['lieu'] ?? ''), $searchLower) !== false
            || strpos(strtolower($r['ordre_du_jour'] ?? ''), $searchLower) !== false;
    });
}

// ── Tri ────────────────────────────────────────────────────
$sort   = $_GET['sort'] ?? '';
$order  = $_GET['order'] ?? 'asc';
$validSorts = ['date_reunion', 'titre', 'statut', 'nb_participants'];
if (!in_array($sort, $validSorts)) $sort = 'date_reunion';
$order = ($order === 'desc') ? 'desc' : 'asc';

usort($reunions, function ($a, $b) use ($sort, $order) {
    $va = $a[$sort] ?? '';
    $vb = $b[$sort] ?? '';
    if ($sort === 'date_reunion') {
        $va = strtotime($va);
        $vb = strtotime($vb);
    }
    $cmp = $va <=> $vb;
    return ($order === 'desc') ? -$cmp : $cmp;
});

// ── Calcul des réunions en retard (planifiées mais dépassées) ─
$nbEnRetard = (int)$db->query("
    SELECT COUNT(*) FROM reunions
    WHERE statut='planifiee' AND date_reunion < NOW()
")->fetchColumn();
?>

<style>
:root {
  --rn-primary:   #1B3A6B;
  --rn-primary-l: #2E6DB4;
  --rn-green:     #10B981;
  --rn-orange:    #F59E0B;
  --rn-red:       #EF4444;
  --rn-purple:    #8B5CF6;
  --rn-gray:      #6B7280;
  --rn-gray-l:    #F3F4F6;
}
.rn-page { animation: rnFadeIn .35s ease-out; }
@keyframes rnFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

/* ── Hero ── */
.rn-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27,58,107,.2);
}
.rn-hero::before {
  content: "";
  position: absolute; inset: 0;
  background-image: radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
                    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.rn-hero::after {
  content: "";
  position: absolute; right: -50px; top: -50px;
  width: 240px; height: 240px;
  border-radius: 50%;
  background: rgba(255,255,255,.04);
  pointer-events: none;
}
.rn-hero-content { position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; }
.rn-hero-text h1 { margin: 0 0 4px; font-size: 22px; font-weight: 800; display: flex; align-items: center; gap: 10px; }
.rn-hero-text p { margin: 0; font-size: 13px; color: rgba(255,255,255,.75); max-width: 520px; }
.rn-hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.rn-hero-stat { text-align: center; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15); padding: 8px 14px; border-radius: 10px; min-width: 80px; }
.rn-hero-stat-value { font-size: 18px; font-weight: 800; line-height: 1; }
.rn-hero-stat-label { font-size: 10px; color: rgba(255,255,255,.75); margin-top: 3px; text-transform: uppercase; letter-spacing: .04em; }

/* ── Layout ── */
.rn-layout { display: grid; grid-template-columns: 1fr 380px; gap: 18px; align-items: start; }
@media (max-width: 1024px) { .rn-layout { grid-template-columns: 1fr; } }

/* ── Cards ── */
.rn-card { background: #fff; border-radius: 12px; border: 1px solid #E5E7EB; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
.rn-card-header { padding: 14px 20px; border-bottom: 1px solid #F3F4F6; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #F9FAFB; }
.rn-card-title { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 700; color: #1F2937; margin: 0; }
.rn-card-body { padding: 18px; }
.rn-card-count { font-size: 12px; color: var(--rn-gray); }
.rn-card-count strong { color: #1F2937; font-weight: 700; }

/* ── Tabs ── */
.rn-tabs { display: flex; gap: 4px; flex-wrap: wrap; background: #F3F4F6; padding: 4px; border-radius: 9px; margin: 0 16px 14px; }
.rn-tab { padding: 6px 12px; border-radius: 6px; text-decoration: none; color: var(--rn-gray); font-size: 12px; font-weight: 600; background: transparent; transition: all .15s; display: inline-flex; align-items: center; gap: 5px; }
.rn-tab:hover { color: #1F2937; background: #fff; }
.rn-tab.is-active { background: #fff; color: var(--rn-primary); box-shadow: 0 1px 3px rgba(0,0,0,.1); }

/* ── Toolbar (search + export + actions) ── */
.rn-toolbar {
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 12px;
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  background: #F9FAFB;
}
.rn-toolbar-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.rn-search-wrap { position: relative; display: flex; align-items: center; }
.rn-search-wrap svg { position: absolute; left: 8px; color: var(--rn-gray); opacity: .5; }
.rn-search-input {
  width: 240px; padding: 7px 12px 7px 32px;
  border: 1.5px solid #E5E7EB; border-radius: 9px;
  font-size: 13px; font-family: inherit; color: #1F2937;
  transition: all .18s;
}
.rn-search-input:focus { outline: none; border-color: var(--rn-primary-l); box-shadow: 0 0 0 3px rgba(46,109,180,.12); }
.rn-toolbar-right { display: flex; align-items: center; gap: 8px; }

/* ── Table ── */
.rn-table-wrap { overflow-x: auto; }
.rn-table { width: 100%; border-collapse: collapse; table-layout: auto; }
.rn-table thead th {
  text-align: left; padding: 11px 16px; font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em; color: var(--rn-gray);
  background: #F9FAFB; border-bottom: 1px solid #E5E7EB; white-space: nowrap;
}
.rn-table thead th.sortable { cursor: pointer; user-select: none; }
.rn-table thead th.sortable:hover { background: #F3F4F6; }
.rn-table thead th.sortable::after {
  content: ' ⇅';
  opacity: .3; font-size: 10px;
}
.rn-table thead th.sortable.asc::after { opacity: .8; }
.rn-table thead th.sortable.desc::after { opacity: .8; }
.rn-table tbody tr { border-bottom: 1px solid #F3F4F6; transition: background .12s; }
.rn-table tbody tr:hover { background: #FAFBFC; }
.rn-table td { padding: 12px 16px; font-size: 13px; color: #1F2937; vertical-align: middle; }
.rn-actions-cell { width: 130px !important; min-width: 130px !important; max-width: 140px !important; text-align: right !important; white-space: nowrap !important; padding: 8px 16px !important; }
.rn-actions { display: inline-flex; gap: 4px; align-items: center; justify-content: flex-end; flex-wrap: nowrap; }
.rn-action-form { display: inline-flex !important; margin: 0 !important; padding: 0 !important; line-height: 0; }

/* ── Badges ── */
.rn-badge { display: inline-flex; align-items: center; gap: 3px; padding: 3px 9px; border-radius: 12px; font-size: 10.5px; font-weight: 700; letter-spacing: .02em; }
.rn-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.rn-badge-green  { background: #DCFCE7; color: #166534; }
.rn-badge-red    { background: #FECACA; color: #991B1B; }
.rn-badge-orange { background: #FED7AA; color: #9A3412; }
.rn-badge-purple { background: #E9D5FF; color: #6B21A8; }

/* ── Participants / décisions mini-stats ── */
.rn-mini-stats { display: inline-flex; align-items: center; gap: 6px; font-size: 11.5px; color: var(--rn-gray); }
.rn-mini-stats .rn-dot { width: 6px; height: 6px; border-radius: 50%; }

/* ── Late / overdue indicator ── */
.rn-late {
  position: relative;
}
.rn-late::before {
  content: '';
  position: absolute; top: -4px; right: -4px;
  width: 10px; height: 10px;
  border-radius: 50%;
  background: var(--rn-red);
  box-shadow: 0 0 0 2px #fff;
  border: 1.5px solid var(--rn-red);
}

/* ── Icon buttons ── */
.rn-icon-btn {
  width: 30px !important; min-width: 30px !important; max-width: 30px !important;
  height: 30px !important; min-height: 30px !important;
  display: inline-flex; align-items: center; justify-content: center;
  border: 1.5px solid #E5E7EB; background: #fff; border-radius: 7px;
  cursor: pointer; transition: all .15s; text-decoration: none;
  color: #6B7280; padding: 0; font: inherit; line-height: 0; flex-shrink: 0;
}
.rn-icon-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.rn-icon-btn.edit:hover  { border-color: var(--rn-primary-l); color: var(--rn-primary-l); }
.rn-icon-btn.view:hover  { border-color: var(--rn-green); color: var(--rn-green); }
.rn-icon-btn.delete:hover { border-color: var(--rn-red); color: var(--rn-red); background: #FEF2F2; }
.rn-icon-btn.pdf:hover   { border-color: var(--rn-orange); color: var(--rn-orange); }
.rn-icon-btn svg { width: 14px !important; height: 14px !important; flex-shrink: 0; display: block; }

/* ── Empty state ── */
.rn-empty { padding: 50px 20px; text-align: center; color: var(--rn-gray); }
.rn-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.rn-empty p { margin: 0 0 16px; font-size: 13px; }

/* ── Form ── */
.rn-form-group { margin-bottom: 14px; }
.rn-label { display: flex; align-items: center; font-size: 12px; font-weight: 600; color: #1F2937; margin-bottom: 6px; }
.rn-label .req { color: var(--rn-red); }
.rn-input, .rn-select, .rn-textarea {
  width: 100%; padding: 10px 12px; border: 1.5px solid #E5E7EB;
  border-radius: 9px; font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff; transition: all .18s;
}
.rn-input:focus, .rn-select:focus, .rn-textarea:focus {
  outline: none; border-color: var(--rn-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.12);
}
.rn-textarea { resize: vertical; min-height: 80px; }
.rn-textarea-tall { min-height: 110px; }

/* ── Buttons ── */
.rn-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 7px;
  padding: 10px 16px; border: 1.5px solid #E5E7EB; background: #fff;
  color: #1F2937; border-radius: 9px; font-size: 13px; font-weight: 600;
  text-decoration: none; cursor: pointer; font-family: inherit; transition: all .18s;
}
.rn-btn:hover { background: #F9FAFB; border-color: #D1D5DB; }
.rn-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent; color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.rn-btn-primary:hover { box-shadow: 0 3px 12px rgba(27,58,107,.35); }
.rn-form-actions { display: flex; gap: 8px; padding-top: 14px; border-top: 1px solid #F3F4F6; margin-top: 16px; }
.rn-form-mode {
  display: flex; align-items: center; gap: 6px; padding: 6px 10px;
  background: #FEF3C7; border: 1px solid #FCD34D;
  border-radius: 7px; font-size: 11.5px; color: #78350F; font-weight: 600; margin-bottom: 12px;
}
.rn-errors {
  padding: 10px 14px; margin-bottom: 14px;
  background: #FFF1F1; border: 1px solid #FECACA;
  border-radius: 8px; color: #991B1B; font-size: 12px;
}

/* ── Responsive ── */
@media (max-width: 768px) {
  .rn-hero-stats { width: 100%; justify-content: space-between; }
  .rn-hero-stat { flex: 1; min-width: 0; padding: 8px 6px; }
  .rn-table thead { display: none; }
  .rn-table tbody tr { display: block; padding: 10px; border-bottom: 1px solid #E5E7EB; }
  .rn-table td { display: flex; justify-content: space-between; padding: 5px 0; border: none; gap: 10px; }
  .rn-actions { justify-content: flex-end; }
  .rn-actions-cell { width: 100% !important; min-width: 0 !important; max-width: 100% !important; }
  .rn-toolbar { flex-direction: column; align-items: stretch; }
  .rn-toolbar-right { width: 100%; }
}
</style>

<div class="rn-page">
  <!-- ── HERO ── -->
  <div class="rn-hero">
    <div class="rn-hero-content">
      <div class="rn-hero-text">
        <h1>Gestion des réunions</h1>
        <p>Planifiez, organisez et documentez les réunions de votre centre.</p>
      </div>
      <div class="rn-hero-stats">
        <div class="rn-hero-stat"><div class="rn-hero-stat-value"><?= (int)$stats['total'] ?></div><div class="rn-hero-stat-label">Total</div></div>
        <div class="rn-hero-stat"><div class="rn-hero-stat-value"><?= (int)$stats['planifiees'] ?></div><div class="rn-hero-stat-label">Planifiées</div></div>
        <div class="rn-hero-stat"><div class="rn-hero-stat-value"><?= (int)$stats['tenues'] ?></div><div class="rn-hero-stat-label">Tenues</div></div>
        <div class="rn-hero-stat"><div class="rn-hero-stat-value"><?= (int)$stats['avec_cr'] ?></div><div class="rn-hero-stat-label">Avec CR</div></div>
      </div>
    </div>
  </div>

  <!-- ── ALERT : réunions en retard ── -->
  <?php if ($nbEnRetard > 0): ?>
  <div style="background:#FEF2F2;border:1px solid #FECACA;border-left:4px solid var(--rn-red);border-radius:10px;padding:12px 18px;margin-bottom:18px;display:flex;align-items:center;gap:12px;">
    <span style="font-size:18px">⚠️</span>
    <div>
      <strong style="display:block;color:#991B1B;font-size:13px;margin-bottom:2px">
        <?= $nbEnRetard ?> réunion(s) planifiée(s) en retard
      </strong>
      <span style="font-size:12px;color:#7F1D1D">
        Des réunions planifiées sont dépassées. Mettez à jour leur statut ou reportez-les.
      </span>
    </div>
    <a href="?statut=planifiee" class="rn-btn rn-btn-primary" style="margin-left:auto;font-size:12px;padding:7px 14px">Voir</a>
  </div>
  <?php endif; ?>

  <!-- ── PROCHAINE RÉUNION ── -->
  <?php if ($prochaine): ?>
  <div style="background:linear-gradient(135deg,#EBF5FF,#ffffff);border:1px solid #BFDBFE;border-left:4px solid var(--rn-primary-l);border-radius:10px;padding:12px 18px;margin-bottom:18px;">
    <div style="display:flex;align-items:center;gap:8px;font-size:12px;color:var(--rn-primary);font-weight:600;text-transform:uppercase;letter-spacing:.04em">
      Prochaine réunion
    </div>
    <div style="font-size:15px;font-weight:700;color:#1F2937;margin-top:2px">
      <?= clean($prochaine['titre']) ?>
    </div>
    <div style="font-size:12px;color:var(--rn-gray);margin-top:2px">
      📅 <?= dateFR($prochaine['date_reunion']) ?> à <?= date('H:i', strtotime($prochaine['date_reunion'])) ?>
      <?php if (!empty($prochaine['lieu'])): ?> · 📍 <?= clean($prochaine['lieu']) ?><?php endif; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- ── LAYOUT PRINCIPAL ── -->
  <div class="rn-layout">
    <!-- COLONNE GAUCHE : Tableau des réunions -->
    <div class="rn-card">
      <div class="rn-card-header">
        <h2 class="rn-card-title">Registre des réunions</h2>
        <span class="rn-card-count"><strong><?= count($reunions) ?></strong> réunion(s)</span>
      </div>

      <!-- Tabs de filtrage -->
      <div class="rn-tabs">
        <a href="?" class="rn-tab <?= !$filtStat ? 'is-active' : '' ?>">Toutes</a>
        <a href="?statut=planifiee" class="rn-tab <?= $filtStat==='planifiee' ? 'is-active' : '' ?>">Planifiées</a>
        <a href="?statut=tenue" class="rn-tab <?= $filtStat==='tenue' ? 'is-active' : '' ?>">Tenues</a>
        <a href="?statut=annulee" class="rn-tab <?= $filtStat==='annulee' ? 'is-active' : '' ?>">Annulées</a>
      </div>

      <!-- Toolbar : recherche + export PDF -->
      <div class="rn-toolbar">
        <div class="rn-toolbar-left">
          <div class="rn-search-wrap">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"/>
              <line x1="21" y1="21" l2="2" y2="2"/>
            </svg>
            <form method="GET" style="display:flex">
              <input type="text" name="q" class="rn-search-input" placeholder="Rechercher une réunion…" value="<?= clean($search) ?>">
              <?php if ($filtStat): ?><input type="hidden" name="statut" value="<?= clean($filtStat) ?>"><?php endif; ?>
            </form>
          </div>
        </div>
        <div class="rn-toolbar-right">
          <a href="export_pdf.php" class="rn-icon-btn pdf" title="Exporter en PDF">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <path d="M8 13h8"/>
              <path d="M8 17h8"/>
            </svg>
          </a>
        </div>
      </div>

      <?php if (empty($reunions)): ?>
        <div class="rn-empty">
          <h3>Aucune réunion</h3>
          <p>Commencez par planifier votre première réunion.</p>
        </div>
      <?php else: ?>
      <div class="rn-table-wrap">
        <table class="rn-table">
          <thead>
            <tr>
              <?php
              // Helper pour construire les liens de tri
              $buildSortUrl = function($col) use ($sort, $order, $filtStat, $search) {
                  $params = [];
                  if ($filtStat) $params['statut'] = $filtStat;
                  if ($search) $params['q'] = $search;
                  $nextOrder = ($sort === $col && $order === 'asc') ? 'desc' : 'asc';
                  $params['sort'] = $col;
                  $params['order'] = $nextOrder;
                  return '?' . http_build_query($params);
              };
              $sortClass = function($col) use ($sort, $order) {
                  if ($sort !== $col) return '';
                  return $order === 'asc' ? 'asc' : 'desc';
              };
              ?>
              <th class="sortable <?= $sortClass('titre') ?>" onclick="location.href='<?= $buildSortUrl('titre') ?>'">Titre</th>
              <th class="sortable <?= $sortClass('date_reunion') ?>" onclick="location.href='<?= $buildSortUrl('date_reunion') ?>'">Date</th>
              <th>Lieu</th>
              <th class="sortable <?= $sortClass('statut') ?>" onclick="location.href='<?= $buildSortUrl('statut') ?>'">Statut</th>
              <th>Participants</th>
              <th>Décisions</th>
              <th>CR</th>
              <th style="text-align:right">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach ($reunions as $r):
              $ts = strtotime($r['date_reunion']);
              $isLate = ($r['statut'] === 'planifiee' && $ts < time());
              $nbPres = (int)($r['nb_presents'] ?? 0);
              $nbAbs = (int)($r['nb_absents'] ?? 0);
              $nbPart = (int)($r['nb_participants'] ?? 0);
              $nbDec = (int)($r['nb_decisions'] ?? 0);
              $nbDecAFaire = (int)($r['nb_decisions_a_faire'] ?? 0);
          ?>
          <tr class="<?= $isLate ? 'rn-late' : '' ?>">
            <td data-label="Titre">
              <strong><?= clean($r['titre']) ?></strong>
              <?php if ($isLate): ?><span title="En retard" style="color:var(--rn-red);font-size:11px">⚠️</span><?php endif; ?>
            </td>
            <td data-label="Date">
              <?= dateFR($r['date_reunion']) ?> <?= date('H:i', $ts) ?>
            </td>
            <td data-label="Lieu"><?= clean($r['lieu'] ?: '—') ?></td>
            <td data-label="Statut">
              <span class="rn-badge rn-badge-<?= $r['statut']=='tenue'?'green':($r['statut']=='annulee'?'red':($isLate?'orange':'blue')) ?>">
                <?= $r['statut']=='tenue'?'Tenue':($r['statut']=='annulee'?'Annulée':'Planifiée') ?>
              </span>
            </td>
            <td data-label="Participants">
              <?php if ($nbPart > 0): ?>
                <span class="rn-mini-stats">
                  <span class="rn-dot" style="background:var(--rn-green)"></span> <?= $nbPres ?>
                  <span class="rn-dot" style="background:var(--rn-red)"></span> <?= $nbAbs ?>
                  <span style="color:var(--rn-gray);font-size:11px">(<?= $nbPart ?>)</span>
                </span>
              <?php else: ?>
                <span style="color:var(--rn-gray)">—</span>
              <?php endif; ?>
            </td>
            <td data-label="Décisions">
              <?php if ($nbDec > 0): ?>
                <span class="rn-mini-stats">
                  <span style="font-weight:600;color:#1F2937"><?= $nbDec ?></span>
                  <?php if ($nbDecAFaire > 0): ?>
                    <span class="rn-badge rn-badge-orange" style="font-size:9px;padding:1px 6px">
                      <?= $nbDecAFaire ?> à faire
                    </span>
                  <?php endif; ?>
                </span>
              <?php else: ?>
                <span style="color:var(--rn-gray)">—</span>
              <?php endif; ?>
            </td>
            <td data-label="CR">
              <?= !empty($r['compte_rendu'])
                  ? '<span class="rn-badge rn-badge-green" style="font-size:9px">Disponible</span>'
                  : '<span style="color:var(--rn-gray)">—</span>' ?>
            </td>
            <td data-label="Actions" class="rn-actions-cell">
              <div class="rn-actions">
                <a href="show.php?id=<?= (int)$r['id'] ?>" class="rn-icon-btn view" title="Voir"><span>👁</span></a>
                <a href="?edit=<?= (int)$r['id'] ?>" class="rn-icon-btn edit" title="Modifier"><span>✏</span></a>
                <a href="export_pdf.php?single=<?= (int)$r['id'] ?>" class="rn-icon-btn pdf" title="Exporter PDF"><span>📄</span></a>
                <form method="POST" class="rn-action-form">
                  <?= csrfInput() ?>
                  <input type="hidden" name="delete_id" value="<?= (int)$r['id'] ?>">
                  <button type="submit" class="rn-icon-btn delete" onclick="return confirm('Supprimer cette réunion ?')" title="Supprimer">✕</button>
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

    <!-- COLONNE DROITE : Formulaire de création/édition -->
    <div class="rn-card">
      <div class="rn-card-header">
        <h2 class="rn-card-title"><?= $editItem ? 'Modifier la réunion' : 'Planifier une réunion' ?></h2>
      </div>
      <div class="rn-card-body">
        <?php if ($editItem): ?><div class="rn-form-mode">Mode édition</div><?php endif; ?>
        <?php if ($errors): ?>
          <div class="rn-errors">
            <strong><?= count($errors) ?> erreur(s)</strong>
            <ul style="margin-top:6px;margin-left:18px">
              <?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>
        <form method="POST">
          <?= csrfInput() ?>
          <?php if ($editItem): ?><input type="hidden" name="edit_id" value="<?= (int)$editItem['id'] ?>"><?php endif; ?>

          <div class="rn-form-group">
            <label class="rn-label">Titre <span class="req">*</span></label>
            <input type="text" name="titre" class="rn-input" value="<?= clean($editItem['titre'] ?? '') ?>" required>
          </div>

          <div class="rn-form-group">
            <label class="rn-label">Date & heure <span class="req">*</span></label>
            <input type="datetime-local" name="date_reunion" class="rn-input"
                   value="<?= $editItem ? date('Y-m-d\TH:i', strtotime($editItem['date_reunion'])) : date('Y-m-d\TH:i') ?>" required>
          </div>

          <div class="rn-form-group">
            <label class="rn-label">Lieu</label>
            <input type="text" name="lieu" class="rn-input" value="<?= clean($editItem['lieu'] ?? '') ?>">
          </div>

          <div class="rn-form-group">
            <label class="rn-label">Statut</label>
            <select name="statut" class="rn-select">
              <?php foreach (['planifiee'=>'Planifiée','tenue'=>'Tenue','annulee'=>'Annulée'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= ($editItem['statut']??'planifiee')===$v?'selected':'' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="rn-form-group">
            <label class="rn-label">Ordre du jour</label>
            <textarea name="ordre_du_jour" class="rn-textarea" placeholder="Décrivez les points à aborder…"><?= clean($editItem['ordre_du_jour'] ?? '') ?></textarea>
          </div>

          <div class="rn-form-group">
            <label class="rn-label">Compte rendu</label>
            <textarea name="compte_rendu" class="rn-textarea rn-textarea-tall" placeholder="Résultats et décisions prises…"><?= clean($editItem['compte_rendu'] ?? '') ?></textarea>
          </div>

          <div class="rn-form-actions">
            <button type="submit" class="rn-btn rn-btn-primary">Enregistrer</button>
            <?php if ($editItem): ?>
              <a href="index.php" class="rn-btn">Annuler</a>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>