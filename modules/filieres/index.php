<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Filières';
$activePage = 'filieres';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$errors = [];

// Durées de formation proposées (en mois) et tarifs mensuels disponibles.
$dureesDisponibles = [1, 2, 3, 6, 12];
$prixDisponibles   = [20000, 30000];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code         = strtoupper(trim($_POST['code'] ?? ''));
    $nom          = trim($_POST['nom'] ?? '');
    $prix_mensuel = (int)($_POST['prix_mensuel'] ?? 0);

    if (!$code)  $errors[] = 'Le code de la filière est obligatoire.';
    if (!$nom)   $errors[] = 'Le nom de la filière est obligatoire.';
    if (!in_array($prix_mensuel, $prixDisponibles, true)) $errors[] = 'Veuillez choisir un tarif mensuel valide.';

    if (empty($errors)) {
        $stmt = $db->prepare('SELECT COUNT(*) FROM filieres WHERE code = ?');
        $stmt->execute([$code]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Ce code de filière existe déjà.';
        }
    }

    if (empty($errors)) {
        $db->prepare('INSERT INTO filieres (code, nom, prix_mensuel) VALUES (?, ?, ?)')
           ->execute([$code, $nom, $prix_mensuel]);
        setFlash('success', "Filière $nom enregistrée avec succès.");
        header('Location: index.php');
        exit;
    }
}

$filieres = $db->query('SELECT * FROM filieres ORDER BY nom')->fetchAll();

// Statistiques par filière
$statsFilieres = [];
foreach ($filieres as $f) {
    $nbApprenants = (int)$db->query("SELECT COUNT(*) FROM apprenants WHERE filiere_id = ".(int)$f['id'])->fetchColumn();
    $nbInscrits   = (int)$db->query("SELECT COUNT(*) FROM apprenants WHERE filiere_id = ".(int)$f['id']." AND statut='inscrit'")->fetchColumn();
    $statsFilieres[$f['id']] = [
        'total'    => $nbApprenants,
        'inscrits' => $nbInscrits,
    ];
}

$totalApprenants = array_sum(array_column($statsFilieres, 'total'));
$coutMoyen = count($filieres) > 0 ? array_sum(array_column($filieres, 'cout')) / count($filieres) : 0;
?>

<style>
/* ====================================================================
   FILIÈRES — Design system dédié
   ==================================================================== */
:root {
  --fl-primary:   #1B3A6B;
  --fl-primary-l: #2E6DB4;
  --fl-green:     #10B981;
  --fl-orange:    #F59E0B;
  --fl-purple:    #8B5CF6;
  --fl-red:       #EF4444;
  --fl-gray:      #6B7280;
  --fl-gray-l:    #F3F4F6;
}

