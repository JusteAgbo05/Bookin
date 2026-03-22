<?php
require_once 'config/session.php';
$pageTitre  = 'Contact';
$pageActive = '';

$envoye = false;
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom     = trim($_POST['nom']     ?? '');
    $email   = trim($_POST['email']   ?? '');
    $sujet   = trim($_POST['sujet']   ?? '');
    $message = trim($_POST['message'] ?? '');

    if (!$nom || !$email || !$sujet || !$message) {
        $erreur = 'Veuillez remplir tous les champs.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse e-mail invalide.';
    } else {
        // En production : mail('admin@bibliotheque.com', $sujet, $message, "From: $email");
        // Pour l'instant on simule l'envoi
        $envoye = true;
    }
}

require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(36px,5vw,64px) 0;">
  <div class="conteneur">
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
      border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
      font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
      ✉️ Contact
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Nous contacter
    </h1>
    <p style="color:var(--gris);margin-top:8px;">Une question, un problème ou une suggestion ? On vous répond.</p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">
  <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:48px;align-items:start;" class="detail-grid">

    <!-- Infos contact -->
    <div>
      <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.2rem;margin-bottom:24px;">
        Nos coordonnées
      </h2>

      <?php foreach([
        ['📧','E-mail','contact@bibliotheque.com'],
        ['🕐','Horaires de réponse','Lundi – Vendredi, 8h – 18h'],
        ['⚡','Délai de réponse','Sous 24 à 48 heures'],
      ] as [$ico,$lab,$val]): ?>
      <div style="display:flex;gap:14px;padding:16px 0;border-bottom:1px solid rgba(255,255,255,.05);">
        <div style="width:40px;height:40px;border-radius:50%;flex-shrink:0;
          background:rgba(201,168,76,.1);border:1px solid rgba(201,168,76,.2);
          display:flex;align-items:center;justify-content:center;font-size:1.1rem;">
          <?= $ico ?>
        </div>
        <div>
          <div style="font-size:.78rem;color:var(--gris);text-transform:uppercase;letter-spacing:.06em;margin-bottom:2px;">
            <?= $lab ?>
          </div>
          <div style="color:var(--or-pale);font-size:.9rem;"><?= $val ?></div>
        </div>
      </div>
      <?php endforeach; ?>

      <!-- Sujets fréquents -->
      <div style="margin-top:28px;">
        <h3 style="font-family:var(--font-titre);color:var(--or);font-size:1rem;margin-bottom:14px;">
          Sujets fréquents
        </h3>
        <?php foreach([
          'Problème de connexion',
          'Signaler un contenu inapproprié',
          'Demande de suppression de compte',
          'Bug ou erreur technique',
          'Suggestion d\'amélioration',
        ] as $s): ?>
        <div style="padding:8px 0;color:var(--gris);font-size:.875rem;
          border-bottom:1px solid rgba(255,255,255,.04);cursor:pointer;"
          onclick="document.querySelector('[name=sujet]').value='<?= $s ?>'"
          onmouseover="this.style.color='var(--or)'"
          onmouseout="this.style.color='var(--gris)'">
          → <?= $s ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Formulaire -->
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.18);
      border-radius:var(--rayon-lg);padding:clamp(24px,3vw,40px);">

      <?php if ($envoye): ?>
      <div style="text-align:center;padding:40px 0;">
        <div style="font-size:4rem;margin-bottom:16px;">✅</div>
        <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:8px;">Message envoyé !</h3>
        <p style="color:var(--gris);">Nous vous répondrons dans les plus brefs délais.</p>
        <button onclick="location.reload()" class="btn btn-contour btn-sm" style="margin-top:20px;">
          Envoyer un autre message
        </button>
      </div>
      <?php else: ?>

      <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:24px;">
        Envoyer un message
      </h3>

      <?php if ($erreur): ?>
        <div class="flash error"><?= sanitize($erreur) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
          <div class="form-groupe">
            <label>Nom complet *</label>
            <input type="text" name="nom" placeholder="Votre nom"
              value="<?= sanitize($_POST['nom'] ?? (estConnecte() ? $_SESSION['prenom'].' '.$_SESSION['nom'] : '')) ?>" required>
          </div>
          <div class="form-groupe">
            <label>Adresse e-mail *</label>
            <input type="email" name="email" placeholder="votre@email.com"
              value="<?= sanitize($_POST['email'] ?? (estConnecte() ? $_SESSION['email'] : '')) ?>" required>
          </div>
        </div>
        <div class="form-groupe">
          <label>Sujet *</label>
          <input type="text" name="sujet" placeholder="Objet de votre message"
            value="<?= sanitize($_POST['sujet'] ?? '') ?>" required>
        </div>
        <div class="form-groupe">
          <label>Message *</label>
          <textarea name="message" rows="6" placeholder="Décrivez votre question ou problème…" required><?= sanitize($_POST['message'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-or btn-full btn-lg">
          ✉️ Envoyer le message
        </button>
      </form>
      <?php endif; ?>
    </div>

  </div>
</div>

<?php require_once 'includes/footer.php'; ?>