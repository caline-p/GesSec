<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Nouvelle Attestation';
$activePage = 'attestations';

$db = getDB();

// ── Types de documents disponibles ──────────────────────────────────────
// Le module Attestations ne gère plus que les apprenants IFP-3IA.
$docTypes = [
    'attestation_formation' => 'Attestation de fin de formation',
    'certificat_scolarite'  => 'Certificat de scolarité',
];
// Équivalence avec l'ancien champ `type_document` conservé en base pour
// compatibilité (attestation_fin / certificat_scolarite).
$typeDocumentMap = [
    'attestation_formation' => 'attestation_fin',
    'certificat_scolarite'  => 'certificat_scolarite',
];

// ── Liste des apprenants IFP-3IA ─────────────────────────────────────────
$apprenants = $db->query(
    "SELECT a.id, a.nom, a.prenom, a.matricule, a.date_naissance, a.lieu_naissance, a.niveau,
            f.nom AS filiere_nom
     FROM apprenants a
     LEFT JOIN filieres f ON a.filiere_id = f.id
     WHERE a.statut = 'inscrit'
     ORDER BY a.nom, a.prenom"
)->fetchAll();

// ── Année académique active ──────────────────────────────────────────────
$anneeRow = $db->query(
    "SELECT libelle FROM annees_academiques WHERE statut = 'Active' ORDER BY id DESC LIMIT 1"
)->fetch();
$anneeAcademique = $anneeRow['libelle'] ?? (date('Y') . '-' . (date('Y') + 1));

$errors = [];

