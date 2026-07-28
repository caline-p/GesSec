<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Documents';
$activePage = 'documents';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$user = currentUser();

// ── Paramètres de recherche/filtrage ──────────────────────
$search    = trim($_GET['q'] ?? '');
$filtCat   = $_GET['categorie'] ?? '';
$filtStat  = $_GET['statut'] ?? 'actif';
$perPage   = 15;
$page      = max(1, (int)($_GET['page'] ?? 1));
$offset    = ($page - 1) * $perPage;

// ── Construction de la requête ────────────────────────────
$where  = ["d.statut != 'supprime'"];
$params = [];

if ($search) {
    $where[] = "(d.titre LIKE ? OR d.tags LIKE ? OR d.description LIKE ?)";
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($filtCat) {
    $where[] = "d.categorie = ?";
    $params[] = $filtCat;
}
if ($filtStat) {
    $where[] = "d.statut = ?";
    $params[] = $filtStat;
}

$whereClause = implode(' AND ', $where);

// ── Comptage total ────────────────────────────────────────
$totalStmt = $db->prepare("SELECT COUNT(*) FROM documents d WHERE $whereClause");
$totalStmt->execute($params);
$total = (int)$totalStmt->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));

// ── Récupération des documents ──────────────────────────
$stmt = $db->prepare("
    SELECT d.*, p.nom AS upload_nom, p.prenom AS upload_prenom
    FROM documents d
    LEFT JOIN personnel p ON d.upload_par = p.id
    WHERE $whereClause
    ORDER BY d.date_archivage DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$documents = $stmt->fetchAll();

// ── Statistiques ──────────────────────────────────────────
$stats = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(categorie='courrier')   AS courrier,
        SUM(categorie='formation')  AS formation,
        SUM(categorie='financier')  AS financier,
        SUM(categorie='personnel')  AS personnel,
        SUM(categorie='reunion')    AS reunion,
        SUM(categorie='attestation') AS attestation
    FROM documents
    WHERE statut != 'supprime'
")->fetch(PDO::FETCH_ASSOC);

// ── Catégories disponibles ────────────────────────────────
$categories = [
    'courrier'    => '📬 Courrier',
    'formation'   => '📚 Formation',
    'financier'   => '💰 Financier',
    'personnel'   => '👤 Personnel',
    'reunion'     => '🤝 Réunions',
    'attestation' => '📄 Attestations',
    'autre'       => '📁 Autre',
];
?>
<style>
:root {
  --doc-primary:   #1B3A6B;
  --doc-primary-l: #2E6DB4;
  --doc-green:     #10B981;
  --doc-orange:    #F59E0B;
  --doc-red:       #EF4444;
  --doc-purple:    #8B5CF6;
  --doc-gray:      #6B7280;
  --doc-gray-l:    #F3F4F6;
}
.doc-page { animation: docFadeIn .35s ease-out; }
@keyframes docFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

/* ── Hero ── */
.doc-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27,58,107,.2);
}
.doc-hero::before {
  content: "";
  position: absolute; inset: 0;
  background-image: radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
                    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.doc-hero::after {
  content: "";
  position: absolute; right: -50px; top: -50px;
  width: 240px; height: 240px;
  border-radius: 50%;
  background: rgba(255,255,255,.04);
  pointer-events: none;
}
.doc-hero-content { position: relative; z-index: 1; display: flex; align-items: center; justify-content: space-between; gap: 24px; flex-wrap: wrap; }
.doc-hero-text h1 { margin: 0 0 4px; font-size: 22px; font-weight: 800; display: flex; align-items: center; gap: 10px; }
.doc-hero-text p { margin: 0; font-size: 13px; color: rgba(255,255,255,.75); max-width: 520px; }
.doc-hero-stats { display: flex; gap: 10px; flex-wrap: wrap; }
.doc-hero-stat { text-align: center; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15); padding: 8px 14px; border-radius: 10px; min-width: 80px; }
.doc-hero-stat-value { font-size: 18px; font-weight: 800; line-height: 1; }
.doc-hero-stat-label { font-size: 10px; color: rgba(255,255,255,.75); margin-top: 3px; text-transform: uppercase; letter-spacing: .04em; }

