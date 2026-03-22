<?php
require_once 'config/session.php';
$pageTitre  = 'Gestion des cookies';
$pageActive = '';

// Sauvegarder les préférences cookies
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $analytiques = isset($_POST['analytiques']) ? '1' : '0';
    setcookie('cookie_analytiques', $analytiques, time() + 365*24*3600, '/');
    setcookie('cookie_consent',     '1',           time() + 365*24*3600, '/');
    flash('Vos préférences de cookies ont été enregistrées.');
    redirect('cookies.php');
}

$consentAnalytiques = $_COOKIE['cookie_analytiques'] ?? null;
$consentDonne       = isset($_COOKIE['cookie_consent']);

require_once 'includes/header.php';
?>

<div style="background:linear-gradient(180deg,rgba(201,168,76,.07) 0%,transparent 100%);
  border-bottom:1px solid rgba(201,168,76,.1);padding:clamp(36px,5vw,64px) 0;">
  <div class="conteneur">
    <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
      border:1px solid rgba(201,168,76,.25);border-radius:30px;padding:5px 14px;
      font-size:.8rem;color:var(--or);letter-spacing:.08em;margin-bottom:16px;">
      🍪 Cookies
    </div>
    <h1 style="font-family:var(--font-titre);background:linear-gradient(135deg,var(--or),var(--or-clair));
      -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
      Gestion des cookies
    </h1>
    <p style="color:var(--gris);margin-top:8px;">Contrôlez quels cookies notre site peut utiliser.</p>
  </div>
</div>

<div class="conteneur" style="padding-top:48px;padding-bottom:80px;">
  <div style="max-width:760px;">

    <p style="color:var(--or-pale);line-height:1.8;margin-bottom:36px;">
      Les cookies sont de petits fichiers stockés sur votre appareil qui nous aident à améliorer votre expérience. Vous pouvez choisir lesquels activer ou désactiver ci-dessous.
    </p>

    <form method="post">
      <!-- Cookie essentiel -->
      <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
        border-radius:var(--rayon-lg);padding:24px;margin-bottom:16px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
          <div style="flex:1;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
              <h3 style="font-family:var(--font-titre);color:var(--creme);font-size:1rem;">
                🔒 Cookies essentiels
              </h3>
              <span style="font-size:.7rem;padding:2px 8px;border-radius:20px;
                background:rgba(39,174,96,.15);color:#2ecc71;font-weight:700;">
                Toujours actifs
              </span>
            </div>
            <p style="color:var(--gris);font-size:.875rem;margin:0;line-height:1.7;">
              Ces cookies sont nécessaires au fonctionnement du site. Ils gèrent votre session de connexion et vos préférences de base. Ils ne peuvent pas être désactivés.
            </p>
            <div style="margin-top:10px;font-size:.8rem;color:var(--gris);">
              <strong style="color:var(--or-pale);">Exemples :</strong> PHPSESSID (session), cookie_consent (préférences cookies)
            </div>
          </div>
          <div style="padding-top:4px;">
            <input type="checkbox" checked disabled style="width:18px;height:18px;accent-color:var(--or);">
          </div>
        </div>
      </div>

      <!-- Cookie analytiques -->
      <div style="background:var(--brun);border:1px solid rgba(201,168,76,.15);
        border-radius:var(--rayon-lg);padding:24px;margin-bottom:32px;">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;">
          <div style="flex:1;">
            <div style="display:flex;align-items:center;gap:10px;margin-bottom:6px;">
              <h3 style="font-family:var(--font-titre);color:var(--creme);font-size:1rem;">
                📊 Cookies analytiques
              </h3>
              <span style="font-size:.7rem;padding:2px 8px;border-radius:20px;
                background:rgba(201,168,76,.12);color:var(--or);font-weight:700;">
                Optionnel
              </span>
            </div>
            <p style="color:var(--gris);font-size:.875rem;margin:0;line-height:1.7;">
              Ces cookies nous permettent d'analyser la fréquentation et d'améliorer nos services. Toutes les données sont anonymisées et ne sont pas partagées avec des tiers.
            </p>
            <div style="margin-top:10px;font-size:.8rem;color:var(--gris);">
              <strong style="color:var(--or-pale);">Exemples :</strong> Compteurs de vues des documents et des livres
            </div>
          </div>
          <div style="padding-top:4px;">
            <input type="checkbox" name="analytiques" id="chkAnalytiques"
              style="width:18px;height:18px;accent-color:var(--or);"
              <?= $consentAnalytiques === '1' ? 'checked' : '' ?>>
          </div>
        </div>
      </div>

      <div style="display:flex;gap:12px;flex-wrap:wrap;">
        <button type="submit" class="btn btn-or">💾 Enregistrer mes préférences</button>
        <button type="button" class="btn btn-contour"
          onclick="document.getElementById('chkAnalytiques').checked=false;this.form.submit()">
          Tout refuser
        </button>
        <button type="button" class="btn btn-contour"
          onclick="document.getElementById('chkAnalytiques').checked=true;this.form.submit()">
          Tout accepter
        </button>
      </div>
    </form>

    <?php if ($consentDonne): ?>
    <div style="margin-top:28px;padding:16px 20px;background:rgba(39,174,96,.08);
      border:1px solid rgba(39,174,96,.25);border-radius:var(--rayon);">
      <span style="color:#2ecc71;font-size:.875rem;">
        ✅ Vos préférences ont été enregistrées. Analytiques :
        <strong><?= $consentAnalytiques === '1' ? 'Activés' : 'Désactivés' ?></strong>
      </span>
    </div>
    <?php endif; ?>

    <div style="margin-top:32px;padding-top:24px;border-top:1px solid rgba(255,255,255,.06);">
      <p style="color:var(--gris);font-size:.82rem;line-height:1.7;">
        Pour en savoir plus sur notre utilisation des cookies, consultez notre
        <a href="vie_privee.php" style="color:var(--or);">Politique de confidentialité</a>.
      </p>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>