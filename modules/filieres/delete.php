<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if (!$id) {
    setFlash('error', 'Filière non trouvée.');
    header('Location: ' . APP_URL . '/modules/filieres/index.php');
    exit;
}

$stmt = $db->prepare('SELECT nom FROM filieres WHERE id = ?');
$stmt->execute([$id]);
$filiere = $stmt->fetch();

if (!$filiere) {
    setFlash('error', 'Filière non trouvée.');
    header('Location: ' . APP_URL . '/modules/filieres/index.php');
    exit;
}

$nbApprenants = (int)$db->query('SELECT COUNT(*) FROM apprenants WHERE filiere_id = ' . $id)->fetchColumn();
if ($nbApprenants > 0) {
    setFlash('error', "Impossible de supprimer « {$filiere['nom']} » : {$nbApprenants} apprenant(s) y sont rattachés.");
    header('Location: ' . APP_URL . '/modules/filieres/index.php');
    exit;
}

$db->prepare('DELETE FROM filieres WHERE id = ?')->execute([$id]);
setFlash('success', "Filière « {$filiere['nom']} » supprimée avec succès.");
header('Location: ' . APP_URL . '/modules/filieres/index.php');
exit;
