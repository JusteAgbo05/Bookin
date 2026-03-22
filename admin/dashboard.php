<?php
require_once '../config/session.php';
require_once '../config/connexion.php';
require_once '../includes/upload.php';
requireAdmin();

$pageTitre  = 'Dashboard Admin';
$pageActive = 'admin';
$db = getDB();

// Gestion actions CRUD
$action = $_POST['action'] ?? $_GET['action'] ?? '';

if ($action === 'supprimer' && isset($_GET['id'])) {
    // Supprimer aussi la couverture
    $ancien = $db->prepare("SELECT couverture FROM livres WHERE id=?");
    $ancien->execute([(int)$_GET['id']]);
    $ancien = $ancien->fetchColumn();
    if ($ancien && file_exists(UPLOAD_DIR . $ancien)) unlink(UPLOAD_DIR . $ancien);

    $db->prepare("DELETE FROM livres WHERE id=?")->execute([(int)$_GET['id']]);
    flash("Livre supprimé.");
    redirect('/bibliotheque/admin/dashboard.php');
}

if ($action === 'ajouter' && $_SERVER['REQUEST_METHOD']==='POST') {
    $couverture = null;
    if (!empty($_FILES['couverture']['name'])) {
        $res = uploaderCouverture($_FILES['couverture']);
        if ($res['succes']) $couverture = $res['fichier'];
        else { flash($res['erreur'], 'error'); redirect('/bibliotheque/admin/dashboard.php'); }
    }

    // Upload PDF du livre
    $fichierPdf = null;
    if (!empty($_FILES['fichier_pdf']['name']) && $_FILES['fichier_pdf']['error'] === UPLOAD_ERR_OK) {
        $pdfDir = __DIR__ . '/../assets/livres-pdf/';
        if (!is_dir($pdfDir)) mkdir($pdfDir, 0755, true);
        $mime = mime_content_type($_FILES['fichier_pdf']['tmp_name']);
        if ($mime === 'application/pdf') {
            $nomPdf = uniqid('livre_', true) . '.pdf';
            if (move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], $pdfDir . $nomPdf)) {
                $fichierPdf = $nomPdf;
            }
        } else {
            flash('Le fichier PDF du livre est invalide.', 'error');
            redirect('/bibliotheque/admin/dashboard.php');
        }
    }

    $db->prepare("INSERT INTO livres (titre,auteur,description,maison_edition,annee_publication,isbn,genre,langue,nombre_exemplaire,couverture,fichier_pdf,ajoute_par)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")
      ->execute([
        trim($_POST['titre']), trim($_POST['auteur']), trim($_POST['description']),
        trim($_POST['maison_edition']), $_POST['annee_publication'] ?: null,
        trim($_POST['isbn']) ?: null, trim($_POST['genre']),
        $_POST['langue'] ?? 'Français', (int)$_POST['nombre_exemplaire'],
        $couverture, $fichierPdf, $_SESSION['user_id']
      ]);
    flash("Livre ajouté !");
    redirect('/bibliotheque/admin/dashboard.php');
}

