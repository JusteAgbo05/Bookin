<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
require_once 'includes/upload.php';

$pageTitre  = 'Espace Documentaire';
$pageActive = 'documents';
$db = getDB();

/* ── Constantes PDF ── */
define('PDF_DIR',      __DIR__ . '/assets/pdf/');
define('PDF_URL',      '/bibliotheque/assets/pdf/');
define('PDF_MAX_SIZE', 20 * 1024 * 1024); // 20 Mo

/* ── Upload d'un nouveau document ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    requireLogin();

    $titre      = trim($_POST['titre']      ?? '');
    $auteurDoc  = trim($_POST['auteur_doc'] ?? '');
    $desc       = trim($_POST['description']?? '');
    $categorie  = $_POST['categorie']       ?? 'Autre';
    $categories = ['Mémoire','Article','Compte rendu','Thèse','Rapport','Autre'];

    if (!$titre || !$auteurDoc) {
        flash('Le titre et l\'auteur sont obligatoires.', 'error');
        redirect('documents.php');
    }
    if (!in_array($categorie, $categories)) $categorie = 'Autre';

    // Vérif PDF
    $pdf = $_FILES['fichier_pdf'] ?? null;
    if (!$pdf || $pdf['error'] !== UPLOAD_ERR_OK) {
        flash('Veuillez sélectionner un fichier PDF.', 'error');
        redirect('documents.php');
    }
    if ($pdf['size'] > PDF_MAX_SIZE) {
        flash('Le fichier dépasse 20 Mo.', 'error');
        redirect('documents.php');
    }
    $mime = mime_content_type($pdf['tmp_name']);
    if ($mime !== 'application/pdf') {
        flash('Seuls les fichiers PDF sont acceptés.', 'error');
        redirect('documents.php');
    }

    // Sauvegarde PDF
    if (!is_dir(PDF_DIR)) mkdir(PDF_DIR, 0755, true);
    $nomFichier = uniqid('doc_', true) . '.pdf';
    if (!move_uploaded_file($pdf['tmp_name'], PDF_DIR . $nomFichier)) {
        flash('Erreur lors de la sauvegarde du fichier.', 'error');
        redirect('documents.php');
    }

    // Couverture optionnelle
    $couverture = null;
    if (!empty($_FILES['couverture']['name'])) {
        $res = uploaderCouverture($_FILES['couverture']);
        if ($res['succes']) $couverture = $res['fichier'];
    }

    $db->prepare("INSERT INTO documents (titre, auteur_doc, description, categorie, fichier, taille, couverture, id_uploadeur)
        VALUES (?,?,?,?,?,?,?,?)")
       ->execute([$titre, $auteurDoc, $desc, $categorie, $nomFichier, $pdf['size'], $couverture, $_SESSION['user_id']]);

    flash('Document publié avec succès ! 🎉');
    redirect('documents.php');
}

/* ── Filtres & recherche ── */
$q         = trim($_GET['q']         ?? '');
$categorie = trim($_GET['categorie'] ?? '');
$tri       = $_GET['tri']            ?? 'recent';
$page      = max(1, (int)($_GET['page'] ?? 1));
$parPage   = 12;

$where  = ['1=1'];
$params = [];
if ($q) {
    $where[]  = "(d.titre LIKE ? OR d.auteur_doc LIKE ? OR d.description LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($categorie) {
    $where[]  = "d.categorie = ?";
    $params[] = $categorie;
}
$whereStr = implode(' AND ', $where);
$orderMap = ['recent'=>'d.date_upload DESC','vus'=>'d.nb_vues DESC','telecharges'=>'d.nb_telechargements DESC','az'=>'d.titre ASC'];
$order    = $orderMap[$tri] ?? 'd.date_upload DESC';

$stmtC = $db->prepare("SELECT COUNT(*) FROM documents d WHERE $whereStr");
$stmtC->execute($params);
$total  = (int)$stmtC->fetchColumn();
$pages  = max(1, ceil($total / $parPage));
$offset = ($page - 1) * $parPage;

