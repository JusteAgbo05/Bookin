<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
require_once 'ia/ollama.php';
require_once 'includes/upload.php';

$pageTitre  = 'Recherche';
$pageActive = 'recherche';
$db = getDB();

/* ── Paramètres de recherche ── */
$q      = trim($_GET['q']      ?? '');
$auteur = trim($_GET['auteur'] ?? '');
$genre  = trim($_GET['genre']  ?? '');
$annee  = trim($_GET['annee']  ?? '');
$dispo  = isset($_GET['dispo']) ? (int)$_GET['dispo'] : 0;
$tri    = $_GET['tri']         ?? 'pertinence';
$page   = max(1,(int)($_GET['page'] ?? 1));
$parPage = 12;

/* ── Construction de la requête ── */
$where  = ['1=1'];
$params = [];

if ($q) {
    $where[]  = "(l.titre LIKE ? OR l.auteur LIKE ? OR l.description LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
if ($auteur) {
    $where[]  = "l.auteur LIKE ?";
    $params[] = "%$auteur%";
}
if ($genre) {
    $where[]  = "l.genre LIKE ?";
    $params[] = "%$genre%";
}
if ($annee) {
    $where[]  = "l.annee_publication = ?";
    $params[] = (int)$annee;
}
if ($dispo) {
    $where[] = "l.nombre_exemplaire > 0";
}

$whereStr = implode(' AND ', $where);

$orderMap = [
    'pertinence' => 'l.date_ajout DESC',
    'az'         => 'l.titre ASC',
    'za'         => 'l.titre DESC',
    'note'       => 'note_moy DESC',
    'recent'     => 'l.date_ajout DESC',
    'ancien'     => 'l.date_ajout ASC',
];
$order = $orderMap[$tri] ?? 'l.date_ajout DESC';

/* Comptage total */
$stmtCount = $db->prepare("SELECT COUNT(DISTINCT l.id) FROM livres l WHERE $whereStr");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();
$pages = max(1, ceil($total / $parPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $parPage;

/* Résultats */
$stmtRes = $db->prepare("
    SELECT l.*,
           COALESCE(AVG(a.note), 0) AS note_moy,
           COUNT(DISTINCT a.id) AS nb_avis
    FROM livres l
    LEFT JOIN avis a ON a.id_livre = l.id
    WHERE $whereStr
    GROUP BY l.id
    ORDER BY $order
    LIMIT ? OFFSET ?
");
$stmtRes->execute([...$params, $parPage, $offset]);
$livres = $stmtRes->fetchAll();

/* Liste des genres pour le filtre */
$genres = $db->query("SELECT DISTINCT genre FROM livres WHERE genre IS NOT NULL ORDER BY genre")->fetchAll(PDO::FETCH_COLUMN);

/* Suggestion IA si recherche active et peu de résultats */
$suggestionIA = null;
$aRecherche   = ($q || $auteur || $genre);
if ($aRecherche && $total < 4 && !isset($_GET['no_ia'])) {
    $requeteIA = "L'utilisateur cherche « $q $auteur $genre » dans une bibliothèque. ";
    $requeteIA .= $total === 0
        ? "Aucun résultat trouvé. Propose 2-3 alternatives ou livres similaires (titre + auteur)."
        : "Peu de résultats ({$total}). Propose des lectures complémentaires similaires.";
    $suggestionIA = ollamaChat($requeteIA);
}

/* Termes en surbrillance */
function surbrillance(string $texte, string $q): string {
    if (!$q) return $texte;
    $q = preg_quote($q, '/');
    return preg_replace("/($q)/iu", '<mark style="background:rgba(201,168,76,.3);color:var(--or-clair);border-radius:2px;padding:0 2px;">$1</mark>', $texte);
}

require_once 'includes/header.php';
?>

<!-- ── En-tête page ── -->
<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(32px,5vw,60px) 0;">
  <div class="conteneur">
    <h1 style="background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;
      margin-bottom:8px;">
      Recherche
    </h1>
    <p style="color:var(--gris);">Explorez notre catalogue de <?= (int)$db->query("SELECT COUNT(*) FROM livres")->fetchColumn() ?> livres</p>
  </div>
</div>

<div class="conteneur" style="padding-top:36px;padding-bottom:72px;">

  <!-- ── Formulaire de recherche ── -->
  <div style="background:var(--brun);border:1px solid rgba(201,168,76,.2);
    border-radius:var(--rayon-lg);padding:clamp(20px,3vw,32px);margin-bottom:36px;">

    <form method="get" id="formRecherche">
      <!-- Barre principale -->
      <div style="display:flex;gap:10px;margin-bottom:20px;">
        <div style="flex:1;position:relative;">
          <input type="text" name="q" value="<?= sanitize($q) ?>"
            placeholder="Titre, mot-clé, description…"
            style="width:100%;background:rgba(255,255,255,.07);border:1px solid rgba(201,168,76,.3);
              border-radius:var(--rayon);padding:14px 48px 14px 18px;color:var(--creme);
              font-family:var(--font-corps);font-size:1rem;transition:all var(--transition);"
            onfocus="this.style.borderColor='var(--or)'" onblur="this.style.borderColor='rgba(201,168,76,.3)'"
            autocomplete="off" id="champRecherche">
          <?php if ($q): ?>
            <a href="results.php" style="position:absolute;right:50px;top:50%;transform:translateY(-50%);
              color:var(--gris);font-size:1.1rem;text-decoration:none;" title="Effacer">✕</a>
          <?php endif; ?>
          <button type="submit" style="position:absolute;right:14px;top:50%;transform:translateY(-50%);
            background:none;border:none;color:var(--or);font-size:1.1rem;cursor:pointer;">🔍</button>
        </div>
        <button type="submit" class="btn btn-or" style="padding:14px 28px;">Rechercher</button>
      </div>

      <!-- Filtres avancés -->
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;align-items:end;">
        <div>
          <label style="display:block;font-size:.75rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px;">
            Auteur
          </label>
          <input type="text" name="auteur" value="<?= sanitize($auteur) ?>"
            placeholder="Nom de l'auteur"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(201,168,76,.2);
              border-radius:var(--rayon);padding:9px 13px;color:var(--creme);font-family:var(--font-corps);font-size:.875rem;">
        </div>
        <div>
          <label style="display:block;font-size:.75rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px;">
            Genre
          </label>
          <select name="genre" style="width:100%;background:var(--brun);border:1px solid rgba(201,168,76,.2);
            border-radius:var(--rayon);padding:9px 13px;color:var(--creme);font-family:var(--font-corps);font-size:.875rem;">
            <option value="">Tous les genres</option>
            <?php foreach ($genres as $g): ?>
              <option value="<?= sanitize($g) ?>" <?= $genre===$g?'selected':'' ?>><?= sanitize($g) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:.75rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px;">
            Année
          </label>
          <input type="number" name="annee" value="<?= sanitize($annee) ?>"
            placeholder="ex. 1945" min="1000" max="<?= date('Y') ?>"
            style="width:100%;background:rgba(255,255,255,.05);border:1px solid rgba(201,168,76,.2);
              border-radius:var(--rayon);padding:9px 13px;color:var(--creme);font-family:var(--font-corps);font-size:.875rem;">
        </div>
        <div>
          <label style="display:block;font-size:.75rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px;">
            Trier par
          </label>
          <select name="tri" style="width:100%;background:var(--brun);border:1px solid rgba(201,168,76,.2);
            border-radius:var(--rayon);padding:9px 13px;color:var(--creme);font-family:var(--font-corps);font-size:.875rem;">
            <option value="pertinence" <?= $tri==='pertinence'?'selected':'' ?>>Pertinence</option>
            <option value="note"       <?= $tri==='note'      ?'selected':'' ?>>Mieux notés</option>
            <option value="az"         <?= $tri==='az'        ?'selected':'' ?>>A → Z</option>
            <option value="za"         <?= $tri==='za'        ?'selected':'' ?>>Z → A</option>
            <option value="recent"     <?= $tri==='recent'    ?'selected':'' ?>>Plus récents</option>
            <option value="ancien"     <?= $tri==='ancien'    ?'selected':'' ?>>Plus anciens</option>
          </select>
        </div>
        <div style="display:flex;align-items:center;gap:8px;padding-top:22px;">
          <label style="display:flex;align-items:center;gap:8px;cursor:pointer;color:var(--or-pale);font-size:.875rem;">
            <input type="checkbox" name="dispo" value="1" <?= $dispo?'checked':'' ?>
              style="width:16px;height:16px;accent-color:var(--or);">
            Disponibles seulement
          </label>
        </div>
        <?php if ($aRecherche): ?>
        <div style="padding-top:22px;">
          <a href="results.php" class="btn btn-contour btn-sm btn-full">✕ Réinitialiser</a>
        </div>
        <?php endif; ?>
      </div>
    </form>
  </div>

  <!-- ── Résultats ── -->
  <?php if (!$aRecherche): ?>
    <!-- Page vide — invitation à chercher -->
    <div style="text-align:center;padding:clamp(40px,8vw,80px) 0;">
      <div style="font-size:5rem;margin-bottom:20px;opacity:.6;">🔍</div>
      <h2 style="font-family:var(--font-titre);color:var(--or);margin-bottom:12px;">Que cherchez-vous ?</h2>
      <p style="color:var(--gris);max-width:480px;margin:0 auto 32px;">
        Entrez un titre, un auteur ou un mot-clé dans la barre de recherche. Vous pouvez aussi utiliser les filtres pour affiner votre sélection.
      </p>
      <!-- Recherches rapides -->
      <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;">
        <?php foreach (['Roman','Philosophie','Fantasy','Histoire','Jeunesse','Essai'] as $tag): ?>
          <a href="results.php?genre=<?= urlencode($tag) ?>"
            style="padding:9px 20px;border-radius:30px;border:1px solid rgba(201,168,76,.22);
              background:rgba(201,168,76,.06);color:var(--or-pale);font-size:.875rem;
              transition:all .3s;"
            onmouseover="this.style.borderColor='var(--or)';this.style.color='var(--or)'"
            onmouseout="this.style.borderColor='rgba(201,168,76,.22)';this.style.color='var(--or-pale)'">
            <?= $tag ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

  <?php elseif ($total === 0): ?>
    <!-- Aucun résultat -->
    <div style="text-align:center;padding:clamp(40px,6vw,72px) 0;">
      <div style="font-size:4rem;margin-bottom:16px;">😔</div>
      <h2 style="font-family:var(--font-titre);color:var(--creme);margin-bottom:10px;">Aucun résultat</h2>
      <p style="color:var(--gris);max-width:440px;margin:0 auto 28px;">
        Aucun livre ne correspond à «&nbsp;<strong style="color:var(--or)"><?= sanitize($q.$auteur.$genre) ?></strong>&nbsp;».
        Essayez d'autres termes ou consultez notre catalogue complet.
      </p>
      <a href="livres.php" class="btn btn-or">Voir tous les livres</a>
    </div>

    <!-- Suggestion IA -->
    <?php if ($suggestionIA): ?>
    <div style="background:rgba(201,168,76,.07);border:1px solid rgba(201,168,76,.22);
      border-radius:var(--rayon-lg);padding:28px;max-width:700px;margin:0 auto;">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:14px;">
        <div style="width:32px;height:32px;border-radius:50%;
          background:linear-gradient(135deg,var(--or),var(--or-clair));
          display:flex;align-items:center;justify-content:center;font-size:.9rem;">🤖</div>
        <span style="font-size:.8rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;">Suggestion de Mistral IA</span>
      </div>
      <p style="color:var(--or-pale);font-style:italic;margin:0;line-height:1.8;white-space:pre-line;">
        <?= sanitize($suggestionIA) ?>
      </p>
    </div>
    <?php endif; ?>

  <?php else: ?>
    <!-- Barre de résultats -->
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:24px;">
      <div>
        <span style="font-size:1rem;color:var(--creme);font-weight:700;"><?= $total ?> résultat<?= $total>1?'s':'' ?></span>
        <?php if ($q): ?>
          <span style="color:var(--gris);"> pour «&nbsp;<em style="color:var(--or)"><?= sanitize($q) ?></em>&nbsp;»</span>
        <?php endif; ?>
        <?php if ($genre): ?>
          <span style="color:var(--gris);"> · Genre : <em style="color:var(--or)"><?= sanitize($genre) ?></em></span>
        <?php endif; ?>
        <?php if ($auteur): ?>
          <span style="color:var(--gris);"> · Auteur : <em style="color:var(--or)"><?= sanitize($auteur) ?></em></span>
        <?php endif; ?>
      </div>
      <div style="font-size:.8rem;color:var(--gris);">
        Page <?= $page ?> / <?= $pages ?>
      </div>
    </div>

    <!-- Grille résultats -->
    <div class="grille-livres">
      <?php foreach ($livres as $l): ?>
      <a href="details.php?id=<?= $l['id'] ?>" style="text-decoration:none;display:flex;">
        <article class="carte-livre" style="width:100%;">
          <div class="carte-couverture">
            <?php $urlCouv = urlCouverture($l['couverture'] ?? null); ?>
            <?php if ($urlCouv): ?>
              <img src="<?= $urlCouv ?>" alt="<?= sanitize($l['titre']) ?>" style="width:100%;height:100%;object-fit:cover;z-index:1;">
            <?php else: ?>
              <span style="font-size:3.5rem;z-index:1;">📖</span>
            <?php endif; ?>
            <?php if ($l['nombre_exemplaire'] > 0): ?>
              <span class="carte-badge">Dispo.</span>
            <?php endif; ?>
          </div>
          <div class="carte-corps">
            <div class="carte-genre"><?= sanitize($l['genre'] ?? '') ?></div>
            <div class="carte-titre">
              <?= $q ? surbrillance(sanitize($l['titre']), $q) : sanitize($l['titre']) ?>
            </div>
            <div class="carte-auteur">
              — <?= $auteur ? surbrillance(sanitize($l['auteur']), $auteur) : sanitize($l['auteur']) ?>
            </div>
            <?php if ($l['nb_avis'] > 0): ?>
            <div class="carte-etoiles">
              <?php for($i=1;$i<=5;$i++): ?>
                <span class="etoile <?= $i<=round($l['note_moy'])?'':'vide' ?>">★</span>
              <?php endfor; ?>
              <span style="font-size:.72rem;color:var(--gris);margin-left:3px;">(<?= $l['nb_avis'] ?>)</span>
            </div>
            <?php endif; ?>
            <?php if ($q && $l['description']): ?>
              <p style="font-size:.78rem;color:var(--gris);margin-bottom:10px;
                display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;">
                <?= $q ? surbrillance(sanitize(substr($l['description'],0,120)).'…', $q) : '' ?>
              </p>
            <?php endif; ?>
            <div class="carte-pied">
              <span class="carte-dispo <?= $l['nombre_exemplaire']>0?'disponible':'indisponible' ?>">
                <?= $l['nombre_exemplaire']>0 ? $l['nombre_exemplaire'].' ex.' : 'Indisponible' ?>
              </span>
              <span style="font-size:.8rem;color:var(--or);">Voir →</span>
            </div>
          </div>
        </article>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Suggestion IA si peu de résultats -->
    <?php if ($suggestionIA): ?>
    <div style="background:rgba(201,168,76,.07);border:1px solid rgba(201,168,76,.2);
      border-radius:var(--rayon-lg);padding:24px;margin-top:32px;">
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
        <div style="width:30px;height:30px;border-radius:50%;
          background:linear-gradient(135deg,var(--or),var(--or-clair));
          display:flex;align-items:center;justify-content:center;font-size:.85rem;">🤖</div>
        <span style="font-size:.78rem;color:var(--or);letter-spacing:.08em;text-transform:uppercase;">
          Mistral IA vous suggère aussi
        </span>
      </div>
      <p style="color:var(--or-pale);font-style:italic;margin:0;line-height:1.8;white-space:pre-line;">
        <?= sanitize($suggestionIA) ?>
      </p>
    </div>
    <?php endif; ?>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
    <div class="pagination">
      <?php
      $queryBase = http_build_query(array_filter(['q'=>$q,'auteur'=>$auteur,'genre'=>$genre,'annee'=>$annee,'dispo'=>$dispo?1:null,'tri'=>$tri]));
      if ($page > 1): ?>
        <a href="?<?= $queryBase ?>&page=<?= $page-1 ?>">←</a>
      <?php endif; ?>
      <?php for ($p = max(1,$page-2); $p <= min($pages,$page+2); $p++): ?>
        <?php if ($p===$page): ?>
          <span class="actif"><?= $p ?></span>
        <?php else: ?>
          <a href="?<?= $queryBase ?>&page=<?= $p ?>"><?= $p ?></a>
        <?php endif; ?>
      <?php endfor; ?>
      <?php if ($page < $pages): ?>
        <a href="?<?= $queryBase ?>&page=<?= $page+1 ?>">→</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

  <?php endif; ?>
</div>

<script>
/* Auto-submit sur changement de filtre (sauf la barre principale) */
document.querySelectorAll('#formRecherche select, #formRecherche input[type=checkbox]')
  .forEach(el => el.addEventListener('change', () => document.getElementById('formRecherche').submit()));

/* Focus auto sur la barre de recherche si vide */
const champ = document.getElementById('champRecherche');
if (champ && !champ.value) champ.focus();
</script>

<?php require_once 'includes/footer.php'; ?>