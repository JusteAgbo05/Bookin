<?php
require_once '../config/session.php';
require_once '../config/connexion.php';
requireAdmin();

$pageTitre  = 'Gestion des lecteurs';
$pageActive = 'admin';
$db = getDB();

/* ── Actions ── */
$action = $_GET['action'] ?? '';
$idCible = (int)($_GET['id'] ?? 0);

if ($action === 'toggle' && $idCible && $idCible !== $_SESSION['user_id']) {
    $db->prepare("UPDATE utilisateurs SET actif = 1 - actif WHERE id = ?")->execute([$idCible]);
    flash('Statut du compte modifié.');
    redirect('/bibliotheque/admin/lecteurs.php');
}
if ($action === 'supprimer' && $idCible && $idCible !== $_SESSION['user_id']) {
    $db->prepare("DELETE FROM utilisateurs WHERE id = ? AND role = 'lecteur'")->execute([$idCible]);
    flash('Compte lecteur supprimé.');
    redirect('/bibliotheque/admin/lecteurs.php');
}

/* ── Recherche & pagination ── */
$q      = trim($_GET['q'] ?? '');
$page   = max(1,(int)($_GET['page'] ?? 1));
$parPage = 15;

$where  = ["role = 'lecteur'"];
$params = [];
if ($q) {
    $where[]  = "(nom LIKE ? OR prenom LIKE ? OR email LIKE ?)";
    $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%";
}
$whereStr = implode(' AND ', $where);

$total  = (int)$db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE $whereStr")->execute($params) ? $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE $whereStr") : 0;
$stmtC  = $db->prepare("SELECT COUNT(*) FROM utilisateurs WHERE $whereStr");
$stmtC->execute($params);
$total  = (int)$stmtC->fetchColumn();
$pages  = max(1, ceil($total / $parPage));
$offset = ($page - 1) * $parPage;

$stmtL = $db->prepare("
    SELECT u.*,
        (SELECT COUNT(*) FROM liste_lecture ll WHERE ll.id_lecteur=u.id AND ll.statut IN ('en_cours','en_retard')) AS emprunts_actifs,
        (SELECT COUNT(*) FROM liste_lecture ll WHERE ll.id_lecteur=u.id AND ll.statut='retourne') AS total_lus
    FROM utilisateurs u
    WHERE $whereStr
    ORDER BY u.date_inscription DESC
    LIMIT ? OFFSET ?
");
$stmtL->execute([...$params, $parPage, $offset]);
$lecteurs = $stmtL->fetchAll();

require_once '../includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(28px,4vw,48px) 0;">
  <div class="conteneur">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">
      <div>
        <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
          -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
          Gestion des lecteurs
        </h1>
        <p style="color:var(--gris);margin-top:4px;"><?= $total ?> membre<?= $total>1?'s':'' ?> inscrit<?= $total>1?'s':'' ?></p>
      </div>
      <div style="display:flex;gap:10px;">
        <a href="dashboard.php" class="btn btn-contour btn-sm">← Dashboard</a>
        <a href="emprunts.php"  class="btn btn-contour btn-sm">📋 Emprunts</a>
      </div>
    </div>
  </div>
</div>

<div class="conteneur" style="padding-top:32px;padding-bottom:72px;">

  <!-- Recherche -->
  <form method="get" style="display:flex;gap:10px;margin-bottom:28px;flex-wrap:wrap;">
    <input type="text" name="q" value="<?= sanitize($q) ?>" placeholder="Nom, prénom ou e-mail…"
      style="flex:1;min-width:200px;background:rgba(255,255,255,.06);border:1px solid rgba(201,168,76,.22);
        border-radius:var(--rayon);padding:11px 16px;color:var(--creme);font-family:var(--font-corps);">
    <button type="submit" class="btn btn-or btn-sm">Rechercher</button>
    <?php if ($q): ?>
      <a href="lecteurs.php" class="btn btn-contour btn-sm">✕ Réinitialiser</a>
    <?php endif; ?>
  </form>

  <!-- Tableau -->
  <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);overflow:hidden;">
    <div class="tableau-wrapper">
      <table class="tableau">
        <thead>
          <tr>
            <th>Lecteur</th>
            <th>E-mail</th>
            <th>Inscription</th>
            <th>En cours</th>
            <th>Total lus</th>
            <th>Statut</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($lecteurs as $l): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px;">
                <div style="width:34px;height:34px;border-radius:50%;flex-shrink:0;
                  background:linear-gradient(135deg,var(--or),var(--or-clair));
                  display:flex;align-items:center;justify-content:center;
                  font-size:.85rem;font-weight:700;color:var(--noir);">
                  <?= strtoupper(substr($l['prenom'],0,1).substr($l['nom'],0,1)) ?>
                </div>
                <span style="font-weight:700;color:var(--creme);">
                  <?= sanitize($l['prenom']).' '.sanitize($l['nom']) ?>
                </span>
              </div>
            </td>
            <td style="color:var(--gris);"><?= sanitize($l['email']) ?></td>
            <td><?= date('d/m/Y', strtotime($l['date_inscription'])) ?></td>
            <td>
              <span style="font-weight:700;color:<?= $l['emprunts_actifs']>0?'#3498db':'var(--gris)' ?>;">
                <?= $l['emprunts_actifs'] ?>
              </span>
            </td>
            <td style="color:var(--or);"><?= $l['total_lus'] ?></td>
            <td>
              <span style="font-size:.75rem;padding:3px 10px;border-radius:20px;font-weight:700;
                background:<?= $l['actif']?'rgba(39,174,96,.15)':'rgba(192,57,43,.15)' ?>;
                color:<?= $l['actif']?'#2ecc71':'#e74c3c' ?>;">
                <?= $l['actif'] ? 'Actif' : 'Désactivé' ?>
              </span>
            </td>
            <td>
              <div style="display:flex;gap:6px;">
                <a href="?action=toggle&id=<?= $l['id'] ?>"
                  class="btn btn-sm <?= $l['actif']?'btn-contour':'btn-or' ?>"
                  title="<?= $l['actif']?'Désactiver':'Réactiver' ?>">
                  <?= $l['actif'] ? '🚫' : '✅' ?>
                </a>
                <a href="?action=supprimer&id=<?= $l['id'] ?>" class="btn btn-danger btn-sm"
                  onclick="return confirm('Supprimer définitivement ce compte ?')" title="Supprimer">
                  🗑
                </a>
              </div>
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
    <?php for ($p = 1; $p <= $pages; $p++): ?>
      <?php if ($p === $page): ?>
        <span class="actif"><?= $p ?></span>
      <?php else: ?>
        <a href="?q=<?= urlencode($q) ?>&page=<?= $p ?>"><?= $p ?></a>
      <?php endif; ?>
    <?php endfor; ?>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>