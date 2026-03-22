<?php
require_once 'config/session.php';
require_once 'config/connexion.php';

define('LIVRES_PDF_DIR', __DIR__ . '/assets/livres-pdf/');
define('LIVRES_PDF_URL', '/bibliotheque/assets/livres-pdf/');

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('livres.php');

$db    = getDB();
$livre = $db->prepare("SELECT * FROM livres WHERE id = ?");
$livre->execute([$id]);
$livre = $livre->fetch();

if (!$livre || !$livre['fichier_pdf']) {
    redirect('details.php?id=' . $id);
}

// Vérifier que le fichier existe
$cheminPDF = LIVRES_PDF_DIR . $livre['fichier_pdf'];
if (!file_exists($cheminPDF)) {
    redirect('details.php?id=' . $id);
}

// Incrémenter le compteur de lectures (une fois par session)
if (empty($_SESSION['livre_lu'][$id])) {
    $db->prepare("UPDATE livres SET nb_lectures = nb_lectures + 1 WHERE id = ?")->execute([$id]);
    $_SESSION['livre_lu'][$id] = true;
}

$pdfUrl   = LIVRES_PDF_URL . $livre['fichier_pdf'];
$tailleMo = round(filesize($cheminPDF) / 1024 / 1024, 1);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lire — <?= htmlspecialchars($livre['titre']) ?></title>
  <link rel="stylesheet" href="/bibliotheque/assets/css/style.css">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html, body { height: 100%; overflow: hidden; background: #0e0d0b; }

    /* ── Barre de lecture ── */
    .barre-lecture {
      position: fixed; top: 0; left: 0; right: 0;
      height: 56px; z-index: 100;
      background: rgba(14,13,11,.96);
      backdrop-filter: blur(16px);
      border-bottom: 1px solid rgba(201,168,76,.2);
      display: flex; align-items: center;
      padding: 0 16px; gap: 12px;
    }
    .btn-barre {
      display: inline-flex; align-items: center; gap: 6px;
      padding: 7px 14px; border-radius: 6px;
      font-family: 'Lato', sans-serif; font-size: .8rem;
      font-weight: 700; letter-spacing: .05em;
      cursor: pointer; border: none;
      transition: all .2s; white-space: nowrap;
      text-decoration: none;
    }
    .btn-retour {
      background: rgba(255,255,255,.07);
      border: 1px solid rgba(255,255,255,.12);
      color: var(--or-pale);
    }
    .btn-retour:hover { background: rgba(255,255,255,.12); color: var(--creme); }
    .btn-dl {
      background: rgba(201,168,76,.12);
      border: 1px solid rgba(201,168,76,.3);
      color: var(--or);
    }
    .btn-dl:hover { background: var(--or); color: #0e0d0b; }

    .titre-barre {
      flex: 1; text-align: center;
      font-family: 'Playfair Display', Georgia, serif;
      font-size: 1rem; color: var(--creme);
      white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
      padding: 0 12px;
    }
    .titre-barre span { color: var(--or); }

    .info-barre {
      font-size: .75rem; color: var(--gris);
      white-space: nowrap;
    }

    /* Boutons zoom */
    .zoom-group { display: flex; gap: 4px; }
    .btn-zoom {
      width: 32px; height: 32px; border-radius: 6px;
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.1);
      color: var(--or-pale); font-size: 1rem; font-weight: 700;
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      transition: all .2s;
    }
    .btn-zoom:hover { background: rgba(201,168,76,.15); border-color: var(--or); color: var(--or); }

    /* Mode nuit toggle */
    .btn-nuit {
      width: 32px; height: 32px; border-radius: 6px;
      background: rgba(255,255,255,.06);
      border: 1px solid rgba(255,255,255,.1);
      color: var(--or-pale); font-size: .9rem;
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      transition: all .2s;
    }
    .btn-nuit:hover { background: rgba(201,168,76,.15); border-color: var(--or); }
    .btn-nuit.actif { background: rgba(201,168,76,.2); border-color: var(--or); color: var(--or); }

    /* ── Iframe PDF ── */
    .lecteur-conteneur {
      position: fixed;
      top: 56px; left: 0; right: 0; bottom: 0;
      background: #1a1814;
      transition: background .3s;
    }
    .lecteur-conteneur.mode-sepia { background: #f4e9d8; }
    .lecteur-conteneur.mode-clair { background: #ffffff; }

    #iframeLivre {
      width: 100%; height: 100%; border: none; display: block;
    }

    /* ── Panneau info (sidebar gauche) ── */
    .panneau-info {
      position: fixed; top: 56px; left: 0; bottom: 0;
      width: 280px;
      background: rgba(14,13,11,.98);
      border-right: 1px solid rgba(201,168,76,.15);
      transform: translateX(-100%);
      transition: transform .3s cubic-bezier(.4,0,.2,1);
      z-index: 50; overflow-y: auto;
      padding: 24px 20px;
    }
    .panneau-info.ouvert { transform: translateX(0); }

    .panneau-titre {
      font-family: 'Playfair Display', serif;
      font-size: 1.1rem; color: var(--or);
      margin-bottom: 20px; padding-bottom: 12px;
      border-bottom: 1px solid rgba(201,168,76,.15);
    }
    .info-ligne {
      display: flex; justify-content: space-between;
      padding: 9px 0; border-bottom: 1px solid rgba(255,255,255,.04);
      font-size: .82rem;
    }
    .info-label { color: var(--gris); }
    .info-val   { color: var(--or-pale); text-align: right; max-width: 55%; }

    .btn-panneau {
      position: fixed; top: 56px; left: 0;
      width: 28px; height: 56px;
      background: rgba(201,168,76,.1);
      border: none; border-right: 1px solid rgba(201,168,76,.2);
      color: var(--or); cursor: pointer; font-size: .75rem;
      display: flex; align-items: center; justify-content: center;
      z-index: 51; transition: all .2s;
      writing-mode: vertical-lr;
    }
    .btn-panneau:hover { background: rgba(201,168,76,.2); }

    /* ── Barre de progression ── */
    .barre-progress {
      position: fixed; top: 56px; left: 0; right: 0;
      height: 3px; background: rgba(255,255,255,.07); z-index: 99;
    }
    .barre-progress-remplie {
      height: 100%;
      background: linear-gradient(90deg, var(--or), var(--or-clair));
      width: 0%; transition: width .3s;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .titre-barre { font-size: .85rem; }
      .info-barre  { display: none; }
      .btn-barre span { display: none; }
    }
    @media (max-width: 480px) {
      .zoom-group { display: none; }
    }
  </style>
</head>
<body>

<!-- ── Barre de lecture ── -->
<div class="barre-lecture">

  <!-- Retour -->
  <a href="details.php?id=<?= $id ?>" class="btn-barre btn-retour">
    ← <span>Retour</span>
  </a>

  <!-- Infos livre -->
  <div class="titre-barre">
    <?= htmlspecialchars($livre['titre']) ?>
    <span>— <?= htmlspecialchars($livre['auteur']) ?></span>
  </div>

  <div class="info-barre"><?= $tailleMo ?> Mo · <?= number_format($livre['nb_lectures']) ?> lecture<?= $livre['nb_lectures']>1?'s':'' ?></div>

  <!-- Zoom -->
  <div class="zoom-group">
    <button class="btn-zoom" onclick="zoomMoins()" title="Réduire">−</button>
    <button class="btn-zoom" id="btnZoomVal" onclick="reinitZoom()" title="Réinitialiser">100%</button>
    <button class="btn-zoom" onclick="zoomPlus()"  title="Agrandir">+</button>
  </div>

  <!-- Mode nuit / sépia / clair -->
  <button class="btn-nuit" id="btnMode" onclick="changerMode()" title="Changer le mode d'affichage">🌙</button>

  <!-- Télécharger -->
  <a href="livre_download.php?id=<?= $id ?>" class="btn-barre btn-dl">
    ⬇ <span>Télécharger</span>
  </a>

</div>

<!-- Barre de progression de lecture -->
<div class="barre-progress">
  <div class="barre-progress-remplie" id="progressBar"></div>
</div>

<!-- Bouton panneau info -->
<button class="btn-panneau" id="btnPanneau" onclick="togglePanneau()" title="Infos du livre">
  ℹ
</button>

<!-- Panneau info latéral -->
<div class="panneau-info" id="panneau">
  <div class="panneau-titre">📖 Informations</div>

  <?php foreach([
    ['Titre',       $livre['titre']],
    ['Auteur',      $livre['auteur']],
    ['Genre',       $livre['genre'] ?? '—'],
    ['Éditeur',     $livre['maison_edition'] ?? '—'],
    ['Publication', $livre['annee_publication'] ?? '—'],
    ['Langue',      $livre['langue'] ?? 'Français'],
    ['Lectures',    number_format($livre['nb_lectures'])],
    ['Taille',      $tailleMo.' Mo'],
  ] as [$label,$val]): ?>
  <div class="info-ligne">
    <span class="info-label"><?= $label ?></span>
    <span class="info-val"><?= htmlspecialchars((string)$val) ?></span>
  </div>
  <?php endforeach; ?>

  <?php if ($livre['description']): ?>
  <div style="margin-top:20px;">
    <div style="font-size:.75rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;margin-bottom:8px;">
      Résumé
    </div>
    <p style="color:var(--gris);font-size:.82rem;line-height:1.7;">
      <?= htmlspecialchars(mb_strimwidth($livre['description'], 0, 200, '…')) ?>
    </p>
  </div>
  <?php endif; ?>

  <div style="margin-top:24px;display:flex;flex-direction:column;gap:8px;">
    <a href="details.php?id=<?= $id ?>" class="btn-barre btn-retour" style="justify-content:center;">
      ← Fiche du livre
    </a>
    <a href="livre_download.php?id=<?= $id ?>" class="btn-barre btn-dl" style="justify-content:center;">
      ⬇ Télécharger le PDF
    </a>
  </div>
</div>

<!-- ── Lecteur PDF ── -->
<div class="lecteur-conteneur" id="lecteurConteneur">
  <iframe
    id="iframeLivre"
    src="<?= $pdfUrl ?>#toolbar=1&navpanes=0&scrollbar=1&view=FitH"
    title="<?= htmlspecialchars($livre['titre']) ?>">
  </iframe>
</div>

<script>
/* ── Modes d'affichage ── */
const modes = ['sombre','sepia','clair'];
const icones = ['🌙','📜','☀️'];
const classes = ['','mode-sepia','mode-clair'];
let modeIdx = 0;

function changerMode() {
  modeIdx = (modeIdx + 1) % modes.length;
  const c = document.getElementById('lecteurConteneur');
  c.className = 'lecteur-conteneur ' + classes[modeIdx];
  document.getElementById('btnMode').textContent = icones[modeIdx];
  document.getElementById('btnMode').classList.toggle('actif', modeIdx !== 0);
}

/* ── Zoom iframe ── */
let zoom = 100;
function zoomPlus()  { zoom = Math.min(zoom + 10, 200); appliquerZoom(); }
function zoomMoins() { zoom = Math.max(zoom - 10, 50);  appliquerZoom(); }
function reinitZoom(){ zoom = 100; appliquerZoom(); }
function appliquerZoom() {
  const iframe = document.getElementById('iframeLivre');
  iframe.style.transform       = `scale(${zoom/100})`;
  iframe.style.transformOrigin = 'top center';
  iframe.style.width  = (10000/zoom) + '%';
  iframe.style.height = (10000/zoom) + '%';
  document.getElementById('btnZoomVal').textContent = zoom + '%';
}

/* ── Panneau info ── */
let panneauOuvert = false;
function togglePanneau() {
  panneauOuvert = !panneauOuvert;
  document.getElementById('panneau').classList.toggle('ouvert', panneauOuvert);
  document.getElementById('btnPanneau').style.left = panneauOuvert ? '280px' : '0';
}

/* ── Progression simulée (l'iframe ne remonte pas le scroll) ── */
let progress = 0;
let progressInterval = setInterval(() => {
  if (progress < 95) {
    progress += Math.random() * 0.3;
    document.getElementById('progressBar').style.width = Math.min(progress, 95) + '%';
  }
}, 3000);

/* Marquer comme "terminé" après 10 min */
setTimeout(() => {
  clearInterval(progressInterval);
  document.getElementById('progressBar').style.width = '100%';
}, 600000);

/* ── Raccourcis clavier ── */
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') window.location.href = 'details.php?id=<?= $id ?>';
  if (e.key === '+' || e.key === '=') zoomPlus();
  if (e.key === '-') zoomMoins();
  if (e.key === '0') reinitZoom();
  if (e.key === 'i') togglePanneau();
  if (e.key === 'm') changerMode();
});
</script>

</body>
</html>