<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$pageTitle  = 'Nouvel apprenant';
$activePage = 'apprenants';
$breadcrumb = '<a href="index.php">Apprenants</a> › Nouveau';
require_once __DIR__ . '/../../includes/header.php';

$db     = getDB();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom           = trim($_POST['nom'] ?? '');
    $prenom        = trim($_POST['prenom'] ?? '');
    $ddn           = $_POST['date_naissance'] ?: null;
    $lieuNaissance = trim($_POST['lieu_naissance'] ?? '');
    $sexe          = $_POST['sexe'] ?? 'M';
    $tel           = trim($_POST['telephone'] ?? '');
    $telParent     = trim($_POST['telephone_parent'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $adresse       = trim($_POST['adresse'] ?? '');
    $profession    = trim($_POST['profession'] ?? '');

    if (!$nom)    $errors[] = 'Le nom est obligatoire.';
    if (!$prenom) $errors[] = 'Le prénom est obligatoire.';

    if (empty($errors)) {
        // Générer matricule
        $annee = date('Y');
        $stmt = $db->prepare("SELECT COUNT(*)+1 FROM apprenants WHERE YEAR(created_at)=?");
        $stmt->execute([$annee]);
        $count = $stmt->fetchColumn();
        $matricule = 'IFP3IA-' . $annee . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare("
                INSERT INTO apprenants (matricule, nom, prenom, date_naissance, lieu_naissance, sexe,
                                       telephone, telephone_parent, email, adresse, profession, statut)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,'en_attente')
            ");
            $stmt->execute([$matricule, $nom, $prenom, $ddn, $lieuNaissance ?: null, $sexe,
                           $tel, $telParent, $email, $adresse, $profession ?: null]);
            $apprenantId = (int)$db->lastInsertId();
            $db->commit();

            setFlash('success', "Apprenant $prenom $nom créé avec le matricule $matricule.");
            // Rediriger vers la page d'inscription
            header('Location: inscrire.php?id=' . $apprenantId);
            exit;
        } catch (Throwable $e) {
            $db->rollBack();
            $errors[] = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}
?>
<div style="max-width:760px">
<div class="card">
  <div class="card-header">
    <h2>📝 Nouvel apprenant</h2>
    <span style="font-size:12px;color:#6B7280">Étape 1 : fiche d'identité</span>
  </div>
  <div class="card-body">
    <?php if ($errors): ?>
    <div style="background:#fce8e8;border-left:3px solid #c00;padding:12px 14px;border-radius:0 7px 7px 0;margin-bottom:16px;font-size:13px;color:#c00">
      <?php foreach ($errors as $e): ?><div>• <?= $e ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Nom <span style="color:red">*</span></label>
          <input type="text" name="nom" class="form-control" value="<?= clean($_POST['nom']??'') ?>" required>
        </div>
        <div class="form-group">
          <label class="form-label">Prénom <span style="color:red">*</span></label>
          <input type="text" name="prenom" class="form-control" value="<?= clean($_POST['prenom']??'') ?>" required>
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Date de naissance</label>
          <input type="date" name="date_naissance" class="form-control" value="<?= $_POST['date_naissance']??'' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Lieu de naissance</label>
          <input type="text" name="lieu_naissance" class="form-control" value="<?= clean($_POST['lieu_naissance']??'') ?>">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Sexe</label>
          <select name="sexe" class="form-control">
            <option value="M" <?= ($_POST['sexe']??'')==='M'?'selected':'' ?>>Masculin</option>
            <option value="F" <?= ($_POST['sexe']??'')==='F'?'selected':'' ?>>Féminin</option>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Profession</label>
          <input type="text" name="profession" class="form-control" placeholder="Ex: Élève, Étudiant, ..." value="<?= clean($_POST['profession']??'') ?>">
        </div>
      </div>
      <div class="form-grid-2">
        <div class="form-group">
          <label class="form-label">Téléphone</label>
          <input type="text" name="telephone" class="form-control" placeholder="6XX XXX XXX" value="<?= clean($_POST['telephone']??'') ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Téléphone parent/tuteur</label>
          <input type="text" name="telephone_parent" class="form-control" placeholder="6XX XXX XXX" value="<?= clean($_POST['telephone_parent']??'') ?>">
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= clean($_POST['email']??'') ?>">
      </div>
      <div class="form-group">
        <label class="form-label">Adresse</label>
        <input type="text" name="adresse" class="form-control" value="<?= clean($_POST['adresse']??'') ?>">
      </div>
      <div style="display:flex;gap:10px;margin-top:8px">
        <button type="submit" class="btn btn-primary">Créer la fiche</button>
        <a href="index.php" class="btn btn-outline">Annuler</a>
      </div>
      <div style="margin-top:12px;font-size:12px;color:#6B7280">
        💡 Après la création, vous pourrez inscrire cet apprenant à une offre de formation.
      </div>
    </form>
  </div>
</div>
</div>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>