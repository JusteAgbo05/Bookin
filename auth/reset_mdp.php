<?php
require_once '../config/session.php';
require_once '../config/connexion.php';

if (estConnecte()) redirect('/bibliotheque/index.php');

$pageTitre = 'Nouveau mot de passe';
$token     = trim($_GET['token'] ?? '');
$erreur    = '';
$succes    = false;

// Vérifier que le token est valide et non expiré
$db   = getDB();
$user = null;

if ($token) {
    $stmt = $db->prepare("
        SELECT * FROM utilisateurs
        WHERE reset_token = ?
          AND reset_expire > NOW()
          AND actif = 1
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
}

// Token invalide ou expiré
if (!$token || !$user) {
    $tokenInvalide = true;
} else {
    $tokenInvalide = false;
}

// Traitement du nouveau mot de passe
if (!$tokenInvalide && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $mdp  = $_POST['mot_de_passe']  ?? '';
    $mdp2 = $_POST['mdp_confirmer'] ?? '';

    if (strlen($mdp) < 8) {
        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $mdp2) {
        $erreur = 'Les mots de passe ne correspondent pas.';
    } else {
        // Mettre à jour le mot de passe et effacer le token
        $hash = password_hash($mdp, PASSWORD_BCRYPT);
        $db->prepare("
            UPDATE utilisateurs
            SET mot_de_passe = ?,
                reset_token  = NULL,
                reset_expire = NULL
            WHERE id = ?
        ")->execute([$hash, $user['id']]);

        $succes = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nouveau mot de passe — Book-In</title>
  <link rel="stylesheet" href="/bibliotheque/assets/css/style.css">
</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 24px;position:relative;">

  <!-- Fond animé -->
  <div style="position:fixed;inset:0;z-index:0;">
    <div style="position:absolute;top:15%;left:10%;width:450px;height:450px;border-radius:50%;
      background:radial-gradient(circle,rgba(201,168,76,.09) 0%,transparent 70%);
      animation:flottant 9s ease-in-out infinite;"></div>
  </div>

  <div style="position:relative;z-index:1;width:100%;max-width:440px;">

    <!-- Logo -->
    <div style="text-align:center;margin-bottom:36px;">
      <a href="/bibliotheque/index.php" style="text-decoration:none;">
        <div style="font-size:2.5rem;margin-bottom:8px;">📚</div>
        <div style="font-family:var(--font-titre);font-size:1.6rem;color:var(--or);">Book-In</div>
      </a>
    </div>

    <!-- Carte -->
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.2);
      border-radius:var(--rayon-lg);padding:40px;box-shadow:var(--ombre);">

      <?php if ($tokenInvalide): ?>
      <!-- Token invalide -->
      <div style="text-align:center;padding:12px 0;">
        <div style="font-size:3.5rem;margin-bottom:16px;">⏰</div>
        <h2 style="font-family:var(--font-titre);color:#e74c3c;margin-bottom:12px;">
          Lien expiré ou invalide
        </h2>
        <p style="color:var(--gris);line-height:1.8;margin-bottom:28px;">
          Ce lien de réinitialisation est invalide ou a expiré (durée de validité : 1 heure).
          Faites une nouvelle demande.
        </p>
        <a href="mot-de-passe-oublie.php" class="btn btn-or btn-full">
          Nouvelle demande →
        </a>
        <div style="margin-top:16px;">
          <a href="login.php" style="font-size:.875rem;color:var(--gris);">← Retour à la connexion</a>
        </div>
      </div>

      <?php elseif ($succes): ?>
      <!-- Succès -->
      <div style="text-align:center;padding:12px 0;">
        <div style="font-size:3.5rem;margin-bottom:16px;">🎉</div>
        <h2 style="font-family:var(--font-titre);color:var(--or);margin-bottom:12px;">
          Mot de passe modifié !
        </h2>
        <p style="color:var(--gris);line-height:1.8;margin-bottom:28px;">
          Votre mot de passe a été réinitialisé avec succès.<br>
          Vous pouvez maintenant vous connecter avec votre nouveau mot de passe.
        </p>
        <a href="login.php" class="btn btn-or btn-full">
          Se connecter →
        </a>
      </div>

      <?php else: ?>
      <!-- Formulaire nouveau mot de passe -->
      <h2 style="font-family:var(--font-titre);color:var(--creme);text-align:center;margin-bottom:8px;">
        Nouveau mot de passe
      </h2>
      <p style="text-align:center;color:var(--gris);margin-bottom:28px;font-size:.9rem;">
        Bonjour <strong style="color:var(--or);"><?= sanitize($user['prenom']) ?></strong>,
        choisissez votre nouveau mot de passe.
      </p>

      <?php if ($erreur): ?>
        <div class="flash error"><?= sanitize($erreur) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="form-groupe">
          <label>Nouveau mot de passe <span style="color:var(--gris);font-size:.75rem;">(min. 8 caractères)</span></label>
          <div style="position:relative;">
            <input type="password" name="mot_de_passe" id="mdpInput"
              placeholder="••••••••" required autofocus style="padding-right:48px;">
            <button type="button" onclick="toggleMdp('mdpInput')"
              style="position:absolute;right:14px;top:50%;transform:translateY(-50%);
                background:none;border:none;color:var(--gris);cursor:pointer;font-size:1.1rem;">👁</button>
          </div>
          <!-- Indicateur force -->
          <div style="height:4px;border-radius:2px;background:rgba(255,255,255,.08);margin-top:8px;overflow:hidden;">
            <div id="forceBarre" style="height:100%;width:0;border-radius:2px;transition:all .3s;"></div>
          </div>
          <div id="forceTxt" style="font-size:.75rem;color:var(--gris);margin-top:4px;"></div>
        </div>

        <div class="form-groupe">
          <label>Confirmer le mot de passe</label>
          <div style="position:relative;">
            <input type="password" name="mdp_confirmer" id="mdpConf"
              placeholder="••••••••" required style="padding-right:48px;">
            <button type="button" onclick="toggleMdp('mdpConf')"
              style="position:absolute;right:14px;top:50%;transform:translateY(-50%);
                background:none;border:none;color:var(--gris);cursor:pointer;font-size:1.1rem;">👁</button>
          </div>
        </div>

        <button type="submit" class="btn btn-or btn-full" style="padding:14px;font-size:1rem;">
          🔒 Enregistrer le nouveau mot de passe
        </button>
      </form>

      <?php endif; ?>
    </div>
  </div>
</div>

<style>
@keyframes flottant { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-18px)} }
</style>

<script>
function toggleMdp(id) {
  const i = document.getElementById(id);
  i.type = i.type === 'password' ? 'text' : 'password';
}

/* Indicateur de force */
const mdp   = document.getElementById('mdpInput');
const barre = document.getElementById('forceBarre');
const txt   = document.getElementById('forceTxt');
if (mdp) {
  const niveaux = [
    [0,   'transparent', ''],
    [25,  '#e74c3c',     'Trop court'],
    [50,  '#e67e22',     'Faible'],
    [75,  '#f1c40f',     'Moyen'],
    [100, '#2ecc71',     'Fort'],
  ];
  mdp.addEventListener('input', () => {
    const v = mdp.value;
    let force = 0;
    if (v.length >= 8)           force++;
    if (/[A-Z]/.test(v))         force++;
    if (/[0-9]/.test(v))         force++;
    if (/[^A-Za-z0-9]/.test(v)) force++;
    const [pct, col, label] = niveaux[force];
    barre.style.width      = pct + '%';
    barre.style.background = col;
    txt.textContent        = label;
    txt.style.color        = col;
  });
}
</script>
</body>
</html>