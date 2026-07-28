<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Empêcher la mise en cache
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

if (isLoggedIn()) {
    header('Location: ' . APP_URL . '/dashboard.php');
    exit;
}

// Génération d'un token CSRF si pas déjà fait
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification CSRF
    if (empty($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error = 'Session expirée. Veuillez réessayer.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';
        $emailValue = $email;

        if (empty($email) || empty($pass)) {
            $error = 'Veuillez remplir tous les champs.';
        } elseif (login($email, $pass)) {
            // Régénération du token après connexion réussie
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: ' . APP_URL . '/dashboard.php');
            exit;
        } else {
            // Délai anti-brute-force
            usleep(500000);
            $error = 'Identifiants incorrects. Vérifiez votre email et mot de passe.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="theme-color" content="#1B3A6B">
<title>Connexion — <?= clean(APP_NAME) ?> · <?= clean(APP_SHORT) ?></title>
<meta name="description" content="Espace Administratif Sécurisé — <?= clean(APP_NAME) ?>">
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%231B3A6B'/><text x='16' y='22' font-size='18' font-weight='900' text-anchor='middle' fill='white' font-family='Arial'>G</text></svg>">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
<style>
:root {
  --c-primary: #1B3A6B;
  --c-primary-light: #2E6DB4;
  --c-primary-dark: #0F2447;
  --c-bg: #F9FAFB;
  --c-text: #1F2937;
  --c-muted: #6B7280;
  --c-border: #E5E7EB;
  --c-border-focus: #2E6DB4;
  --c-error: #DC2626;
  --c-error-bg: #FEF2F2;
  --c-error-border: #FECACA;
  --c-success: #059669;
  --shadow-sm: 0 1px 2px rgba(0,0,0,.05);
  --shadow-md: 0 4px 12px rgba(0,0,0,.08);
  --shadow-lg: 0 20px 60px rgba(15,36,71,.4);
  --radius: 12px;
  --transition: 0.18s cubic-bezier(.4,0,.2,1);
}

* { box-sizing: border-box; }

body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
  margin: 0;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  color: var(--c-text);
  background: var(--c-bg);
}

.login-page {
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1.1fr 1fr;
  position: relative;
  overflow: hidden;
}

/* ====== Panneau gauche (branding) ====== */
.login-brand {
  background: linear-gradient(135deg, #1B3A6B 0%, #0F2447 60%, #2E6DB4 100%);
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 48px 56px;
  color: #fff;
  overflow: hidden;
}
.login-brand::before {
  content: '';
  position: absolute; inset: 0;
  background-image:
    radial-gradient(circle at 20% 30%, rgba(46,109,180,.4) 0%, transparent 50%),
    radial-gradient(circle at 80% 70%, rgba(46,109,180,.3) 0%, transparent 50%);
}
.login-brand::after {
  content: '';
  position: absolute; inset: 0;
  background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0 30 L30 0 M30 60 L60 30' stroke='rgba(255,255,255,0.04)' stroke-width='1' fill='none'/%3E%3C/svg%3E");
  opacity: 0.6;
}
.brand-content { position: relative; z-index: 1; }
.brand-bottom  { position: relative; z-index: 1; }

/* ====== Logo Gestisec — version cadrée ====== */
.brand-logo {
  display: inline-flex;
  align-items: center;
  gap: 14px;
  margin-bottom: 56px;
  padding: 10px 16px 10px 10px;
  background: rgba(255, 255, 255, 0.06);
  border: 1px solid rgba(255, 255, 255, 0.12);
  border-radius: 14px;
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  box-shadow:
    0 4px 20px rgba(0, 0, 0, 0.15),
    inset 0 1px 0 rgba(255, 255, 255, 0.1);
  transition: transform 0.3s ease, background 0.3s ease, border-color 0.3s ease;
}
.brand-logo:hover {
  transform: translateY(-1px);
  background: rgba(255, 255, 255, 0.09);
  border-color: rgba(255, 255, 255, 0.2);
}

.brand-mark {
  position: relative;
  width: 48px;
  height: 48px;
  border-radius: 12px;
  background: linear-gradient(135deg, #ffffff 0%, #cfe0f3 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  box-shadow:
    0 4px 14px rgba(0, 0, 0, 0.25),
    inset 0 1px 0 rgba(255, 255, 255, 0.6);
}
.brand-mark::before {
  content: '';
  position: absolute;
  inset: -3px;
  border-radius: 14px;
  background: linear-gradient(135deg, rgba(255,255,255,0.5), rgba(46,109,180,0.4));
  z-index: -1;
  opacity: 0.6;
  filter: blur(6px);
}
.brand-mark-letter {
  font-size: 24px;
  font-weight: 900;
  letter-spacing: -0.03em;
  line-height: 1;
  font-family: 'Inter', -apple-system, sans-serif;
  background: linear-gradient(135deg, #1B3A6B 0%, #2E6DB4 100%);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}
.brand-mark-dot {
  position: absolute;
  bottom: -2px;
  right: -2px;
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: linear-gradient(135deg, #4ade80, #22c55e);
  border: 2px solid #0F2447;
  box-shadow: 0 0 8px rgba(74, 222, 128, 0.6);
  animation: pulse 2.4s ease-in-out infinite;
}
@keyframes pulse {
  0%, 100% { box-shadow: 0 0 6px rgba(74, 222, 128, 0.5); }
  50%      { box-shadow: 0 0 14px rgba(74, 222, 128, 0.9); }
}

.brand-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}
.brand-text-row {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  line-height: 1.1;
}
.brand-text-name {
  font-size: 17px;
  font-weight: 800;
  color: #fff;
  letter-spacing: -0.015em;
  white-space: nowrap;
}
.brand-text-badge {
  font-size: 9.5px;
  font-weight: 700;
  color: rgba(255, 255, 255, 0.85);
  background: rgba(46, 109, 180, 0.4);
  border: 1px solid rgba(255, 255, 255, 0.15);
  padding: 2px 6px;
  border-radius: 5px;
  letter-spacing: 0.04em;
  line-height: 1;
  white-space: nowrap;
}
.brand-text-sub {
  font-size: 11.5px;
  color: rgba(255, 255, 255, 0.6);
  font-weight: 500;
  letter-spacing: 0.02em;
  white-space: nowrap;
}

.brand-title {
  font-size: 38px;
  font-weight: 800;
  letter-spacing: -0.02em;
  line-height: 1.15;
  margin: 0 0 18px;
  max-width: 480px;
}
.brand-subtitle {
  font-size: 15px;
  line-height: 1.6;
  color: rgba(255, 255, 255, 0.75);
  max-width: 420px;
  margin: 0;
}
.brand-features {
  list-style: none;
  padding: 0;
  margin: 36px 0 0;
  display: grid;
  gap: 14px;
}
.brand-features li {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 13.5px;
  color: rgba(255, 255, 255, 0.85);
}
.brand-features li::before {
  content: '';
  width: 18px;
  height: 18px;
  border-radius: 50%;
  background-color: rgba(46, 109, 180, 0.4);
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 24 24' fill='none' stroke='white' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='20 6 9 17 4 12'%3E%3C/polyline%3E%3C/svg%3E");
  background-size: 10px;
  background-position: center;
  background-repeat: no-repeat;
  flex-shrink: 0;
}

.brand-bottom {
  font-size: 12px;
  color: rgba(255, 255, 255, 0.5);
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
}
.brand-bottom .dot {
  width: 3px;
  height: 3px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.3);
}

/* ====== Panneau droit (formulaire) ====== */
.login-form-wrap {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 48px 40px;
  background: #fff;
  position: relative;
}

.login-form {
  width: 100%;
  max-width: 380px;
  animation: fadeIn 0.4s ease-out;
}
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(8px); }
  to   { opacity: 1; transform: translateY(0); }
}

.form-header { margin-bottom: 32px; }
.form-title {
  font-size: 26px;
  font-weight: 800;
  color: var(--c-primary);
  margin: 0 0 8px;
  letter-spacing: -0.01em;
}
.form-subtitle {
  font-size: 14px;
  color: var(--c-muted);
  margin: 0;
  line-height: 1.5;
}

.form-group { margin-bottom: 18px; }
.form-label {
  display: block;
  font-size: 13px;
  font-weight: 600;
  color: var(--c-text);
  margin-bottom: 7px;
}
.form-label .req {
  color: var(--c-error);
  margin-left: 2px;
}

.input-wrap { position: relative; }
.form-input {
  width: 100%;
  padding: 12px 14px;
  border: 1.5px solid var(--c-border);
  border-radius: var(--radius);
  font-size: 14px;
  font-family: inherit;
  color: var(--c-text);
  background: #fff;
  transition: border-color var(--transition), box-shadow var(--transition);
}
.form-input::placeholder { color: #9CA3AF; }
.form-input:hover:not(:focus) { border-color: #D1D5DB; }
.form-input:focus {
  outline: none;
  border-color: var(--c-border-focus);
  box-shadow: 0 0 0 4px rgba(46, 109, 180, 0.12);
}
.form-input.is-error {
  border-color: var(--c-error);
  background: var(--c-error-bg);
}
.form-input.is-error:focus {
  box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.12);
}
.form-input.has-icon { padding-right: 44px; }

.input-icon {
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  padding: 4px;
  color: var(--c-muted);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 6px;
  transition: color var(--transition), background var(--transition);
}
.input-icon:hover {
  color: var(--c-primary);
  background: #F3F4F6;
}
.input-icon:focus {
  outline: 2px solid rgba(46, 109, 180, 0.4);
  outline-offset: 1px;
}

.form-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 24px;
  font-size: 13px;
}
.checkbox-wrap {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  user-select: none;
  color: var(--c-text);
}
.checkbox-wrap input {
  width: 16px;
  height: 16px;
  accent-color: var(--c-primary);
  cursor: pointer;
  margin: 0;
}
.checkbox-wrap span { font-size: 13px; }

.link {
  color: var(--c-primary);
  text-decoration: none;
  font-weight: 600;
  transition: color var(--transition);
}
.link:hover {
  color: var(--c-primary-light);
  text-decoration: underline;
}
.link:focus-visible {
  outline: 2px solid var(--c-primary);
  outline-offset: 2px;
  border-radius: 2px;
}

.alert {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 12px 14px;
  border-radius: var(--radius);
  font-size: 13.5px;
  margin-bottom: 20px;
  animation: slideDown 0.25s ease-out;
}
@keyframes slideDown {
  from { opacity: 0; transform: translateY(-4px); }
  to   { opacity: 1; transform: translateY(0); }
}
.alert-error {
  background: var(--c-error-bg);
  border: 1px solid var(--c-error-border);
  color: #991B1B;
}
.alert-icon { flex-shrink: 0; margin-top: 1px; }
.alert-content { flex: 1; line-height: 1.45; }

.btn-login {
  width: 100%;
  padding: 13px 18px;
  background: linear-gradient(90deg, var(--c-primary), var(--c-primary-light));
  color: #fff;
  border: none;
  border-radius: var(--radius);
  font-size: 14px;
  font-weight: 700;
  cursor: pointer;
  font-family: inherit;
  letter-spacing: 0.02em;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all var(--transition);
  box-shadow: 0 2px 8px rgba(27, 58, 107, 0.25);
  position: relative;
  overflow: hidden;
}
.btn-login:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(27, 58, 107, 0.35);
}
.btn-login:active:not(:disabled) { transform: translateY(0); }
.btn-login:disabled { opacity: 0.7; cursor: not-allowed; }
.btn-login:focus-visible {
  outline: 3px solid rgba(46, 109, 180, 0.4);
  outline-offset: 2px;
}

.btn-login .spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.divider {
  display: flex;
  align-items: center;
  gap: 12px;
  margin: 24px 0;
  color: var(--c-muted);
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.08em;
}
.divider::before,
.divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--c-border);
}

