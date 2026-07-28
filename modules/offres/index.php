<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Offres de formation';
$activePage = 'offres';
$breadcrumb = 'Offres de formation';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();

// Filtres
$filtAnnee  = $_GET['annee'] ?? '';
$filtFil    = $_GET['filiere'] ?? '';
$filtStatut = $_GET['statut'] ?? '';

$where  = ["1=1"];
$params = [];
if ($filtAnnee)  { $where[] = "of.annee_id = ?";    $params[] = $filtAnnee; }
if ($filtFil)    { $where[] = "of.filiere_id = ?";   $params[] = $filtFil; }
if ($filtStatut) { $where[] = "of.statut = ?";       $params[] = $filtStatut; }

$sql = "SELECT of.*, aa.libelle AS annee_libelle, r.libelle AS rentree_libelle,
               f.code AS filiere_code, f.nom AS filiere_nom, d.libelle AS duree_libelle, d.nb_mois
        FROM offres_formation of
        INNER JOIN annees_academiques aa ON aa.id = of.annee_id
        INNER JOIN rentrees r ON r.id = of.rentree_id
        INNER JOIN filieres f ON f.id = of.filiere_id
        INNER JOIN durees d ON d.id = of.duree_id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY aa.libelle DESC, r.mois DESC, f.nom";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$offres = $stmt->fetchAll();

$annees  = $db->query("SELECT * FROM annees_academiques ORDER BY libelle DESC")->fetchAll();
$filieres = $db->query("SELECT * FROM filieres ORDER BY nom")->fetchAll();
?>
<style>
:root {
  --off-primary: #0F766E;
  --off-primary-l: #14B8A6;
  --off-green: #16A34A;
  --off-red: #DC2626;
  --off-gray: #6B7280;
  --off-gray-l: #F3F4F6;
}
.off-page { animation: offFadeIn .35s ease-out; }
@keyframes offFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}
.off-header {
  position: relative;
  background: linear-gradient(135deg, #0F766E 0%, #14B8A6 100%);
  border-radius: 14px;
  padding: 22px 28px;
  margin-bottom: 20px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 4px 24px rgba(15, 118, 110, .15);
}
.off-header::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 90% 20%, rgba(255,255,255,.18) 0%, transparent 50%),
    radial-gradient(circle at 10% 90%, rgba(15,118,110,.4) 0%, transparent 50%);
}
.off-header-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 20px; flex-wrap: wrap;
}
.off-header-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.off-header-text p { margin: 0; font-size: 13px; color: rgba(255,255,255,.7); max-width: 520px; }
.off-header-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.off-header-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 8px 12px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 76px;
}
.off-header-stat-value { font-size: 18px; font-weight: 800; line-height: 1; }
.off-header-stat-label { font-size: 10px; color: rgba(255,255,255,.75); margin-top: 3px; text-transform: uppercase; letter-spacing: .04em; }

