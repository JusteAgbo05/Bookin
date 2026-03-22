<?php
require_once 'config/session.php';
$pageTitre  = 'Termes et Conditions';
$pageActive = '';
require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(36px,5vw,64px) 0;">
  <div class="conteneur">
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
      border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
      font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
      📋 Documents légaux
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Termes et Conditions
    </h1>
    <p style="color:var(--gris);margin-top:8px;">Dernière mise à jour : <?= date('d F Y') ?></p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">
  <div style="max-width:860px;">

    <?php
    $sections = [
      ['1. Acceptation des conditions', "En accédant et en utilisant la Bibliothèque en Ligne, vous acceptez d'être lié par les présentes conditions d'utilisation. Si vous n'acceptez pas ces conditions, veuillez ne pas utiliser notre service.\n\nCes conditions s'appliquent à tous les visiteurs, utilisateurs et autres personnes qui accèdent au service ou l'utilisent."],
      ['2. Description du service', "La Bibliothèque en Ligne est une plateforme numérique permettant aux utilisateurs inscrits de :\n\n• Consulter et rechercher des livres dans notre catalogue.\n• Emprunter et retourner des livres.\n• Publier et consulter des documents académiques (mémoires, articles, rapports).\n• Interagir avec notre assistant IA pour des recommandations littéraires.\n• Laisser des avis et commentaires sur les ouvrages."],
      ['3. Inscription et compte utilisateur', "Pour accéder à certaines fonctionnalités, vous devez créer un compte. Vous vous engagez à :\n\n• Fournir des informations exactes, complètes et à jour lors de l'inscription.\n• Maintenir la confidentialité de votre mot de passe.\n• Notifier immédiatement toute utilisation non autorisée de votre compte.\n• Être responsable de toutes les activités effectuées depuis votre compte.\n\nNous nous réservons le droit de suspendre ou supprimer tout compte en cas de violation des présentes conditions."],
      ['4. Utilisation acceptable', "Vous acceptez de ne pas utiliser le service pour :\n\n• Publier du contenu illégal, diffamatoire, obscène ou offensant.\n• Violer les droits de propriété intellectuelle d'autrui.\n• Télécharger des fichiers contenant des virus ou tout autre code malveillant.\n• Collecter des informations personnelles sur d'autres utilisateurs.\n• Perturber ou interrompre le service ou les serveurs.\n• Usurper l'identité d'une autre personne ou entité."],
      ['5. Contenu publié par les utilisateurs', "En publiant du contenu (documents, commentaires, avis), vous accordez à la Bibliothèque en Ligne une licence non exclusive pour utiliser, reproduire et afficher ce contenu dans le cadre du service.\n\nVous déclarez et garantissez que vous détenez tous les droits nécessaires sur le contenu publié et que ce contenu ne viole pas les droits de tiers."],
      ['6. Propriété intellectuelle', "Le service et son contenu original (textes, graphiques, logos, images) sont la propriété de la Bibliothèque en Ligne et sont protégés par les lois applicables en matière de propriété intellectuelle.\n\nVous ne pouvez pas reproduire, distribuer ou créer des œuvres dérivées sans notre autorisation écrite préalable."],
      ['7. Limitation de responsabilité', "Dans les limites permises par la loi, la Bibliothèque en Ligne ne peut être tenue responsable des dommages indirects, accessoires, spéciaux ou consécutifs résultant de l'utilisation ou de l'impossibilité d'utiliser le service."],
      ['8. Modifications des conditions', "Nous nous réservons le droit de modifier ces conditions à tout moment. Les modifications entrent en vigueur dès leur publication sur cette page. Votre utilisation continue du service après publication des modifications constitue votre acceptation des nouvelles conditions."],
      ['9. Contact', "Pour toute question concernant ces conditions, veuillez nous contacter via la page Contact de notre plateforme."],
    ];
    foreach ($sections as [$titre, $contenu]):
    ?>
    <div style="margin-bottom:36px;">
      <h2 style="font-family:var(--font-titre);color:var(--or);font-size:1.2rem;margin-bottom:12px;
        padding-bottom:8px;border-bottom:1px solid rgba(201,168,76,.18);">
        <?= $titre ?>
      </h2>
      <div style="color:var(--or-pale);line-height:1.9;font-size:.95rem;white-space:pre-line;">
        <?= sanitize($contenu) ?>
      </div>
    </div>
    <?php endforeach; ?>

  </div>
</div>

<?php require_once 'includes/footer.php'; ?>