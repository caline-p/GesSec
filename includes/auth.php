<?php
// ============================================================
// includes/auth.php — Gestion des sessions, authentification,
//                     rôles et permissions
// ============================================================

require_once __DIR__ . '/../config/permissions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Vérification de session ──────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
}

function currentUser(): array {
    return $_SESSION['user'] ?? [];
}

// ── Authentification ─────────────────────────────────────
function login(string $email, string $password): bool {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT id, prenom, nom, email, role, mot_de_passe, derniere_connexion 
         FROM utilisateurs WHERE email = ? AND statut = 'actif'"
    );
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['mot_de_passe'])) {
        session_regenerate_id(true);
        
        // Mettre à jour la dernière connexion
        $db->prepare("UPDATE utilisateurs SET derniere_connexion = NOW() WHERE id = ?")
           ->execute([$user['id']]);
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user'] = [
            'id'       => $user['id'],
            'prenom'   => $user['prenom'],
            'nom'      => $user['nom'],
            'email'    => $user['email'],
            'role'     => $user['role'],
        ];
        
        return true;
    }
    return false;
}

function logout(): void {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            $params['secure'] ?? false,
            $params['httponly'] ?? true
        );
    }
    session_destroy();
    header('Location: ' . APP_URL . '/index.php');
    exit;
}

// ── CSRF ─────────────────────────────────────────────────
function csrfToken(): string {
    if (!isset($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    return !empty($token) && hash_equals($_SESSION['_csrf_token'] ?? '', $token);
}

function requireCsrfToken(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['_csrf_token'] ?? '';
        if (!verifyCsrfToken($token)) {
            http_response_code(403);
            die('<div style="font-family:Arial;padding:20px;background:#fee;border:1px solid #c00;border-radius:8px;margin:20px;">
                <strong>Requête invalide :</strong> jeton CSRF manquant ou invalide.</div>');
        }
    }
}

function csrfInput(): string {
    return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

// ── Flash messages ───────────────────────────────────────
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ── Utilitaires ──────────────────────────────────────────
function genRef(string $prefix): string {
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
}

function clean(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function dateFR(?string $date): string {
    if (!$date) return '—';
    return date('d/m/Y', strtotime($date));
}

function money(float $amount): string {
    return number_format($amount, 0, ',', ' ') . ' FCFA';
}

// ── Gestion des mots de passe ────────────────────────────
function generatePassword(int $length = 12): string {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%&*';
    return substr(str_shuffle($chars), 0, $length);
}

function generateResetToken(): string {
    return bin2hex(random_bytes(32));
}

function createPasswordResetToken(string $email): ?string {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM utilisateurs WHERE email = ? AND statut = 'actif'");
    $stmt->execute([$email]);
    if (!$stmt->fetch()) return null;
    
    $token = generateResetToken();
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $db->prepare("UPDATE utilisateurs SET reset_token = ?, reset_expires = ? WHERE email = ?")
       ->execute([$token, $expires, $email]);
    
    return $token;
}

function verifyResetToken(string $token): ?array {
    $db = getDB();
    $stmt = $db->prepare(
        "SELECT id, email, prenom FROM utilisateurs 
         WHERE reset_token = ? AND reset_expires > NOW() AND statut = 'actif'"
    );
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

function updatePassword(string $email, string $newPassword): bool {
    $db = getDB();
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $db->prepare(
        "UPDATE utilisateurs SET mot_de_passe = ?, reset_token = NULL, reset_expires = NULL WHERE email = ?"
    );
    return $stmt->execute([$hash, $email]);
}

// ── Journalisation des actions ───────────────────────────
function logAction(string $action, ?string $details = null): void {
    if (!isLoggedIn()) return;
    
    $db = getDB();
    $stmt = $db->prepare(
        "INSERT INTO logs_actions (utilisateur_id, action, details, ip_adresse, user_agent) 
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $_SESSION['user_id'],
        $action,
        $details,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'unknown'
    ]);
}