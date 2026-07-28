<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Uploader un document';
$activePage = 'documents';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$user = currentUser();
$errors = [];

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

// ── Traitement de l'upload ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();

    $titre       = trim($_POST['titre'] ?? '');
    $categorie   = $_POST['categorie'] ?? 'autre';
    $tags        = trim($_POST['tags'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $dateDoc     = $_POST['date_document'] ?: date('Y-m-d');

    if (!$titre) {
        $errors[] = "Le titre est obligatoire.";
    }

    if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Aucun fichier sélectionné ou erreur d'upload.";
    } else {
        $fichier = $_FILES['fichier'];
        $tailleMax = 10 * 1024 * 1024; // 10 Mo
        $typesAutorises = [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
            'jpg', 'jpeg', 'png', 'gif', 'zip', 'rar', '7z', 'txt'
        ];

        $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        $taille = $fichier['size'];

        if ($taille > $tailleMax) {
            $errors[] = "Le fichier est trop volumineux (max 10 Mo).";
        }
        if (!in_array($ext, $typesAutorises)) {
            $errors[] = "Type de fichier non autorisé : .$ext";
        }

        // Vérification MIME
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fichier['tmp_name']);
        finfo_close($finfo);

        if (empty($errors)) {
            // Création du répertoire de catégorie
            $uploadDir = __DIR__ . '/../../uploads/documents/' . $categorie;
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            // Génération d'un nom de fichier unique
            $uuid = bin2hex(random_bytes(8));
            $nomFichier = $uuid . '.' . $ext;
            $cheminComplet = $uploadDir . '/' . $nomFichier;
            $cheminRelatif = 'uploads/documents/' . $categorie . '/' . $nomFichier;

            if (move_uploaded_file($fichier['tmp_name'], $cheminComplet)) {
                // Enregistrement en base de données
                // Note : upload_par peut être null si l'utilisateur n'existe pas dans la table personnelle
                $uploadPar = $user['id'] ?? null;
                $db->prepare("
                    INSERT INTO documents
                        (titre, categorie, type_fichier, taille_fichier, chemin_fichier,
                         mime_type, date_document, tags, description, upload_par)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ")->execute([
                    $titre, $categorie, $ext, $taille, $cheminRelatif,
                    $mime, $dateDoc, $tags, $description, $uploadPar
                ]);

                setFlash('success', "Document '$titre' uploadé avec succès.");
                header('Location: index.php');
                exit;
            } else {
                $errors[] = "Erreur lors de l'enregistrement du fichier sur le serveur.";
            }
        }
    }
}
?>
<style>
:root {
  --up-primary:   #1B3A6B;
  --up-primary-l: #2E6DB4;
  --up-green:     #10B981;
  --up-red:       #EF4444;
  --up-gray:      #6B7280;
  --up-gray-l:    #F3F4F6;
}
.up-page { animation: upFadeIn .35s ease-out; }
@keyframes upFadeIn { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }

.up-hero {
  position: relative;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 50%, #4F46E5 100%);
  border-radius: 16px;
  padding: 24px 28px;
  margin-bottom: 22px;
  color: #fff;
  overflow: hidden;
  box-shadow: 0 6px 28px rgba(27,58,107,.2);
}
.up-hero::before {
  content: "";
  position: absolute; inset: 0;
  background-image: radial-gradient(circle at 85% 20%, rgba(255,255,255,.15) 0%, transparent 50%),
                    radial-gradient(circle at 15% 80%, rgba(79,70,229,.4) 0%, transparent 50%);
}
.up-hero h1 { margin: 0; font-size: 22px; font-weight: 800; position: relative; z-index: 1; }
.up-hero p { margin: 4px 0 0; font-size: 13px; color: rgba(255,255,255,.75); position: relative; z-index: 1; }

