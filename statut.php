<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
$pageTitre  = 'Statut du service';
$pageActive = '';

// Vérifications en temps réel
$db = getDB();

$checks = [];

// Base de données
try {
    $db->query("SELECT 1");
    $checks['base_de_donnees'] = ['ok', 'Base de données', 'Opérationnelle'];
} catch (Exception $e) {
    $checks['base_de_donnees'] = ['error', 'Base de données', 'Hors ligne'];
}

// Dossier couvertures
$checks['upload_images'] = is_writable(__DIR__.'/assets/img/couvertures/')
    ? ['ok', 'Upload images', 'Disponible']
    : ['warning', 'Upload images', 'Dossier non accessible'];

// Dossier PDF
$checks['upload_pdf'] = is_writable(__DIR__.'/assets/pdf/')
    ? ['ok', 'Upload PDF', 'Disponible']
    : ['warning', 'Upload PDF', 'Dossier non accessible'];

// Ollama IA
$ch = curl_init('http://localhost:11434/api/tags');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 3);
$res = curl_exec($ch);
$err = curl_error($ch);
curl_close($ch);
$checks['ia'] = (!$err && $res)
    ? ['ok', 'Assistant IA (Mistral)', 'En ligne']
    : ['warning', 'Assistant IA (Mistral)', 'Non joignable'];

// Stats rapides
$nbLivres   = (int)$db->query("SELECT COUNT(*) FROM livres")->fetchColumn();
$nbUsers    = (int)$db->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
$nbDocs     = (int)$db->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$nbEmprunts = (int)$db->query("SELECT COUNT(*) FROM liste_lecture WHERE statut='en_cours'")->fetchColumn();

$tousOk = !in_array('error', array_column($checks, 0));

require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(36px,5vw,64px) 0;">
  <div class="conteneur">
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
      border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
      font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
      📡 Statut
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Statut du service
    </h1>
    <p style="color:var(--gris);margin-top:8px;">État en temps réel · Mis à jour le <?= date('d/m/Y à H\hi') ?></p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">

  <!-- Statut global -->
  <div style="background:<?= $tousOk?'rgba(39,174,96,.1)':'rgba(230,126,34,.1)' ?>;
    border:1px solid <?= $tousOk?'rgba(39,174,96,.35)':'rgba(230,126,34,.35)' ?>;
    border-radius:var(--rayon-lg);padding:24px 28px;margin-bottom:40px;
    display:flex;align-items:center;gap:16px;">
    <div style="font-size:2.5rem;"><?= $tousOk ? '✅' : '⚠️' ?></div>
    <div>
      <div style="font-family:var(--font-titre);font-size:1.3rem;
        color:<?= $tousOk?'#2ecc71':'#e67e22' ?>;margin-bottom:4px;">
        <?= $tousOk ? 'Tous les systèmes sont opérationnels' : 'Certains services nécessitent attention' ?>
      </div>
      <div style="font-size:.875rem;color:var(--gris);">
        Vérification automatique de l'état des composants
      </div>
    </div>
  </div>

  <!-- Composants -->
  <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.2rem;margin-bottom:16px;">
    Composants du système
  </h2>
  <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
    border-radius:var(--rayon-lg);overflow:hidden;margin-bottom:40px;">
    <?php foreach ($checks as [$statut,$nom,$msg]): ?>
    <?php
    $cfg = match($statut) {
        'ok'      => ['#2ecc71','rgba(39,174,96,.15)','●'],
        'warning' => ['#e67e22','rgba(230,126,34,.15)','●'],
        default   => ['#e74c3c','rgba(192,57,43,.15)','●'],
    };
    [$col,$bg,$dot] = $cfg;
    ?>
    <div style="display:flex;justify-content:space-between;align-items:center;
      padding:16px 24px;border-bottom:1px solid rgba(255,255,255,.04);">
      <div style="display:flex;align-items:center;gap:12px;">
        <span style="color:<?= $col ?>;font-size:1rem;"><?= $dot ?></span>
        <span style="color:var(--creme);font-weight:500;"><?= $nom ?></span>
      </div>
      <span style="font-size:.82rem;padding:4px 12px;border-radius:20px;
        background:<?= $bg ?>;color:<?= $col ?>;font-weight:700;">
        <?= $msg ?>
      </span>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Métriques -->
  <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.2rem;margin-bottom:16px;">
    Métriques en direct
  </h2>
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:var(--gap);" class="stats-grid">
    <?php foreach([
      ['📚',$nbLivres,   'Livres en catalogue'],
      ['👥',$nbUsers,    'Comptes inscrits'],
      ['📄',$nbDocs,     'Documents publiés'],
      ['🔄',$nbEmprunts, 'Emprunts actifs'],
    ] as [$ico,$val,$lab]): ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
      border-radius:var(--rayon-lg);padding:20px;text-align:center;">
      <div style="font-size:1.8rem;margin-bottom:6px;"><?= $ico ?></div>
      <div style="font-family:var(--font-titre);font-size:1.8rem;font-weight:700;
        background:linear-gradient(135deg,var(--or),var(--or-clair));
        -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
        <?= number_format($val) ?>
      </div>
      <div style="font-size:.78rem;color:var(--gris);text-transform:uppercase;letter-spacing:.06em;margin-top:4px;">
        <?= $lab ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>

</div>

<?php require_once 'includes/footer.php'; ?>