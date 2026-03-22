<?php
require_once '../config/session.php';
require_once '../config/connexion.php';

if (estConnecte()) redirect('/bibliotheque/index.php');

$pageTitre  = 'Connexion';
$pageActive = 'login';
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp   = $_POST['mot_de_passe'] ?? '';

    if ($email && $mdp) {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE email = ? AND actif = 1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($mdp, $user['mot_de_passe'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nom']     = $user['nom'];
            $_SESSION['prenom']  = $user['prenom'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];
            flash("Bienvenue, {$user['prenom']} !");
            redirect($user['role'] === 'admin' ? '/bibliotheque/admin/dashboard.php' : '/bibliotheque/index.php');
        } else {
            $erreur = 'Email ou mot de passe incorrect.';
        }
    } else {
        $erreur = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion — Bibliothèque</title>
  <link rel="stylesheet" href="/bibliotheque/assets/css/style.css">
</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;position:relative;">

  <!-- Fond animé -->
  <div style="position:fixed;inset:0;z-index:0;">
    <div style="position:absolute;top:10%;left:15%;width:400px;height:400px;border-radius:50%;
      background:radial-gradient(circle,rgba(201,168,76,.1) 0%,transparent 70%);
      animation:flottant 8s ease-in-out infinite;"></div>
    <div style="position:absolute;bottom:10%;right:10%;width:350px;height:350px;border-radius:50%;
      background:radial-gradient(circle,rgba(201,168,76,.07) 0%,transparent 70%);
      animation:flottant 11s ease-in-out infinite reverse;"></div>
  </div>

  <div style="position:relative;z-index:1;width:100%;max-width:440px;">

    <!-- Logo -->
    <div style="text-align:center;margin-bottom:40px;">
      <a href="/bibliotheque/index.php" style="display:inline-block;">
        <div style="font-size:3rem;margin-bottom:8px;">📚</div>
        <div style="font-family:var(--font-titre);font-size:1.8rem;color:var(--or);">Bibliothèque</div>
      </a>
    </div>

    <!-- Carte -->
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.2);
      border-radius:var(--rayon-lg);padding:40px;box-shadow:var(--ombre);">

      <h2 style="font-family:var(--font-titre);font-size:1.6rem;color:var(--creme);
        text-align:center;margin-bottom:8px;">Bon retour !</h2>
      <p style="text-align:center;color:var(--gris);margin-bottom:32px;font-size:.9rem;">
        Connectez-vous pour accéder à votre bibliothèque
      </p>

      <?php if ($erreur): ?>
        <div class="flash error"><?= sanitize($erreur) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="form-groupe">
          <label>Adresse e-mail</label>
          <input type="email" name="email" placeholder="vous@email.com"
                 value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
        </div>
        <div class="form-groupe">
          <label>Mot de passe</label>
          <div style="position:relative;">
            <input type="password" name="mot_de_passe" id="mdpInput" placeholder="••••••••" required
                   style="padding-right:48px;">
            <button type="button" onclick="toggleMdp()" id="oeilBtn"
              style="position:absolute;right:14px;top:50%;transform:translateY(-50%);
                background:none;border:none;color:var(--gris);cursor:pointer;font-size:1.1rem;">👁</button>
          </div>
          <div style="text-align:right;margin-top:6px;">
            <a href="mot_de_passe_oublie.php" style="font-size:.8rem;color:var(--gris);transition:color .2s;"
              onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">
              Mot de passe oublié ?
            </a>
          </div>
        </div>

        <button type="submit" class="btn btn-or" style="width:100%;justify-content:center;padding:14px;font-size:1rem;margin-top:8px;">
          Se connecter →
        </button>
      </form>

      <div style="text-align:center;margin-top:24px;font-size:.875rem;color:var(--gris);">
        Pas encore de compte ?
        <a href="register.php" style="color:var(--or);font-weight:700;"> Inscription gratuite</a>
      </div>

    </div>

    <div style="text-align:center;margin-top:20px;">
      <a href="/bibliotheque/index.php" style="font-size:.85rem;color:var(--gris);">← Retour à l'accueil</a>
    </div>
  </div>
</div>

<style>@keyframes flottant{0%,100%{transform:translateY(0)}50%{transform:translateY(-20px)}}</style>
<script>
function toggleMdp() {
  const i = document.getElementById('mdpInput');
  i.type = i.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>