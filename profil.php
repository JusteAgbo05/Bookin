<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
requireLogin();

$pageTitre  = 'Mon Profil';
$pageActive = 'profil';
$db = getDB();

$user = $db->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$user->execute([$_SESSION['user_id']]);
$user = $user->fetch();

/* ── Stats personnelles ── */
$stats = $db->prepare("
    SELECT
        (SELECT COUNT(*) FROM liste_lecture WHERE id_lecteur=? AND statut IN ('en_cours','en_retard')) AS en_cours,
        (SELECT COUNT(*) FROM liste_lecture WHERE id_lecteur=? AND statut='retourne') AS lus,
        (SELECT COUNT(*) FROM avis WHERE id_lecteur=?) AS avis_donnes
");
$stats->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$stats = $stats->fetch();

/* ── Traitement formulaires ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    /* Modifier infos */
    if ($action === 'infos') {
        $nom    = trim($_POST['nom']    ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email  = trim($_POST['email']  ?? '');

        if (!$nom || !$prenom || !$email) {
            flash('Tous les champs sont obligatoires.', 'error');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('Adresse e-mail invalide.', 'error');
        } else {
            $exist = $db->prepare("SELECT id FROM utilisateurs WHERE email=? AND id!=?");
            $exist->execute([$email, $_SESSION['user_id']]);
            if ($exist->fetch()) {
                flash('Cette adresse e-mail est déjà utilisée.', 'error');
            } else {
                $db->prepare("UPDATE utilisateurs SET nom=?,prenom=?,email=? WHERE id=?")
                   ->execute([$nom, $prenom, $email, $_SESSION['user_id']]);
                $_SESSION['nom']    = $nom;
                $_SESSION['prenom'] = $prenom;
                $_SESSION['email']  = $email;
                flash('Profil mis à jour avec succès ✅');
            }
        }
        redirect('profil.php');
    }

    /* Changer mot de passe */
    if ($action === 'mdp') {
        $actuel    = $_POST['mdp_actuel']   ?? '';
        $nouveau   = $_POST['mdp_nouveau']  ?? '';
        $confirmer = $_POST['mdp_confirmer']?? '';

        if (!password_verify($actuel, $user['mot_de_passe'])) {
            flash('Mot de passe actuel incorrect.', 'error');
        } elseif (strlen($nouveau) < 8) {
            flash('Le nouveau mot de passe doit contenir au moins 8 caractères.', 'error');
        } elseif ($nouveau !== $confirmer) {
            flash('Les nouveaux mots de passe ne correspondent pas.', 'error');
        } else {
            $db->prepare("UPDATE utilisateurs SET mot_de_passe=? WHERE id=?")
               ->execute([password_hash($nouveau, PASSWORD_BCRYPT), $_SESSION['user_id']]);
            flash('Mot de passe modifié avec succès 🔒');
        }
        redirect('profil.php');
    }
}

require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(32px,5vw,56px) 0;">
  <div class="conteneur">
    <div style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
      <!-- Avatar -->
      <div style="width:72px;height:72px;border-radius:50%;flex-shrink:0;
        background:linear-gradient(135deg,var(--or),var(--or-clair));
        display:flex;align-items:center;justify-content:center;
        font-family:var(--font-titre);font-size:1.8rem;color:var(--noir);font-weight:700;">
        <?= strtoupper(substr($user['prenom'],0,1).substr($user['nom'],0,1)) ?>
      </div>
      <div>
        <h1 style="font-family:var(--font-titre);color:var(--creme);margin-bottom:4px;">
          <?= sanitize($user['prenom']).' '.sanitize($user['nom']) ?>
        </h1>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
          <span style="font-size:.8rem;padding:3px 12px;border-radius:20px;font-weight:700;
            background:<?= $user['role']==='admin'?'rgba(201,168,76,.2)':'rgba(39,174,96,.15)' ?>;
            color:<?= $user['role']==='admin'?'var(--or)':'#2ecc71' ?>;">
            <?= $user['role']==='admin' ? '⚡ Administrateur' : '📖 Lecteur' ?>
          </span>
          <span style="font-size:.82rem;color:var(--gris);">
            Membre depuis <?= date('F Y', strtotime($user['date_inscription'])) ?>
          </span>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="conteneur" style="padding-top:36px;padding-bottom:72px;">

  <!-- Stats -->
  <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:var(--gap);margin-bottom:40px;" class="stats-grid">
    <?php foreach ([
      ['🔄', $stats['en_cours'],    'En cours'],
      ['✅', $stats['lus'],         'Livres lus'],
      ['⭐', $stats['avis_donnes'], 'Avis donnés'],
    ] as [$ico,$val,$lab]): ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
      border-radius:var(--rayon-lg);padding:24px;text-align:center;">
      <div style="font-size:1.8rem;margin-bottom:6px;"><?= $ico ?></div>
      <div style="font-family:var(--font-titre);font-size:2rem;font-weight:700;
        background:linear-gradient(135deg,var(--or),var(--or-clair));
        -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
        <?= $val ?>
      </div>
      <div style="font-size:.8rem;color:var(--gris);text-transform:uppercase;letter-spacing:.07em;"><?= $lab ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:var(--gap);" class="detail-grid">

    <!-- Modifier les infos -->
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.18);border-radius:var(--rayon-lg);padding:clamp(20px,3vw,32px);">
      <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:24px;">
        ✏️ Mes informations
      </h3>
      <form method="post">
        <input type="hidden" name="action" value="infos">
        <div class="form-groupe">
          <label>Prénom</label>
          <input type="text" name="prenom" value="<?= sanitize($user['prenom']) ?>" required>
        </div>
        <div class="form-groupe">
          <label>Nom</label>
          <input type="text" name="nom" value="<?= sanitize($user['nom']) ?>" required>
        </div>
        <div class="form-groupe">
          <label>Adresse e-mail</label>
          <input type="email" name="email" value="<?= sanitize($user['email']) ?>" required>
        </div>
        <button type="submit" class="btn btn-or">Enregistrer les modifications</button>
      </form>
    </div>

    <!-- Changer le mot de passe -->
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.18);border-radius:var(--rayon-lg);padding:clamp(20px,3vw,32px);">
      <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:24px;">
        🔒 Changer le mot de passe
      </h3>
      <form method="post">
        <input type="hidden" name="action" value="mdp">
        <div class="form-groupe">
          <label>Mot de passe actuel</label>
          <input type="password" name="mdp_actuel" placeholder="••••••••" required>
        </div>
        <div class="form-groupe">
          <label>Nouveau mot de passe</label>
          <input type="password" name="mdp_nouveau" placeholder="Min. 8 caractères" required id="mdpNouv">
        </div>
        <div class="form-groupe">
          <label>Confirmer le nouveau</label>
          <input type="password" name="mdp_confirmer" placeholder="••••••••" required id="mdpConf">
        </div>
        <!-- Indicateur de force -->
        <div id="forceIndicateur" style="height:4px;border-radius:2px;background:rgba(255,255,255,.1);margin-bottom:16px;overflow:hidden;">
          <div id="forceBarre" style="height:100%;width:0;border-radius:2px;transition:all .3s;"></div>
        </div>
        <button type="submit" class="btn btn-contour">Modifier le mot de passe</button>
      </form>
    </div>
  </div>

  <!-- Liens rapides -->
  <div style="margin-top:32px;display:flex;gap:12px;flex-wrap:wrap;">
    <a href="wishlist.php"  class="btn btn-contour btn-sm">📖 Ma liste de lecture</a>
    <a href="livres.php"    class="btn btn-contour btn-sm">📚 Explorer les livres</a>
    <?php if (estAdmin()): ?>
      <a href="admin/dashboard.php" class="btn btn-or btn-sm">⚡ Dashboard admin</a>
    <?php endif; ?>
  </div>
</div>

<script>
const nouv = document.getElementById('mdpNouv');
const barre = document.getElementById('forceBarre');
nouv.addEventListener('input', () => {
  const v = nouv.value;
  let force = 0;
  if (v.length >= 8) force++;
  if (/[A-Z]/.test(v)) force++;
  if (/[0-9]/.test(v)) force++;
  if (/[^A-Za-z0-9]/.test(v)) force++;
  const couleurs = ['#e74c3c','#e67e22','#f1c40f','#2ecc71'];
  barre.style.width  = (force * 25) + '%';
  barre.style.background = couleurs[force - 1] || 'transparent';
});
</script>

<?php require_once 'includes/footer.php'; ?>