.form-footer {
  text-align: center;
  margin-top: 28px;
  padding-top: 20px;
  border-top: 1px solid var(--c-border);
  font-size: 12px;
  color: var(--c-muted);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  flex-wrap: wrap;
}
.form-footer .dot {
  width: 3px;
  height: 3px;
  border-radius: 50%;
  background: #D1D5DB;
}
.form-footer strong { color: var(--c-text); }

/* ====== Responsive ====== */
@media (max-width: 900px) {
  .login-page { grid-template-columns: 1fr; }
  .login-brand {
    padding: 32px 28px;
    min-height: auto;
    text-align: center;
  }
  .brand-logo { margin-bottom: 28px; }
  .brand-title { font-size: 26px; }
  .brand-subtitle { font-size: 14px; }
  .brand-features { display: none; }
  .brand-bottom { justify-content: center; font-size: 11px; }
  .login-form-wrap { padding: 40px 24px; }
  .form-title { font-size: 22px; }
}
@media (max-width: 480px) {
  .login-brand { padding: 24px 20px; }
  .login-form-wrap { padding: 32px 20px; }
  .form-row {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  .brand-text-name { font-size: 15px; }
  .brand-text-sub  { font-size: 10.5px; }
}

/* ====== Accessibilité ====== */
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms !important;
    transition-duration: 0.01ms !important;
  }
}
.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}
</style>

