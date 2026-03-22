<?php
require_once '../config/session.php';
require_once '../config/connexion.php';
require_once '../config/mailer.php';

if (estConnecte()) redirect('/bibliotheque/index.php');

$pageTitre = 'Mot de passe oublié';
$envoye    = false;
$erreur    = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Veuillez saisir une adresse e-mail valide.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE email = ? AND actif = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Générer un token unique et sécurisé
            $token  = bin2hex(random_bytes(32)); // 64 caractères
            $expire = date('Y-m-d H:i:s', strtotime('+1 hour'));

            // Sauvegarder en BDD
            $db->prepare("UPDATE utilisateurs SET reset_token = ?, reset_expire = ? WHERE id = ?")
               ->execute([$token, $expire, $user['id']]);

            // Envoyer l'email
            envoyerEmailResetMdp($user['prenom'], $email, $token);
        }

        // Toujours afficher le même message (sécurité : ne pas révéler si l'email existe)
        $envoye = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mot de passe oublié — Book-In</title>
  <link rel="stylesheet" href="/bibliotheque/assets/css/style.css">
</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 24px;position:relative;">

  <!-- Fond animé -->
  <div style="position:fixed;inset:0;z-index:0;">
    <div style="position:absolute;top:10%;right:15%;width:400px;height:400px;border-radius:50%;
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

      <?php if ($envoye): ?>

        <!-- Message de confirmation -->
        <div style="text-align:center;padding:12px 0;">
          <div style="font-size:3.5rem;margin-bottom:16px;">📧</div>
          <h2 style="font-family:var(--font-titre);color:var(--or);margin-bottom:12px;">
            Email envoyé !
          </h2>
          <p style="color:var(--gris);line-height:1.8;margin-bottom:8px;">
            Si cette adresse correspond à un compte, vous recevrez un email avec un lien pour réinitialiser votre mot de passe.
          </p>
          <p style="color:var(--gris);font-size:.85rem;margin-bottom:28px;">
            ⏱️ Le lien expire dans <strong style="color:var(--or-pale);">1 heure</strong>.<br>
            Pensez à vérifier vos spams.
          </p>
          <a href="login.php" class="btn btn-or btn-full">← Retour à la connexion</a>
        </div>

      <?php else: ?>

        <h2 style="font-family:var(--font-titre);color:var(--creme);text-align:center;margin-bottom:8px;">
          Mot de passe oublié ?
        </h2>
        <p style="text-align:center;color:var(--gris);margin-bottom:28px;font-size:.9rem;">
          Entrez votre adresse e-mail et on vous envoie un lien pour le réinitialiser.
        </p>

        <?php if ($erreur): ?>
          <div class="flash error"><?= sanitize($erreur) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
          <div class="form-groupe">
            <label>Adresse e-mail</label>
            <input type="email" name="email" placeholder="vous@email.com"
              value="<?= sanitize($_POST['email'] ?? '') ?>"
              required autofocus>
          </div>
          <button type="submit" class="btn btn-or btn-full" style="padding:14px;font-size:1rem;">
            📧 Envoyer le lien de réinitialisation
          </button>
        </form>

        <div style="text-align:center;margin-top:24px;font-size:.875rem;color:var(--gris);">
          Vous vous souvenez ?
          <a href="login.php" style="color:var(--or);font-weight:700;"> Se connecter</a>
        </div>

      <?php endif; ?>
    </div>

    <div style="text-align:center;margin-top:20px;">
      <a href="/bibliotheque/index.php" style="font-size:.85rem;color:var(--gris);">← Retour à l'accueil</a>
    </div>
  </div>
</div>

<style>
@keyframes flottant { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-18px)} }
</style>
</body>
</html>