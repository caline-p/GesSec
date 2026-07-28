<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
requireLogin();
requirePermission('utilisateurs', 'delete');

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id === (int)$_SESSION['user_id']) {
    setFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
    header('Location: index.php');
    exit;
}

$stmt = $db->prepare("SELECT prenom, nom FROM utilisateurs WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', 'Utilisateur introuvable.');
    header('Location: index.php');
    exit;
}

$db->prepare("DELETE FROM utilisateurs WHERE id = ?")->execute([$id]);
logAction('delete_user', "Utilisateur supprimé : " . $user['prenom'] . ' ' . $user['nom']);
setFlash('success', 'Utilisateur supprimé avec succès.');
header('Location: index.php');
exit;