<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/mail_helper.php';

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

$success = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Veuillez entrer une adresse email valide.';
    } else {
        $token = createPasswordResetToken($email);
        if ($token) {
            sendPasswordResetEmail($email, $token);
        }
        // Toujours afficher succès pour ne pas révéler si l'email existe
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Mot de passe oublié — <?= APP_NAME ?></title>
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
    <h1>Mot de passe oublié ?</h1>
    <p>Saisissez votre adresse email et nous vous enverrons un lien pour réinitialiser votre mot de passe.</p>
    
    <?php if ($success): ?>
    <div class="alert alert-success">
        Si un compte existe avec cette adresse email, un lien de réinitialisation vous a été envoyé.
    </div>
    <a href="index.php" class="back-link">Retour à la connexion</a>
    <?php else: ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error"><?= clean($error) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label for="email">Adresse email</label>
            <input type="email" name="email" id="email" required autofocus>
        </div>
        <button type="submit" class="btn">Envoyer le lien</button>
    </form>
    
    <a href="index.php" class="back-link">Retour à la connexion</a>
    <?php endif; ?>
</div>
</body>
</html>