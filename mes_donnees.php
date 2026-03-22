<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
$pageTitre  = 'Ne pas partager mes informations';
$pageActive = '';

$envoye = false;
$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db    = getDB();
    $email = trim($_POST['email'] ?? '');
    $type  = $_POST['type_demande'] ?? '';
    $types = ['opposition','suppression','rectification','portabilite','acces'];

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Veuillez saisir une adresse e-mail valide.';
    } elseif (!in_array($type, $types)) {
        $erreur = 'Veuillez sélectionner un type de demande.';
    } else {
        // On vérifie que l'email existe
        $stmt = $db->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if (!$stmt->fetch()) {
            $erreur = 'Aucun compte trouvé avec cette adresse e-mail.';
        } else {
            // En production : envoyer un e-mail à l'admin et créer un ticket
            // Pour l'instant on simule
            $envoye = true;
        }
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
      🔒 Vos droits
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Exercer mes droits sur mes données
    </h1>
    <p style="color:var(--gris);margin-top:8px;max-width:580px;">
      Conformément à la réglementation, vous pouvez exercer vos droits sur vos données personnelles à tout moment.
    </p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">
  <div style="display:grid;grid-template-columns:1fr 1.4fr;gap:48px;align-items:start;" class="detail-grid">

    <!-- Vos droits -->
    <div>
      <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.2rem;margin-bottom:20px;">
        Vos droits
      </h2>
      <?php foreach([
        ['🚫','Droit d\'opposition','Vous opposer au traitement de vos données personnelles.'],
        ['🗑️','Droit à l\'effacement','Demander la suppression définitive de votre compte et de vos données.'],
        ['✏️','Droit de rectification','Corriger des informations inexactes vous concernant.'],
        ['📦','Droit à la portabilité','Recevoir vos données dans un format lisible par machine.'],
        ['👁️','Droit d\'accès','Obtenir une copie de toutes vos données que nous détenons.'],
      ] as [$ico,$titre,$desc]): ?>
      <div style="display:flex;gap:12px;padding:14px 0;border-bottom:1px solid rgba(255,255,255,.05);">
        <div style="width:38px;height:38px;border-radius:50%;flex-shrink:0;
          background:rgba(201,168,76,.1);border:1px solid rgba(201,168,76,.18);
          display:flex;align-items:center;justify-content:center;font-size:1rem;">
          <?= $ico ?>
        </div>
        <div>
          <div style="font-weight:700;color:var(--creme);font-size:.9rem;margin-bottom:3px;"><?= $titre ?></div>
          <div style="color:var(--gris);font-size:.82rem;line-height:1.6;"><?= $desc ?></div>
        </div>
      </div>
      <?php endforeach; ?>

      <div style="margin-top:24px;background:rgba(201,168,76,.06);border:1px solid rgba(201,168,76,.15);
        border-radius:var(--rayon);padding:16px;">
        <p style="color:var(--gris);font-size:.82rem;line-height:1.7;margin:0;">
          ⏱️ Nous nous engageons à répondre à votre demande dans un délai maximum de <strong style="color:var(--or-pale);">30 jours</strong> suivant sa réception.
        </p>
      </div>
    </div>

    <!-- Formulaire demande -->
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.18);
      border-radius:var(--rayon-lg);padding:clamp(24px,3vw,36px);">

      <?php if ($envoye): ?>
      <div style="text-align:center;padding:32px 0;">
        <div style="font-size:3.5rem;margin-bottom:16px;">✅</div>
        <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:10px;">
          Demande enregistrée
        </h3>
        <p style="color:var(--gris);line-height:1.7;">
          Votre demande a bien été reçue. Nous la traiterons dans les 30 jours et vous répondrons à l'adresse e-mail fournie.
        </p>
        <a href="index.php" class="btn btn-contour btn-sm" style="margin-top:20px;">
          Retour à l'accueil
        </a>
      </div>
      <?php else: ?>

      <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:24px;">
        Soumettre une demande
      </h3>

      <?php if ($erreur): ?>
        <div class="flash error"><?= sanitize($erreur) ?></div>
      <?php endif; ?>

      <form method="post" novalidate>
        <div class="form-groupe">
          <label>Votre adresse e-mail *</label>
          <input type="email" name="email" placeholder="L'e-mail associé à votre compte"
            value="<?= sanitize($_POST['email'] ?? (estConnecte() ? $_SESSION['email'] : '')) ?>" required>
        </div>
        <div class="form-groupe">
          <label>Type de demande *</label>
          <select name="type_demande" required>
            <option value="">— Sélectionnez —</option>
            <option value="opposition"    <?= ($_POST['type_demande']??'')==='opposition'   ?'selected':'' ?>>🚫 Droit d'opposition</option>
            <option value="suppression"   <?= ($_POST['type_demande']??'')==='suppression'  ?'selected':'' ?>>🗑️ Droit à l'effacement (suppression du compte)</option>
            <option value="rectification" <?= ($_POST['type_demande']??'')==='rectification'?'selected':'' ?>>✏️ Droit de rectification</option>
            <option value="portabilite"   <?= ($_POST['type_demande']??'')==='portabilite'  ?'selected':'' ?>>📦 Droit à la portabilité</option>
            <option value="acces"         <?= ($_POST['type_demande']??'')==='acces'        ?'selected':'' ?>>👁️ Droit d'accès à mes données</option>
          </select>
        </div>
        <div class="form-groupe">
          <label>Précisions <span style="color:var(--gris);font-size:.75rem;">(optionnel)</span></label>
          <textarea name="precisions" rows="4"
            placeholder="Décrivez plus précisément votre demande si nécessaire…"><?= sanitize($_POST['precisions'] ?? '') ?></textarea>
        </div>

        <!-- Confirmation -->
        <div style="display:flex;gap:10px;align-items:flex-start;margin-bottom:20px;
          background:rgba(255,255,255,.04);border-radius:var(--rayon);padding:14px;">
          <input type="checkbox" name="confirmation" id="chkConfirm" required
            style="width:16px;height:16px;flex-shrink:0;margin-top:2px;accent-color:var(--or);">
          <label for="chkConfirm" style="font-size:.82rem;color:var(--gris);cursor:pointer;line-height:1.6;">
            Je confirme être le titulaire du compte associé à cette adresse e-mail et souhaite exercer mes droits conformément à la réglementation.
          </label>
        </div>

        <button type="submit" class="btn btn-or btn-full">
          📤 Envoyer ma demande
        </button>
      </form>

      <p style="color:var(--gris);font-size:.78rem;margin-top:16px;text-align:center;line-height:1.6;">
        Pour en savoir plus, consultez notre
        <a href="vie-privee.php" style="color:var(--or);">Politique de confidentialité</a>.
      </p>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>