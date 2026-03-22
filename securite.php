<?php
require_once 'config/session.php';
$pageTitre  = 'Sécurité';
$pageActive = '';
require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(36px,5vw,64px) 0;">
  <div class="conteneur">
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
      border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
      font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
      🛡️ Sécurité
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Sécurité de la plateforme
    </h1>
    <p style="color:var(--gris);margin-top:8px;">Nos engagements pour protéger vos données et votre compte.</p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">

  <!-- Cartes mesures de sécurité -->
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:var(--gap);margin-bottom:56px;">
    <?php
    $mesures = [
      ['🔑','Mots de passe chiffrés','Tous les mots de passe sont hachés avec l\'algorithme bcrypt avant stockage. Même notre équipe ne peut pas lire votre mot de passe.'],
      ['🔐','Sessions sécurisées','Les sessions PHP sont protégées contre le détournement. Votre session expire automatiquement après inactivité.'],
      ['🛡️','Protection SQL','Toutes les requêtes utilisent des requêtes préparées PDO pour prévenir les injections SQL.'],
      ['🚫','Protection XSS','Toutes les données affichées sont échappées avec htmlspecialchars() pour éviter les attaques XSS.'],
      ['📁','Uploads sécurisés','Les fichiers uploadés sont vérifiés (type MIME réel, taille, extension) avant d\'être acceptés.'],
      ['👤','Contrôle d\'accès','Un système de rôles (admin/lecteur) limite l\'accès aux fonctionnalités sensibles.'],
    ];
    foreach ($mesures as [$ico,$titre,$desc]):
    ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
      border-radius:var(--rayon-lg);padding:24px;transition:all .3s;"
      onmouseover="this.style.borderColor='var(--or)'"
      onmouseout="this.style.borderColor='rgba(201,168,76,.15)'">
      <div style="font-size:2rem;margin-bottom:12px;"><?= $ico ?></div>
      <h3 style="font-family:var(--font-titre);color:var(--creme);font-size:1rem;margin-bottom:8px;"><?= $titre ?></h3>
      <p style="color:var(--gris);font-size:.875rem;margin:0;line-height:1.7;"><?= $desc ?></p>
    </div>
    <?php endforeach; ?>
  </div>

  <div style="max-width:860px;">

    <!-- Bonnes pratiques -->
    <h2 style="font-family:var(--font-titre);color:var(--or);font-size:1.3rem;margin-bottom:20px;">
      💡 Bonnes pratiques pour votre compte
    </h2>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:40px;" class="form-grid-2">
      <?php
      $tips = [
        ['✅','Utilisez un mot de passe fort (min. 8 caractères, majuscules, chiffres, caractères spéciaux)'],
        ['✅','Ne partagez jamais votre mot de passe avec quelqu\'un d\'autre'],
        ['✅','Déconnectez-vous après chaque session sur un appareil partagé'],
        ['✅','Vérifiez régulièrement l\'activité de votre compte'],
        ['⚠️','Ne cliquez jamais sur des liens suspects prétendant venir de nous'],
        ['⚠️','Utilisez un mot de passe unique pour cette plateforme'],
      ];
      foreach ($tips as [$ico,$tip]):
      ?>
      <div style="display:flex;gap:10px;align-items:flex-start;background:var(--brun);
        border:1px solid rgba(201,168,76,.12);border-radius:var(--rayon);padding:14px;">
        <span style="font-size:1rem;flex-shrink:0;"><?= $ico ?></span>
        <span style="color:var(--or-pale);font-size:.875rem;line-height:1.6;"><?= $tip ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Signaler une vulnérabilité -->
    <div style="background:rgba(192,57,43,.08);border:1px solid rgba(192,57,43,.3);
      border-radius:var(--rayon-lg);padding:28px;">
      <h3 style="font-family:var(--font-titre);color:#e74c3c;margin-bottom:12px;">
        🚨 Signaler une vulnérabilité
      </h3>
      <p style="color:var(--or-pale);line-height:1.8;margin-bottom:16px;">
        Si vous découvrez une faille de sécurité sur notre plateforme, nous vous encourageons à nous le signaler de manière responsable. Contactez-nous immédiatement via notre page Contact en décrivant le problème.
      </p>
      <a href="contact.php" class="btn btn-contour btn-sm">Signaler un problème →</a>
    </div>

  </div>
</div>

<?php require_once 'includes/footer.php'; ?>