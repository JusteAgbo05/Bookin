<?php
// includes/upload.php — Gestion sécurisée des uploads de couvertures

define('UPLOAD_DIR',     __DIR__ . '/../assets/img/couvertures/');
define('UPLOAD_URL',     '/bibliotheque/assets/img/couvertures/');
define('MAX_FILE_SIZE',  2 * 1024 * 1024); // 2 Mo max
define('ALLOWED_TYPES',  ['image/jpeg', 'image/png', 'image/webp', 'image/gif']);
define('ALLOWED_EXT',    ['jpg', 'jpeg', 'png', 'webp', 'gif']);

/**
 * Traite l'upload d'une couverture de livre.
 * Retourne ['succes' => true, 'fichier' => 'nom.jpg']
 * ou       ['succes' => false, 'erreur' => 'message']
 */
function uploaderCouverture(array $fichier, ?string $ancienFichier = null): array {

    // Vérifier qu'un fichier a bien été envoyé
    if ($fichier['error'] === UPLOAD_ERR_NO_FILE) {
        return ['succes' => false, 'erreur' => 'Aucun fichier sélectionné.'];
    }
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        return ['succes' => false, 'erreur' => 'Erreur lors du transfert du fichier.'];
    }

    // Taille
    if ($fichier['size'] > MAX_FILE_SIZE) {
        return ['succes' => false, 'erreur' => 'Le fichier dépasse 2 Mo.'];
    }

    // Extension
    $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXT)) {
        return ['succes' => false, 'erreur' => 'Format non autorisé. Utilisez JPG, PNG, WEBP ou GIF.'];
    }

    // Type MIME réel (vérification côté serveur)
    $typeMime = mime_content_type($fichier['tmp_name']);
    if (!in_array($typeMime, ALLOWED_TYPES)) {
        return ['succes' => false, 'erreur' => 'Le fichier ne semble pas être une image valide.'];
    }

    // Créer le dossier si nécessaire
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    // Nom de fichier unique et sécurisé
    $nomFichier = uniqid('couv_', true) . '.' . $ext;
    $destination = UPLOAD_DIR . $nomFichier;

    // Déplacer le fichier
    if (!move_uploaded_file($fichier['tmp_name'], $destination)) {
        return ['succes' => false, 'erreur' => 'Impossible de sauvegarder le fichier.'];
    }

    // Supprimer l'ancienne couverture si elle existe
    if ($ancienFichier && file_exists(UPLOAD_DIR . $ancienFichier)) {
        unlink(UPLOAD_DIR . $ancienFichier);
    }

    return ['succes' => true, 'fichier' => $nomFichier];
}

/**
 * Retourne l'URL complète d'une couverture, ou une image par défaut.
 */
function urlCouverture(?string $fichier): string {
    if ($fichier && file_exists(UPLOAD_DIR . $fichier)) {
        return UPLOAD_URL . $fichier;
    }
    return ''; // Vide = emoji 📖 affiché à la place
}