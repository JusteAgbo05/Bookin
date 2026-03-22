<?php
require_once '../config/session.php';
require_once '../config/connexion.php';
require_once '../config/mailer.php';

if (estConnecte()) redirect('/bibliotheque/index.php');

$pageTitre = 'Inscription';
$erreur = $succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom    = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email  = trim($_POST['email'] ?? '');
    $mdp    = $_POST['mot_de_passe'] ?? '';
    $mdp2   = $_POST['mdp_confirm']  ?? '';

    if (!$nom || !$prenom || !$email || !$mdp) {
        $erreur = 'Tous les champs sont obligatoires.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse e-mail invalide.';
    } elseif (strlen($mdp) < 8) {
        $erreur = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $mdp2) {
        $erreur = 'Les mots de passe ne correspondent pas.';
    } else {
        $db = getDB();
        $exist = $db->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $exist->execute([$email]);
        if ($exist->fetch()) {
            $erreur = 'Cette adresse e-mail est déjà utilisée.';
        } else {
            // Créer le compte
            $hash = password_hash($mdp, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe) VALUES (?,?,?,?)");
            $stmt->execute([$nom, $prenom, $email, $hash]);

            // Envoyer l'email de bienvenue (non bloquant)
            $emailEnvoye = envoyerEmailBienvenue($prenom, $nom, $email);

            if ($emailEnvoye) {
                flash("🎉 Compte créé ! Un email de bienvenue vous a été envoyé à $email.");
            } else {
                flash("✅ Compte créé avec succès ! Bienvenue $prenom !");
            }
            redirect('/bibliotheque/auth/login.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inscription — Bibliothèque</title>
  <link rel="stylesheet" href="/bibliotheque/assets/css/style.css">
</head>
<body>
<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;padding:40px 24px;position:relative;">
  <div style="position:fixed;inset:0;z-index:0;">
    <div style="position:absolute;top:5%;right:10%;width:500px;height:500px;border-radius:50%;
      background:radial-gradient(circle,rgba(201,168,76,.09) 0%,transparent 70%);animation:flottant 9s ease-in-out infinite;"></div>
  </div>

  <div style="position:relative;z-index:1;width:100%;max-width:500px;">
    <div style="text-align:center;margin-bottom:36px;">
      <a href="/bibliotheque/index.php">
        <div style="font-size:2.5rem;margin-bottom:6px;">📚</div>
        <div style="font-family:var(--font-titre);font-size:1.6rem;color:var(--or);">Bibliothèque</div>
      </a>
    </div>

    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.2);border-radius:var(--rayon-lg);padding:40px;box-shadow:var(--ombre);">
      <h2 style="font-family:var(--font-titre);text-align:center;color:var(--creme);margin-bottom:8px;">Rejoignez-nous</h2>
      <p style="text-align:center;color:var(--gris);margin-bottom:28px;font-size:.9rem;">Créez votre compte lecteur gratuitement</p>

      <?php if ($erreur): ?><div class="flash error"><?= sanitize($erreur) ?></div><?php endif; ?>

      <form method="post" novalidate>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
          <div class="form-groupe">
            <label>Prénom</label>
            <input type="text" name="prenom" placeholder="Marie" value="<?= sanitize($_POST['prenom'] ?? '') ?>" required>
          </div>
          <div class="form-groupe">
            <label>Nom</label>
            <input type="text" name="nom" placeholder="Dupont" value="<?= sanitize($_POST['nom'] ?? '') ?>" required>
          </div>
        </div>
        <div class="form-groupe">
          <label>Adresse e-mail</label>
          <input type="email" name="email" placeholder="vous@email.com" value="<?= sanitize($_POST['email'] ?? '') ?>" required>
        </div>
        <div class="form-groupe">
          <label>Mot de passe <span style="color:var(--gris);font-size:.75rem;">(min. 8 caractères)</span></label>
          <input type="password" name="mot_de_passe" placeholder="••••••••" required>
        </div>
        <div class="form-groupe">
          <label>Confirmer le mot de passe</label>
          <input type="password" name="mdp_confirm" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-or" style="width:100%;justify-content:center;padding:14px;font-size:1rem;">
          Créer mon compte →
        </button>
      </form>

      <div style="text-align:center;margin-top:20px;font-size:.875rem;color:var(--gris);">
        Déjà membre ? <a href="login.php" style="color:var(--or);font-weight:700;">Se connecter</a>
      </div>
    </div>
  </div>
</div>
<style>@keyframes flottant{0%,100%{transform:translateY(0)}50%{transform:translateY(-20px)}}</style>
</body>
</html>