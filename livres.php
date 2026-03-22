<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
require_once 'includes/upload.php';

$pageTitre  = 'Tous les livres';
$pageActive = 'livres';
$db = getDB();

// Filtres
$q      = trim($_GET['q']     ?? '');
$genre  = trim($_GET['genre'] ?? '');
$tri    = $_GET['tri']        ?? 'recent';
$page   = max(1, (int)($_GET['page'] ?? 1));
$parPage = 12;

// Requête
$where  = ['1=1'];
$params = [];
if ($q) { $where[] = "(l.titre LIKE ? OR l.auteur LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($genre) { $where[] = "l.genre LIKE ?"; $params[] = "%$genre%"; }

$orderMap = ['recent'=>'l.date_ajout DESC','az'=>'l.titre ASC','za'=>'l.titre DESC','note'=>'note_moy DESC'];
$order    = $orderMap[$tri] ?? 'l.date_ajout DESC';

$whereStr = implode(' AND ', $where);

// Comptage
$total = $db->prepare("SELECT COUNT(*) FROM livres l WHERE $whereStr");
$total->execute($params);
$total = (int)$total->fetchColumn();
$pages = ceil($total / $parPage);

// Résultats
$offset = ($page - 1) * $parPage;
$stmt   = $db->prepare("
    SELECT l.*, COALESCE(AVG(a.note),0) AS note_moy, COUNT(DISTINCT a.id) AS nb_avis
    FROM livres l LEFT JOIN avis a ON a.id_livre = l.id
    WHERE $whereStr GROUP BY l.id ORDER BY $order LIMIT $parPage OFFSET $offset
");
$stmt->execute([...$params, ...$params]); // params doublés seulement si q
// Fix : rebuild proprement
$paramsTotal = $params;
$stmt = $db->prepare("
    SELECT l.*, COALESCE(AVG(a.note),0) AS note_moy, COUNT(DISTINCT a.id) AS nb_avis
    FROM livres l LEFT JOIN avis a ON a.id_livre = l.id
    WHERE $whereStr GROUP BY l.id ORDER BY $order LIMIT ? OFFSET ?
");
$stmt->execute([...$paramsTotal, $parPage, $offset]);
$livres = $stmt->fetchAll();

$genres = $db->query("SELECT DISTINCT genre FROM livres WHERE genre IS NOT NULL ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);

require_once 'includes/header.php';
?>

<div class="conteneur" style="padding-top:40px;padding-bottom:80px;">

  <!-- En-tête -->
  <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:40px;flex-wrap:wrap;gap:16px;">
    <div>
      <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
        -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
        Notre collection
      </h1>
      <p style="color:var(--gris);margin-top:4px;"><?= $total ?> livre<?= $total>1?'s':'' ?> disponible<?= $total>1?'s':'' ?></p>
    </div>

    <!-- Filtres -->
    <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
      <input type="text" name="q" placeholder="Rechercher…" value="<?= sanitize($q) ?>"
        style="background:rgba(255,255,255,.06);border:1px solid rgba(201,168,76,.25);border-radius:var(--rayon);
          padding:10px 16px;color:var(--creme);font-family:var(--font-corps);width:200px;">
      <select name="genre" style="background:var(--brun);border:1px solid rgba(201,168,76,.25);border-radius:var(--rayon);
          padding:10px 16px;color:var(--creme);font-family:var(--font-corps);">
        <option value="">Tous les genres</option>
        <?php foreach ($genres as $g): ?>
          <option value="<?= sanitize($g) ?>" <?= $genre===$g?'selected':'' ?>><?= sanitize($g) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="tri" style="background:var(--brun);border:1px solid rgba(201,168,76,.25);border-radius:var(--rayon);
          padding:10px 16px;color:var(--creme);font-family:var(--font-corps);">
        <option value="recent" <?= $tri==='recent'?'selected':'' ?>>Récents</option>
        <option value="az"     <?= $tri==='az'    ?'selected':'' ?>>A → Z</option>
        <option value="za"     <?= $tri==='za'    ?'selected':'' ?>>Z → A</option>
        <option value="note"   <?= $tri==='note'  ?'selected':'' ?>>Mieux notés</option>
      </select>
      <button type="submit" class="btn btn-or btn-sm">Filtrer</button>
      <?php if ($q || $genre): ?>
        <a href="livres.php" class="btn btn-contour btn-sm">✕ Réinitialiser</a>
      <?php endif; ?>
    </form>
  </div>

  <!-- Grille -->
  <?php if (empty($livres)): ?>
    <div style="text-align:center;padding:80px 0;">
      <div style="font-size:4rem;margin-bottom:16px;">🔍</div>
      <h3 style="font-family:var(--font-titre);color:var(--or);">Aucun résultat</h3>
      <p style="color:var(--gris);">Essayez d'autres termes ou <a href="livres.php">voir tous les livres</a>.</p>
    </div>
  <?php else: ?>
  <div class="grille-livres">
    <?php foreach ($livres as $l): ?>
    <a href="details.php?id=<?= $l['id'] ?>" style="text-decoration:none;">
      <article class="carte-livre">
        <div class="carte-couverture">
          <?php $urlCouv = urlCouverture($l['couverture'] ?? null); ?>
          <?php if ($urlCouv): ?>
            <img src="<?= $urlCouv ?>" alt="<?= sanitize($l['titre']) ?>" style="width:100%;height:100%;object-fit:cover;z-index:1;">
          <?php else: ?>
            <span style="font-size:4rem;z-index:1;">📖</span>
          <?php endif; ?>
          <?php if ($l['nombre_exemplaire'] > 0): ?>
            <span class="carte-badge">Dispo.</span>
          <?php endif; ?>
        </div>
        <div class="carte-corps">
          <div class="carte-genre"><?= sanitize($l['genre'] ?? '') ?></div>
          <div class="carte-titre"><?= sanitize($l['titre']) ?></div>
          <div class="carte-auteur">— <?= sanitize($l['auteur']) ?></div>
          <?php if ($l['nb_avis'] > 0): ?>
          <div class="carte-etoiles">
            <?php for($i=1;$i<=5;$i++): ?>
              <span class="etoile <?= $i<=round($l['note_moy'])?'':'vide' ?>">★</span>
            <?php endfor; ?>
            <span style="font-size:.72rem;color:var(--gris);margin-left:4px;">(<?= $l['nb_avis'] ?>)</span>
          </div>
          <?php endif; ?>
          <div class="carte-pied">
            <span class="carte-dispo <?= $l['nombre_exemplaire']>0?'disponible':'indisponible' ?>">
              <?= $l['nombre_exemplaire']>0 ? $l['nombre_exemplaire'].' ex.' : 'Indisponible' ?>
            </span>
            <?php if (!empty($l['fichier_pdf'])): ?>
              <span style="font-size:.72rem;background:rgba(201,168,76,.15);color:var(--or);
                padding:2px 8px;border-radius:20px;font-weight:700;">📖 Lire</span>
            <?php else: ?>
              <span style="font-size:.8rem;color:var(--or);">Voir →</span>
            <?php endif; ?>
          </div>
        </div>
      </article>
    </a>
    <?php endforeach; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div class="pagination">
    <?php if ($page > 1): ?>
      <a href="?<?= http_build_query([...$_GET, 'page'=>$page-1]) ?>">←</a>
    <?php endif; ?>
    <?php for ($p = max(1,$page-2); $p <= min($pages,$page+2); $p++): ?>
      <?php if ($p === $page): ?>
        <span class="actif"><?= $p ?></span>
      <?php else: ?>
        <a href="?<?= http_build_query([...$_GET, 'page'=>$p]) ?>"><?= $p ?></a>
      <?php endif; ?>
    <?php endfor; ?>
    <?php if ($page < $pages): ?>
      <a href="?<?= http_build_query([...$_GET, 'page'=>$page+1]) ?>">→</a>
    <?php endif; ?>
  </div>
  <?php endif; ?>
  <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>