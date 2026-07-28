<?php
// modules/documents/delete.php — Suppression (logic delete) d'un document
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCsrfToken();
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $db = getDB();
        // Logic delete : on passe le statut à 'supprime'
        $db->prepare("UPDATE documents SET statut = 'supprime' WHERE id = ?")->execute([$id]);
        setFlash('success', 'Document supprimé.');
    }
}

header('Location: index.php');
exit;