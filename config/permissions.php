<?php
/**
 * config/permissions.php — Définition des rôles et permissions
 * GestiSec IFP-3IA
 */

// Définition des rôles disponibles
define('ROLE_ADMIN',     'admin');
define('ROLE_DIRECTEUR', 'directeur');
define('ROLE_SECRETAIRE','secretaire');
define('ROLE_COMPTABLE', 'comptable');

// Liste des rôles avec leurs libellés
$ROLES = [
    ROLE_ADMIN      => 'Administrateur',
    ROLE_DIRECTEUR  => 'Directeur',
    ROLE_SECRETAIRE => 'Secrétaire',
    ROLE_COMPTABLE  => 'Comptable',
];

// Définition des permissions par module
$PERMISSIONS = [
    // Modules => [action => [roles autorisés]]
    'apprenants' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE, ROLE_COMPTABLE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
        'inscrire'=> [ROLE_ADMIN, ROLE_SECRETAIRE],
    ],
    'offres' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE, ROLE_COMPTABLE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
    ],
    'filieres' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE, ROLE_COMPTABLE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
    ],
    'paiements' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
        'recu'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
    ],
    'attestations' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
        'export'  => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
    ],
    'courrier' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
    ],
    'plannings' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
    ],
    'rapports' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_COMPTABLE],
        'export'  => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_COMPTABLE],
    ],
    'reunions' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
    ],
    'documents' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
        'create'  => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'edit'    => [ROLE_ADMIN, ROLE_SECRETAIRE],
        'delete'  => [ROLE_ADMIN],
        'download'=> [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE],
    ],
    'personnel' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR],
        'create'  => [ROLE_ADMIN],
        'edit'    => [ROLE_ADMIN],
        'delete'  => [ROLE_ADMIN],
    ],
    'utilisateurs' => [
        'view'    => [ROLE_ADMIN],
        'create'  => [ROLE_ADMIN],
        'edit'    => [ROLE_ADMIN],
        'delete'  => [ROLE_ADMIN],
    ],
    'dashboard' => [
        'view'    => [ROLE_ADMIN, ROLE_DIRECTEUR, ROLE_SECRETAIRE, ROLE_COMPTABLE],
    ],
];

/**
 * Vérifie si un utilisateur a la permission pour une action sur un module
 */
function hasPermission(string $module, string $action, ?string $role = null): bool {
    global $PERMISSIONS;

    if ($role === null) {
        $role = $_SESSION['user']['role'] ?? '';
    }

    // L'admin a toutes les permissions
    if ($role === ROLE_ADMIN) return true;

    // Vérifie si le module existe
    if (!isset($PERMISSIONS[$module])) return false;

    // Vérifie si l'action existe pour ce module
    if (!isset($PERMISSIONS[$module][$action])) return false;

    // Vérifie si le rôle est autorisé
    return in_array($role, $PERMISSIONS[$module][$action], true);
}

/**
 * Vérifie la permission et redirige si non autorisé
 */
function requirePermission(string $module, string $action): void {
    if (!hasPermission($module, $action)) {
        setFlash('error', 'Accès refusé. Vous n\'avez pas les permissions nécessaires.');
        header('Location: ' . APP_URL . '/dashboard.php');
        exit;
    }
}

/**
 * Retourne le libellé d'un rôle
 */
function roleLabel(string $role): string {
    global $ROLES;
    return $ROLES[$role] ?? $role;
}

/**
 * Retourne la liste des rôles disponibles
 */
function getRoles(): array {
    global $ROLES;
    return $ROLES;
}