/* ── Toolbar ── */
.doc-toolbar {
  display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 12px;
  padding: 14px 20px;
  border-bottom: 1px solid #F3F4F6;
  background: #F9FAFB;
  border-radius: 12px;
  border: 1px solid #E5E7EB;
  margin-bottom: 16px;
}
.doc-toolbar-left { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
.doc-search-wrap { position: relative; display: flex; align-items: center; }
.doc-search-wrap svg { position: absolute; left: 8px; color: var(--doc-gray); opacity: .5; }
.doc-search-input {
  width: 240px; padding: 7px 12px 7px 32px;
  border: 1.5px solid #E5E7EB; border-radius: 9px;
  font-size: 13px; font-family: inherit; color: #1F2937;
  transition: all .18s;
}
.doc-search-input:focus { outline: none; border-color: var(--doc-primary-l); box-shadow: 0 0 0 3px rgba(46,109,180,.12); }
.doc-select {
  padding: 7px 12px; border: 1.5px solid #E5E7EB; border-radius: 9px;
  font-size: 13px; font-family: inherit; color: #1F2937; background: #fff; cursor: pointer;
  transition: all .18s; min-width: 130px;
}
.doc-select:focus { outline: none; border-color: var(--doc-primary-l); box-shadow: 0 0 0 3px rgba(46,109,180,.12); }
.doc-toolbar-right { display: flex; align-items: center; gap: 8px; }

/* ── Cards ── */
.doc-card { background: #fff; border-radius: 12px; border: 1px solid #E5E7EB; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
.doc-card-header { padding: 14px 20px; border-bottom: 1px solid #F3F4F6; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; background: #F9FAFB; }
.doc-card-title { display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 700; color: #1F2937; margin: 0; }
.doc-card-count { font-size: 12px; color: var(--doc-gray); }
.doc-card-count strong { color: #1F2937; font-weight: 700; }

/* ── Tabs ── */
.doc-tabs { display: flex; gap: 4px; flex-wrap: wrap; background: #F3F4F6; padding: 4px; border-radius: 9px; margin: 0 16px 14px; }
.doc-tab { padding: 6px 12px; border-radius: 6px; text-decoration: none; color: var(--doc-gray); font-size: 12px; font-weight: 600; background: transparent; transition: all .15s; display: inline-flex; align-items: center; gap: 5px; }
.doc-tab:hover { color: #1F2937; background: #fff; }
.doc-tab.is-active { background: #fff; color: var(--doc-primary); box-shadow: 0 1px 3px rgba(0,0,0,.1); }

/* ── Table ── */
.doc-table-wrap { overflow-x: auto; }
.doc-table { width: 100%; border-collapse: collapse; table-layout: auto; }
.doc-table thead th {
  text-align: left; padding: 11px 16px; font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .04em; color: var(--doc-gray);
  background: #F9FAFB; border-bottom: 1px solid #E5E7EB; white-space: nowrap;
}
.doc-table tbody tr { border-bottom: 1px solid #F3F4F6; transition: background .12s; }
.doc-table tbody tr:hover { background: #FAFBFC; }
.doc-table td { padding: 12px 16px; font-size: 13px; color: #1F2937; vertical-align: middle; }
.doc-actions-cell { width: 130px !important; min-width: 130px !important; max-width: 140px !important; text-align: right !important; white-space: nowrap !important; padding: 8px 16px !important; }
.doc-actions { display: inline-flex; gap: 4px; align-items: center; justify-content: flex-end; flex-wrap: nowrap; }
.doc-action-form { display: inline-flex !important; margin: 0 !important; padding: 0 !important; line-height: 0; }

/* ── Badges ── */
.doc-badge { display: inline-flex; align-items: center; gap: 3px; padding: 3px 9px; border-radius: 12px; font-size: 10.5px; font-weight: 700; letter-spacing: .02em; }
.doc-badge-blue   { background: #DBEAFE; color: #1E40AF; }
.doc-badge-green  { background: #DCFCE7; color: #166534; }
.doc-badge-red    { background: #FECACA; color: #991B1B; }
.doc-badge-orange { background: #FED7AA; color: #9A3412; }
.doc-badge-purple { background: #E9D5FF; color: #6B21A8; }
.doc-badge-gray   { background: #F3F4F6; color: #4B5563; }

/* ── Icon buttons ── */
.doc-icon-btn {
  width: 30px !important; min-width: 30px !important; max-width: 30px !important;
  height: 30px !important; min-height: 30px !important;
  display: inline-flex; align-items: center; justify-content: center;
  border: 1.5px solid #E5E7EB; background: #fff; border-radius: 7px;
  cursor: pointer; transition: all .15s; text-decoration: none;
  color: #6B7280; padding: 0; font: inherit; line-height: 0; flex-shrink: 0;
}
.doc-icon-btn:hover { transform: translateY(-1px); box-shadow: 0 2px 6px rgba(0,0,0,.08); }
.doc-icon-btn.view:hover  { border-color: var(--doc-primary-l); color: var(--doc-primary-l); }
.doc-icon-btn.download:hover { border-color: var(--doc-green); color: var(--doc-green); }
.doc-icon-btn.delete:hover { border-color: var(--doc-red); color: var(--doc-red); background: #FEF2F2; }
.doc-icon-btn svg { width: 14px !important; height: 14px !important; flex-shrink: 0; display: block; }

/* ── File type icons ── */
.doc-file-icon {
  width: 36px; height: 36px;
  display: flex; align-items: center; justify-content: center;
  border-radius: 8px;
  font-size: 16px;
  flex-shrink: 0;
}
.doc-file-pdf    { background: #FEE2E2; color: var(--doc-red); }
.doc-file-image  { background: #DBEAFE; color: var(--doc-primary-l); }
.doc-file-word   { background: #DCFCE7; color: var(--doc-green); }
.doc-file-excel  { background: #DCFCE7; color: var(--doc-green); }
.doc-file-archive{ background: #E9D5FF; color: var(--doc-purple); }
.doc-file-other  { background: #F3F4F6; color: var(--doc-gray); }

/* ── Empty state ── */
.doc-empty { padding: 50px 20px; text-align: center; color: var(--doc-gray); }
.doc-empty h3 { margin: 0 0 6px; font-size: 15px; color: #1F2937; }
.doc-empty p { margin: 0 0 16px; font-size: 13px; }

/* ── Pagination ── */
.doc-pagination { display: flex; gap: 4px; justify-content: center; margin-top: 18px; flex-wrap: wrap; }
.doc-page-link {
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
.doc-page-link:hover { border-color: var(--doc-primary-l); color: var(--doc-primary-l); }
.doc-page-link.active {
  background: linear-gradient(135deg, #1B3A6B, #2E6DB4);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 2px 6px rgba(27,58,107,.3);
}

/* ── Responsive ── */
@media (max-width: 768px) {
  .doc-hero-stats { width: 100%; justify-content: space-between; }
  .doc-hero-stat { flex: 1; min-width: 0; padding: 8px 6px; }
  .doc-toolbar { flex-direction: column; align-items: stretch; }
  .doc-table thead { display: none; }
  .doc-table tbody tr { display: block; padding: 10px; border-bottom: 1px solid #E5E7EB; }
  .doc-table td { display: flex; justify-content: space-between; padding: 5px 0; border: none; gap: 10px; }
  .doc-actions { justify-content: flex-end; }
  .doc-actions-cell { width: 100% !important; min-width: 0 !important; max-width: 100% !important; }
}
</style>

<div class="doc-page">
  <!-- ── HERO ── -->
  <div class="doc-hero">
    <div class="doc-hero-content">
      <div class="doc-hero-text">
        <h1>📁 Archivage numérique</h1>
        <p>Gérez, recherchez et archivez tous les documents de votre centre.</p>
      </div>
      <div class="doc-hero-stats">
        <div class="doc-hero-stat"><div class="doc-hero-stat-value"><?= (int)$stats['total'] ?></div><div class="doc-hero-stat-label">Total</div></div>
        <div class="doc-hero-stat"><div class="doc-hero-stat-value"><?= (int)$stats['courrier'] ?></div><div class="doc-hero-stat-label">Courrier</div></div>
        <div class="doc-hero-stat"><div class="doc-hero-stat-value"><?= (int)$stats['formation'] ?></div><div class="doc-hero-stat-label">Formation</div></div>
        <div class="doc-hero-stat"><div class="doc-hero-stat-value"><?= (int)$stats['financier'] ?></div><div class="doc-hero-stat-label">Financier</div></div>
      </div>
    </div>
  </div>

  <!-- ── TOOLBAR ── -->
  <div class="doc-toolbar">
    <div class="doc-toolbar-left">
      <div class="doc-search-wrap">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"/>
          <line x1="21" y1="21" x2="16.65" y2="16.65"/>
        </svg>
        <form method="GET" style="display:flex">
          <input type="text" name="q" class="doc-search-input" placeholder="Rechercher un document…" value="<?= clean($search) ?>">
          <?php if ($filtCat): ?><input type="hidden" name="categorie" value="<?= clean($filtCat) ?>"><?php endif; ?>
          <?php if ($filtStat): ?><input type="hidden" name="statut" value="<?= clean($filtStat) ?>"><?php endif; ?>
        </form>
      </div>
      <select name="categorie" class="doc-select" onchange="filterDocs(this.value)">
        <option value="">Toutes catégories</option>
        <?php foreach ($categories as $val => $lbl): ?>
          <option value="<?= $val ?>" <?= $filtCat === $val ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="doc-toolbar-right">
      <a href="upload.php" class="doc-icon-btn view" title="Uploader un document">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="12" y1="5" x2="12" y2="19"/>
          <line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
      </a>
    </div>
  </div>

  <!-- ── TABS ── -->
  <div class="doc-tabs">
    <?php
    $buildUrl = function($cat = '', $q = '') use ($filtStat) {
        $params = [];
        if ($cat) $params['categorie'] = $cat;
        if ($q) $params['q'] = $q;
        if ($filtStat) $params['statut'] = $filtStat;
        return '?' . http_build_query($params);
    };
    ?>
    <a href="?statut=actif" class="doc-tab <?= $filtStat === 'actif' ? 'is-active' : '' ?>">📂 Tous</a>
    <a href="?statut=archive" class="doc-tab <?= $filtStat === 'archive' ? 'is-active' : '' ?>">📦 Archivés</a>
  </div>

  <!-- ── TABLEAU ── -->
  <div class="doc-card">
    <div class="doc-card-header">
      <h2 class="doc-card-title">Documents (<?= $total ?>)</h2>
      <span class="doc-card-count"><strong><?= $total ?></strong> document(s)</span>
    </div>

    <?php if (empty($documents)): ?>
      <div class="doc-empty">
        <h3>Aucun document</h3>
        <p>Commencez par uploader votre premier document.</p>
        <a href="upload.php" class="doc-icon-btn view">Uploader</a>
      </div>
    <?php else: ?>
    <div class="doc-table-wrap">
      <table class="doc-table">
        <thead>
          <tr>
            <th>Fichier</th>
            <th>Titre</th>
            <th>Catégorie</th>
            <th>Tags</th>
            <th>Date</th>
            <th>Taille</th>
            <th style="text-align:right">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php
        $fileIcons = [
            'pdf'  => ['doc-file-pdf', '📄'],
            'jpg'  => ['doc-file-image', '🖼'],
            'jpeg' => ['doc-file-image', '🖼'],
            'png'  => ['doc-file-image', '🖼'],
            'gif'  => ['doc-file-image', '🖼'],
            'doc'  => ['doc-file-word', '📝'],
            'docx' => ['doc-file-word', '📝'],
            'xls'  => ['doc-file-excel', '📊'],
            'xlsx' => ['doc-file-excel', '📊'],
            'zip'  => ['doc-file-archive', '🗜'],
            'rar'  => ['doc-file-archive', '🗜'],
            '7z'   => ['doc-file-archive', '🗜'],
        ];
        foreach ($documents as $d):
            $ext = strtolower(pathinfo($d['chemin_fichier'], PATHINFO_EXTENSION));
            $iconClass = $fileIcons[$ext][0] ?? 'doc-file-other';
            $iconEmoji = $fileIcons[$ext][1] ?? '📎';
            $size = (int)($d['taille_fichier'] ?? 0);
            $sizeStr = $size > 1024 ? round($size / 1024, 1) . ' KB' : $size . ' B';
        ?>
        <tr>
          <td data-label="Fichier">
            <div class="doc-file-icon <?= $iconClass ?>"><?= $iconEmoji ?></div>
          </td>
          <td data-label="Titre">
            <strong><?= clean($d['titre']) ?></strong>
            <?php if (!empty($d['description'])): ?>
              <div style="font-size:11px;color:var(--doc-gray);margin-top:2px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                <?= clean(mb_strimwidth($d['description'], 0, 50, '…')) ?>
              </div>
            <?php endif; ?>
          </td>
          <td data-label="Catégorie">
            <span class="doc-badge doc-badge-blue"><?= $categories[$d['categorie']] ?? $d['categorie'] ?></span>
          </td>
          <td data-label="Tags">
            <?php if (!empty($d['tags'])): ?>
              <?php foreach (explode(',', $d['tags']) as $tag): ?>
                <span class="doc-badge doc-badge-gray" style="font-size:9px;padding:1px 6px"><?= clean(trim($tag)) ?></span>
              <?php endforeach; ?>
            <?php else: ?>
              <span style="color:var(--doc-gray)">—</span>
            <?php endif; ?>
          </td>
          <td data-label="Date">
            <?= dateFR($d['date_document'] ?? $d['date_archivage']) ?>
          </td>
          <td data-label="Taille">
            <?= $sizeStr ?>
          </td>
          <td data-label="Actions" class="doc-actions-cell">
            <div class="doc-actions">
              <a href="download.php?id=<?= (int)$d['id'] ?>" class="doc-icon-btn download" title="Télécharger">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                  <polyline points="7 10 12 15 17 10"/>
                  <line x1="12" y1="15" x2="12" y2="3"/>
                </svg>
              </a>
              <a href="show.php?id=<?= (int)$d['id'] ?>" class="doc-icon-btn view" title="Détails">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                  <circle cx="12" cy="12" r="3"/>
                </svg>
              </a>
              <form method="POST" action="delete.php" class="doc-action-form">
                <?= csrfInput() ?>
                <input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
                <button type="submit" class="doc-icon-btn delete" onclick="return confirm('Supprimer ce document ?')" title="Supprimer">
                  <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6l-2 14a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L5 6"/>
                    <path d="M10 11v6M14 11v6"/>
                    <path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>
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

  <!-- ── PAGINATION ── -->
  <?php if ($pages > 1): ?>
    <div class="doc-pagination">
      <?php if ($page > 1): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>" class="doc-page-link">‹</a>
      <?php endif; ?>
      <?php
      $start = max(1, $page - 2);
      $end   = min($pages, $page + 2);
      if ($start > 1) {
          echo '<a class="doc-page-link" href="?' . http_build_query(array_merge($_GET, ['page' => 1])) . '">1</a>';
          if ($start > 2) echo '<span class="doc-page-link" style="border:none;background:none">…</span>';
      }
      for ($i = $start; $i <= $end; $i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"
           class="doc-page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
      <?php endfor;
      if ($end < $pages) {
          if ($end < $pages - 1) echo '<span class="doc-page-link" style="border:none;background:none">…</span>';
          echo '<a class="doc-page-link" href="?' . http_build_query(array_merge($_GET, ['page' => $pages])) . '">' . $pages . '</a>';
      }
      ?>
      <?php if ($page < $pages): ?>
        <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>" class="doc-page-link">›</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</div>

<script>
function filterDocs(cat) {
    const url = new URL(window.location);
    if (cat) url.searchParams.set('categorie', cat);
    else url.searchParams.delete('categorie');
    window.location = url.toString();
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>