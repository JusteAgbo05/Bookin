<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
require_once 'includes/upload.php';
require_once 'ia/ollama.php';

define('PDF_DIR', __DIR__ . '/assets/pdf/');
define('PDF_URL', '/bibliotheque/assets/pdf/');

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('documents.php');

$db  = getDB();
$doc = $db->prepare("
    SELECT d.*, u.prenom, u.nom
    FROM documents d
    JOIN utilisateurs u ON u.id = d.id_uploadeur
    WHERE d.id = ?
");
$doc->execute([$id]);
$doc = $doc->fetch();
if (!$doc) redirect('documents.php');

// Compter la vue (une seule fois par session)
if (empty($_SESSION['doc_vus'][$id])) {
    $db->prepare("UPDATE documents SET nb_vues = nb_vues + 1 WHERE id = ?")->execute([$id]);
    $_SESSION['doc_vus'][$id] = true;
}

// Générer résumé IA
if (isset($_GET['resume_ia']) && !$doc['resume_ia']) {
    $prompt  = "Génère un résumé académique et attrayant (4-5 phrases) du document suivant :\n";
    $prompt .= "Titre : {$doc['titre']}\nAuteur : {$doc['auteur_doc']}\n";
    $prompt .= "Catégorie : {$doc['categorie']}\nDescription : {$doc['description']}\n";
    $prompt .= "Donne une synthèse claire qui donne envie de lire ce document.";
    $resume = ollamaChat($prompt);
    $db->prepare("UPDATE documents SET resume_ia = ? WHERE id = ?")->execute([$resume, $id]);
    $doc['resume_ia'] = $resume;
    redirect("document_detail.php?id=$id");
}

// Supprimer le document (propriétaire ou admin)
if (isset($_GET['supprimer']) && estConnecte() &&
    ($doc['id_uploadeur'] == $_SESSION['user_id'] || estAdmin())) {
    if (file_exists(PDF_DIR . $doc['fichier']))          unlink(PDF_DIR . $doc['fichier']);
    if ($doc['couverture'] && file_exists(UPLOAD_DIR . $doc['couverture']))
        unlink(UPLOAD_DIR . $doc['couverture']);
    $db->prepare("DELETE FROM documents WHERE id = ?")->execute([$id]);
    flash('Document supprimé.');
    redirect('documents.php');
}

// Supprimer un commentaire (auteur ou admin)
if (isset($_GET['del_comment']) && estConnecte()) {
    $cid = (int)$_GET['del_comment'];
    $com = $db->prepare("SELECT * FROM commentaires_doc WHERE id = ?");
    $com->execute([$cid]);
    $com = $com->fetch();
    if ($com && ($com['id_lecteur'] == $_SESSION['user_id'] || estAdmin())) {
        $db->prepare("DELETE FROM commentaires_doc WHERE id = ?")->execute([$cid]);
        flash('Commentaire supprimé.');
    }
    redirect("document_detail.php?id=$id#commentaires");
}

// Ajouter un commentaire
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['commentaire'])) {
    requireLogin();
    $texte = trim($_POST['commentaire']);
    if (strlen($texte) > 0) {
        $db->prepare("INSERT INTO commentaires_doc (id_document, id_lecteur, commentaire) VALUES (?,?,?)")
           ->execute([$id, $_SESSION['user_id'], $texte]);
        flash('Commentaire publié !');
    }
    redirect("document_detail.php?id=$id#commentaires");
}