if ($action === 'modifier' && $_SERVER['REQUEST_METHOD']==='POST') {
    $idLivre    = (int)$_POST['id'];
    $anciens    = $db->prepare("SELECT couverture, fichier_pdf FROM livres WHERE id=?");
    $anciens->execute([$idLivre]);
    $anciens    = $anciens->fetch();
    $ancienFich = $anciens['couverture'];
    $ancienPdf  = $anciens['fichier_pdf'];

    $couverture = $ancienFich;
    if (!empty($_FILES['couverture']['name'])) {
        $res = uploaderCouverture($_FILES['couverture'], $ancienFich);
        if ($res['succes']) $couverture = $res['fichier'];
        else { flash($res['erreur'], 'error'); redirect('/bibliotheque/admin/dashboard.php'); }
    }
    if (isset($_POST['supprimer_couverture']) && $ancienFich) {
        if (file_exists(UPLOAD_DIR . $ancienFich)) unlink(UPLOAD_DIR . $ancienFich);
        $couverture = null;
    }

    // Upload nouveau PDF du livre
    $fichierPdf = $ancienPdf;
    $pdfDir = __DIR__ . '/../assets/livres-pdf/';
    if (!empty($_FILES['fichier_pdf']['name']) && $_FILES['fichier_pdf']['error'] === UPLOAD_ERR_OK) {
        if (!is_dir($pdfDir)) mkdir($pdfDir, 0755, true);
        $mime = mime_content_type($_FILES['fichier_pdf']['tmp_name']);
        if ($mime === 'application/pdf') {
            $nomPdf = uniqid('livre_', true) . '.pdf';
            if (move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], $pdfDir . $nomPdf)) {
                if ($ancienPdf && file_exists($pdfDir . $ancienPdf)) unlink($pdfDir . $ancienPdf);
                $fichierPdf = $nomPdf;
            }
        }
    }
    if (isset($_POST['supprimer_pdf']) && $ancienPdf) {
        if (file_exists($pdfDir . $ancienPdf)) unlink($pdfDir . $ancienPdf);
        $fichierPdf = null;
    }

    $db->prepare("UPDATE livres SET titre=?,auteur=?,description=?,maison_edition=?,annee_publication=?,isbn=?,genre=?,langue=?,nombre_exemplaire=?,couverture=?,fichier_pdf=? WHERE id=?")
      ->execute([
        trim($_POST['titre']), trim($_POST['auteur']), trim($_POST['description']),
        trim($_POST['maison_edition']), $_POST['annee_publication'] ?: null,
        trim($_POST['isbn']) ?: null, trim($_POST['genre']),
        $_POST['langue'] ?? 'Français', (int)$_POST['nombre_exemplaire'],
        $couverture, $fichierPdf, $idLivre
      ]);
    flash("Livre modifié !");

    redirect('/bibliotheque/admin/dashboard.php');
}