$stmtD = $db->prepare("
    SELECT d.*, u.prenom, u.nom,
           (SELECT COUNT(*) FROM commentaires_doc c WHERE c.id_document = d.id) AS nb_commentaires
    FROM documents d
    JOIN utilisateurs u ON u.id = d.id_uploadeur
    WHERE $whereStr
    ORDER BY $order
    LIMIT ? OFFSET ?
");
$stmtD->execute([...$params, $parPage, $offset]);
$documents = $stmtD->fetchAll();

// Stats rapides
$statsDoc = $db->query("SELECT
    COUNT(*) AS total,
    SUM(nb_telechargements) AS dl_total,
    SUM(nb_vues) AS vues_total,
    COUNT(DISTINCT categorie) AS nb_cats
FROM documents")->fetch();

require_once 'includes/header.php';
?>

<!-- ── En-tête ── -->
<div style="background:linear-gradient(135deg,rgba(201,168,76,.08) 0%,transparent 60%),
  linear-gradient(180deg,rgba(201,168,76,.05) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.12);padding:clamp(36px,6vw,72px) 0;">
  <div class="conteneur">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:24px;">
      <div>
        <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
          border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
          font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
          📄 Espace collaboratif
        </div>
        <h1 style="background:linear-gradient(135deg,var(--or),var(--or-clair));
          -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;
          margin-bottom:8px;">
          Espace Documentaire
        </h1>
        <p style="color:var(--gris);max-width:520px;">
          Partagez vos mémoires, articles et comptes rendus avec la communauté. Lisez et téléchargez les travaux des autres lecteurs.
        </p>
      </div>
      <?php if (estConnecte()): ?>
      <button onclick="toggleFormUpload()" class="btn btn-or btn-lg">
        + Publier un document
      </button>
      <?php else: ?>
      <a href="auth/login.php" class="btn btn-contour btn-lg">
        Connectez-vous pour publier
      </a>
      <?php endif; ?>
    </div>
  </div>
</div>

<div class="conteneur" style="padding-top:36px;padding-bottom:80px;">

  <!-- Stats rapides -->
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:40px;" class="stats-grid">
    <?php foreach([
      ['📄', $statsDoc['total'],       'Documents'],
      ['👁️', $statsDoc['vues_total'],  'Lectures'],
      ['⬇️', $statsDoc['dl_total'],    'Téléchargements'],
      ['🏷️', $statsDoc['nb_cats'],    'Catégories'],
    ] as [$ico,$val,$lab]): ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.14);
      border-radius:var(--rayon-lg);padding:20px;text-align:center;">
      <div style="font-size:1.6rem;margin-bottom:6px;"><?= $ico ?></div>
      <div style="font-family:var(--font-titre);font-size:1.8rem;font-weight:700;
        background:linear-gradient(135deg,var(--or),var(--or-clair));
        -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
        <?= number_format((int)$val) ?>
      </div>
      <div style="font-size:.78rem;color:var(--gris);text-transform:uppercase;letter-spacing:.07em;"><?= $lab ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- ── Formulaire upload (caché par défaut) ── -->
  <?php if (estConnecte()): ?>
  <div id="formUpload" style="display:none;background:var(--brun);border:1px solid rgba(201,168,76,.25);
    border-radius:var(--rayon-lg);padding:clamp(20px,3vw,36px);margin-bottom:40px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;">
      <h3 style="font-family:var(--font-titre);color:var(--or);">📤 Publier un document</h3>
      <button onclick="toggleFormUpload()" style="background:none;border:none;color:var(--gris);cursor:pointer;font-size:1.3rem;">✕</button>
    </div>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="upload">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-groupe">
          <label>Titre du document *</label>
          <input type="text" name="titre" placeholder="Ex: Analyse des systèmes éducatifs…" required>
        </div>
        <div class="form-groupe">
          <label>Auteur du document *</label>
          <input type="text" name="auteur_doc" placeholder="Nom de l'auteur du travail" required>
        </div>
        <div class="form-groupe">
          <label>Catégorie</label>
          <select name="categorie">
            <?php foreach(['Mémoire','Article','Compte rendu','Thèse','Rapport','Autre'] as $cat): ?>
              <option value="<?= $cat ?>"><?= $cat ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-groupe">
          <label>Image de couverture <span style="color:var(--gris);font-size:.75rem;">(optionnel)</span></label>
          <input type="file" name="couverture" accept="image/*"
            style="background:rgba(255,255,255,.05);border:1px solid rgba(201,168,76,.22);
              border-radius:var(--rayon);padding:9px 14px;color:var(--creme);width:100%;">
        </div>
      </div>
      <div class="form-groupe">
        <label>Description / Résumé</label>
        <textarea name="description" placeholder="Décrivez brièvement le contenu de ce document…"></textarea>
      </div>

      <!-- Zone dépôt PDF -->
      <div class="form-groupe">
        <label>Fichier PDF * <span style="color:var(--gris);font-size:.75rem;">max 20 Mo</span></label>
        <label for="inputPDF" id="zonePDF"
          style="display:flex;flex-direction:column;align-items:center;justify-content:center;
            gap:10px;padding:32px;border:2px dashed rgba(201,168,76,.3);border-radius:var(--rayon);
            cursor:pointer;transition:all .3s;text-align:center;"
          ondragover="event.preventDefault();this.style.borderColor='var(--or)';this.style.background='rgba(201,168,76,.06)'"
          ondragleave="this.style.borderColor='rgba(201,168,76,.3)';this.style.background='none'"
          ondrop="dropPDF(event)">
          <span style="font-size:2.5rem;">📄</span>
          <span style="color:var(--or-pale);">Cliquer ou glisser votre PDF ici</span>
          <span style="font-size:.8rem;color:var(--gris);">Format PDF uniquement · max 20 Mo</span>
        </label>
        <input type="file" id="inputPDF" name="fichier_pdf" accept="application/pdf"
          style="display:none;" onchange="afficherNomPDF(this)" required>
        <div id="nomPDF" style="margin-top:10px;font-size:.85rem;color:var(--or);display:none;">
          <span id="txtNomPDF"></span>
          <span id="txtTaillePDF" style="color:var(--gris);margin-left:8px;"></span>
        </div>
      </div>

      <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-or">📤 Publier le document</button>
        <button type="button" class="btn btn-contour" onclick="toggleFormUpload()">Annuler</button>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <!-- ── Filtres ── -->
  <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
    border-radius:var(--rayon-lg);padding:20px 24px;margin-bottom:28px;">
    <form method="get" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
      <input type="text" name="q" value="<?= sanitize($q) ?>" placeholder="Rechercher un document…"
        style="flex:1;min-width:200px;background:rgba(255,255,255,.06);
          border:1px solid rgba(201,168,76,.22);border-radius:var(--rayon);
          padding:10px 16px;color:var(--creme);font-family:var(--font-corps);">
      <select name="categorie" style="background:var(--brun);border:1px solid rgba(201,168,76,.22);
        border-radius:var(--rayon);padding:10px 14px;color:var(--creme);font-family:var(--font-corps);">
        <option value="">Toutes les catégories</option>
        <?php foreach(['Mémoire','Article','Compte rendu','Thèse','Rapport','Autre'] as $cat): ?>
          <option value="<?= $cat ?>" <?= $categorie===$cat?'selected':'' ?>><?= $cat ?></option>
        <?php endforeach; ?>
      </select>
      <select name="tri" style="background:var(--brun);border:1px solid rgba(201,168,76,.22);
        border-radius:var(--rayon);padding:10px 14px;color:var(--creme);font-family:var(--font-corps);">
        <option value="recent"       <?= $tri==='recent'      ?'selected':'' ?>>Plus récents</option>
        <option value="vus"          <?= $tri==='vus'         ?'selected':'' ?>>Plus lus</option>
        <option value="telecharges"  <?= $tri==='telecharges' ?'selected':'' ?>>Plus téléchargés</option>
        <option value="az"           <?= $tri==='az'          ?'selected':'' ?>>A → Z</option>
      </select>
      <button type="submit" class="btn btn-or btn-sm">Filtrer</button>
      <?php if ($q || $categorie): ?>
        <a href="documents.php" class="btn btn-contour btn-sm">✕ Réinitialiser</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Compteur résultats -->
  <div style="font-size:.875rem;color:var(--gris);margin-bottom:20px;">
    <?= $total ?> document<?= $total>1?'s':'' ?> trouvé<?= $total>1?'s':'' ?>
    <?php if ($q): ?> pour <em style="color:var(--or);">"<?= sanitize($q) ?>"</em><?php endif; ?>
  </div>

  <!-- ── Grille documents ── -->
  <?php if (empty($documents)): ?>
  <div style="text-align:center;padding:80px 0;">
    <div style="font-size:4rem;margin-bottom:16px;">📭</div>
    <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:8px;">Aucun document</h3>
    <p style="color:var(--gris);">
      <?= $q ? 'Aucun résultat pour cette recherche.' : 'Soyez le premier à publier un document !' ?>
    </p>
    <?php if (estConnecte()): ?>
      <button onclick="toggleFormUpload()" class="btn btn-or" style="margin-top:20px;">+ Publier un document</button>
    <?php endif; ?>
  </div>
  <?php else: ?>

  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:var(--gap);">
    <?php foreach ($documents as $doc):
      $couv = urlCouverture($doc['couverture'] ?? null);
      $tailleKo = round($doc['taille'] / 1024);
      $tailleMo = $tailleKo > 999 ? round($tailleKo/1024, 1).' Mo' : $tailleKo.' Ko';
      $couleursCat = [
        'Mémoire'      => ['rgba(83,74,183,.2)','#534AB7'],
        'Article'      => ['rgba(15,110,86,.2)', '#0F6E56'],
        'Compte rendu' => ['rgba(186,117,23,.2)','#BA7517'],
        'Thèse'        => ['rgba(153,60,29,.2)', '#993C1D'],
        'Rapport'      => ['rgba(52,152,219,.2)','#3498db'],
        'Autre'        => ['rgba(138,128,112,.2)','#8a8070'],
      ];
      [$bgCat,$colCat] = $couleursCat[$doc['categorie']] ?? $couleursCat['Autre'];
    ?>
    <div class="doc-carte">
      <!-- Couverture / visuel -->
      <a href="document_detail.php?id=<?= $doc['id'] ?>" style="text-decoration:none;">
        <div class="doc-visuel">
          <?php if ($couv): ?>
            <img src="<?= $couv ?>" alt="<?= sanitize($doc['titre']) ?>"
              style="width:100%;height:100%;object-fit:cover;">
          <?php else: ?>
            <div class="doc-visuel-placeholder">
              <div style="font-size:3rem;margin-bottom:8px;">📄</div>
              <div style="font-family:var(--font-titre);font-size:1rem;color:var(--or);
                padding:0 16px;text-align:center;line-height:1.3;">
                <?= sanitize(mb_strimwidth($doc['titre'],0,40,'…')) ?>
              </div>
            </div>
          <?php endif; ?>
          <!-- Badge catégorie -->
          <span style="position:absolute;top:12px;left:12px;
            background:<?= $bgCat ?>;color:<?= $colCat ?>;
            font-size:.7rem;font-weight:700;padding:3px 10px;border-radius:20px;
            border:1px solid <?= $colCat ?>44;">
            <?= $doc['categorie'] ?>
          </span>
          <!-- Badge PDF -->
          <span style="position:absolute;top:12px;right:12px;
            background:rgba(192,57,43,.85);color:#fff;
            font-size:.65rem;font-weight:700;padding:3px 8px;border-radius:4px;">
            PDF
          </span>
        </div>
      </a>

      <!-- Infos -->
      <div class="doc-corps">
        <a href="document_detail.php?id=<?= $doc['id'] ?>" style="text-decoration:none;">
          <h3 class="doc-titre"><?= sanitize($doc['titre']) ?></h3>
        </a>
        <p class="doc-auteur">Par <?= sanitize($doc['auteur_doc']) ?></p>

        <?php if ($doc['description']): ?>
        <p style="font-size:.82rem;color:var(--gris);line-height:1.6;margin-bottom:12px;
          display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
          <?= sanitize($doc['description']) ?>
        </p>
        <?php endif; ?>

        <!-- Méta -->
        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:14px;">
          <span style="font-size:.72rem;color:var(--gris);display:flex;align-items:center;gap:4px;">
            👁 <?= number_format($doc['nb_vues']) ?> lecture<?= $doc['nb_vues']>1?'s':'' ?>
          </span>
          <span style="font-size:.72rem;color:var(--gris);display:flex;align-items:center;gap:4px;">
            ⬇ <?= number_format($doc['nb_telechargements']) ?> DL
          </span>
          <span style="font-size:.72rem;color:var(--gris);display:flex;align-items:center;gap:4px;">
            💬 <?= $doc['nb_commentaires'] ?>
          </span>
          <span style="font-size:.72rem;color:var(--gris);"><?= $tailleMo ?></span>
        </div>

        <!-- Uploadeur + date -->
        <div style="display:flex;justify-content:space-between;align-items:center;
          padding-top:12px;border-top:1px solid rgba(255,255,255,.05);">
          <span style="font-size:.78rem;color:var(--gris);">
            par <strong style="color:var(--or-pale);"><?= sanitize($doc['prenom'].' '.$doc['nom']) ?></strong>
          </span>
          <span style="font-size:.75rem;color:var(--gris);">
            <?= date('d/m/Y', strtotime($doc['date_upload'])) ?>
          </span>
        </div>

        <!-- Actions -->
        <div style="display:flex;gap:8px;margin-top:14px;">
          <a href="document_detail.php?id=<?= $doc['id'] ?>" class="btn btn-or btn-sm" style="flex:1;justify-content:center;">
            📖 Lire
          </a>
          <a href="document_download.php?id=<?= $doc['id'] ?>" class="btn btn-contour btn-sm">
            ⬇
          </a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php
    $qBase = http_build_query(array_filter(['q'=>$q,'categorie'=>$categorie,'tri'=>$tri]));
    if ($page>1): ?><a href="?<?= $qBase ?>&page=<?= $page-1 ?>">←</a><?php endif; ?>
    <?php for($p=max(1,$page-2);$p<=min($pages,$page+2);$p++): ?>
      <?php if($p===$page): ?><span class="actif"><?= $p ?></span>
      <?php else: ?><a href="?<?= $qBase ?>&page=<?= $p ?>"><?= $p ?></a><?php endif; ?>
    <?php endfor; ?>
    <?php if($page<$pages): ?><a href="?<?= $qBase ?>&page=<?= $page+1 ?>">→</a><?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<style>
.doc-carte {
  background: var(--brun);
  border: 1px solid rgba(201,168,76,.14);
  border-radius: var(--rayon-lg);
  overflow: hidden;
  transition: all .3s;
  display: flex; flex-direction: column;
}
.doc-carte:hover {
  border-color: var(--or);
  transform: translateY(-5px);
  box-shadow: var(--ombre-or), var(--ombre);
}
.doc-visuel {
  height: 200px; position: relative; overflow: hidden; flex-shrink: 0;
  background: linear-gradient(135deg,#1a1510,#2a2018);
}
.doc-visuel-placeholder {
  width:100%;height:100%;display:flex;flex-direction:column;
  align-items:center;justify-content:center;padding:20px;
}
.doc-corps  { padding: 18px; flex: 1; display: flex; flex-direction: column; }
.doc-titre  {
  font-family: var(--font-titre); font-size: 1rem; color: var(--creme);
  margin-bottom: 4px; transition: color .2s;
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
}
.doc-carte:hover .doc-titre { color: var(--or); }
.doc-auteur { font-size: .82rem; color: var(--or); margin-bottom: 10px; }
</style>

<script>
function toggleFormUpload() {
  const f = document.getElementById('formUpload');
  f.style.display = f.style.display === 'none' ? 'block' : 'none';
  if (f.style.display === 'block') f.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function afficherNomPDF(input) {
  if (!input.files[0]) return;
  const f = input.files[0];
  document.getElementById('nomPDF').style.display = 'block';
  document.getElementById('txtNomPDF').textContent = '📄 ' + f.name;
  document.getElementById('txtTaillePDF').textContent = '(' + (f.size/1024/1024).toFixed(2) + ' Mo)';
  document.getElementById('zonePDF').style.borderColor = 'var(--or)';
  document.getElementById('zonePDF').style.background  = 'rgba(201,168,76,.06)';
}

function dropPDF(e) {
  e.preventDefault();
  const input = document.getElementById('inputPDF');
  if (e.dataTransfer.files.length) {
    input.files = e.dataTransfer.files;
    afficherNomPDF(input);
  }
  e.currentTarget.style.borderColor = 'rgba(201,168,76,.3)';
  e.currentTarget.style.background  = 'none';
}
</script>

<?php require_once 'includes/footer.php'; ?>