</head>
<body>
<main class="login-page" role="main">

  <!-- Panneau de marque -->
<aside class="login-brand" aria-hidden="true">
  <div class="brand-content">

    <!-- ✅ NOUVEAU LOGO CADRÉ -->
    <div class="brand-logo">
      <div class="brand-mark">
        <span class="brand-mark-letter">G</span>
        <span class="brand-mark-dot"></span>
      </div>
      <div class="brand-text">
        <div class="brand-text-row">
          <span class="brand-text-name"><?= clean(APP_NAME) ?></span>
          <span class="brand-text-badge">v<?= clean(APP_VERSION) ?></span>
        </div>
        <span class="brand-text-sub"><?= clean(APP_SHORT) ?> · Espace Administratif</span>
      </div>
    </div>

    <h1 class="brand-title">Espace Administratif Sécurisé</h1>
    <p class="brand-subtitle">
      Plateforme de gestion dédiée à <?= clean(APP_FULL_NAME) ?> — conçue pour simplifier
      le pilotage de vos opérations au quotidien.
    </p>

    <ul class="brand-features">
      <li>Authentification chiffrée et sessions sécurisées</li>
      <li>Tableau de bord en temps réel</li>
      <li>Gestion des accès par rôle et périmètre</li>
      <li>Journalisation complète des actions</li>
    </ul>
  </div>

  <div class="brand-bottom">
    <span>© <?= date('Y') ?> <?= clean(APP_NAME) ?></span>
    <span class="dot"></span>
    <span><?= clean(APP_FULL_NAME) ?></span>
    <span class="dot"></span>
    <span>Dschang, Cameroun</span>
  </div>