// Stats
$stats = $db->query("SELECT
  (SELECT COUNT(*) FROM livres) AS livres,
  (SELECT COUNT(*) FROM utilisateurs WHERE role='lecteur') AS lecteurs,
  (SELECT COUNT(*) FROM liste_lecture WHERE statut='en_cours') AS emprunts,
  (SELECT COUNT(*) FROM liste_lecture WHERE statut='en_retard') AS retards
")->fetch();

// Livres avec pagination
$page    = max(1,(int)($_GET['page']??1));
$parPage = 15;
$total   = (int)$db->query("SELECT COUNT(*) FROM livres")->fetchColumn();
$pages   = ceil($total/$parPage);
$offset  = ($page-1)*$parPage;

$livres = $db->prepare("SELECT l.*, COALESCE(AVG(a.note),0) AS note_moy FROM livres l LEFT JOIN avis a ON a.id_livre=l.id GROUP BY l.id ORDER BY l.date_ajout DESC LIMIT ? OFFSET ?");
$livres->execute([$parPage, $offset]);
$livres = $livres->fetchAll();

// Livre à modifier
$livreEdit = null;
if ($action==='edit_form' && isset($_GET['id'])) {
    $s = $db->prepare("SELECT * FROM livres WHERE id=?");
    $s->execute([(int)$_GET['id']]);
    $livreEdit = $s->fetch();
}

require_once '../includes/header.php';
?>

<div class="conteneur" style="padding-top:40px;padding-bottom:80px;">

  <!-- Titre -->
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;flex-wrap:wrap;gap:16px;">
    <div>
      <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
        -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
        Tableau de bord
      </h1>
      <p style="color:var(--gris);">Administration · <?= sanitize($_SESSION['prenom']) ?></p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <a href="lecteurs.php" class="btn btn-contour btn-sm">👥 Lecteurs</a>
      <a href="emprunts.php" class="btn btn-contour btn-sm">📋 Emprunts</a>
      <button class="btn btn-or" onclick="toggleFormAjout()">+ Ajouter un livre</button>
    </div>
  </div>

  <!-- KPI -->
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:40px;">
    <?php foreach ([
      ['📚','Livres',$stats['livres'],'var(--or)'],
      ['👥','Lecteurs',$stats['lecteurs'],'#2ecc71'],
      ['🔄','Emprunts',$stats['emprunts'],'#3498db'],
      ['⚠️','En retard',$stats['retards'],'#e74c3c'],
    ] as [$ico,$lab,$val,$col]): ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);padding:20px;">
      <div style="font-size:1.5rem;"><?= $ico ?></div>
      <div style="font-family:var(--font-titre);font-size:2rem;font-weight:700;color:<?= $col ?>;margin:4px 0;"><?= $val ?></div>
      <div style="font-size:.8rem;color:var(--gris);text-transform:uppercase;letter-spacing:.08em;"><?= $lab ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Formulaire ajout / modification -->
  <div id="formAjout" style="display:<?= ($action==='edit_form'&&$livreEdit)?'block':'none' ?>;
    background:var(--brun);border:1px solid rgba(201,168,76,.25);border-radius:var(--rayon-lg);
    padding:32px;margin-bottom:40px;">
    <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:24px;">
      <?= $livreEdit ? 'Modifier le livre' : 'Ajouter un nouveau livre' ?>
    </h3>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="action" value="<?= $livreEdit?'modifier':'ajouter' ?>">
      <?php if ($livreEdit): ?><input type="hidden" name="id" value="<?= $livreEdit['id'] ?>"><?php endif; ?>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
        <div class="form-groupe">
          <label>Titre *</label>
          <input type="text" name="titre" required value="<?= sanitize($livreEdit['titre']??'') ?>">
        </div>
        <div class="form-groupe">
          <label>Auteur *</label>
          <input type="text" name="auteur" required value="<?= sanitize($livreEdit['auteur']??'') ?>">
        </div>
        <div class="form-groupe">
          <label>Genre</label>
          <input type="text" name="genre" value="<?= sanitize($livreEdit['genre']??'') ?>">
        </div>
        <div class="form-groupe">
          <label>Maison d'édition</label>
          <input type="text" name="maison_edition" value="<?= sanitize($livreEdit['maison_edition']??'') ?>">
        </div>
        <div class="form-groupe">
          <label>Année publication</label>
          <input type="number" name="annee_publication" min="1000" max="<?= date('Y') ?>" value="<?= $livreEdit['annee_publication']??'' ?>">
        </div>
        <div class="form-groupe">
          <label>ISBN</label>
          <input type="text" name="isbn" value="<?= sanitize($livreEdit['isbn']??'') ?>">
        </div>
        <div class="form-groupe">
          <label>Langue</label>
          <select name="langue">
            <?php foreach (['Français','Anglais','Espagnol','Arabe','Autres'] as $l): ?>
              <option <?= ($livreEdit['langue']??'Français')===$l?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-groupe">
          <label>Nombre d'exemplaires *</label>
          <input type="number" name="nombre_exemplaire" min="0" required value="<?= $livreEdit['nombre_exemplaire']??1 ?>">
        </div>
      </div>
      <div class="form-groupe">
        <label>Description</label>
        <textarea name="description"><?= sanitize($livreEdit['description']??'') ?></textarea>
      </div>

      <!-- Couverture -->
      <div class="form-groupe">
        <label>Couverture du livre <span style="color:var(--gris);font-size:.75rem;text-transform:none;">(JPG, PNG, WEBP — max 2 Mo)</span></label>
        <div style="display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;">

          <!-- Aperçu couverture actuelle -->
          <div id="apercu-couverture" style="width:100px;height:140px;border-radius:var(--rayon);
            background:linear-gradient(135deg,#1a1510,#2a2018);border:1px solid rgba(201,168,76,.2);
            display:flex;align-items:center;justify-content:center;font-size:2.5rem;
            overflow:hidden;flex-shrink:0;">
            <?php if (!empty($livreEdit['couverture']) && file_exists(UPLOAD_DIR.$livreEdit['couverture'])): ?>
              <img id="imgApercu" src="<?= UPLOAD_URL.sanitize($livreEdit['couverture']) ?>"
                style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
              <span id="emojiApercu">📖</span>
              <img id="imgApercu" src="" style="width:100%;height:100%;object-fit:cover;display:none;">
            <?php endif; ?>
          </div>

          <div style="flex:1;min-width:200px;">
            <!-- Zone de drop -->
            <label for="inputCouverture" id="zoneDrop"
              style="display:flex;flex-direction:column;align-items:center;justify-content:center;
                gap:8px;padding:20px;border:2px dashed rgba(201,168,76,.3);border-radius:var(--rayon);
                cursor:pointer;transition:all .3s;text-align:center;"
              ondragover="event.preventDefault();this.style.borderColor='var(--or)'"
              ondragleave="this.style.borderColor='rgba(201,168,76,.3)'"
              ondrop="dropFichier(event)">
              <span style="font-size:1.5rem;">📁</span>
              <span style="font-size:.875rem;color:var(--or-pale);">Cliquer ou glisser une image ici</span>
              <span style="font-size:.75rem;color:var(--gris);">JPG, PNG, WEBP · max 2 Mo</span>
            </label>
            <input type="file" name="couverture" id="inputCouverture"
              accept="image/jpeg,image/png,image/webp,image/gif"
              style="display:none;" onchange="previsualiser(this)">
            <div id="nomFichier" style="font-size:.8rem;color:var(--gris);margin-top:8px;"></div>

            <?php if (!empty($livreEdit['couverture'])): ?>
            <label style="display:flex;align-items:center;gap:8px;margin-top:12px;cursor:pointer;font-size:.85rem;color:var(--danger);">
              <input type="checkbox" name="supprimer_couverture" value="1"
                style="accent-color:var(--danger);" onchange="toggleSuppression(this)">
              Supprimer la couverture actuelle
            </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- PDF du livre (lecture en ligne) -->
      <div class="form-groupe">
        <label>
          📄 Fichier PDF du livre
          <span style="color:var(--gris);font-size:.75rem;text-transform:none;"> — Permet la lecture en ligne (max 50 Mo)</span>
        </label>

        <?php if (!empty($livreEdit['fichier_pdf'])): ?>
        <div style="display:flex;align-items:center;gap:12px;background:rgba(39,174,96,.08);
          border:1px solid rgba(39,174,96,.25);border-radius:var(--rayon);padding:12px 16px;margin-bottom:12px;">
          <span style="font-size:1.2rem;">📄</span>
          <div style="flex:1;">
            <div style="font-size:.85rem;color:#2ecc71;font-weight:700;">PDF déjà uploadé</div>
            <div style="font-size:.75rem;color:var(--gris);"><?= sanitize($livreEdit['fichier_pdf']) ?></div>
          </div>
          <a href="/bibliotheque/lire.php?id=<?= $livreEdit['id'] ?>"
            target="_blank" class="btn btn-contour btn-sm">👁 Voir</a>
        </div>
        <label style="display:flex;align-items:center;gap:8px;margin-bottom:12px;cursor:pointer;font-size:.85rem;color:var(--danger);">
          <input type="checkbox" name="supprimer_pdf" value="1" style="accent-color:var(--danger);">
          Supprimer le PDF actuel
        </label>
        <div style="font-size:.8rem;color:var(--gris);margin-bottom:8px;">Ou remplacer par un nouveau :</div>
        <?php endif; ?>

        <label id="zonePDF" for="inputPDF"
          style="display:flex;flex-direction:column;align-items:center;justify-content:center;
            gap:8px;padding:24px;border:2px dashed rgba(201,168,76,.25);border-radius:var(--rayon);
            cursor:pointer;transition:all .3s;text-align:center;"
          ondragover="event.preventDefault();this.style.borderColor='var(--or)';this.style.background='rgba(201,168,76,.05)'"
          ondragleave="this.style.borderColor='rgba(201,168,76,.25)';this.style.background='none'"
          ondrop="dropPDF(event)">
          <span style="font-size:2rem;">📄</span>
          <span style="font-size:.875rem;color:var(--or-pale);">Cliquer ou glisser le PDF du livre ici</span>
          <span style="font-size:.75rem;color:var(--gris);">Format PDF uniquement · max 50 Mo</span>
        </label>
        <input type="file" id="inputPDF" name="fichier_pdf" accept="application/pdf"
          style="display:none;" onchange="afficherNomPDF(this)">
        <div id="nomPDFLivre" style="font-size:.82rem;color:var(--or);margin-top:8px;display:none;"></div>
      </div>

      <div style="display:flex;gap:12px;">
        <button type="submit" class="btn btn-or"><?= $livreEdit?'Enregistrer':'Ajouter le livre' ?></button>
        <button type="button" class="btn btn-contour" onclick="toggleFormAjout()">Annuler</button>
      </div>
    </form>
  </div>

  <!-- Table des livres -->
  <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);overflow:hidden;">
    <div style="padding:20px 24px;border-bottom:1px solid rgba(201,168,76,.15);display:flex;justify-content:space-between;align-items:center;">
      <h3 style="font-family:var(--font-titre);color:var(--creme);">Catalogue (<?= $total ?> livres)</h3>
    </div>
    <div style="overflow-x:auto;">
      <table class="tableau">
        <thead>
          <tr><th>Couverture</th><th>Titre</th><th>Auteur</th><th>Genre</th><th>Exemplaires</th><th>Note</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php foreach ($livres as $l): ?>
          <tr>
            <td>
              <div style="width:40px;height:56px;border-radius:4px;overflow:hidden;
                background:linear-gradient(135deg,#1a1510,#2a2018);
                display:flex;align-items:center;justify-content:center;font-size:1.2rem;">
                <?php if (!empty($l['couverture']) && file_exists(UPLOAD_DIR.$l['couverture'])): ?>
                  <img src="<?= UPLOAD_URL.sanitize($l['couverture']) ?>" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                  📖
                <?php endif; ?>
              </div>
            </td>
            <td style="max-width:220px;">
              <a href="/bibliotheque/details.php?id=<?= $l['id'] ?>" style="color:var(--or);">
                <?= sanitize($l['titre']) ?>
              </a>
            </td>
            <td><?= sanitize($l['auteur']) ?></td>
            <td><span style="font-size:.78rem;background:rgba(201,168,76,.1);color:var(--or);padding:3px 10px;border-radius:20px;">
              <?= sanitize($l['genre']??'—') ?>
            </span></td>
            <td>
              <span style="font-weight:700;color:<?= $l['nombre_exemplaire']>0?'#2ecc71':'#e74c3c' ?>;">
                <?= $l['nombre_exemplaire'] ?>
              </span>
            </td>
            <td style="color:var(--or);">
              <?= $l['note_moy'] > 0 ? '★ '.number_format($l['note_moy'],1) : '—' ?>
            </td>
            <td>
              <div style="display:flex;gap:8px;">
                <a href="?action=edit_form&id=<?= $l['id'] ?>" class="btn btn-contour btn-sm" onclick="document.getElementById('formAjout').style.display='block'">✏️</a>
                <a href="?action=supprimer&id=<?= $l['id'] ?>" class="btn btn-danger btn-sm"
                  onclick="return confirm('Supprimer «<?= sanitize($l['titre']) ?>» ?')">🗑</a>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div class="pagination" style="margin-top:24px;">
    <?php for ($p=1;$p<=$pages;$p++): ?>
      <?php if ($p===$page): ?>
        <span class="actif"><?= $p ?></span>
      <?php else: ?>
        <a href="?page=<?= $p ?>"><?= $p ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<script>
function toggleFormAjout() {
  const f = document.getElementById('formAjout');
  f.style.display = f.style.display === 'none' ? 'block' : 'none';
  if (f.style.display === 'block') f.scrollIntoView({behavior:'smooth'});
}
<?php if ($action==='edit_form' && $livreEdit): ?>
document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('formAjout').scrollIntoView({behavior:'smooth'});
});
<?php endif; ?>

