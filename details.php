<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
require_once 'ia/ollama.php';
require_once 'includes/upload.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('/bibliotheque/livres.php');

$db    = getDB();
$livre = $db->prepare("SELECT l.*, u.prenom AS ajout_prenom FROM livres l LEFT JOIN utilisateurs u ON u.id = l.ajoute_par WHERE l.id = ?");
$livre->execute([$id]);
$livre = $livre->fetch();
if (!$livre) redirect('/bibliotheque/livres.php');

// Avis
$avis = $db->prepare("SELECT a.*, u.prenom, u.nom FROM avis a JOIN utilisateurs u ON u.id = a.id_lecteur WHERE a.id_livre = ? ORDER BY a.date_avis DESC");
$avis->execute([$id]);
$avis = $avis->fetchAll();

$noteMoy = count($avis) ? array_sum(array_column($avis, 'note')) / count($avis) : 0;

// Emprunt du livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireLogin();
    if ($_POST['action'] === 'emprunter' && $livre['nombre_exemplaire'] > 0) {
        $dejaEmprunte = $db->prepare("SELECT id FROM liste_lecture WHERE id_livre=? AND id_lecteur=? AND statut='en_cours'");
        $dejaEmprunte->execute([$id, $_SESSION['user_id']]);
        if (!$dejaEmprunte->fetch()) {
            $db->prepare("INSERT INTO liste_lecture (id_livre,id_lecteur,date_emprunt) VALUES (?,?,CURDATE())")->execute([$id, $_SESSION['user_id']]);
            $db->prepare("UPDATE livres SET nombre_exemplaire = nombre_exemplaire-1 WHERE id=?")->execute([$id]);
            $db->prepare("INSERT INTO historique (id_utilisateur,nom_utilisateur,id_livre,titre_livre,action) VALUES (?,?,?,?,'emprunt')")
               ->execute([$_SESSION['user_id'], $_SESSION['prenom'].' '.$_SESSION['nom'], $id, $livre['titre']]);
            flash("📖 Livre emprunté avec succès !");
        } else {
            flash("Vous avez déjà emprunté ce livre.", "error");
        }
        redirect("details.php?id=$id");
    }
    // Avis
    if ($_POST['action'] === 'avis') {
        $note = (int)($_POST['note'] ?? 0);
        $comm = trim($_POST['commentaire'] ?? '');
        if ($note >= 1 && $note <= 5) {
            $db->prepare("INSERT INTO avis (id_livre,id_lecteur,note,commentaire) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE note=VALUES(note),commentaire=VALUES(commentaire)")
               ->execute([$id, $_SESSION['user_id'], $note, $comm]);
            flash("Merci pour votre avis !");
        }
        redirect("details.php?id=$id");
    }
}

// Résumé IA (généré à la demande)
$resumeIA = null;
if (isset($_GET['resume_ia'])) {
    $resumeIA = ollamaResume($livre);
}

$pageTitre  = $livre['titre'];
$pageActive = 'livres';
require_once 'includes/header.php';
?>