// ── Traitement POST ──────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $apprenant_id     = isset($_POST['apprenant_id']) && $_POST['apprenant_id'] !== ''
                        ? (int)$_POST['apprenant_id'] : null;
    $doc_type         = array_key_exists($_POST['doc_type'] ?? '', $docTypes)
                        ? $_POST['doc_type'] : 'attestation_formation';
    $start_date       = trim($_POST['start_date'] ?? '');
    $end_date         = trim($_POST['end_date']   ?? '');
    $signataire_nom   = trim($_POST['signataire_nom']   ?? '');
    $signataire_titre = trim($_POST['signataire_titre'] ?? '');

    if (!$apprenant_id) $errors[] = "Veuillez sélectionner un apprenant dans la liste.";

    // Les dates de formation ne sont utiles que pour l'attestation de fin de
    // formation ; le certificat de scolarité atteste simplement de
    // l'inscription en cours et ne les exige pas.
    if ($doc_type === 'attestation_formation') {
        if (!$start_date) $errors[] = "La date de début de formation est requise.";
        if (!$end_date)   $errors[] = "La date de fin de formation est requise.";
    }

    if (empty($errors)) {
        $s = $db->prepare("SELECT * FROM apprenants WHERE id = ?");
        $s->execute([$apprenant_id]);
        $a = $s->fetch();

        if (!$a) {
            $errors[] = "Apprenant introuvable en base de données.";
        } else {
            $name       = trim($a['nom'] . ' ' . $a['prenom']);
            $numero     = genRef($doc_type === 'certificat_scolarite' ? 'CERT' : 'ATT');
            $typeDoc    = $typeDocumentMap[$doc_type];

            $ins = $db->prepare(
                "INSERT INTO attestation
                    (inscription_id, apprenant_id, numero, genere_par, type_document, numero_document,
                     annee_academique, name, start_date, end_date, signataire_nom, signataire_titre,
                     date_signature, niveau, type)
                 VALUES
                    (0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURDATE(), ?, ?)"
            );
            $ins->execute([
                $apprenant_id, $numero, $_SESSION['user_id'] ?? null, $typeDoc, $numero,
                $anneeAcademique, $name, $start_date ?: null, $end_date ?: null,
                $signataire_nom ?: null, $signataire_titre ?: null, $a['niveau'] ?? null, $doc_type,
            ]);

            setFlash('success', clean($docTypes[$doc_type]) . ' créée avec succès pour ' . htmlspecialchars($name) . ' !');
            header('Location: ' . APP_URL . '/modules/attestations/index.php');
            exit;
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.preview-box {
  background: var(--blue-pale);
  border: 1px solid var(--blue-light);
  border-radius: var(--radius);
  padding: 14px 18px;
  margin-bottom: 20px;
}
.preview-box .preview-title {
  font-size: 12px; font-weight: 700; margin-bottom: 8px; color: var(--blue);
}
.doc-type-choice {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}
.doc-type-option {
  display: flex; flex-direction: column; gap: 4px;
  border: 1.5px solid #E5E7EB;
  border-radius: var(--radius);
  padding: 12px 14px;
  cursor: pointer;
  transition: all .15s;
}
.doc-type-option:hover { border-color: var(--blue); }
.doc-type-option.checked { border-color: var(--blue); background: var(--blue-pale); }
.doc-type-option input { margin-right: 8px; }
.doc-type-option .dt-title { font-weight: 700; font-size: 13px; }
.doc-type-option .dt-sub { font-size: 11px; color: var(--gray-mid); }
</style>

<div style="max-width:860px">

  <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">
    <a href="index.php" class="btn btn-outline btn-sm">&larr; Retour</a>
    <h2 class="page-title" style="margin:0">Nouvelle Attestation</h2>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="flash flash-error" style="display:block">
    <strong>Veuillez corriger les erreurs suivantes :</strong>
    <?php foreach ($errors as $err): ?>
      <div>&bull; <?= clean($err) ?></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header" style="border-left:4px solid var(--blue)">
      <h3 class="card-title" style="margin:0">
        Attestation pour un apprenant IFP-3IA
      </h3>
      <small style="color:var(--gray-mid)">
        Année académique en cours : <strong><?= clean($anneeAcademique) ?></strong>
      </small>
    </div>
    <div class="card-body">
      <form method="POST" id="attestation-form">

        <div class="field" style="margin-bottom:20px">
          <label>Type de document *</label>
          <div class="doc-type-choice" style="margin-top:8px">
            <?php foreach ($docTypes as $key => $label):
                $checked = ($_POST['doc_type'] ?? 'attestation_formation') === $key;
            ?>
            <label class="doc-type-option <?= $checked ? 'checked' : '' ?>" data-doc-type="<?= $key ?>">
              <span>
                <input type="radio" name="doc_type" value="<?= $key ?>" <?= $checked ? 'checked' : '' ?>
                       onchange="onDocTypeChange(this)">
                <span class="dt-title"><?= clean($label) ?></span>
              </span>
              <span class="dt-sub">
                <?= $key === 'attestation_formation'
                      ? 'Délivrée en fin de cursus, avec les dates de formation.'
                      : "Atteste de l'inscription régulière de l'apprenant." ?>
              </span>
            </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="field" style="margin-bottom:20px">
          <label>Sélectionner l'apprenant *</label>
          <select name="apprenant_id" id="apprenant-select" class="form-control"
                  onchange="fillApprenantData(this)">
            <option value="">— Choisir un apprenant inscrit —</option>
            <?php foreach ($apprenants as $a): ?>
            <option value="<?= $a['id'] ?>"
              data-nom="<?= clean($a['nom'] . ' ' . $a['prenom']) ?>"
              data-naissance="<?= clean($a['date_naissance'] ?? '') ?>"
              data-lieu="<?= clean($a['lieu_naissance'] ?? '') ?>"
              data-filiere="<?= clean($a['filiere_nom'] ?? '') ?>"
              data-matricule="<?= clean($a['matricule'] ?? '') ?>"
              <?= (isset($_POST['apprenant_id']) && (int)$_POST['apprenant_id'] === (int)$a['id']) ? 'selected' : '' ?>>
              <?= clean($a['nom'] . ' ' . $a['prenom']) ?> — <?= clean($a['filiere_nom'] ?? 'Sans filière') ?>
              (<?= clean($a['matricule']) ?>)
            </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div id="apprenant-preview" class="preview-box" style="display:none">
          <div class="preview-title">Données récupérées automatiquement</div>
          <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;font-size:12px">
            <div><span style="color:var(--gray-mid)">Nom complet :</span><br>
                 <strong id="prev-nom">—</strong></div>
            <div><span style="color:var(--gray-mid)">Date de naissance :</span><br>
                 <strong id="prev-naissance">—</strong></div>
            <div><span style="color:var(--gray-mid)">Lieu de naissance :</span><br>
                 <strong id="prev-lieu">—</strong></div>
            <div><span style="color:var(--gray-mid)">Filière :</span><br>
                 <strong id="prev-filiere">—</strong></div>
            <div><span style="color:var(--gray-mid)">Matricule :</span><br>
                 <strong id="prev-matricule">—</strong></div>
          </div>
        </div>

        <div id="periode-fields" style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
          <div class="field">
            <label>Date de début de formation <span id="periode-req-1">*</span></label>
            <input type="date" name="start_date" class="form-control"
                   value="<?= clean($_POST['start_date'] ?? '') ?>">
          </div>
          <div class="field">
            <label>Date de fin de formation <span id="periode-req-2">*</span></label>
            <input type="date" name="end_date" class="form-control"
                   value="<?= clean($_POST['end_date'] ?? '') ?>">
          </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px">
          <div class="field">
            <label>Nom du signataire</label>
            <input type="text" name="signataire_nom" class="form-control"
                   placeholder="Ex : Dr. NGUEMA Paul"
                   value="<?= clean($_POST['signataire_nom'] ?? '') ?>">
          </div>
          <div class="field">
            <label>Titre du signataire</label>
            <input type="text" name="signataire_titre" class="form-control"
                   placeholder="Ex : Directeur Général"
                   value="<?= clean($_POST['signataire_titre'] ?? '') ?>">
          </div>
        </div>

        <div style="display:flex;gap:8px;justify-content:flex-end">
          <a href="index.php" class="btn btn-outline">Annuler</a>
          <button type="submit" class="btn btn-primary">Créer le document</button>
        </div>
      </form>
    </div>
  </div>

</div><!-- /max-width -->

<script>
function fillApprenantData(select) {
  const opt = select.options[select.selectedIndex];
  const preview = document.getElementById('apprenant-preview');
  if (!opt || !opt.value) { preview.style.display = 'none'; return; }

  document.getElementById('prev-nom').textContent       = opt.dataset.nom       || '—';
  document.getElementById('prev-naissance').textContent = opt.dataset.naissance || '—';
  document.getElementById('prev-lieu').textContent      = opt.dataset.lieu      || '—';
  document.getElementById('prev-filiere').textContent   = opt.dataset.filiere   || '—';
  document.getElementById('prev-matricule').textContent = opt.dataset.matricule || '—';
  preview.style.display = 'block';
}

function onDocTypeChange(radio) {
  document.querySelectorAll('.doc-type-option').forEach(el => {
    el.classList.toggle('checked', el.dataset.docType === radio.value);
  });
  const isFormation = radio.value === 'attestation_formation';
  document.getElementById('periode-fields').style.display = isFormation ? 'grid' : 'none';
  document.getElementById('periode-req-1').style.display = isFormation ? 'inline' : 'none';
  document.getElementById('periode-req-2').style.display = isFormation ? 'inline' : 'none';
}

document.addEventListener('DOMContentLoaded', function() {
  const sel = document.getElementById('apprenant-select');
  if (sel && sel.value) fillApprenantData(sel);

  const checkedRadio = document.querySelector('input[name="doc_type"]:checked');
  if (checkedRadio) onDocTypeChange(checkedRadio);
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