// Commentaires
$commentaires = $db->prepare("
    SELECT c.*, u.prenom, u.nom
    FROM commentaires_doc c
    JOIN utilisateurs u ON u.id = c.id_lecteur
    WHERE c.id_document = ?
    ORDER BY c.date_comment DESC
");
$commentaires->execute([$id]);
$commentaires = $commentaires->fetchAll();

// Docs similaires (même catégorie)
$similaires = $db->prepare("
    SELECT id, titre, auteur_doc, categorie, couverture
    FROM documents
    WHERE categorie = ? AND id != ?
    ORDER BY nb_vues DESC LIMIT 3
");
$similaires->execute([$doc['categorie'], $id]);
$similaires = $similaires->fetchAll();

$couv     = urlCouverture($doc['couverture'] ?? null);
$pdfUrl   = PDF_URL . $doc['fichier'];
$tailleMo = round($doc['taille'] / 1024 / 1024, 2);

$couleursCat = [
    'Mémoire'=>'#534AB7','Article'=>'#0F6E56',
    'Compte rendu'=>'#BA7517','Thèse'=>'#993C1D',
    'Rapport'=>'#3498db','Autre'=>'#8a8070',
];
$colCat = $couleursCat[$doc['categorie']] ?? '#8a8070';

$pageTitre  = $doc['titre'];
$pageActive = 'documents';
require_once 'includes/header.php';
?>

<div class="conteneur" style="padding-top:24px;">
  <div style="font-size:.85rem;color:var(--gris);">
    <a href="index.php"    style="color:var(--gris);">Accueil</a> /
    <a href="documents.php" style="color:var(--gris);">Documents</a> /
    <span style="color:var(--or);"><?= sanitize(mb_strimwidth($doc['titre'],0,50,'…')) ?></span>
  </div>
</div>

<div class="conteneur" style="padding-top:28px;padding-bottom:80px;">
<div style="display:grid;grid-template-columns:260px 1fr;gap:36px;align-items:start;" class="detail-grid">

  <!-- ══ COLONNE GAUCHE ══ -->
  <div class="detail-sidebar" style="position:sticky;top:88px;">

    <!-- Couverture -->
    <div style="background:linear-gradient(135deg,#1a1510,#2a2018);
      border:1px solid rgba(201,168,76,.2);border-radius:var(--rayon-lg);
      height:340px;overflow:hidden;box-shadow:var(--ombre);
      display:flex;align-items:center;justify-content:center;margin-bottom:18px;">
      <?php if ($couv): ?>
        <img src="<?= $couv ?>" style="width:100%;height:100%;object-fit:cover;">
      <?php else: ?>
        <div style="text-align:center;padding:20px;">
          <div style="font-size:4rem;margin-bottom:12px;">📄</div>
          <div style="font-family:var(--font-titre);font-size:1rem;color:var(--or);line-height:1.4;">
            <?= sanitize(mb_strimwidth($doc['titre'],0,50,'…')) ?>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Infos rapides -->
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
      border-radius:var(--rayon-lg);padding:18px;margin-bottom:16px;">
      <?php foreach([
        ['🏷️','Catégorie',   '<span style="color:'.$colCat.';font-weight:700;">'.$doc['categorie'].'</span>'],
        ['✍️','Auteur',      sanitize($doc['auteur_doc'])],
        ['📅','Publié le',   date('d/m/Y',strtotime($doc['date_upload']))],
        ['📦','Taille',      $tailleMo.' Mo'],
        ['👁️','Lectures',   number_format($doc['nb_vues'])],
        ['⬇️','Téléchargements', number_format($doc['nb_telechargements'])],
        ['💬','Commentaires',count($commentaires)],
      ] as [$ico,$lab,$val]): ?>
      <div style="display:flex;justify-content:space-between;padding:7px 0;
        border-bottom:1px solid rgba(255,255,255,.04);font-size:.82rem;">
        <span style="color:var(--gris);"><?= $ico ?> <?= $lab ?></span>
        <span style="color:var(--or-pale);text-align:right;"><?= $val ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Boutons actions -->
    <div style="display:flex;flex-direction:column;gap:10px;">
      <a href="document_download.php?id=<?= $id ?>" class="btn btn-or btn-full">
        ⬇️ Télécharger le PDF
      </a>
      <button onclick="toggleLecteur()" class="btn btn-contour btn-full" id="btnLecteur">
        📖 Lire dans le navigateur
      </button>
      <?php if (estConnecte() && ($doc['id_uploadeur'] == $_SESSION['user_id'] || estAdmin())): ?>
      <a href="?id=<?= $id ?>&supprimer=1" class="btn btn-danger btn-sm btn-full"
        onclick="return confirm('Supprimer définitivement ce document ?')">
        🗑 Supprimer
      </a>
      <?php endif; ?>
    </div>

    <!-- Docs similaires -->
    <?php if (!empty($similaires)): ?>
    <div style="margin-top:24px;">
      <div style="font-size:.78rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;margin-bottom:12px;">
        Dans la même catégorie
      </div>
      <?php foreach($similaires as $s): ?>
      <a href="document_detail.php?id=<?= $s['id'] ?>"
        style="display:flex;gap:10px;align-items:center;padding:10px;
          background:var(--brun);border:1px solid rgba(201,168,76,.1);
          border-radius:var(--rayon);margin-bottom:8px;text-decoration:none;
          transition:border-color .2s;"
        onmouseover="this.style.borderColor='var(--or)'"
        onmouseout="this.style.borderColor='rgba(201,168,76,.1)'">
        <div style="width:32px;height:44px;background:linear-gradient(135deg,#1a1510,#2a2018);
          border-radius:4px;display:flex;align-items:center;justify-content:center;
          font-size:1.1rem;flex-shrink:0;">📄</div>
        <span style="font-size:.8rem;color:var(--or-pale);line-height:1.3;
          display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
          <?= sanitize($s['titre']) ?>
        </span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- ══ COLONNE DROITE ══ -->
  <div>

    <!-- En-tête document -->
    <div style="margin-bottom:32px;">
      <span style="display:inline-block;background:<?= $colCat ?>22;color:<?= $colCat ?>;
        border:1px solid <?= $colCat ?>44;font-size:.75rem;font-weight:700;
        padding:3px 12px;border-radius:20px;margin-bottom:12px;">
        <?= $doc['categorie'] ?>
      </span>
      <h1 style="font-family:var(--font-titre);color:var(--creme);margin-bottom:8px;line-height:1.3;">
        <?= sanitize($doc['titre']) ?>
      </h1>
      <p style="color:var(--or);font-size:1rem;margin-bottom:4px;">✍️ <?= sanitize($doc['auteur_doc']) ?></p>
      <p style="font-size:.82rem;color:var(--gris);">
        Publié par <strong style="color:var(--or-pale);"><?= sanitize($doc['prenom'].' '.$doc['nom']) ?></strong>
        · <?= date('d F Y', strtotime($doc['date_upload'])) ?>
      </p>
    </div>

    <!-- Description -->
    <?php if ($doc['description']): ?>
    <div style="background:var(--brun);border-left:3px solid var(--or);
      border-radius:0 var(--rayon) var(--rayon) 0;padding:20px 24px;margin-bottom:28px;">
      <p style="color:var(--or-pale);line-height:1.8;margin:0;">
        <?= nl2br(sanitize($doc['description'])) ?>
      </p>
    </div>
    <?php endif; ?>

    <!-- ── RÉSUMÉ IA ── -->
    <div style="margin-bottom:32px;">
      <?php if ($doc['resume_ia']): ?>
      <div style="background:rgba(201,168,76,.07);border:1px solid rgba(201,168,76,.22);
        border-radius:var(--rayon-lg);padding:24px;">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">
          <div style="width:32px;height:32px;border-radius:50%;flex-shrink:0;
            background:linear-gradient(135deg,var(--or),var(--or-clair));
            display:flex;align-items:center;justify-content:center;font-size:.9rem;">🤖</div>
          <span style="font-size:.8rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;font-weight:700;">
            Résumé par Mistral IA
          </span>
        </div>
        <p style="color:var(--or-pale);font-style:italic;line-height:1.8;margin:0;white-space:pre-line;">
          <?= sanitize($doc['resume_ia']) ?>
        </p>
      </div>
      <?php else: ?>
      <a href="?id=<?= $id ?>&resume_ia=1" class="btn btn-contour btn-sm">
        🤖 Générer un résumé avec Mistral IA
      </a>
      <?php endif; ?>
    </div>

    <!-- ── LECTEUR PDF INTÉGRÉ ── -->
    <div id="lecteurPDF" style="display:none;margin-bottom:36px;">
      <div style="display:flex;justify-content:space-between;align-items:center;
        margin-bottom:12px;flex-wrap:wrap;gap:10px;">
        <h3 style="font-family:var(--font-titre);color:var(--creme);">📖 Lecture en ligne</h3>
        <div style="display:flex;gap:8px;">
          <button onclick="zoomPDF(-1)" class="btn btn-contour btn-sm">− Zoom</button>
          <button onclick="zoomPDF(1)"  class="btn btn-contour btn-sm">+ Zoom</button>
          <button onclick="toggleLecteur()" style="background:none;border:none;
            color:var(--gris);cursor:pointer;font-size:1.2rem;padding:4px 8px;">✕</button>
        </div>
      </div>
      <div style="border:1px solid rgba(201,168,76,.2);border-radius:var(--rayon-lg);
        overflow:hidden;background:#1a1510;">
        <iframe id="iframePDF"
          src=""
          style="width:100%;height:700px;border:none;display:block;"
          title="Lecteur PDF">
        </iframe>
      </div>
      <p style="font-size:.78rem;color:var(--gris);margin-top:8px;text-align:center;">
        Si le PDF ne s'affiche pas, <a href="document_download.php?id=<?= $id ?>" style="color:var(--or);">téléchargez-le</a>.
      </p>
    </div>

    <!-- ── COMMENTAIRES ── -->
    <div id="commentaires" style="border-top:1px solid rgba(201,168,76,.15);padding-top:36px;">
      <h3 style="font-family:var(--font-titre);color:var(--creme);margin-bottom:24px;">
        💬 Commentaires (<?= count($commentaires) ?>)
      </h3>

      <!-- Formulaire -->
      <?php if (estConnecte()): ?>
      <div style="background:var(--brun);border:1px solid rgba(201,168,76,.18);
        border-radius:var(--rayon-lg);padding:22px;margin-bottom:28px;">
        <h4 style="font-family:var(--font-titre);color:var(--or);margin-bottom:16px;">Laisser un commentaire</h4>
        <form method="post">
          <div class="form-groupe">
            <textarea name="commentaire" rows="4"
              placeholder="Votre commentaire sur ce document…" required></textarea>
          </div>
          <button type="submit" class="btn btn-or btn-sm">Publier</button>
        </form>
      </div>
      <?php else: ?>
      <div style="background:rgba(201,168,76,.06);border:1px solid rgba(201,168,76,.15);
        border-radius:var(--rayon);padding:18px;margin-bottom:24px;text-align:center;">
        <a href="auth/login.php" style="color:var(--or);font-weight:700;">Connectez-vous</a>
        <span style="color:var(--gris);"> pour laisser un commentaire.</span>
      </div>
      <?php endif; ?>

      <!-- Liste commentaires -->
      <?php if (empty($commentaires)): ?>
      <p style="color:var(--gris);text-align:center;padding:24px 0;">
        Aucun commentaire pour l'instant. Soyez le premier !
      </p>
      <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:14px;">
        <?php foreach($commentaires as $c): ?>
        <div style="background:var(--brun);border:1px solid rgba(201,168,76,.12);
          border-radius:var(--rayon-lg);padding:18px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;flex-wrap:wrap;gap:8px;">
            <div style="display:flex;align-items:center;gap:10px;">
              <div style="width:34px;height:34px;border-radius:50%;flex-shrink:0;
                background:linear-gradient(135deg,var(--or),var(--or-clair));
                display:flex;align-items:center;justify-content:center;
                font-family:var(--font-titre);font-size:.85rem;font-weight:700;color:var(--noir);">
                <?= strtoupper(substr($c['prenom'],0,1).substr($c['nom'],0,1)) ?>
              </div>
              <div>
                <strong style="color:var(--or-pale);font-size:.875rem;">
                  <?= sanitize($c['prenom'].' '.$c['nom']) ?>
                </strong>
                <div style="font-size:.75rem;color:var(--gris);">
                  <?= date('d/m/Y à H\hi', strtotime($c['date_comment'])) ?>
                </div>
              </div>
            </div>
            <?php if (estConnecte() && ($c['id_lecteur']==$_SESSION['user_id'] || estAdmin())): ?>
            <a href="?id=<?= $id ?>&del_comment=<?= $c['id'] ?>#commentaires"
              style="font-size:.75rem;color:var(--danger);"
              onclick="return confirm('Supprimer ce commentaire ?')">🗑 Supprimer</a>
            <?php endif; ?>
          </div>
          <p style="color:var(--or-pale);font-size:.875rem;line-height:1.7;margin:0;">
            <?= nl2br(sanitize($c['commentaire'])) ?>
          </p>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

  </div><!-- fin colonne droite -->
</div><!-- fin grid -->
</div><!-- fin conteneur -->

<script>
/* ── Lecteur PDF ── */
let lecteurOuvert = false;

function toggleLecteur() {
  const div = document.getElementById('lecteurPDF');
  const btn = document.getElementById('btnLecteur');
  lecteurOuvert = !lecteurOuvert;
  if (lecteurOuvert) {
    document.getElementById('iframePDF').src = '<?= $pdfUrl ?>';
    div.style.display = 'block';
    btn.textContent   = '✕ Fermer le lecteur';
    div.scrollIntoView({ behavior: 'smooth', block: 'start' });
  } else {
    div.style.display = 'none';
    document.getElementById('iframePDF').src = '';
    btn.textContent   = '📖 Lire dans le navigateur';
  }
}

/* ── Zoom PDF (redimensionne l'iframe) ── */
let hauteurPDF = 700;
function zoomPDF(dir) {
  hauteurPDF = Math.min(Math.max(hauteurPDF + dir * 100, 400), 1200);
  document.getElementById('iframePDF').style.height = hauteurPDF + 'px';
}
</script>

<?php require_once 'includes/footer.php'; ?>