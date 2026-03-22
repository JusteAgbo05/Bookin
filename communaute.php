<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
$pageTitre  = 'Communauté';
$pageActive = '';

$db = getDB();
$topLecteurs = $db->query("
    SELECT u.prenom, u.nom,
        COUNT(DISTINCT ll.id) AS nb_emprunts,
        COUNT(DISTINCT a.id)  AS nb_avis
    FROM utilisateurs u
    LEFT JOIN liste_lecture ll ON ll.id_lecteur = u.id
    LEFT JOIN avis a ON a.id_lecteur = u.id
    WHERE u.role = 'lecteur'
    GROUP BY u.id
    ORDER BY nb_emprunts DESC, nb_avis DESC
    LIMIT 5
")->fetchAll();

require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(36px,5vw,64px) 0;">
  <div class="conteneur">
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
      border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
      font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
      👥 Communauté
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Notre Communauté
    </h1>
    <p style="color:var(--gris);margin-top:8px;max-width:560px;">
      Une bibliothèque vivante, construite ensemble par des lecteurs passionnés.
    </p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">

  <!-- Valeurs -->
  <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:var(--gap);margin-bottom:56px;">
    <?php foreach([
      ['📖','Partage','Partagez vos lectures, découvertes et documents académiques avec tous les membres.'],
      ['🤝','Respect','Traitez chaque membre avec respect. Les avis sont les bienvenus, les attaques personnelles ne le sont pas.'],
      ['🌍','Diversité','Notre communauté accueille des lecteurs de tous horizons et de tous niveaux.'],
      ['🔍','Curiosité','Osez explorer de nouveaux genres, auteurs et sujets grâce aux recommandations communautaires.'],
    ] as [$ico,$titre,$desc]): ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
      border-radius:var(--rayon-lg);padding:24px;text-align:center;transition:all .3s;"
      onmouseover="this.style.borderColor='var(--or)'"
      onmouseout="this.style.borderColor='rgba(201,168,76,.15)'">
      <div style="font-size:2.5rem;margin-bottom:12px;"><?= $ico ?></div>
      <h3 style="font-family:var(--font-titre);color:var(--or);margin-bottom:8px;"><?= $titre ?></h3>
      <p style="color:var(--gris);font-size:.875rem;margin:0;line-height:1.7;"><?= $desc ?></p>
    </div>
    <?php endforeach; ?>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:40px;align-items:start;" class="detail-grid">

    <!-- Charte -->
    <div>
      <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.2rem;margin-bottom:20px;">
        📜 Charte de la communauté
      </h2>
      <?php
      $regles = [
        ['✅','Publiez des avis honnêtes et constructifs sur les livres.'],
        ['✅','Partagez des documents dont vous êtes l\'auteur ou pour lesquels vous avez les droits.'],
        ['✅','Utilisez l\'assistant IA de manière responsable.'],
        ['✅','Signalez tout contenu inapproprié via la page Contact.'],
        ['❌','Ne publiez pas de contenu offensant, discriminatoire ou illégal.'],
        ['❌','N\'usurpez pas l\'identité d\'un autre membre.'],
        ['❌','Ne spammez pas les commentaires avec du contenu non pertinent.'],
        ['❌','Ne publiez pas de documents protégés par copyright sans autorisation.'],
      ];
      foreach ($regles as [$ico,$regle]):
      ?>
      <div style="display:flex;gap:10px;padding:12px 0;
        border-bottom:1px solid rgba(255,255,255,.05);">
        <span style="font-size:1rem;flex-shrink:0;"><?= $ico ?></span>
        <span style="color:var(--or-pale);font-size:.875rem;line-height:1.6;"><?= $regle ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Top lecteurs -->
    <div>
      <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.2rem;margin-bottom:20px;">
        🏆 Lecteurs les plus actifs
      </h2>
      <?php if (empty($topLecteurs)): ?>
        <p style="color:var(--gris);">Aucun lecteur actif pour l'instant.</p>
      <?php else: ?>
      <div style="display:flex;flex-direction:column;gap:10px;">
        <?php foreach ($topLecteurs as $i => $l): ?>
        <div style="background:var(--brun);border:1px solid rgba(201,168,76,.<?= $i===0?'35':'12' ?>);
          border-radius:var(--rayon-lg);padding:16px;display:flex;align-items:center;gap:14px;">
          <div style="width:36px;height:36px;border-radius:50%;flex-shrink:0;
            background:<?= ['linear-gradient(135deg,#c9a84c,#e8c96e)','linear-gradient(135deg,#8a8070,#b4b2a9)','linear-gradient(135deg,#ba7517,#ef9f27)','rgba(255,255,255,.1)','rgba(255,255,255,.1)'][$i] ?>;
            display:flex;align-items:center;justify-content:center;
            font-weight:700;font-size:.9rem;color:<?= $i<3?'#0e0d0b':'var(--gris)' ?>;">
            <?= $i+1 ?>
          </div>
          <div style="flex:1;">
            <div style="font-weight:700;color:var(--creme);font-size:.9rem;">
              <?= sanitize($l['prenom'].' '.$l['nom']) ?>
            </div>
            <div style="font-size:.75rem;color:var(--gris);margin-top:2px;">
              <?= $l['nb_emprunts'] ?> emprunt<?= $l['nb_emprunts']>1?'s':'' ?>
              · <?= $l['nb_avis'] ?> avis
            </div>
          </div>
          <?php if ($i===0): ?>
          <span style="font-size:1.3rem;">🏆</span>
          <?php elseif ($i===1): ?>
          <span style="font-size:1.3rem;">🥈</span>
          <?php elseif ($i===2): ?>
          <span style="font-size:1.3rem;">🥉</span>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <div style="margin-top:24px;text-align:center;">
        <a href="auth/register.php" class="btn btn-or btn-sm">Rejoindre la communauté →</a>
      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>