function previsualiser(input) {
  if (!input.files || !input.files[0]) return;
  const fichier = input.files[0];
  document.getElementById('nomFichier').textContent = fichier.name + ' (' + (fichier.size/1024).toFixed(0) + ' Ko)';
  const reader = new FileReader();
  reader.onload = e => {
    const img = document.getElementById('imgApercu');
    const emoji = document.getElementById('emojiApercu');
    img.src = e.target.result;
    img.style.display = 'block';
    if (emoji) emoji.style.display = 'none';
    document.getElementById('zoneDrop').style.borderColor = 'var(--or)';
  };
  reader.readAsDataURL(fichier);
}

function dropFichier(event) {
  event.preventDefault();
  const dt = event.dataTransfer;
  if (dt.files.length) {
    const input = document.getElementById('inputCouverture');
    input.files = dt.files;
    previsualiser(input);
  }
  event.currentTarget.style.borderColor = 'rgba(201,168,76,.3)';
}

function afficherNomPDF(input) {
  if (!input.files[0]) return;
  const f = input.files[0];
  const div = document.getElementById('nomPDFLivre');
  div.style.display = 'block';
  div.textContent = '📄 ' + f.name + ' (' + (f.size/1024/1024).toFixed(1) + ' Mo)';
  document.getElementById('zonePDF').style.borderColor = 'var(--or)';
  document.getElementById('zonePDF').style.background = 'rgba(201,168,76,.05)';
}
function dropPDF(e) {
  e.preventDefault();
  const input = document.getElementById('inputPDF');
  if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; afficherNomPDF(input); }
  e.currentTarget.style.borderColor = 'rgba(201,168,76,.25)';
  e.currentTarget.style.background  = 'none';
}
</script>

<?php require_once '../includes/footer.php'; ?>