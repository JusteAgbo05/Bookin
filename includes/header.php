<?php
// includes/header.php — inclure en haut de chaque page
// Variables attendues : $pageTitre (string), $pageActive (string)
$pageTitre  = $pageTitre  ?? 'Bibliothèque en Ligne';
$pageActive = $pageActive ?? '';
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= sanitize($pageTitre) ?> — Bibliothèque</title>
  <link rel="stylesheet" href="/bibliotheque/assets/css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📚</text></svg>">
</head>
<body>

<nav class="navbar">
  <div class="nav-inner">
    <a href="/bibliotheque/index.php" class="nav-logo">Book-<span>In</span></a>

    <div class="nav-links" id="navLinks">
      <a href="/bibliotheque/index.php"     class="<?= $pageActive === 'accueil'   ? 'actif' : '' ?>">Accueil</a>
      <a href="/bibliotheque/livres.php"    class="<?= $pageActive === 'livres'    ? 'actif' : '' ?>">Livres</a>
      <a href="/bibliotheque/documents.php" class="<?= $pageActive === 'documents' ? 'actif' : '' ?>">Documents</a>
      <a href="/bibliotheque/results.php"   class="<?= $pageActive === 'recherche' ? 'actif' : '' ?>">Recherche</a>
      <?php if (estConnecte()): ?>
        <a href="/bibliotheque/wishlist.php" class="<?= $pageActive === 'wishlist'  ? 'actif' : '' ?>">Ma liste</a>
        <?php if (estAdmin()): ?>
          <a href="/bibliotheque/admin/dashboard.php" class="<?= $pageActive === 'admin' ? 'actif' : '' ?>">Admin</a>
        <?php endif; ?>
      <?php endif; ?>
    </div>

    <div class="nav-actions">
      <form class="nav-search" action="/bibliotheque/results.php" method="get">
        <input type="text" name="q" placeholder="Titre, auteur…"
               value="<?= sanitize($_GET['q'] ?? '') ?>">
        <button type="submit">🔍</button>
      </form>

      <?php if (estConnecte()): ?>
        <a href="/bibliotheque/profil.php" class="btn btn-contour btn-sm">
          👤 <?= sanitize($_SESSION['prenom'] ?? 'Mon compte') ?>
        </a>
        <a href="/bibliotheque/auth/logout.php" class="btn btn-sm" style="background:rgba(192,57,43,.2);color:#e74c3c;border:1px solid rgba(192,57,43,.3);">
          Déconnexion
        </a>
      <?php else: ?>
        <a href="/bibliotheque/auth/login.php"    class="btn btn-contour btn-sm">Connexion</a>
        <a href="/bibliotheque/auth/register.php" class="btn btn-or btn-sm">Inscription</a>
      <?php endif; ?>
    </div>

    <div class="hamburger" id="hamburger" onclick="toggleMenu()">
      <span></span><span></span><span></span>
    </div>
  </div>
</nav>

<?php if ($flash): ?>
<div class="conteneur" style="margin-top:16px;">
  <div class="flash <?= $flash['type'] ?>"><?= sanitize($flash['message']) ?></div>
</div>
<?php endif; ?>