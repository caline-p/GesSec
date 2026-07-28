<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Modifier Attestation';
$activePage = 'attestations';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$docTypes = [
    'attestation_formation' => 'Attestation de fin de formation',
    'certificat_scolarite'  => 'Certificat de scolarité',
];
$typeDocumentMap = [
    'attestation_formation' => 'attestation_fin',
    'certificat_scolarite'  => 'certificat_scolarite',
];

if (!$id) {
    setFlash('error', 'Attestation non trouvée.');
    header('Location: ' . APP_URL . '/modules/attestations/index.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM attestation WHERE id=?");
$stmt->execute([$id]);
$att = $stmt->fetch();
if (!$att) {
    setFlash('error', 'Attestation non trouvée.');
    header('Location: ' . APP_URL . '/modules/attestations/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name             = trim($_POST['name'] ?? '');
    $start_date       = trim($_POST['start_date'] ?? '');
    $end_date         = trim($_POST['end_date'] ?? '');
    $signataire_nom   = trim($_POST['signataire_nom'] ?? '');
    $signataire_titre = trim($_POST['signataire_titre'] ?? '');
    $doc_type         = array_key_exists($_POST['doc_type'] ?? '', $docTypes)
                        ? $_POST['doc_type'] : 'attestation_formation';

    if (!$name) $errors[] = "Le nom est requis.";
    if ($doc_type === 'attestation_formation') {
        if (!$start_date) $errors[] = "La date de début de formation est requise.";
        if (!$end_date)   $errors[] = "La date de fin de formation est requise.";
    }

    if (empty($errors)) {
        $stmt = $db->prepare(
            "UPDATE attestation
             SET name=?, start_date=?, end_date=?, signataire_nom=?, signataire_titre=?, type=?, type_document=?
             WHERE id=?"
        );
        $stmt->execute([
            $name,
            $start_date ?: null,
            $end_date ?: null,
            $signataire_nom ?: null,
            $signataire_titre ?: null,
            $doc_type,
            $typeDocumentMap[$doc_type],
            $id
        ]);

        setFlash('success', 'Attestation mise à jour avec succès !');
        header('Location: ' . APP_URL . '/modules/attestations/index.php');
        exit;
    } else {
        $att = array_merge($att, [
            'name' => $name,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'signataire_nom' => $signataire_nom,
            'signataire_titre' => $signataire_titre,
            'type' => $doc_type,
        ]);
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div style="max-width:900px">
<div class="card">
  <div class="card-header">
    <h2 class="card-title">Modifier Attestation</h2>
  </div>
  <div class="card-body">
    <?php if (!empty($errors)): ?>
    <div class="flash flash-error" style="display:block">
      <strong>Veuillez corriger les erreurs suivantes :</strong>
      <?php foreach ($errors as $err): ?>
      <div>&bull; <?= clean($err) ?></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="field" style="grid-column:1/-1">
          <label>Type de document *</label>
          <select name="doc_type" id="edit-doc-type" class="form-control" onchange="onEditDocTypeChange(this)">
            <?php foreach ($docTypes as $key => $label): ?>
              <option value="<?= $key ?>" <?= ($att['type'] ?? 'attestation_formation') === $key ? 'selected' : '' ?>>
                <?= clean($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field" style="grid-column:1/-1">
          <label>Nom complet *</label>
          <input type="text" name="name" class="form-control" value="<?= clean($att['name'] ?? '') ?>" required>
        </div>
        <div class="field" id="edit-start-wrap">
          <label>Date de début de formation</label>
          <input type="date" name="start_date" class="form-control" value="<?= clean($att['start_date'] ?? '') ?>">
        </div>
        <div class="field" id="edit-end-wrap">
          <label>Date de fin de formation</label>
          <input type="date" name="end_date" class="form-control" value="<?= clean($att['end_date'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Nom du signataire</label>
          <input type="text" name="signataire_nom" class="form-control" value="<?= clean($att['signataire_nom'] ?? '') ?>">
        </div>
        <div class="field">
          <label>Titre du signataire</label>
          <input type="text" name="signataire_titre" class="form-control" value="<?= clean($att['signataire_titre'] ?? '') ?>">
        </div>
      </div>

      <div style="margin-top:24px;display:flex;gap:8px;justify-content:flex-end">
        <a href="index.php" class="btn btn-outline">Annuler</a>
        <button type="submit" class="btn btn-primary">Mettre à jour</button>
      </div>
    </form>
  </div>
</div>
</div>

<script>
function onEditDocTypeChange(select) {
  const isFormation = select.value === 'attestation_formation';
  document.getElementById('edit-start-wrap').style.display = isFormation ? 'block' : 'none';
  document.getElementById('edit-end-wrap').style.display = isFormation ? 'block' : 'none';
}
document.addEventListener('DOMContentLoaded', function() {
  onEditDocTypeChange(document.getElementById('edit-doc-type'));
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
