<?php
require_once 'config/session.php';
require_once 'config/connexion.php';

define('PDF_DIR', __DIR__ . '/assets/pdf/');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: /bibliotheque/documents.php'); exit; }

$db  = getDB();
$doc = $db->prepare("SELECT * FROM documents WHERE id = ?");
$doc->execute([$id]);
$doc = $doc->fetch();

if (!$doc || !file_exists(PDF_DIR . $doc['fichier'])) {
    header('Location: /bibliotheque/documents.php');
    exit;
}

// Incrémenter le compteur de téléchargements
$db->prepare("UPDATE documents SET nb_telechargements = nb_telechargements + 1 WHERE id = ?")
   ->execute([$id]);

// Nom propre pour le téléchargement
$nomDL = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $doc['titre']) . '.pdf';

// Envoyer le fichier
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="' . $nomDL . '"');
header('Content-Length: ' . filesize(PDF_DIR . $doc['fichier']));
header('Cache-Control: no-cache, must-revalidate');
readfile(PDF_DIR . $doc['fichier']);
exit;