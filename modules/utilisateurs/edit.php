<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
requirePermission('utilisateurs', 'edit');

$pageTitle  = 'Modifier un utilisateur';
$activePage = 'utilisateurs';
$breadcrumb = 'Modifier un utilisateur';
require_once __DIR__ . '/../../includes/header.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$errors = [];

$stmt = $db->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'Utilisateur introuvable.');
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    
    $prenom = trim($_POST['prenom'] ?? '');
    $nom    = trim($_POST['nom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $role   = $_POST['role'] ?? '';
    $statut = $_POST['statut'] ?? 'actif';
    $newPassword = $_POST['new_password'] ?? '';
    
    if (!$prenom) $errors[] = 'Le prénom est obligatoire.';
    if (!$nom) $errors[] = 'Le nom est obligatoire.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
    if (!array_key_exists($role, getRoles())) $errors[] = 'Rôle invalide.';
    
    // Vérifier si l'email existe déjà (sauf pour l'utilisateur actuel)
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = 'Cet email est déjà utilisé par un autre utilisateur.';
        }
    }
    
    if (empty($errors)) {
        if ($newPassword) {
            $hash = password_hash($newPassword, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE utilisateurs SET prenom=?, nom=?, email=?, role=?, statut=?, mot_de_passe=? WHERE id=?");
            $stmt->execute([$prenom, $nom, $email, $role, $statut, $hash, $id]);
        } else {
            $stmt = $db->prepare("UPDATE utilisateurs SET prenom=?, nom=?, email=?, role=?, statut=? WHERE id=?");
            $stmt->execute([$prenom, $nom, $email, $role, $statut, $id]);
        }
        
        logAction('edit_user', "Utilisateur modifié : $prenom $nom ($email)");
        setFlash('success', 'Utilisateur modifié avec succès.');
        header('Location: index.php');
        exit;
    }
}
?>

<style>
.usr-page { max-width: 600px; margin: 0 auto; animation: fadeIn .3s ease-out; }
@keyframes fadeIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } }
.usr-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
.usr-card-header { padding: 14px 20px; border-bottom: 1px solid #F3F4F6; background: #F9FAFB; }
.usr-card-title { font-size: 14px; font-weight: 700; color: #1F2937; margin: 0; }
.usr-card-body { padding: 20px; }
.usr-form-group { margin-bottom: 16px; }
.usr-label { display: block; font-size: 12px; font-weight: 600; color: #1F2937; margin-bottom: 6px; }
.usr-label .req { color: #DC2626; }
.usr-input { width: 100%; padding: 10px 12px; border: 1.5px solid #E5E7EB; border-radius: 8px; font-size: 13px; font-family: inherit; color: #1F2937; transition: all .18s; }
.usr-input:focus { outline: none; border-color: #2E6DB4; box-shadow: 0 0 0 4px rgba(46,109,180,.12); }
.usr-input.is-error { border-color: #DC2626; background: #FEF2F2; }
.usr-input-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.usr-help { font-size: 11px; color: #6B7280; margin-top: 4px; }
.usr-errors { background: #FEF2F2; border: 1px solid #FECACA; border-left: 4px solid #DC2626; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-size: 12.5px; color: #991B1B; }
</style>

<div class="usr-page">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:18px">
    <a href="index.php" class="btn btn-outline btn-sm">&larr; Retour</a>
    <h2 style="margin:0;font-size:18px;font-weight:800;color:#1F2937;">Modifier un utilisateur</h2>
  </div>

  <div class="usr-card">
    <div class="usr-card-header">
      <h3 class="usr-card-title"><?= clean($user['prenom'] . ' ' . $user['nom']) ?></h3>
    </div>
    <div class="usr-card-body">
      <?php if ($errors): ?>
      <div class="usr-errors">
        <strong style="display:block;margin-bottom:4px;"><?= count($errors) ?> erreur(s) :</strong>
        <ul style="margin:0;padding-left:16px;">
          <?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <form method="POST">
        <?= csrfInput() ?>
        
        <div class="usr-input-row">
          <div class="usr-form-group">
            <label class="usr-label" for="prenom">Prénom <span class="req">*</span></label>
            <input type="text" name="prenom" id="prenom" class="usr-input" value="<?= clean($_POST['prenom'] ?? $user['prenom']) ?>" required>
          </div>
          <div class="usr-form-group">
            <label class="usr-label" for="nom">Nom <span class="req">*</span></label>
            <input type="text" name="nom" id="nom" class="usr-input" value="<?= clean($_POST['nom'] ?? $user['nom']) ?>" required>
          </div>
        </div>

        <div class="usr-form-group">
          <label class="usr-label" for="email">Email <span class="req">*</span></label>
          <input type="email" name="email" id="email" class="usr-input" value="<?= clean($_POST['email'] ?? $user['email']) ?>" required>
        </div>

        <div class="usr-input-row">
          <div class="usr-form-group">
            <label class="usr-label" for="role">Rôle <span class="req">*</span></label>
            <select name="role" id="role" class="usr-input" required>
              <?php foreach (getRoles() as $key => $label): ?>
                <option value="<?= $key ?>" <?= ($_POST['role'] ?? $user['role']) === $key ? 'selected' : '' ?>>
                  <?= clean($label) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="usr-form-group">
            <label class="usr-label" for="statut">Statut</label>
            <select name="statut" id="statut" class="usr-input">
              <option value="actif" <?= ($_POST['statut'] ?? $user['statut']) === 'actif' ? 'selected' : '' ?>>Actif</option>
              <option value="inactif" <?= ($_POST['statut'] ?? $user['statut']) === 'inactif' ? 'selected' : '' ?>>Inactif</option>
            </select>
          </div>
        </div>

        <div class="usr-form-group">
          <label class="usr-label" for="new_password">Nouveau mot de passe</label>
          <input type="text" name="new_password" id="new_password" class="usr-input" value="<?= clean($_POST['new_password'] ?? '') ?>" placeholder="Laisser vide pour conserver l'actuel">
          <div class="usr-help">💡 Laissez vide pour ne pas changer le mot de passe.</div>
        </div>

        <div style="margin-top:20px;display:flex;gap:10px;">
          <button type="submit" class="btn btn-primary" style="flex:1;">Enregistrer les modifications</button>
          <a href="index.php" class="btn btn-outline">Annuler</a>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