.fil-page { animation: filFadeIn .35s ease-out; }
@keyframes filFadeIn {
  from { opacity: 0; transform: translateY(6px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* ─── HERO HEADER ─── */
.fil-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27, 58, 107, .2);
}
.fil-hero::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.fil-hero::after {
  content: '';
  position: absolute; right: -50px; top: -50px;
  width: 240px; height: 240px; border-radius: 50%;
  background: rgba(255,255,255,.04);
  pointer-events: none;
}
.fil-hero-content {
  position: relative; z-index: 1;
  display: flex; align-items: center; justify-content: space-between;
  gap: 24px; flex-wrap: wrap;
}
.fil-hero-text h1 {
  margin: 0 0 4px; font-size: 22px; font-weight: 800;
  letter-spacing: -.01em;
  display: flex; align-items: center; gap: 10px;
}
.fil-hero-text p {
  margin: 0; font-size: 13px; color: rgba(255,255,255,.75);
  max-width: 520px;
}
.fil-hero-stats {
  display: flex; gap: 12px; flex-wrap: wrap;
}
.fil-hero-stat {
  text-align: center;
  background: rgba(255,255,255,.1);
  border: 1px solid rgba(255,255,255,.15);
  padding: 10px 16px;
  border-radius: 10px;
  backdrop-filter: blur(10px);
  min-width: 88px;
}
.fil-hero-stat-value {
  font-size: 20px; font-weight: 800; line-height: 1;
}
.fil-hero-stat-value-small { font-size: 15px !important; }
.fil-hero-stat-label {
  font-size: 10.5px; color: rgba(255,255,255,.75);
  margin-top: 4px; text-transform: uppercase; letter-spacing: .04em;
}

/* ─── Layout 2 colonnes : Formulaire + Liste ─── */
.fil-layout {
  display: grid;
  grid-template-columns: 380px 1fr;
  gap: 18px;
  align-items: start;
}
@media (max-width: 1024px) {
  .fil-layout { grid-template-columns: 1fr; }
}

/* ─── Card générique ─── */
.fil-card {
  background: #fff;
  border-radius: 14px;
  border: 1px solid #E5E7EB;
  overflow: hidden;
  box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.fil-card-header {
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
  background: #F9FAFB;
}
.fil-card-title {
  display: flex; align-items: center; gap: 10px;
  font-size: 14px; font-weight: 700;
  color: #1F2937;
  margin: 0;
}
.fil-card-title svg { color: var(--fl-primary-l); }
.fil-card-body { padding: 20px; }
.fil-card-count {
  font-size: 12px; color: var(--fl-gray);
}
.fil-card-count strong { color: #1F2937; font-weight: 700; }

/* ─── Formulaire ─── */
.fil-form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
  margin-bottom: 14px;
}
.fil-form-group { margin-bottom: 0; }
.fil-form-group.full { grid-column: 1 / -1; }

.fil-label {
  display: block;
  font-size: 12px; font-weight: 600;
  color: #1F2937;
  margin-bottom: 6px;
}
.fil-label .req { color: var(--fl-red); margin-left: 2px; }
.fil-label .hint {
  font-weight: 500;
  color: var(--fl-gray);
  font-size: 10.5px;
  margin-left: 4px;
}

.fil-input {
  width: 100%;
  padding: 10px 12px;
  border: 1.5px solid #E5E7EB;
  border-radius: 9px;
  font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff;
  transition: all .18s;
}
.fil-input::placeholder { color: #9CA3AF; }
.fil-input:hover:not(:focus) { border-color: #D1D5DB; }
.fil-input:focus {
  outline: none;
  border-color: var(--fl-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.12);
}
.fil-input.is-error {
  border-color: var(--fl-red);
  background: #FEF2F2;
}
.fil-input.is-error:focus {
  box-shadow: 0 0 0 4px rgba(239,68,68,.12);
}
.fil-input-with-icon { position: relative; }
.fil-input-icon {
  position: absolute; right: 12px; top: 50%;
  transform: translateY(-50%);
  color: var(--fl-gray);
  pointer-events: none;
  font-size: 12px; font-weight: 600;
}

.fil-help {
  font-size: 11px;
  color: var(--fl-gray);
  margin-top: 4px;
  display: flex; align-items: center; gap: 4px;
}

.fil-errors {
  background: #FEF2F2;
  border: 1px solid #FECACA;
  border-left: 4px solid #EF4444;
  border-radius: 8px;
  padding: 10px 14px;
  margin-bottom: 16px;
  font-size: 12.5px;
  color: #991B1B;
  animation: filSlideDown .25s ease-out;
}
@keyframes filSlideDown {
  from { opacity: 0; transform: translateY(-4px); }
  to   { opacity: 1; transform: translateY(0); }
}
.fil-errors-title {
  font-weight: 700;
  margin-bottom: 4px;
  display: flex; align-items: center; gap: 6px;
}
.fil-errors-list { list-style: none; padding: 0; margin: 0; }
.fil-errors-list li {
  padding-left: 14px;
  position: relative;
}
.fil-errors-list li::before {
  content: '•';
  position: absolute; left: 4px;
  color: var(--fl-red);
}

.fil-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  padding: 11px 18px;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  color: #1F2937;
  border-radius: 9px;
  font-size: 13px; font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  font-family: inherit;
  transition: all .18s;
  width: 100%;
}
.fil-btn:hover { background: #F9FAFB; border-color: #D1D5DB; }
.fil-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.fil-btn-primary:hover {
  box-shadow: 0 4px 14px rgba(27,58,107,.4);
  transform: translateY(-1px);
}

/* ─── Liste des filières en cards ─── */
.fil-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 12px;
  padding: 18px;
}
.fil-item {
  background: linear-gradient(135deg, #F8FAFC 0%, #F1F5F9 100%);
  border: 1.5px solid #E5E7EB;
  border-radius: 12px;
  padding: 16px;
  position: relative;
  overflow: hidden;
  transition: all .2s;
}
.fil-item:hover {
  transform: translateY(-2px);
  border-color: var(--fl-primary-l);
  box-shadow: 0 8px 20px rgba(0,0,0,.06);
}
.fil-item::before {
  content: '';
  position: absolute; top: 0; left: 0;
  width: 4px; height: 100%;
  background: var(--fl-primary-l);
}
.fil-item-head {
  display: flex; align-items: flex-start; justify-content: space-between;
  margin-bottom: 12px;
  gap: 8px;
}
.fil-item-code {
  display: inline-flex; align-items: center; gap: 4px;
  background: var(--fl-primary);
  color: #fff;
  font-size: 11px; font-weight: 800;
  letter-spacing: .04em;
  padding: 4px 10px;
  border-radius: 6px;
}
.fil-item-actions { display: flex; gap: 4px; }
.fil-item-action {
  width: 26px; height: 26px;
  display: inline-flex; align-items: center; justify-content: center;
  border: 1.5px solid #E5E7EB;
  background: #fff;
  border-radius: 6px;
  color: var(--fl-gray);
  cursor: pointer;
  transition: all .15s;
  text-decoration: none;
}
.fil-item-action:hover { transform: translateY(-1px); }
.fil-item-action.edit:hover   { border-color: var(--fl-primary-l); color: var(--fl-primary-l); }
.fil-item-action.delete:hover { border-color: var(--fl-red); color: var(--fl-red); background: #FEF2F2; }

.fil-item-name {
  font-size: 15px; font-weight: 700;
  color: #1F2937;
  margin: 0 0 4px;
  line-height: 1.3;
}
.fil-item-meta {
  display: flex; gap: 12px; flex-wrap: wrap;
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px dashed #E5E7EB;
}
.fil-item-meta-item {
  display: flex; flex-direction: column; gap: 2px;
  flex: 1; min-width: 0;
}
.fil-item-meta-label {
  font-size: 10px; font-weight: 600;
  color: var(--fl-gray);
  text-transform: uppercase; letter-spacing: .04em;
}
.fil-item-meta-value {
  font-size: 13px; font-weight: 700;
  color: #1F2937;
}
.fil-item-meta-value.green { color: var(--fl-green); }
.fil-item-meta-value.blue  { color: var(--fl-primary); }

/* ─── Table (fallback pour grandes listes) ─── */
.fil-table { width: 100%; border-collapse: collapse; }
.fil-table thead th {
  text-align: left;
  padding: 11px 18px;
  font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em;
  color: var(--fl-gray);
  background: #F9FAFB;
  border-bottom: 1px solid #E5E7EB;
}
.fil-table tbody tr {
  border-bottom: 1px solid #F3F4F6;
  transition: background .12s;
}
.fil-table tbody tr:hover { background: #FAFBFC; }
.fil-table tbody tr:last-child { border-bottom: none; }
.fil-table td {
  padding: 13px 18px;
  font-size: 13px;
  color: #1F2937;
  vertical-align: middle;
}
.fil-mono {
  font-family: 'SF Mono', Monaco, monospace;
  font-size: 11px;
  background: var(--fl-primary);
  color: #fff;
  padding: 3px 8px;
  border-radius: 5px;
  font-weight: 700;
  letter-spacing: .02em;
}
.fil-cost {
  display: inline-flex; align-items: center; gap: 3px;
  font-weight: 700; color: var(--fl-green);
  font-size: 13px;
}
.fil-duration {
  display: inline-flex; align-items: center; gap: 4px;
  color: #1F2937;
  font-size: 12.5px;
}

/* ─── Empty state ─── */
.fil-empty {
  padding: 50px 20px;
  text-align: center;
  color: var(--fl-gray);
}
.fil-empty-icon {
  width: 64px; height: 64px;
  margin: 0 auto 14px;
  background: linear-gradient(135deg, #F3F4F6, #E5E7EB);
  border-radius: 16px;
  display: flex; align-items: center; justify-content: center;
  color: var(--fl-gray);
}
.fil-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.fil-empty p { margin: 0; font-size: 13px; }

/* ─── View toggle ─── */
.fil-view-toggle {
  display: inline-flex;
  background: #F3F4F6;
  border-radius: 8px;
  padding: 3px;
  gap: 2px;
}
.fil-view-btn {
  padding: 5px 10px;
  border-radius: 6px;
  background: transparent;
  border: none;
  color: var(--fl-gray);
  cursor: pointer;
  font-size: 12px;
  display: flex; align-items: center; gap: 4px;
  font-family: inherit;
  font-weight: 500;
  transition: all .15s;
}
.fil-view-btn:hover { color: #1F2937; }
.fil-view-btn.is-active {
  background: #fff;
  color: var(--fl-primary);
  box-shadow: 0 1px 3px rgba(0,0,0,.1);
}
.fil-list-grid { display: grid; }
.fil-list-table { display: none; }
.fil-list-table.is-shown { display: block; }
.fil-list-grid.is-hidden { display: none; }

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .fil-hero-stats { width: 100%; justify-content: space-between; }
  .fil-hero-stat { flex: 1; min-width: 0; }
  .fil-form-grid { grid-template-columns: 1fr; }
  .fil-list { grid-template-columns: 1fr; }
}
</style>

<div class="fil-page">

  <!-- ═══ HERO HEADER ═══ -->
  <div class="fil-hero">
    <div class="fil-hero-content">
      <div class="fil-hero-text">
        <h1>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
            <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
          </svg>
          Gestion des filières
        </h1>
        <p>Configurez les filières de formation proposées par votre centre.</p>
      </div>
      <div class="fil-hero-stats">
        <div class="fil-hero-stat">
          <div class="fil-hero-stat-value"><?= count($filieres) ?></div>
          <div class="fil-hero-stat-label">Filières</div>
        </div>
        <div class="fil-hero-stat">
          <div class="fil-hero-stat-value"><?= $totalApprenants ?></div>
          <div class="fil-hero-stat-label">Apprenants</div>
        </div>
        <div class="fil-hero-stat">
          <div class="fil-hero-stat-value fil-hero-stat-value-small"><?= money((float)$coutMoyen) ?></div>
          <div class="fil-hero-stat-label">Coût moyen</div>
        </div>
      </div>
    </div>
  </div>

  <!-- ═══ LAYOUT : Formulaire + Liste ═══ -->
  <div class="fil-layout">

    <!-- ─── FORMULAIRE ─── -->
    <div class="fil-card">
      <div class="fil-card-header">
        <h2 class="fil-card-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="12" y1="5" x2="12" y2="19"/>
            <line x1="5" y1="12" x2="19" y2="12"/>
          </svg>
          Nouvelle filière
        </h2>
      </div>
      <div class="fil-card-body">

        <?php if ($errors): ?>
        <div class="fil-errors">
          <div class="fil-errors-title">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/>
              <line x1="12" y1="8" x2="12" y2="12"/>
              <line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
            <?= count($errors) ?> erreur<?= count($errors)>1?'s':'' ?> à corriger
          </div>
          <ul class="fil-errors-list">
            <?php foreach ($errors as $e): ?>
              <li><?= clean($e) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <?php endif; ?>

        <form method="POST">

          <div class="fil-form-grid">
            <div class="fil-form-group">
              <label class="fil-label" for="code">Code <span class="req">*</span></label>
              <input
                type="text"
                name="code"
                id="code"
                class="fil-input <?= in_array('Le code de la filière est obligatoire.', $errors) || in_array('Ce code de filière existe déjà.', $errors) ? 'is-error' : '' ?>"
                value="<?= clean($_POST['code'] ?? '') ?>"
                placeholder="Ex: GL"
                maxlength="10"
                style="text-transform:uppercase"
                required
                autofocus
              >
              <div class="fil-help">💡 Maximum 10 caractères</div>
            </div>

            <div class="fil-form-group">
              <label class="fil-label" for="prix_mensuel">Tarif mensuel <span class="req">*</span></label>
              <select name="prix_mensuel" id="prix_mensuel" class="fil-input" required>
                <?php
                $selectedPrix = $_POST['prix_mensuel'] ?? 20000;
                foreach ($prixDisponibles as $p): ?>
                  <option value="<?= $p ?>" <?= (int)$selectedPrix === $p ? 'selected' : '' ?>>
                    <?= number_format($p, 0, ',', ' ') ?> FCFA / mois
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="fil-form-group fil-form-grid" style="grid-column: 1 / -1; margin-bottom: 14px;">
            <div style="grid-column: 1 / -1">
              <label class="fil-label" for="nom">Nom complet <span class="req">*</span></label>
              <input
                type="text"
                name="nom"
                id="nom"
                class="fil-input"
                value="<?= clean($_POST['nom'] ?? '') ?>"
                placeholder="Ex: Génie Logiciel"
                required
              >
            </div>
          </div>

          <div style="margin-top: 18px">
            <button type="submit" class="fil-btn fil-btn-primary">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="20 6 9 17 4 12"/>
              </svg>
              Enregistrer la filière
            </button>
          </div>

        </form>
      </div>
    </div>

    <!-- ─── LISTE DES FILIÈRES ─── -->
    <div class="fil-card">
      <div class="fil-card-header">
        <h2 class="fil-card-title">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="8" y1="6" x2="21" y2="6"/>
            <line x1="8" y1="12" x2="21" y2="12"/>
            <line x1="8" y1="18" x2="21" y2="18"/>
            <line x1="3" y1="6" x2="3.01" y2="6"/>
            <line x1="3" y1="12" x2="3.01" y2="12"/>
            <line x1="3" y1="18" x2="3.01" y2="18"/>
          </svg>
          Filières enregistrées
        </h2>

        <div style="display:flex;align-items:center;gap:12px">
          <span class="fil-card-count"><strong><?= count($filieres) ?></strong> filière<?= count($filieres)>1?'s':'' ?></span>

          <?php if (!empty($filieres)): ?>
          <div class="fil-view-toggle">
            <button type="button" class="fil-view-btn is-active" data-view="grid" title="Vue grille">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="7" height="7"/>
                <rect x="14" y="3" width="7" height="7"/>
                <rect x="14" y="14" width="7" height="7"/>
                <rect x="3" y="14" width="7" height="7"/>
              </svg>
            </button>
            <button type="button" class="fil-view-btn" data-view="table" title="Vue tableau">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3h18v18H3zM3 9h18M3 15h18M9 3v18M15 3v18"/>
              </svg>
            </button>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <?php if (empty($filieres)): ?>
        <div class="fil-empty">
          <div class="fil-empty-icon">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
              <path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/>
              <path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>
            </svg>
          </div>
          <h3>Aucune filière enregistrée</h3>
          <p>Commencez par créer votre première filière via le formulaire.</p>
        </div>

      <?php else: ?>

        <!-- Vue grille (par défaut) -->
        <div class="fil-list fil-list-grid" id="viewGrid">
          <?php foreach ($filieres as $f): 
            $stats = $statsFilieres[$f['id']] ?? ['total' => 0, 'inscrits' => 0];
          ?>
          <div class="fil-item">
            <div class="fil-item-head">
              <span class="fil-item-code"><?= clean($f['code']) ?></span>
              <div class="fil-item-actions">
                <a href="edit.php?id=<?= $f['id'] ?>" class="fil-item-action edit" title="Modifier">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                  </svg>
                </a>
                <a href="delete.php?id=<?= $f['id'] ?>" class="fil-item-action delete" 
                   onclick="return confirm('Supprimer la filière <?= clean($f['nom']) ?> ?')"
                   title="Supprimer">
                  <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                  </svg>
                </a>
              </div>
            </div>

            <h3 class="fil-item-name"><?= clean($f['nom']) ?></h3>

            <div class="fil-item-meta">
            <div class="fil-item-meta-item">
                <span class="fil-item-meta-label">Tarif/mois</span>
                <span class="fil-item-meta-value blue"><?= clean($f['prix_mensuel'] ? money((float)$f['prix_mensuel']) . '/mois' : '—') ?></span>
              </div>
              <div class="fil-item-meta-item">
                <span class="fil-item-meta-label">Apprenants</span>
                <span class="fil-item-meta-value"><?= $stats['total'] ?></span>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <!-- Vue tableau (alternative) -->
        <div class="fil-list-table" id="viewTable">
          <div class="table-wrap">
            <table class="fil-table">
              <thead>
                <tr>
                  <th>Code</th>
                  <th>Nom</th>
                  <th>Tarif/mois</th>
                  <th>Coût total</th>
                  <th>Apprenants</th>
                  <th style="text-align:right">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($filieres as $f): 
                  $stats = $statsFilieres[$f['id']] ?? ['total' => 0, 'inscrits' => 0];
                ?>
                <tr>
                  <td><span class="fil-mono"><?= clean($f['code']) ?></span></td>
                  <td><strong><?= clean($f['nom']) ?></strong></td>
                  <td><?= isset($f['prix_mensuel']) ? money((float)$f['prix_mensuel']) : '—' ?></td>
                  <td><span class="fil-cost"><?= money((float)$f['cout']) ?></span></td>
                  <td>
                    <strong style="color:var(--fl-primary)"><?= $stats['total'] ?></strong>
                    <span style="color:var(--fl-gray);font-size:11px"> (<?= $stats['inscrits'] ?> actifs)</span>
                  </td>
                  <td style="text-align:right">
                    <div style="display:inline-flex;gap:4px">
                      <a href="edit.php?id=<?= $f['id'] ?>" class="fil-item-action edit" title="Modifier">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                        </svg>
                      </a>
                      <a href="delete.php?id=<?= $f['id'] ?>" class="fil-item-action delete"
                         onclick="return confirm('Supprimer la filière <?= clean($f['nom']) ?> ?')"
                         title="Supprimer">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="3 6 5 6 21 6"/><path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                        </svg>
                      </a>
                    </div>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

      <?php endif; ?>
    </div>
  </div>
</div>

<script>
// Toggle vue grille / tableau
document.querySelectorAll('.fil-view-btn').forEach(btn => {
  btn.addEventListener('click', function() {
    const view = this.dataset.view;
    document.querySelectorAll('.fil-view-btn').forEach(b => b.classList.remove('is-active'));
    this.classList.add('is-active');
    
    const grid = document.getElementById('viewGrid');
    const table = document.getElementById('viewTable');
    
    if (view === 'grid') {
      grid.classList.remove('is-hidden');
      table.classList.remove('is-shown');
    } else {
      grid.classList.add('is-hidden');
      table.classList.add('is-shown');
    }
  });
});

// Auto-uppercase sur le code
document.getElementById('code')?.addEventListener('input', function() {
  this.value = this.value.toUpperCase();
});

// Calcul automatique du coût total = durée (mois) × tarif mensuel
function filCalcCout() {
  const duree = parseInt(document.getElementById('duree')?.value || '0', 10);
  const prix  = parseInt(document.getElementById('prix_mensuel')?.value || '0', 10);
  const total = duree * prix;
  const apercu = document.getElementById('cout_apercu');
  if (apercu) apercu.value = total.toLocaleString('fr-FR').replace(/\u202f/g, ' ');
}
document.addEventListener('DOMContentLoaded', filCalcCout);
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
