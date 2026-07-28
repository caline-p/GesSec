<?php
// modules/documents/download.php — Téléchargement sécurisé d'un document
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

$db = getDB();
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('Document introuvable.');
}

// Récupération du document
$stmt = $db->prepare("SELECT * FROM documents WHERE id = ? AND statut != 'supprime'");
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    die('Document introuvable.');
}

// Construction du chemin absolu
$basePath = __DIR__ . '/../../';
$filePath = $basePath . $doc['chemin_fichier'];

if (!file_exists($filePath)) {
    die('Fichier introuvable sur le serveur.');
}

// Envoi du fichier
$mime = $doc['mime_type'] ?? 'application/octet-stream';
$filename = $doc['titre'] . '.' . pathinfo($doc['chemin_fichier'], PATHINFO_EXTENSION);

// En-têtes de téléchargement
header('Content-Description: File Transfer');
header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . basename($filename) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filePath));

// Envoi du contenu
readfile($filePath);
exit;