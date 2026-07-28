<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Nouvelle offre de formation';
$activePage = 'offres';
$breadcrumb = '<a href="index.php">Offres</a> › Nouvelle';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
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
        // Vérifier si l'offre existe déjà
        $check = $db->prepare("SELECT id FROM offres_formation WHERE annee_id=? AND rentree_id=? AND filiere_id=? AND duree_id=?");
        $check->execute([$anneeId, $rentreeId, $filiereId, $dureeId]);
        if ($check->fetch()) {
            $errors[] = "Cette offre de formation existe déjà.";
        } else {
            $db->prepare("INSERT INTO offres_formation (annee_id, rentree_id, filiere_id, duree_id, tarif_mensuel, date_debut, date_fin, statut) VALUES (?,?,?,?,?,?,?,?)")
               ->execute([$anneeId, $rentreeId, $filiereId, $dureeId, $tarif, $dateDebut, $dateFin, $statut]);
            setFlash('success', "Offre de formation créée avec succès.");
            header('Location: index.php');
            exit;
        }
    }
}
?>
<div style="max-width:760px">
<div class="card">
  <div class="card-header"><h2>Créer une offre de formation</h2></div>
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
            <option value="<?= $a['id'] ?>" <?= ($_POST['annee_id']??'')==$a['id']?'selected':'' ?>><?= clean($a['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Rentrée <span style="color:red">*</span></label>
          <select name="rentree_id" class="form-control" required>
            <option value="">— Choisir —</option>
            <?php foreach ($rentrees as $r): ?>
            <option value="<?= $r['id'] ?>" <?= ($_POST['rentree_id']??'')==$r['id']?'selected':'' ?>><?= clean($r['libelle']) ?> (<?= clean($r['annee_libelle']) ?>)</option>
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
            <option value="<?= $f['id'] ?>" <?= ($_POST['filiere_id']??'')==$f['id']?'selected':'' ?>><?= clean($f['code']) ?> — <?= clean($f['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Durée <span style="color:red">*</span></label>
          <select name="duree_id" class="form-control" required>
            <option value="">— Choisir —</option>
            <?php foreach ($durees as $d): ?>
            <option value="<?= $d['id'] ?>" <?= ($_POST['duree_id']??'')==$d['id']?'selected':'' ?>><?= clean($d['libelle']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Tarif mensuel (FCFA) <span style="color:red">*</span></label>
          <input type="number" name="tarif_mensuel" class="form-control" min="0" step="100" value="<?= (float)($_POST['tarif_mensuel']??0) ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Statut</label>
          <select name="statut" class="form-control">
            <option value="Ouverte" <?= ($_POST['statut']??'Ouverte')==='Ouverte'?'selected':'' ?>>Ouverte</option>
            <option value="Fermee" <?= ($_POST['statut']??'')==='Fermee'?'selected':'' ?>>Fermée</option>
          </select>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Date de début</label>
          <input type="date" name="date_debut" class="form-control" value="<?= $_POST['date_debut']??'' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Date de fin</label>
          <input type="date" name="date_fin" class="form-control" value="<?= $_POST['date_fin']??'' ?>">
        </div>
      </div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-primary">Créer l'offre</button>
        <a href="index.php" class="btn btn-outline">Annuler</a>
      </div>
    </form>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>