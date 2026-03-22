<?php
require_once '../config/session.php';
require_once '../config/connexion.php';
requireAdmin();

$pageTitre  = 'Suivi des emprunts';
$pageActive = 'admin';
$db = getDB();

/* ── Action : forcer un retour ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['retour_force'])) {
    $idLL = (int)$_POST['retour_force'];
    $row  = $db->prepare("SELECT * FROM liste_lecture WHERE id=?");
    $row->execute([$idLL]);
    $row  = $row->fetch();
    if ($row) {
        $db->prepare("UPDATE liste_lecture SET statut='retourne', date_retour=CURDATE() WHERE id=?")->execute([$idLL]);
        $db->prepare("UPDATE livres SET nombre_exemplaire=nombre_exemplaire+1 WHERE id=?")->execute([$row['id_livre']]);
        flash('Retour enregistré.');
    }
    redirect('/bibliotheque/admin/emprunts.php');
}

/* ── Mise à jour automatique des retards ── */
$db->exec("UPDATE liste_lecture SET statut='en_retard'
    WHERE statut='en_cours' AND date_emprunt < CURDATE() - INTERVAL 14 DAY");

/* ── Filtres ── */
$statut = $_GET['statut'] ?? 'tous';
$q      = trim($_GET['q'] ?? '');
$page   = max(1,(int)($_GET['page'] ?? 1));
$parPage = 20;

$where  = ['1=1'];
$params = [];
if ($statut !== 'tous') { $where[] = "ll.statut = ?"; $params[] = $statut; }
if ($q) {
    $where[] = "(l.titre LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
$whereStr = implode(' AND ', $where);

$stmtC = $db->prepare("SELECT COUNT(*) FROM liste_lecture ll JOIN livres l ON l.id=ll.id_livre JOIN utilisateurs u ON u.id=ll.id_lecteur WHERE $whereStr");
$stmtC->execute($params);
$total  = (int)$stmtC->fetchColumn();
$pages  = max(1, ceil($total / $parPage));
$offset = ($page-1)*$parPage;

$stmtE = $db->prepare("
    SELECT ll.*, l.titre, l.auteur,
           u.nom, u.prenom, u.email,
           DATEDIFF(CURDATE(), ll.date_emprunt) AS jours_ecoules
    FROM liste_lecture ll
    JOIN livres l ON l.id = ll.id_livre
    JOIN utilisateurs u ON u.id = ll.id_lecteur
    WHERE $whereStr
    ORDER BY
        CASE ll.statut WHEN 'en_retard' THEN 0 WHEN 'en_cours' THEN 1 ELSE 2 END,
        ll.date_emprunt DESC
    LIMIT ? OFFSET ?
");
$stmtE->execute([...$params, $parPage, $offset]);
$emprunts = $stmtE->fetchAll();

/* ── Stats rapides ── */
$kpi = $db->query("SELECT
    SUM(statut='en_cours')  AS en_cours,
    SUM(statut='en_retard') AS en_retard,
    SUM(statut='retourne')  AS retournes,
    COUNT(*) AS total
FROM liste_lecture")->fetch();

require_once '../includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(28px,4vw,48px) 0;">
  <div class="conteneur">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
      <div>
        <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
          -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
          Suivi des emprunts
        </h1>
        <p style="color:var(--gris);margin-top:4px;"><?= $total ?> emprunt<?= $total>1?'s':'' ?> au total</p>
      </div>
      <div style="display:flex;gap:10px;">
        <a href="dashboard.php" class="btn btn-contour btn-sm">← Dashboard</a>
        <a href="lecteurs.php"  class="btn btn-contour btn-sm">👥 Lecteurs</a>
      </div>
    </div>
  </div>
</div>

<div class="conteneur" style="padding-top:32px;padding-bottom:72px;">

  <!-- KPI -->
  <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:var(--gap);margin-bottom:32px;" class="stats-grid">
    <?php foreach ([
      ['🔄','En cours',  $kpi['en_cours'],  '#3498db'],
      ['⚠️','En retard', $kpi['en_retard'], '#e74c3c'],
      ['✅','Retournés', $kpi['retournes'],  '#2ecc71'],
      ['📊','Total',     $kpi['total'],      'var(--or)'],
    ] as [$ico,$lab,$val,$col]): ?>
    <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
      border-radius:var(--rayon-lg);padding:20px;text-align:center;">
      <div style="font-size:1.5rem;"><?= $ico ?></div>
      <div style="font-family:var(--font-titre);font-size:1.8rem;font-weight:700;color:<?= $col ?>;margin:4px 0;"><?= $val ?></div>
      <div style="font-size:.78rem;color:var(--gris);text-transform:uppercase;letter-spacing:.07em;"><?= $lab ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <!-- Filtres -->
  <div style="display:flex;gap:10px;margin-bottom:24px;flex-wrap:wrap;align-items:center;">
    <!-- Onglets statut -->
    <div style="display:flex;gap:6px;flex-wrap:wrap;">
      <?php foreach ([
        ['tous','Tous','var(--or-pale)'],
        ['en_cours','En cours','#3498db'],
        ['en_retard','En retard','#e74c3c'],
        ['retourne','Retournés','#2ecc71'],
      ] as [$val,$lab,$col]): ?>
      <a href="?statut=<?= $val ?>&q=<?= urlencode($q) ?>"
        style="padding:7px 16px;border-radius:30px;font-size:.8rem;font-weight:700;
          border:1px solid <?= $statut===$val?$col:'rgba(201,168,76,.2)' ?>;
          background:<?= $statut===$val?'rgba(255,255,255,.07)':'transparent' ?>;
          color:<?= $statut===$val?$col:'var(--gris)' ?>;
          transition:all .25s;">
        <?= $lab ?>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Recherche -->
    <form method="get" style="display:flex;gap:8px;margin-left:auto;">
      <input type="hidden" name="statut" value="<?= sanitize($statut) ?>">
      <input type="text" name="q" value="<?= sanitize($q) ?>" placeholder="Livre ou lecteur…"
        style="background:rgba(255,255,255,.06);border:1px solid rgba(201,168,76,.2);
          border-radius:var(--rayon);padding:9px 14px;color:var(--creme);font-family:var(--font-corps);font-size:.875rem;width:220px;">
      <button type="submit" class="btn btn-or btn-sm">🔍</button>
    </form>
  </div>

  <!-- Tableau -->
  <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);overflow:hidden;">
    <div class="tableau-wrapper">
      <table class="tableau">
        <thead>
          <tr>
            <th>Livre</th>
            <th>Lecteur</th>
            <th>Emprunté le</th>
            <th>Jours écoulés</th>
            <th>Date retour</th>
            <th>Statut</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($emprunts as $e): ?>
          <tr>
            <td>
              <a href="/bibliotheque/details.php?id=<?= $e['id_livre'] ?>" style="color:var(--or);">
                <?= sanitize($e['titre']) ?>
              </a>
              <div style="font-size:.78rem;color:var(--gris);">— <?= sanitize($e['auteur']) ?></div>
            </td>
            <td>
              <div style="font-weight:700;color:var(--creme);">
                <?= sanitize($e['prenom']).' '.sanitize($e['nom']) ?>
              </div>
              <div style="font-size:.78rem;color:var(--gris);"><?= sanitize($e['email']) ?></div>
            </td>
            <td><?= date('d/m/Y', strtotime($e['date_emprunt'])) ?></td>
            <td>
              <span style="font-weight:700;color:<?= $e['jours_ecoules']>14?'#e74c3c':($e['jours_ecoules']>10?'#e67e22':'var(--or-pale)') ?>;">
                <?= $e['statut'] !== 'retourne' ? $e['jours_ecoules'].' j.' : '—' ?>
              </span>
            </td>
            <td style="color:var(--gris);">
              <?= $e['date_retour'] ? date('d/m/Y', strtotime($e['date_retour'])) : '—' ?>
            </td>
            <td>
              <?php
              $cfg = match($e['statut']) {
                'en_retard' => ['#e74c3c','rgba(192,57,43,.15)','⚠️ En retard'],
                'en_cours'  => ['#3498db','rgba(52,152,219,.15)','🔄 En cours'],
                default     => ['#2ecc71','rgba(39,174,96,.15)','✅ Retourné'],
              };
              [$col,$bg,$txt] = $cfg;
              ?>
              <span style="font-size:.75rem;padding:3px 10px;border-radius:20px;font-weight:700;background:<?= $bg ?>;color:<?= $col ?>;">
                <?= $txt ?>
              </span>
            </td>
            <td>
              <?php if ($e['statut'] !== 'retourne'): ?>
              <form method="post" style="display:inline;">
                <input type="hidden" name="retour_force" value="<?= $e['id'] ?>">
                <button type="submit" class="btn btn-contour btn-sm"
                  onclick="return confirm('Enregistrer le retour de ce livre ?')">
                  ✅ Retour
                </button>
              </form>
              <?php else: ?>
                <span style="color:var(--gris);font-size:.8rem;">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
  <div class="pagination" style="margin-top:24px;">
    <?php for ($p=1;$p<=$pages;$p++): ?>
      <?php if ($p===$page): ?>
        <span class="actif"><?= $p ?></span>
      <?php else: ?>
        <a href="?statut=<?= $statut ?>&q=<?= urlencode($q) ?>&page=<?= $p ?>"><?= $p ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>