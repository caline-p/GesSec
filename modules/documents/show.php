<?php
// modules/documents/show.php — Détails d'un document
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Détails du document';
$activePage = 'documents';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare("
    SELECT d.*, p.nom AS upload_nom, p.prenom AS upload_prenom
    FROM documents d
    LEFT JOIN personnel p ON d.upload_par = p.id
    WHERE d.id = ? AND d.statut != 'supprime'
");
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    die('Document introuvable.');
}

$categories = [
    'courrier'    => '📬 Courrier',
    'formation'   => '📚 Formation',
    'financier'   => '💰 Financier',
    'personnel'   => '👤 Personnel',
    'reunion'     => '🤝 Réunions',
    'attestation' => '📄 Attestations',
    'autre'       => '📁 Autre',
];

$ext = strtolower(pathinfo($doc['chemin_fichier'], PATHINFO_EXTENSION));
$size = (int)($doc['taille_fichier'] ?? 0);
$sizeStr = $size > 1024 ? round($size / 1024, 1) . ' KB' : $size . ' B';
?>
<style>
:root {
  --sh-primary:   #1B3A6B;
  --sh-primary-l: #2E6DB4;
  --sh-green:     #10B981;
  --sh-red:       #EF4444;
  --sh-gray:      #6B7280;
  --sh-gray-l:    #F3F4F6;
}
.sh-page { animation: shFadeIn .35s ease-out; }
@keyframes shFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

.sh-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27,58,107,.2);
}
.sh-hero::before {
  content: "";
  position: absolute; inset: 0;
  background-image: radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
                    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.sh-hero h1 { margin: 0; font-size: 22px; font-weight: 800; position: relative; z-index: 1; }
.sh-hero p { margin: 4px 0 0; font-size: 13px; color: rgba(255,255,255,.75); position: relative; z-index: 1; }

.sh-card {
  background: #fff; border-radius: 12px; border: 1px solid #E5E7EB;
  overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.sh-card-header {
  padding: 14px 20px; border-bottom: 1px solid #F3F4F6;
  background: #F9FAFB; display: flex; align-items: center; justify-content: space-between;
  flex-wrap: wrap; gap: 10px;
}
.sh-card-title { font-size: 14px; font-weight: 700; color: #1F2937; margin: 0; }
.sh-card-body { padding: 24px; }

.sh-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; }
@media (max-width: 1024px) { .sh-grid { grid-template-columns: 1fr; } }

.sh-info-item { margin-bottom: 16px; }
.sh-info-label {
  font-size: 11px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .04em; color: var(--sh-gray); margin-bottom: 4px;
}
.sh-info-value {
  font-size: 14px; color: #1F2937; font-weight: 500;
}

.sh-badge {
  display: inline-flex; align-items: center; gap: 3px;
  padding: 3px 9px; border-radius: 12px;
  font-size: 10.5px; font-weight: 700; letter-spacing: .02em;
}
.sh-badge-blue { background: #DBEAFE; color: #1E40AF; }

.sh-file-icon {
  width: 64px; height: 64px;
  display: flex; align-items: center; justify-content: center;
  border-radius: 12px; font-size: 28px;
  margin-bottom: 16px;
}
.sh-file-pdf { background: #FEE2E2; color: var(--sh-red); }

.sh-actions { display: flex; gap: 10px; margin-top: 24px; flex-wrap: wrap; }
.sh-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 7px;
  padding: 10px 18px; border: 1.5px solid #E5E7EB; background: #fff;
  color: #1F2937; border-radius: 9px; font-size: 13px; font-weight: 600;
  text-decoration: none; cursor: pointer; font-family: inherit; transition: all .18s;
}
.sh-btn:hover { background: #F9FAFB; border-color: #D1D5DB; }
.sh-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent; color: #fff;
}
.sh-btn-danger { background: #FEF2F2; border-color: var(--sh-red); color: var(--sh-red); }
.sh-btn-danger:hover { background: var(--sh-red); color: #fff; }

@media (max-width: 768px) {
  .sh-card-body { padding: 18px; }
}
</style>

<div class="sh-page">
  <div class="sh-hero">
    <h1>📄 Détails du document</h1>
    <p>Informations complètes et actions disponibles.</p>
  </div>

  <div class="sh-card">
    <div class="sh-card-header">
      <h2 class="sh-card-title"><?= clean($doc['titre']) ?></h2>
      <span class="sh-badge sh-badge-blue"><?= $categories[$doc['categorie']] ?? $doc['categorie'] ?></span>
    </div>
    <div class="sh-card-body">
      <div class="sh-grid">
        <!-- Colonne gauche : fichier et actions -->
        <div>
          <div class="sh-file-icon sh-file-pdf">📄</div>
          <div class="sh-actions">
            <a href="download.php?id=<?= (int)$doc['id'] ?>" class="sh-btn sh-btn-primary">
              ⬇ Télécharger
            </a>
            <a href="index.php" class="sh-btn">← Retour</a>
          </div>
          <form method="POST" action="delete.php" style="margin-top:10px">
            <?= csrfInput() ?>
            <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
            <button type="submit" class="sh-btn sh-btn-danger" onclick="return confirm('Supprimer ce document ?')">
              🗑 Supprimer
            </button>
          </form>
        </div>

        <!-- Colonne droite : métadonnées -->
        <div>
          <div class="sh-info-item">
            <div class="sh-info-label">Titre</div>
            <div class="sh-info-value"><?= clean($doc['titre']) ?></div>
          </div>
          <div class="sh-info-item">
            <div class="sh-info-label">Catégorie</div>
            <div class="sh-info-value"><?= $categories[$doc['categorie']] ?? $doc['categorie'] ?></div>
          </div>
          <div class="sh-info-item">
            <div class="sh-info-label">Type de fichier</div>
            <div class="sh-info-value"> <?= strtoupper($doc['type_fichier'] ?? $ext) ?> </div>
          </div>
          <div class="sh-info-item">
            <div class="sh-info-label">Taille</div>
            <div class="sh-info-value"><?= $sizeStr ?></div>
          </div>
          <div class="sh-info-item">
            <div class="sh-info-label">Date du document</div>
            <div class="sh-info-value"><?= dateFR($doc['date_document']) ?></div>
          </div>
          <div class="sh-info-item">
            <div class="sh-info-label">Date d'archivage</div>
            <div class="sh-info-value"><?= dateFR($doc['date_archivage']) ?></div>
          </div>
          <div class="sh-info-item">
            <div class="sh-info-label">Uploadé par</div>
            <div class="sh-info-value">
              <?= clean(($doc['upload_prenom'] ?? '') . ' ' . ($doc['upload_nom'] ?? '')) ?: '—' ?>
            </div>
          </div>
          <?php if (!empty($doc['tags'])): ?>
            <div class="sh-info-item">
              <div class="sh-info-label">Tags</div>
              <div class="sh-info-value">
                <?php foreach (explode(',', $doc['tags']) as $tag): ?>
                  <span class="sh-badge sh-badge-blue" style="font-size:9px;padding:1px 6px"><?= clean(trim($tag)) ?></span>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
          <?php if (!empty($doc['description'])): ?>
            <div class="sh-info-item">
              <div class="sh-info-label">Description</div>
              <div class="sh-info-value"><?= nl2br(clean($doc['description'])) ?></div>
            </div>
          <?php endif; ?>
          <?php if (!empty($doc['reference_externe'])): ?>
            <div class="sh-info-item">
              <div class="sh-info-label">Référence externe</div>
              <div class="sh-info-value"><?= clean($doc['reference_externe']) ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>