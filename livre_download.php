<?php
require_once 'config/session.php';
require_once 'config/connexion.php';

define('LIVRES_PDF_DIR', __DIR__ . '/assets/livres_pdf/');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /bibliotheque/livres.php'); exit; }

$db    = getDB();
$livre = $db->prepare("SELECT * FROM livres WHERE id = ? AND fichier_pdf IS NOT NULL");
$livre->execute([$id]);
$livre = $livre->fetch();

if (!$livre || !file_exists(LIVRES_PDF_DIR . $livre['fichier_pdf'])) {
    header('Location: /bibliotheque/details.php?id=' . $id);
    exit;
}

$chemin  = LIVRES_PDF_DIR . $livre['fichier_pdf'];
$nomDL   = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $livre['titre']) . '.pdf';

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $nomDL . '"');
header('Content-Length: ' . filesize($chemin));
header('Cache-Control: no-cache, must-revalidate');
readfile($chemin);
exit;