<div class="conteneur" style="padding-top:40px;padding-bottom:80px;">

  <!-- Fil d'Ariane -->
  <div style="font-size:.85rem;color:var(--gris);margin-bottom:32px;">
    <a href="index.php" style="color:var(--gris);">Accueil</a> /
    <a href="livres.php" style="color:var(--gris);">Livres</a> /
    <span style="color:var(--or);"><?= sanitize($livre['titre']) ?></span>
  </div>

  <div style="display:grid;grid-template-columns:280px 1fr;gap:48px;align-items:start;">

    <!-- Couverture -->
    <div>
      <div style="background:linear-gradient(135deg,#1a1510,#2a2018);border:1px solid rgba(201,168,76,.2);
        border-radius:var(--rayon-lg);height:380px;display:flex;align-items:center;justify-content:center;
        position:sticky;top:90px;box-shadow:var(--ombre);overflow:hidden;">
        <?php $urlCouv = urlCouverture($livre['couverture'] ?? null); ?>
        <?php if ($urlCouv): ?>
          <img src="<?= $urlCouv ?>" alt="<?= sanitize($livre['titre']) ?>"
            style="width:100%;height:100%;object-fit:cover;">
        <?php else: ?>
          <span style="font-size:7rem;">📖</span>
        <?php endif; ?>
      </div>

      <!-- Infos rapides -->
      <div style="margin-top:20px;background:var(--brun);border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);padding:20px;">
        <?php
        $infos = [
          ['🏷️','Genre',      $livre['genre']],
          ['🌍','Langue',     $livre['langue']],
          ['🏢','Éditeur',    $livre['maison_edition']],
          ['📅','Publication', $livre['annee_publication']],
          ['📋','ISBN',       $livre['isbn']],
          ['📚','Exemplaires',$livre['nombre_exemplaire'].' disponible(s)'],
        ];
        foreach ($infos as [$ico,$lab,$val]):
          if (!$val) continue;
        ?>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.05);font-size:.85rem;">
          <span style="color:var(--gris);"><?= $ico ?> <?= $lab ?></span>
          <span style="color:var(--or-pale);text-align:right;max-width:55%;"><?= sanitize((string)$val) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Détails -->
    <div>
      <div class="carte-genre" style="margin-bottom:12px;"><?= sanitize($livre['genre'] ?? '') ?></div>

      <h1 style="font-family:var(--font-titre);color:var(--creme);margin-bottom:8px;">
        <?= sanitize($livre['titre']) ?>
      </h1>
      <div style="font-size:1.1rem;color:var(--or);margin-bottom:20px;">
        — <?= sanitize($livre['auteur']) ?>
      </div>

      <!-- Étoiles -->
      <?php if (count($avis)): ?>
      <div style="display:flex;align-items:center;gap:8px;margin-bottom:24px;">
        <div class="carte-etoiles" style="font-size:1.3rem;">
          <?php for($i=1;$i<=5;$i++): ?>
            <span class="etoile <?= $i<=round($noteMoy)?'':'vide' ?>">★</span>
          <?php endfor; ?>
        </div>
        <span style="color:var(--or);font-weight:700;"><?= number_format($noteMoy,1) ?>/5</span>
        <span style="color:var(--gris);font-size:.875rem;">(<?= count($avis) ?> avis)</span>
      </div>
      <?php endif; ?>

      <!-- Description -->
      <div style="background:var(--brun);border-left:3px solid var(--or);
        border-radius:0 var(--rayon) var(--rayon) 0;padding:20px 24px;margin-bottom:32px;">
        <p style="color:var(--or-pale);font-size:1rem;line-height:1.8;margin:0;">
          <?= nl2br(sanitize($livre['description'] ?? 'Aucune description disponible.')) ?>
        </p>
      </div>

      <!-- Résumé IA -->
      <div style="margin-bottom:32px;">
        <?php if ($resumeIA): ?>
        <div style="background:rgba(201,168,76,.08);border:1px solid rgba(201,168,76,.25);
          border-radius:var(--rayon-lg);padding:24px;">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:12px;color:var(--or);font-size:.85rem;letter-spacing:.08em;text-transform:uppercase;">
            🤖 Analyse de Mistral IA
          </div>
          <p style="color:var(--or-pale);margin:0;font-style:italic;line-height:1.8;"><?= nl2br(sanitize($resumeIA)) ?></p>
        </div>
        <?php else: ?>
        <a href="details.php?id=<?= $id ?>&resume_ia=1" class="btn btn-contour btn-sm">
          🤖 Générer un résumé IA avec Mistral
        </a>
        <?php endif; ?>
      </div>

      <!-- Actions -->
      <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:40px;">
        <?php if ($livre['fichier_pdf'] ?? null): ?>
          <a href="lire.php?id=<?= $id ?>" class="btn btn-or btn-lg">
            📖 Lire ce livre
          </a>
        <?php endif; ?>
        <?php if ($livre['nombre_exemplaire'] > 0): ?>
          <?php if (estConnecte()): ?>
          <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="emprunter">
            <button type="submit" class="btn <?= ($livre['fichier_pdf']??null)?'btn-contour':'btn-or' ?>">
              🔖 Emprunter
            </button>
          </form>
          <?php else: ?>
          <a href="auth/login.php" class="btn <?= ($livre['fichier_pdf']??null)?'btn-contour':'btn-or' ?>">
            🔖 Emprunter
          </a>
          <?php endif; ?>
        <?php else: ?>
          <button class="btn" style="background:rgba(192,57,43,.2);color:#e74c3c;border:1px solid rgba(192,57,43,.3);" disabled>
            ❌ Indisponible
          </button>
        <?php endif; ?>
        <a href="livres.php" class="btn btn-contour">← Retour</a>
      </div>

      <!-- Avis -->
      <div style="border-top:1px solid rgba(201,168,76,.15);padding-top:40px;">
        <h3 style="font-family:var(--font-titre);color:var(--creme);margin-bottom:24px;">
          Avis des lecteurs (<?= count($avis) ?>)
        </h3>

        <?php foreach ($avis as $a): ?>
        <div style="background:var(--brun);border:1px solid rgba(201,168,76,.12);
          border-radius:var(--rayon-lg);padding:20px;margin-bottom:16px;">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <span style="font-weight:700;color:var(--or-pale);">
              <?= sanitize($a['prenom']).' '.sanitize($a['nom'][0]).'. ' ?>
            </span>
            <div style="display:flex;gap:2px;">
              <?php for($i=1;$i<=5;$i++): ?>
                <span style="color:<?= $i<=$a['note']?'var(--or)':'var(--brun)' ?>;">★</span>
              <?php endfor; ?>
            </div>
          </div>
          <?php if ($a['commentaire']): ?>
          <p style="color:var(--gris);font-size:.9rem;margin:0;">"<?= sanitize($a['commentaire']) ?>"</p>
          <?php endif; ?>
          <div style="font-size:.75rem;color:var(--gris);margin-top:8px;">
            <?= date('d/m/Y', strtotime($a['date_avis'])) ?>
          </div>
        </div>
        <?php endforeach; ?>

        <!-- Formulaire avis -->
        <?php if (estConnecte()): ?>
        <div style="background:var(--brun);border:1px solid rgba(201,168,76,.2);border-radius:var(--rayon-lg);padding:24px;margin-top:24px;">
          <h4 style="font-family:var(--font-titre);color:var(--or);margin-bottom:20px;">Laisser un avis</h4>
          <form method="post">
            <input type="hidden" name="action" value="avis">
            <div class="form-groupe">
              <label>Note</label>
              <div style="display:flex;gap:8px;">
                <?php for($i=1;$i<=5;$i++): ?>
                <label style="cursor:pointer;font-size:1.8rem;color:var(--gris);transition:color .2s;"
                  onmouseover="survolEtoile(<?=$i?>)" onmouseout="reinitEtoiles()"
                  onclick="setNote(<?=$i?>)">★</label>
                <?php endfor; ?>
              </div>
              <input type="hidden" name="note" id="noteInput" value="0">
            </div>
            <div class="form-groupe">
              <label>Commentaire (optionnel)</label>
              <textarea name="commentaire" placeholder="Partagez votre ressenti…"></textarea>
            </div>
            <button type="submit" class="btn btn-or btn-sm">Publier l'avis</button>
          </form>
        </div>
        <?php else: ?>
        <div style="text-align:center;padding:24px;color:var(--gris);">
          <a href="auth/login.php" style="color:var(--or);">Connectez-vous</a> pour laisser un avis.
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<script>
const etoiles = document.querySelectorAll('label[onmouseover]');
let noteChoisie = 0;
function survolEtoile(n) { etoiles.forEach((e,i)=>{e.style.color=i<n?'var(--or)':'var(--gris)'}); }
function reinitEtoiles() { etoiles.forEach((e,i)=>{e.style.color=i<noteChoisie?'var(--or)':'var(--gris)'}); }
function setNote(n) { noteChoisie=n; document.getElementById('noteInput').value=n; reinitEtoiles(); }
</script>

<?php require_once 'includes/footer.php'; ?>