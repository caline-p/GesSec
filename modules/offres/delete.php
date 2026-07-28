<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';
$db = getDB();

$id = (int)($_GET['id'] ?? 0);
$offre = $db->prepare("SELECT * FROM offres_formation WHERE id=?");
$offre->execute([$id]);
$offre = $offre->fetch();

if (!$offre) {
    setFlash('error', "Offre introuvable.");
} else {
    // Vérifier s'il y a des inscriptions liées
    $check = $db->prepare("SELECT COUNT(*) FROM inscriptions WHERE offre_id=?");
    $check->execute([$id]);
    $count = $check->fetchColumn();

    if ($count > 0) {
        // S'il y a des inscriptions, on ferme seulement l'offre
        $db->prepare("UPDATE offres_formation SET statut='Fermee' WHERE id=?")->execute([$id]);
        setFlash('success', "Offre fermée (impossible de la supprimer : $count inscription(s) liée(s)).");
    } else {
        // Pas d'inscriptions, on peut supprimer
        $db->prepare("DELETE FROM offres_formation WHERE id=?")->execute([$id]);
        setFlash('success', "Offre de formation supprimée.");
    }
}

header('Location: index.php');
exit;