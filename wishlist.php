<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
require_once 'ia/ollama.php';
requireLogin();

$pageTitre  = 'Ma liste de lecture';
$pageActive = 'wishlist';
$db = getDB();

// Retourner un livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['retourner'])) {
    $idLL = (int)$_POST['retourner'];
    $ll   = $db->prepare("SELECT * FROM liste_lecture WHERE id=? AND id_lecteur=?");
    $ll->execute([$idLL, $_SESSION['user_id']]);
    $ll = $ll->fetch();
    if ($ll) {
        $db->prepare("UPDATE liste_lecture SET statut='retourne', date_retour=CURDATE() WHERE id=?")->execute([$idLL]);
        $db->prepare("UPDATE livres SET nombre_exemplaire=nombre_exemplaire+1 WHERE id=?")->execute([$ll['id_livre']]);
        flash("Livre retourné avec succès ✅");
    }
    redirect('wishlist.php');
}

// Mes emprunts en cours
$enCours = $db->prepare("
    SELECT ll.*, l.titre, l.auteur, l.genre
    FROM liste_lecture ll JOIN livres l ON l.id = ll.id_livre
    WHERE ll.id_lecteur = ? AND ll.statut IN ('en_cours','en_retard')
    ORDER BY ll.date_emprunt DESC
");
$enCours->execute([$_SESSION['user_id']]);
$enCours = $enCours->fetchAll();

// Historique
$historique = $db->prepare("
    SELECT ll.*, l.titre, l.auteur
    FROM liste_lecture ll JOIN livres l ON l.id = ll.id_livre
    WHERE ll.id_lecteur = ? AND ll.statut = 'retourne'
    ORDER BY ll.date_retour DESC LIMIT 10
");
$historique->execute([$_SESSION['user_id']]);
$historique = $historique->fetchAll();

// Recommandations IA
$recommandations = null;
if (!empty($historique) && isset($_GET['recommandations'])) {
    $recommandations = ollamaRecommandations($historique);
}

require_once 'includes/header.php';
?>

<div class="conteneur" style="padding-top:40px;padding-bottom:80px;">
  <h1 style="font-family:var(--font-titre);margin-bottom:8px;
    background:linear-gradient(135deg,var(--or),var(--or-clair));
    -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
    Ma liste de lecture
  </h1>
  <p style="color:var(--gris);margin-bottom:40px;">
    Bonjour <?= sanitize($_SESSION['prenom']) ?> — voici vos emprunts en cours et votre historique.
  </p>

  <!-- Emprunts en cours -->
  <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.4rem;margin-bottom:20px;">
    📖 Emprunts en cours (<?= count($enCours) ?>)
  </h2>

  <?php if (empty($enCours)): ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);
      padding:40px;text-align:center;margin-bottom:40px;">
      <div style="font-size:3rem;margin-bottom:12px;">📚</div>
      <p style="color:var(--gris);">Vous n'avez aucun emprunt en cours.</p>
      <a href="livres.php" class="btn btn-or" style="margin-top:16px;">Explorer les livres</a>
    </div>
  <?php else: ?>
  <div style="display:grid;gap:16px;margin-bottom:48px;">
    <?php foreach ($enCours as $ll):
      $retard = strtotime($ll['date_emprunt']) < strtotime('-14 days');
    ?>
    <div style="background:var(--brun);border:1px solid <?= $retard?'rgba(192,57,43,.4)':'rgba(201,168,76,.15)' ?>;
      border-radius:var(--rayon-lg);padding:20px;display:flex;gap:20px;align-items:center;">
      <div style="font-size:3rem;flex-shrink:0;">📖</div>
      <div style="flex:1;">
        <a href="details.php?id=<?= $ll['id_livre'] ?>" style="font-family:var(--font-titre);font-size:1.1rem;color:var(--creme);">
          <?= sanitize($ll['titre']) ?>
        </a>
        <div style="color:var(--gris);font-size:.875rem;margin-top:4px;">— <?= sanitize($ll['auteur']) ?></div>
        <div style="margin-top:8px;display:flex;gap:16px;font-size:.8rem;">
          <span style="color:var(--or);">📅 Emprunté le <?= date('d/m/Y',strtotime($ll['date_emprunt'])) ?></span>
          <?php if ($retard): ?>
            <span style="color:#e74c3c;font-weight:700;">⚠️ Retour en retard</span>
          <?php else: ?>
            <span style="color:var(--gris);">Durée max. 14 jours</span>
          <?php endif; ?>
        </div>
      </div>
      <form method="post">
        <input type="hidden" name="retourner" value="<?= $ll['id'] ?>">
        <button type="submit" class="btn btn-contour btn-sm">✅ Rendre</button>
      </form>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Recommandations IA -->
  <div style="background:rgba(201,168,76,.06);border:1px solid rgba(201,168,76,.2);
    border-radius:var(--rayon-lg);padding:32px;margin-bottom:48px;">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
      <div>
        <div style="font-size:.85rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px;">
          🤖 Mistral IA
        </div>
        <h3 style="font-family:var(--font-titre);color:var(--creme);font-size:1.2rem;">
          Recommandations personnalisées
        </h3>
      </div>
      <?php if (!$recommandations): ?>
        <a href="wishlist.php?recommandations=1" class="btn btn-or btn-sm">Obtenir des recommandations</a>
      <?php endif; ?>
    </div>
    <?php if ($recommandations): ?>
      <div style="margin-top:20px;padding-top:20px;border-top:1px solid rgba(201,168,76,.15);">
        <p style="color:var(--or-pale);font-style:italic;white-space:pre-line;line-height:1.8;"><?= sanitize($recommandations) ?></p>
      </div>
    <?php elseif (empty($historique)): ?>
      <p style="color:var(--gris);margin-top:12px;font-size:.9rem;">
        Empruntez et retournez des livres pour recevoir des recommandations personnalisées.
      </p>
    <?php endif; ?>
  </div>

  <!-- Historique -->
  <?php if (!empty($historique)): ?>
  <h2 style="font-family:var(--font-titre);color:var(--creme);font-size:1.4rem;margin-bottom:20px;">
    🕐 Historique des lectures
  </h2>
  <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);overflow:hidden;">
    <table class="tableau">
      <thead><tr><th>Livre</th><th>Auteur</th><th>Emprunté le</th><th>Retourné le</th></tr></thead>
      <tbody>
        <?php foreach ($historique as $h): ?>
        <tr>
          <td><a href="details.php?id=<?= $h['id_livre'] ?>" style="color:var(--or);"><?= sanitize($h['titre']) ?></a></td>
          <td><?= sanitize($h['auteur']) ?></td>
          <td><?= date('d/m/Y',strtotime($h['date_emprunt'])) ?></td>
          <td><?= $h['date_retour'] ? date('d/m/Y',strtotime($h['date_retour'])) : '—' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>