.off-toolbar {
  display: flex; gap: 12px; align-items: center;
  flex-wrap: wrap; margin-bottom: 16px;
}
.off-select {
  padding: 10px 12px;
  border: 1.5px solid #E5E7EB;
  border-radius: 10px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  cursor: pointer;
  transition: all .18s;
  min-width: 160px;
}
.off-select:focus {
  outline: none;
  border-color: var(--off-primary-l);
  box-shadow: 0 0 0 4px rgba(20,184,166,.1);
}
.off-btn {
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
.off-btn:hover { background: #F9FAFB; border-color: #D1D5DB; transform: translateY(-1px); }
.off-btn-primary {
  background: linear-gradient(90deg, #0F766E, #14B8A6);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(15,118,110,.25);
}
.off-btn-primary:hover { box-shadow: 0 4px 14px rgba(15,118,110,.4); }
.off-btn-sm { padding: 7px 10px; font-size: 12px; }

.off-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
  margin-bottom: 16px;
}
.off-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.off-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.off-card-title::before {
  content: '';
  width: 3px; height: 16px;
  background: var(--off-primary);
  border-radius: 2px;
}
.off-card-sub { font-size: 12px; color: var(--off-gray); font-weight: 500; }
.off-card-sub strong { color: #1F2937; font-weight: 700; }

.off-table { width: 100%; border-collapse: collapse; }
.off-table thead th {
  text-align: left;
  padding: 11px 16px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--off-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
  white-space: nowrap;
}
.off-table tbody tr {
  transition: background .12s;
  border-bottom: 1px solid #F3F4F6;
}
.off-table tbody tr:hover { background: #FAFBFC; }
.off-table tbody tr:last-child { border-bottom: none; }
.off-table td {
  padding: 12px 16px;
  font-size: 13px;
  color: #1F2937;
  vertical-align: middle;
}
.off-badge {
  display: inline-flex; align-items: center; gap: 4px;
  padding: 3px 9px;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .02em;
}
.off-badge-green  { background: #DCFCE7; color: #166534; }
.off-badge-red    { background: #FECACA; color: #991B1B; }
.off-badge-gray   { background: #F3F4F6; color: #4B5563; }
.off-actions { display: flex; gap: 4px; align-items: center; }
.off-icon-btn {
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
.off-icon-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.off-icon-btn.edit:hover   { border-color: var(--off-primary-l); color: var(--off-primary-l); }
.off-icon-btn.delete:hover { border-color: var(--off-red); color: var(--off-red); background: #FEF2F2; }

.off-empty {
  padding: 50px 20px;
  text-align: center;
}
.off-empty-icon {
  width: 64px; height: 64px;
  margin: 0 auto 14px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  color: var(--off-gray);
}
.off-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.off-empty p { margin: 0 0 16px; color: var(--off-gray); font-size: 13px; }

.off-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px;
  background: #F3F4F6;
  padding: 2px 6px;
  border-radius: 4px;
  color: var(--off-primary);
  font-weight: 600;
}

.off-subnav {
  display: flex; gap: 4px; flex-wrap: wrap;
  margin-bottom: 16px;
  background: #fff;
  padding: 6px;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
}
.off-subnav a {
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
.off-subnav a:hover { background: #E5E7EB; }
.off-subnav a.is-active {
  background: linear-gradient(135deg, #0F766E, #14B8A6);
  color: #fff;
  border-color: transparent;
  box-shadow: 0 2px 8px rgba(15,118,110,.3);
}
</style>

<div class="off-page">

  <!-- ═══ HEADER ═══ -->
  <div class="off-header">
    <div class="off-header-content">
      <div class="off-header-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
            <path d="M6 12v5c0 1.1 2.7 3 6 3s6-1.9 6-3v-5"/>
          </svg>
          Offres de formation
        </h1>
        <p>Gérez les offres de formation disponibles par année académique, rentrée, filière et durée.</p>
      </div>
      <div class="off-header-stats">
        <div class="off-header-stat">
          <div class="off-header-stat-value"><?= count($offres) ?></div>
          <div class="off-header-stat-label">Offres</div>
        </div>
        <div class="off-header-stat" style="border-color:rgba(34,197,94,.4)">
          <div class="off-header-stat-value" style="color:#86efac">
            <?= count(array_filter($offres, fn($o) => $o['statut'] === 'Ouverte')) ?>
          </div>
          <div class="off-header-stat-label">Ouvertes</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ SOUS-NAVIGATION ═══ -->
  <div class="off-subnav">
    <a href="index.php" class="is-active">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
        <path d="M6 12v5c0 1.1 2.7 3 6 3s6-1.9 6-3v-5"/>
      </svg>
      Offres
    </a>
    <a href="annees.php">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
        <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
        <line x1="3" y1="10" x2="21" y2="10"/>
      </svg>
      Années académiques
    </a>
    <a href="rentrees.php">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/>
        <polyline points="12 6 12 12 16 14"/>
      </svg>
      Rentrées
    </a>
    <a href="durees.php">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="10"/>
        <polyline points="12 6 12 12 16 14"/>
      </svg>
      Durées
    </a>
  </div>

  <!-- ═══ TOOLBAR ═══ -->
  <div class="off-toolbar">
    <form method="GET" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1">
      <select name="annee" class="off-select" onchange="this.form.submit()">
        <option value="">Toutes les années</option>
        <?php foreach ($annees as $a): ?>
        <option value="<?= $a['id'] ?>" <?= $filtAnnee==$a['id']?'selected':'' ?>><?= clean($a['libelle']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="filiere" class="off-select" onchange="this.form.submit()">
        <option value="">Toutes les filières</option>
        <?php foreach ($filieres as $f): ?>
        <option value="<?= $f['id'] ?>" <?= $filtFil==$f['id']?'selected':'' ?>><?= clean($f['code']) ?> — <?= clean($f['nom']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="statut" class="off-select" onchange="this.form.submit()">
        <option value="">Tous statuts</option>
        <option value="Ouverte" <?= $filtStatut==='Ouverte'?'selected':'' ?>>Ouverte</option>
        <option value="Fermee" <?= $filtStatut==='Fermee'?'selected':'' ?>>Fermée</option>
      </select>
      <button type="submit" class="off-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
        </svg>
        Filtrer
      </button>
    </form>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a href="create.php" class="off-btn off-btn-primary">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Nouvelle offre
      </a>
    </div>
  </div>

  <!-- ═══ TABLEAU ═══ -->
  <div class="off-card">
    <div class="off-card-header">
      <h2 class="off-card-title">Liste des offres de formation</h2>
      <div class="off-card-sub"><strong><?= count($offres) ?></strong> offre<?= count($offres)>1?'s':'' ?></div>
    </div>

    <?php if (empty($offres)): ?>
    <div class="off-empty">
      <div class="off-empty-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
          <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
          <path d="M6 12v5c0 1.1 2.7 3 6 3s6-1.9 6-3v-5"/>
        </svg>
      </div>
      <h3>Aucune offre trouvée</h3>
      <p>Aucune offre de formation ne correspond à ces critères.</p>
      <a href="?" class="off-btn off-btn-primary">↻ Réinitialiser les filtres</a>
    </div>
    <?php else: ?>
    <table class="off-table">
      <thead>
        <tr>
          <th>Année</th>
          <th>Rentrée</th>
          <th>Filière</th>
          <th>Durée</th>
          <th>Tarif mensuel</th>
          <th>Total formation</th>
          <th>Statut</th>
          <th style="text-align:right">Actions</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($offres as $o): 
        $totalFormation = (float)$o['tarif_mensuel'] * (int)$o['nb_mois'];
      ?>
        <tr>
          <td data-label="Année"><span class="off-mono"><?= clean($o['annee_libelle']) ?></span></td>
          <td data-label="Rentrée"><?= clean($o['rentree_libelle']) ?></td>
          <td data-label="Filière">
            <strong><?= clean($o['filiere_code']) ?></strong><br>
            <span style="font-size:11px;color:var(--off-gray)"><?= clean($o['filiere_nom']) ?></span>
          </td>
          <td data-label="Durée"><?= clean($o['duree_libelle']) ?></td>
          <td data-label="Tarif mensuel"><?= money((float)$o['tarif_mensuel']) ?></td>
          <td data-label="Total formation"><strong><?= money($totalFormation) ?></strong></td>
          <td data-label="Statut">
            <span class="off-badge <?= $o['statut']==='Ouverte'?'off-badge-green':'off-badge-red' ?>">
              <?= $o['statut']==='Ouverte' ? 'Ouverte' : 'Fermée' ?>
            </span>
          </td>
          <td data-label="Actions" style="text-align:right">
            <div class="off-actions">
              <a href="edit.php?id=<?= $o['id'] ?>" class="off-icon-btn edit" title="Modifier">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                </svg>
              </a>
              <a href="delete.php?id=<?= $o['id'] ?>" class="off-icon-btn delete" 
                 onclick="return confirm('Fermer cette offre ? Les inscriptions en cours ne seront pas affectées.')" title="Fermer">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
                </svg>
              </a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>