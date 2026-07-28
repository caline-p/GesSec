<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$db = getDB();
$id = (int)($_GET['id'] ?? 0);

$offre = $db->prepare("SELECT * FROM offres_formation WHERE id=?");
$offre->execute([$id]);
$offre = $offre->fetch();
if (!$offre) { setFlash('error', 'Offre introuvable.'); header('Location: index.php'); exit; }

$pageTitle  = 'Modifier offre de formation';
$activePage = 'offres';
$breadcrumb = '<a href="index.php">Offres</a> › Modifier';
require_once __DIR__ . '/../../includes/header.php';

$annees   = $db->query("SELECT * FROM annees_academiques ORDER BY libelle DESC")->fetchAll();
$rentrees = $db->query("SELECT r.*, aa.libelle AS annee_libelle FROM rentrees r INNER JOIN annees_academiques aa ON aa.id=r.annee_academique_id ORDER BY aa.libelle DESC, r.mois DESC")->fetchAll();
$filieres = $db->query("SELECT * FROM filieres ORDER BY nom")->fetchAll();
$durees   = $db->query("SELECT * FROM durees ORDER BY nb_mois")->fetchAll();
$errors   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $anneeId  = (int)($_POST['annee_id'] ?? 0);
    $rentreeId = (int)($_POST['rentree_id'] ?? 0);
    $filiereId = (int)($_POST['filiere_id'] ?? 0);
    $dureeId   = (int)($_POST['duree_id'] ?? 0);
    $tarif     = (float)($_POST['tarif_mensuel'] ?? 0);
    $dateDebut = $_POST['date_debut'] ?? null;
    $dateFin   = $_POST['date_fin'] ?? null;
    $statut    = $_POST['statut'] ?? 'Ouverte';

    if (!$anneeId)  $errors[] = "L'année académique est obligatoire.";
    if (!$rentreeId) $errors[] = "La rentrée est obligatoire.";
    if (!$filiereId) $errors[] = "La filière est obligatoire.";
    if (!$dureeId)   $errors[] = "La durée est obligatoire.";
    if ($tarif <= 0) $errors[] = "Le tarif mensuel doit être supérieur à 0.";

    if (empty($errors)) {
        $check = $db->prepare("SELECT id FROM offres_formation WHERE annee_id=? AND rentree_id=? AND filiere_id=? AND duree_id=? AND id!=?");
        $check->execute([$anneeId, $rentreeId, $filiereId, $dureeId, $id]);
        if ($check->fetch()) {
            $errors[] = "Une autre offre identique existe déjà.";
        } else {
            $db->prepare("UPDATE offres_formation SET annee_id=?, rentree_id=?, filiere_id=?, duree_id=?, tarif_mensuel=?, date_debut=?, date_fin=?, statut=? WHERE id=?")
               ->execute([$anneeId, $rentreeId, $filiereId, $dureeId, $tarif, $dateDebut, $dateFin, $statut, $id]);
            setFlash('success', "Offre de formation modifiée avec succès.");
            header('Location: index.php');
            exit;
        }
    }
    $offre = array_merge($offre, $_POST);
}
?>
<div style="max-width:760px">
<div class="card">
  <div class="card-header"><h2>Modifier l'offre #<?= $id ?></h2></div>
  <div class="card-body">
    <?php if ($errors): ?>
    <div style="background:#fce8e8;border-left:3px solid #c00;padding:12px 14px;border-radius:0 7px 7px 0;margin-bottom:16px;font-size:13px;color:#c00">
      <?php foreach ($errors as $e): ?><div>• <?= $e ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Année académique <span style="color:red">*</span></label>
          <select name="annee_id" class="form-control" required>
            <option value="">— Choisir —</option>
            <?php foreach ($annees as $a): ?>
            <option value="<?= $a['id'] ?>" <?= $offre['annee_id']==$a['id']?'selected':'' ?>><?= clean($a['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Rentrée <span style="color:red">*</span></label>
          <select name="rentree_id" class="form-control" required>
            <option value="">— Choisir —</option>
            <?php foreach ($rentrees as $r): ?>
            <option value="<?= $r['id'] ?>" <?= $offre['rentree_id']==$r['id']?'selected':'' ?>><?= clean($r['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Filière <span style="color:red">*</span></label>
          <select name="filiere_id" class="form-control" required>
            <option value="">— Choisir —</option>
            <?php foreach ($filieres as $f): ?>
            <option value="<?= $f['id'] ?>" <?= $offre['filiere_id']==$f['id']?'selected':'' ?>><?= clean($f['code']) ?> — <?= clean($f['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Durée <span style="color:red">*</span></label>
          <select name="duree_id" class="form-control" required>
            <option value="">— Choisir —</option>
            <?php foreach ($durees as $d): ?>
            <option value="<?= $d['id'] ?>" <?= $offre['duree_id']==$d['id']?'selected':'' ?>><?= clean($d['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Tarif mensuel (FCFA) <span style="color:red">*</span></label>
          <input type="number" name="tarif_mensuel" class="form-control" min="0" step="100" value="<?= (float)$offre['tarif_mensuel'] ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Statut</label>
          <select name="statut" class="form-control">
            <option value="Ouverte" <?= $offre['statut']==='Ouverte'?'selected':'' ?>>Ouverte</option>
            <option value="Fermee" <?= $offre['statut']==='Fermee'?'selected':'' ?>>Fermée</option>
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Date de début</label>
          <input type="date" name="date_debut" class="form-control" value="<?= $offre['date_debut'] ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Date de fin</label>
          <input type="date" name="date_fin" class="form-control" value="<?= $offre['date_fin'] ?>">
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        <a href="index.php" class="btn btn-outline">Annuler</a>
      </div>
    </form>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>