</aside>


  <!-- Panneau formulaire -->
  <section class="login-form-wrap">
    <div class="login-form">

      <header class="form-header">
        <h2 class="form-title">Bienvenue 👋</h2>
        <p class="form-subtitle">Connectez-vous pour accéder à votre tableau de bord.</p>
      </header>

      <?php if ($error): ?>
        <div class="alert alert-error" role="alert">
          <svg class="alert-icon" width="18" height="18" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.4"/>
            <line x1="10" y1="6" x2="10" y2="10.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            <circle cx="10" cy="13.5" r="1" fill="currentColor"/>
          </svg>
          <div class="alert-content"><?= clean($error) ?></div>
        </div>
      <?php endif; ?>

      <form method="POST" action="" id="loginForm" novalidate>
        <input type="hidden" name="csrf_token" value="<?= clean($_SESSION['csrf_token']) ?>">

        <div class="form-group">
          <label class="form-label" for="email">
            Adresse e-mail <span class="req" aria-hidden="true">*</span>
          </label>
          <div class="input-wrap">
            <input
              class="form-input <?= $error ? 'is-error' : '' ?>"
              type="email"
              id="email"
              name="email"
              value="<?= clean($emailValue) ?>"
              placeholder="vous@exemple.com"
              autocomplete="username"
              required
              autofocus
              aria-required="true"
            >
          </div>
        </div>

        <div class="form-group">
          <label class="form-label" for="password">
            Mot de passe <span class="req" aria-hidden="true">*</span>
          </label>
          <div class="input-wrap">
            <input
              class="form-input has-icon <?= $error ? 'is-error' : '' ?>"
              type="password"
              id="password"
              name="password"
              placeholder="••••••••"
              autocomplete="current-password"
              required
              aria-required="true"
            >
            <button
              type="button"
              class="input-icon"
              id="togglePassword"
              aria-label="Afficher le mot de passe"
              aria-pressed="false"
              tabindex="0"
            >
              <svg id="iconEye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              <svg id="iconEyeOff" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
                <line x1="1" y1="1" x2="23" y2="23"/>
              </svg>
            </button>
          </div>
        </div>

        <div class="form-row">
          <label class="checkbox-wrap">
            <input type="checkbox" name="remember" id="remember">
            <span>Se souvenir de moi</span>
          </label>
          <a href="<?= APP_URL ?>/forgot-password.php" class="link">Mot de passe oublié&nbsp;?</a>
        </div>

        <button type="submit" class="btn-login" id="btnSubmit">
          <span class="btn-text">Se Connecter</span>
          <span class="spinner" id="spinner" style="display:none" aria-hidden="true"></span>
        </button>
      </form>

      <div class="form-footer">
        <span>v<?= clean(APP_VERSION) ?></span>
        <span class="dot"></span>
        <span><strong><?= clean(APP_SHORT) ?></strong></span>
        <span class="dot"></span>
        <span>Support : <a href="mailto:support@<?= clean(strtolower(APP_SHORT)) ?>.com" class="link">support</a></span>
      </div>
    </div>
  </section>

</main>

<script>
(function() {
  // Toggle password visibility
  const toggle = document.getElementById('togglePassword');
  const pwd    = document.getElementById('password');
  const eyeOn  = document.getElementById('iconEye');
  const eyeOff = document.getElementById('iconEyeOff');

  toggle.addEventListener('click', function() {
    const isPwd = pwd.type === 'password';
    pwd.type = isPwd ? 'text' : 'password';
    eyeOn.style.display  = isPwd ? 'none' : 'block';
    eyeOff.style.display = isPwd ? 'block' : 'none';
    this.setAttribute('aria-pressed', isPwd ? 'true' : 'false');
    this.setAttribute('aria-label', isPwd ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
  });

  // Submit loading state
  const form    = document.getElementById('loginForm');
  const btn     = document.getElementById('btnSubmit');
  const spinner = document.getElementById('spinner');
  const btnText = btn.querySelector('.btn-text');

  form.addEventListener('submit', function() {
    if (!form.checkValidity()) return;
    btn.disabled = true;
    btnText.textContent = 'Connexion en cours…';
    spinner.style.display = 'inline-block';
  });

  // Soumission avec Enter sur l'email
  document.getElementById('email').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      pwd.focus();
    }
  });
})();
</script>
</body>
</html>
