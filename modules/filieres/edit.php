<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Modifier une filière';
$activePage = 'filieres';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$stmt = $db->prepare('SELECT * FROM filieres WHERE id = ?');
$stmt->execute([$id]);
$filiere = $stmt->fetch();

if (!$filiere) {
    setFlash('error', 'Filière non trouvée.');
    header('Location: ' . APP_URL . '/modules/filieres/index.php');
    exit;
}

// Durées de formation proposées (en mois) et tarifs mensuels disponibles.
$dureesDisponibles = [1, 2, 3, 6, 12];
$prixDisponibles   = [20000, 30000];
$dureeLabels = [1 => '1 mois', 2 => '2 mois', 3 => '3 mois', 6 => '6 mois', 12 => '1 an (12 mois)'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code         = strtoupper(trim($_POST['code'] ?? ''));
    $nom          = trim($_POST['nom'] ?? '');
    $duree        = (int)($_POST['duree'] ?? 0);
    $prix_mensuel = (int)($_POST['prix_mensuel'] ?? 0);
    $frais_inscription = (float)($_POST['frais_inscription'] ?? 0);
    $cout         = $duree * $prix_mensuel;

    if (!$code)  $errors[] = 'Le code de la filière est obligatoire.';
    if (!$nom)   $errors[] = 'Le nom de la filière est obligatoire.';
    if (!in_array($duree, $dureesDisponibles, true)) $errors[] = 'Veuillez choisir une durée de formation valide.';
    if (!in_array($prix_mensuel, $prixDisponibles, true)) $errors[] = 'Veuillez choisir un tarif mensuel valide.';

    if (empty($errors)) {
        $stmt = $db->prepare('SELECT COUNT(*) FROM filieres WHERE code = ? AND id != ?');
        $stmt->execute([$code, $id]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Ce code de filière existe déjà.';
        }
    }

    if (empty($errors)) {
        $db->prepare('UPDATE filieres SET code=?, nom=?, duree=?, prix_mensuel=?, frais_inscription=?, cout=? WHERE id=?')
           ->execute([$code, $nom, $duree, $prix_mensuel, $frais_inscription, $cout, $id]);
        setFlash('success', "Filière $nom mise à jour avec succès.");
        header('Location: ' . APP_URL . '/modules/filieres/index.php');
        exit;
    } else {
        $filiere = array_merge($filiere, compact('code', 'nom', 'duree', 'prix_mensuel', 'frais_inscription'));
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div style="max-width:640px">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">
    <a href="index.php" class="btn btn-outline btn-sm">&larr; Retour</a>
    <h2 class="page-title" style="margin:0">Modifier la filière</h2>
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
    <div class="card-body">
      <form method="POST">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
          <div class="field">
            <label>Code *</label>
            <input type="text" name="code" class="form-control" style="text-transform:uppercase"
                   value="<?= clean($filiere['code'] ?? '') ?>" maxlength="10" required>
          </div>
          <div class="field">
            <label>Durée de la formation *</label>
            <select name="duree" id="duree" class="form-control" required onchange="filEditCalcCout()">
              <?php foreach ($dureesDisponibles as $d): ?>
                <option value="<?= $d ?>" <?= (int)($filiere['duree'] ?? 0) === $d ? 'selected' : '' ?>>
                  <?= $dureeLabels[$d] ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field" style="grid-column:1/-1">
            <label>Nom complet *</label>
            <input type="text" name="nom" class="form-control" value="<?= clean($filiere['nom'] ?? '') ?>" required>
          </div>
          <div class="field">
            <label>Tarif mensuel *</label>
            <select name="prix_mensuel" id="prix_mensuel" class="form-control" required onchange="filEditCalcCout()">
              <?php foreach ($prixDisponibles as $p): ?>
                <option value="<?= $p ?>" <?= (int)($filiere['prix_mensuel'] ?? 0) === $p ? 'selected' : '' ?>>
                  <?= number_format($p, 0, ',', ' ') ?> FCFA / mois
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label>Frais d'inscription</label>
            <input type="number" name="frais_inscription" class="form-control" min="0" step="500"
                   value="<?= clean((string)($filiere['frais_inscription'] ?? '0')) ?>">
            <div style="font-size:11px;color:var(--gray-mid);margin-top:4px">💡 Payable séparément, une seule fois</div>
          </div>
          <div class="field">
            <label>Coût total de la formation</label>
            <input type="text" id="cout_apercu" class="form-control" readonly style="background:#F9FAFB;font-weight:700" value="">
            <div style="font-size:11px;color:var(--gray-mid);margin-top:4px">💡 Calculé automatiquement : durée × tarif mensuel</div>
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
function filEditCalcCout() {
  const duree = parseInt(document.getElementById('duree')?.value || '0', 10);
  const prix  = parseInt(document.getElementById('prix_mensuel')?.value || '0', 10);
  const total = duree * prix;
  const apercu = document.getElementById('cout_apercu');
  if (apercu) apercu.value = total.toLocaleString('fr-FR').replace(/\u202f/g, ' ') + ' FCFA';
}
document.addEventListener('DOMContentLoaded', filEditCalcCout);
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