.up-card {
  background: #fff; border-radius: 12px; border: 1px solid #E5E7EB;
  overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04);
}
.up-card-header {
  padding: 14px 20px; border-bottom: 1px solid #F3F4F6;
  background: #F9FAFB;
}
.up-card-title { font-size: 14px; font-weight: 700; color: #1F2937; margin: 0; }
.up-card-body { padding: 24px; }

.up-form-group { margin-bottom: 18px; }
.up-label {
  display: flex; align-items: center; font-size: 12px; font-weight: 600;
  color: #1F2937; margin-bottom: 6px;
}
.up-label .req { color: var(--up-red); }
.up-input, .up-select, .up-textarea {
  width: 100%; padding: 10px 12px; border: 1.5px solid #E5E7EB;
  border-radius: 9px; font-size: 13px; font-family: inherit;
  color: #1F2937; background: #fff; transition: all .18s;
}
.up-input:focus, .up-select:focus, .up-textarea:focus {
  outline: none; border-color: var(--up-primary-l);
  box-shadow: 0 0 0 4px rgba(46,109,180,.12);
}
.up-textarea { resize: vertical; min-height: 80px; }

/* ── Upload zone ── */
.up-dropzone {
  border: 2px dashed #D1D5DB;
  border-radius: 10px;
  padding: 30px;
  text-align: center;
  background: #FAFBFC;
  cursor: pointer;
  transition: all .18s;
  margin-bottom: 18px;
}
.up-dropzone:hover {
  border-color: var(--up-primary-l);
  background: #EBF3FB;
}
.up-dropzone.dragover {
  border-color: var(--up-primary);
  background: #EBF3FB;
  transform: scale(1.01);
}
.up-dropzone-input {
  display: none;
}
.up-dropzone-label {
  display: flex; flex-direction: column; align-items: center; gap: 8px;
  color: var(--up-gray); font-size: 13px;
}
.up-dropzone-label svg { width: 32px; height: 32px; opacity: .5; }
.up-dropzone-label .up-file-name {
  font-size: 12px; color: var(--up-primary); font-weight: 600;
  margin-top: 4px;
}

.up-errors {
  padding: 12px 16px; margin-bottom: 18px;
  background: #FFF1F1; border: 1px solid #FECACA;
  border-radius: 8px; color: #991B1B; font-size: 12px;
}
.up-errors ul { margin: 6px 0 0; margin-left: 18px; }

.up-form-actions { display: flex; gap: 10px; padding-top: 14px; border-top: 1px solid #F3F4F6; margin-top: 16px; }
.up-btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 7px;
  padding: 10px 18px; border: 1.5px solid #E5E7EB; background: #fff;
  color: #1F2937; border-radius: 9px; font-size: 13px; font-weight: 600;
  text-decoration: none; cursor: pointer; font-family: inherit; transition: all .18s;
}
.up-btn:hover { background: #F9FAFB; border-color: #D1D5DB; }
.up-btn-primary {
  background: linear-gradient(90deg, #1B3A6B, #2E6DB4);
  border-color: transparent; color: #fff;
  box-shadow: 0 2px 8px rgba(27,58,107,.25);
}
.up-btn-primary:hover { box-shadow: 0 3px 12px rgba(27,58,107,.35); }

@media (max-width: 768px) {
  .up-card-body { padding: 18px; }
}
</style>

<div class="up-page">
  <div class="up-hero">
    <h1>📤 Uploader un document</h1>
    <p>Ajoutez un nouveau document à l'archive numérique.</p>
  </div>

  <div class="up-card">
    <div class="up-card-header">
      <h2 class="up-card-title">Nouveau document</h2>
    </div>
    <div class="up-card-body">
      <?php if ($errors): ?>
        <div class="up-errors">
          <strong><?= count($errors) ?> erreur(s)</strong>
          <ul>
            <?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" enctype="multipart/form-data">
        <?= csrfInput() ?>

        <!-- Zone de drop -->
        <label class="up-dropzone" id="dropzone">
          <input type="file" name="fichier" class="up-dropzone-input" id="fileInput" required>
          <span class="up-dropzone-label">
            <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
              <polyline points="7 10 12 15 17 10"/>
              <line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
            Cliquez pour sélectionner un fichier
            <span class="up-file-name" id="fileName" style="display:none"></span>
          </span>
        </label>

        <div class="up-form-group">
          <label class="up-label">Titre <span class="req">*</span></label>
          <input type="text" name="titre" class="up-input" placeholder="Nom du document" required>
        </div>

        <div class="up-form-group">
          <label class="up-label">Catégorie</label>
          <select name="categorie" class="up-select">
            <?php foreach ($categories as $val => $lbl): ?>
              <option value="<?= $val ?>"><?= $lbl ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="up-form-group">
          <label class="up-label">Date du document</label>
          <input type="date" name="date_document" class="up-input" value="<?= date('Y-m-d') ?>">
        </div>

        <div class="up-form-group">
          <label class="up-label">Tags</label>
          <input type="text" name="tags" class="up-input" placeholder="Séparés par des virgules (ex: budget, 2024)">
        </div>

        <div class="up-form-group">
          <label class="up-label">Description</label>
          <textarea name="description" class="up-textarea" placeholder="Description du document..."></textarea>
        </div>

        <div class="up-form-actions">
          <button type="submit" class="up-btn up-btn-primary">Uploader</button>
          <a href="index.php" class="up-btn">Annuler</a>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
const dropzone = document.getElementById('dropzone');
const fileInput = document.getElementById('fileInput');
const fileName = document.getElementById('fileName');

dropzone.addEventListener('click', () => fileInput.click());

dropzone.addEventListener('dragover', (e) => {
    e.preventDefault();
    dropzone.classList.add('dragover');
});

dropzone.addEventListener('dragleave', () => {
    dropzone.classList.remove('dragover');
});

dropzone.addEventListener('drop', (e) => {
    e.preventDefault();
    dropzone.classList.remove('dragover');
    if (e.dataTransfer.files.length > 0) {
        fileInput.files = e.dataTransfer.files;
    }
});

fileInput.addEventListener('change', () => {
    if (fileInput.files.length > 0) {
        fileName.textContent = fileInput.files[0].name;
        fileName.style.display = 'block';
    }
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>