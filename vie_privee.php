<?php
require_once 'config/session.php';
$pageTitre  = 'Politique de confidentialité';
$pageActive = '';
require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(36px,5vw,64px) 0;">
  <div class="conteneur">
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
      border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
      font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
      🔒 Vie privée
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Politique de confidentialité
    </h1>
    <p style="color:var(--gris);margin-top:8px;">Dernière mise à jour : <?= date('d F Y') ?></p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">
  <div style="max-width:860px;">

    <!-- Intro -->
    <div style="background:rgba(201,168,76,.07);border:1px solid rgba(201,168,76,.2);
      border-radius:var(--rayon-lg);padding:24px;margin-bottom:40px;">
      <p style="color:var(--or-pale);margin:0;line-height:1.8;">
        Votre vie privée est importante pour nous. Cette politique explique quelles données nous collectons, comment nous les utilisons et quels droits vous avez sur vos informations personnelles.
      </p>
    </div>

    <?php
    $sections = [
      ['🗂️ Données collectées', "Nous collectons les informations suivantes :\n\n• Données d'identification : nom, prénom, adresse e-mail lors de l'inscription.\n• Données d'utilisation : livres consultés, emprunts effectués, avis publiés.\n• Données de connexion : date et heure de connexion, adresse IP.\n• Contenu publié : documents PDF, commentaires, notes attribuées aux livres.\n\nNous ne collectons pas de données de paiement, numéro de carte bancaire ou informations financières."],
      ['🎯 Finalités du traitement', "Vos données sont utilisées pour :\n\n• Gérer votre compte et authentifier vos connexions.\n• Vous permettre d'emprunter des livres et de suivre vos emprunts.\n• Personnaliser vos recommandations de lecture grâce à l'IA.\n• Vous envoyer des notifications relatives à vos emprunts (retards, disponibilités).\n• Améliorer nos services et l'expérience utilisateur.\n• Assurer la sécurité de la plateforme."],
      ['🤖 Intelligence artificielle', "Notre service intègre un assistant IA (Mistral) fonctionnant en local. Vos échanges avec cet assistant sont traités uniquement sur notre serveur local et ne sont pas envoyés vers des serveurs tiers. Les résumés générés sont associés aux documents concernés et visibles par tous les utilisateurs."],
      ['🔗 Partage des données', "Nous ne vendons, ne louons et ne partageons pas vos données personnelles avec des tiers à des fins commerciales.\n\nVos données peuvent être partagées uniquement dans les cas suivants :\n\n• Obligation légale : réponse à une demande d'autorités compétentes.\n• Protection de nos droits : en cas de litige ou de violation des conditions d'utilisation."],
      ['⏱️ Durée de conservation', "Vos données sont conservées pendant toute la durée d'activité de votre compte. En cas de suppression de votre compte, vos données personnelles sont effacées dans un délai de 30 jours, à l'exception des données requises à des fins légales."],
      ['🛡️ Sécurité des données', "Nous mettons en œuvre des mesures de sécurité techniques et organisationnelles pour protéger vos données :\n\n• Chiffrement des mots de passe (bcrypt).\n• Connexions sécurisées (HTTPS).\n• Accès restreint aux données par rôles (admin/lecteur).\n• Sauvegardes régulières de la base de données."],
      ['✅ Vos droits', "Conformément à la réglementation applicable, vous disposez des droits suivants :\n\n• Droit d'accès : obtenir une copie de vos données.\n• Droit de rectification : corriger des données inexactes.\n• Droit à l'effacement : demander la suppression de vos données.\n• Droit à la portabilité : recevoir vos données dans un format structuré.\n• Droit d'opposition : vous opposer au traitement de vos données.\n\nPour exercer ces droits, contactez-nous via la page Contact."],
      ['🍪 Cookies', "Notre site utilise des cookies essentiels au fonctionnement du service (gestion des sessions). Aucun cookie publicitaire ou de suivi tiers n'est utilisé. Vous pouvez gérer vos préférences cookies depuis la page dédiée."],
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