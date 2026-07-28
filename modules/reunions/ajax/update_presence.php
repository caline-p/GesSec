<?php
// modules/reunions/ajax/update_presence.php
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../includes/auth.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = getDB();
    $id = (int)($_POST['id'] ?? 0);
    $statut = $_POST['statut'] ?? '';

    $allowedStatus = ['en_attente', 'present', 'absent', 'excuse'];
    
    if ($id > 0 && in_array($statut, $allowedStatus)) {
        $stmt = $db->prepare("UPDATE reunion_participants SET statut_presence = ? WHERE id = ?");
        $success = $stmt->execute([$statut, $id]);
        echo json_encode(['success' => $success]);
        exit;
    }
}

echo json_encode(['success' => false, 'message' => 'Données invalides']);
