<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

$pageTitle  = 'Mon profil';
$activePage = 'profile';
$breadcrumb = 'Mon profil';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$errors = [];
$success = '';

$stmt = $db->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    
    $action = $_POST['action'] ?? '';
    
    if ($action === 'infos') {
        $prenom = trim($_POST['prenom'] ?? '');
        $nom    = trim($_POST['nom'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        
        if (!$prenom || !$nom) $errors[] = 'Le prénom et le nom sont obligatoires.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email invalide.';
        
        if (empty($errors)) {
            $stmt = $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE email = ? AND id != ?");
            $stmt->execute([$email, $_SESSION['user_id']]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = 'Cet email est déjà utilisé.';
            } else {
                $db->prepare("UPDATE utilisateurs SET prenom=?, nom=?, email=? WHERE id=?")
                   ->execute([$prenom, $nom, $email, $_SESSION['user_id']]);
                $_SESSION['user']['prenom'] = $prenom;
                $_SESSION['user']['nom'] = $nom;
                $_SESSION['user']['email'] = $email;
                logAction('update_profile', "Profil modifié");
                setFlash('success', 'Profil mis à jour.');
                header('Location: profile.php');
                exit;
            }
        }
    } elseif ($action === 'password') {
        $current    = $_POST['current_password'] ?? '';
        $new        = $_POST['new_password'] ?? '';
        $confirm    = $_POST['confirm_password'] ?? '';
        
        if (!password_verify($current, $user['mot_de_passe'])) {
            $errors[] = 'Le mot de passe actuel est incorrect.';
        }
        if (strlen($new) < 8) $errors[] = 'Le nouveau mot de passe doit faire au moins 8 caractères.';
        if ($new !== $confirm) $errors[] = 'Les mots de passe ne correspondent pas.';
        
        if (empty($errors)) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $db->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?")
               ->execute([$hash, $_SESSION['user_id']]);
            logAction('change_password', "Mot de passe modifié");
            setFlash('success', 'Mot de passe modifié avec succès.');
            header('Location: profile.php');
            exit;
        }
    }
}
?>

<style>
.prof-page { max-width: 700px; margin: 0 auto; animation: fadeIn .3s ease-out; }
@keyframes fadeIn { from { opacity:0; transform:translateY(6px); } to { opacity:1; transform:translateY(0); } }
.prof-card { background: #fff; border: 1px solid #E5E7EB; border-radius: 12px; overflow: hidden; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(0,0,0,.04); }
.prof-card-header { padding: 14px 20px; border-bottom: 1px solid #F3F4F6; background: #F9FAFB; font-weight: 700; font-size: 14px; color: #1F2937; display: flex; align-items: center; gap: 8px; }
.prof-card-body { padding: 20px; }
.prof-avatar { width: 72px; height: 72px; border-radius: 50%; background: linear-gradient(135deg, #1B3A6B, #2E6DB4); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: 800; margin: 0 auto 12px; }
.prof-info { text-align: center; margin-bottom: 20px; }
.prof-info h2 { margin: 0; font-size: 18px; color: #1F2937; }
.prof-info p { margin: 4px 0 0; font-size: 13px; color: #6B7280; }
.prof-form-group { margin-bottom: 14px; }
.prof-label { display: block; font-size: 12px; font-weight: 600; color: #1F2937; margin-bottom: 6px; }
.prof-label .req { color: #DC2626; }
.prof-input { width: 100%; padding: 10px 12px; border: 1.5px solid #E5E7EB; border-radius: 8px; font-size: 13px; font-family: inherit; box-sizing: border-box; }
.prof-input:focus { outline: none; border-color: #2E6DB4; box-shadow: 0 0 0 4px rgba(46,109,180,.12); }
.prof-input-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.prof-errors { background: #FEF2F2; border: 1px solid #FECACA; border-left: 4px solid #DC2626; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-size: 12.5px; color: #991B1B; }
</style>

<div class="prof-page">
  <div class="prof-card">
    <div class="prof-card-header">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
      Mes informations
    </div>
    <div class="prof-card-body">
      <div class="prof-avatar"><?= strtoupper($user['prenom'][0] . $user['nom'][0]) ?></div>
      <div class="prof-info">
        <h2><?= clean($user['prenom'] . ' ' . $user['nom']) ?></h2>
        <p><?= clean($user['email']) ?> · <strong><?= roleLabel($user['role']) ?></strong></p>
      </div>

      <?php if ($flash = getFlash()): ?>
      <div class="alert alert-<?= $flash['type'] ?>"><?= $flash['msg'] ?></div>
      <?php endif; ?>

      <form method="POST">
        <input type="hidden" name="action" value="infos">
        <?= csrfInput() ?>
        <div class="prof-input-row">
          <div class="prof-form-group">
            <label class="prof-label" for="prenom">Prénom <span class="req">*</span></label>
            <input type="text" name="prenom" id="prenom" class="prof-input" value="<?= clean($_POST['prenom'] ?? $user['prenom']) ?>" required>
          </div>
          <div class="prof-form-group">
            <label class="prof-label" for="nom">Nom <span class="req">*</span></label>
            <input type="text" name="nom" id="nom" class="prof-input" value="<?= clean($_POST['nom'] ?? $user['nom']) ?>" required>
          </div>
        </div>
        <div class="prof-form-group">
          <label class="prof-label" for="email">Email <span class="req">*</span></label>
          <input type="email" name="email" id="email" class="prof-input" value="<?= clean($_POST['email'] ?? $user['email']) ?>" required>
        </div>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
      </form>
    </div>
  </div>

  <div class="prof-card">
    <div class="prof-card-header">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
      Changer le mot de passe
    </div>
    <div class="prof-card-body">
      <form method="POST">
        <input type="hidden" name="action" value="password">
        <?= csrfInput() ?>
        <div class="prof-form-group">
          <label class="prof-label" for="current_password">Mot de passe actuel <span class="req">*</span></label>
          <input type="password" name="current_password" id="current_password" class="prof-input" required>
        </div>
        <div class="prof-input-row">
          <div class="prof-form-group">
            <label class="prof-label" for="new_password">Nouveau mot de passe <span class="req">*</span></label>
            <input type="password" name="new_password" id="new_password" class="prof-input" required minlength="8">
          </div>
          <div class="prof-form-group">
            <label class="prof-label" for="confirm_password">Confirmer <span class="req">*</span></label>
            <input type="password" name="confirm_password" id="confirm_password" class="prof-input" required>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Modifier le mot de passe</button>
      </form>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>