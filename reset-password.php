<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

$error = '';
$success = false;
$token = $_GET['token'] ?? '';

$user = verifyResetToken($token);
if (!$user && $token) {
    $error = 'Ce lien est invalide ou a expiré.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $token    = $_POST['token'] ?? '';
    
    $user = verifyResetToken($token);
    if (!$user) {
        $error = 'Ce lien est invalide ou a expiré.';
    } elseif (strlen($password) < 8) {
        $error = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } else {
        updatePassword($user['email'], $password);
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Réinitialisation — <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<style>
body { font-family: Arial, sans-serif; background: #F9FAFB; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 20px; }
.card { background: #fff; border-radius: 12px; padding: 32px; max-width: 420px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
.card h1 { font-size: 20px; color: #1B3A6B; margin: 0 0 8px; }
.card p { font-size: 13px; color: #6B7280; margin: 0 0 24px; line-height: 1.5; }
.form-group { margin-bottom: 16px; }
label { display: block; font-size: 12px; font-weight: 600; color: #1F2937; margin-bottom: 6px; }
input { width: 100%; padding: 10px 12px; border: 1.5px solid #E5E7EB; border-radius: 8px; font-size: 13px; box-sizing: border-box; }
input:focus { outline: none; border-color: #2E6DB4; box-shadow: 0 0 0 4px rgba(46,109,180,.12); }
.btn { width: 100%; padding: 11px; background: linear-gradient(90deg, #1B3A6B, #2E6DB4); color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; }
.btn:hover { opacity: .95; }
.alert { padding: 12px; border-radius: 8px; font-size: 13px; margin-bottom: 16px; }
.alert-success { background: #DCFCE7; color: #166534; border: 1px solid #BBF7D0; }
.alert-error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
.back-link { display: block; text-align: center; margin-top: 16px; font-size: 13px; color: #1B3A6B; text-decoration: none; font-weight: 600; }
.back-link:hover { text-decoration: underline; }
</style>
</head>
<body>
<div class="card">
    <?php if ($success): ?>
        <h1>Mot de passe mis à jour</h1>
        <div class="alert alert-success">Votre mot de passe a été réinitialisé avec succès.</div>
        <a href="index.php" class="back-link">Se connecter</a>
    <?php elseif (!$token || !$user): ?>
        <h1>Lien invalide</h1>
        <div class="alert alert-error"><?= clean($error ?: 'Aucun token fourni.') ?></div>
        <a href="forgot-password.php" class="back-link">Demander un nouveau lien</a>
    <?php else: ?>
        <h1>Nouveau mot de passe</h1>
        <p>Choisissez un nouveau mot de passe pour votre compte.</p>
        
        <?php if ($error): ?>
        <div class="alert alert-error"><?= clean($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="token" value="<?= clean($token) ?>">
            <div class="form-group">
                <label for="password">Nouveau mot de passe</label>
                <input type="password" name="password" id="password" required minlength="8">
            </div>
            <div class="form-group">
                <label for="confirm">Confirmer le mot de passe</label>
                <input type="password" name="confirm" id="confirm" required>
            </div>
            <button type="submit" class="btn">Réinitialiser</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>