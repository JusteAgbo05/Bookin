<?php
require_once 'config/session.php';
require_once 'config/connexion.php';
require_once 'includes/upload.php';

$pageTitre  = 'Accueil';
$pageActive = 'accueil';
$db = getDB();

// Livres pour le carrousel (tous les livres)
$livresCarrousel = $db->query("
    SELECT l.id, l.titre, l.auteur, l.genre, l.couverture, l.nombre_exemplaire,
           COALESCE(AVG(a.note),0) AS note_moy
    FROM livres l
    LEFT JOIN avis a ON a.id_livre = l.id
    GROUP BY l.id
    ORDER BY RAND()
")->fetchAll();

// Livres récents
$livresRecents = $db->query("
    SELECT l.*, COALESCE(AVG(a.note),0) AS note_moy, COUNT(a.id) AS nb_avis
    FROM livres l LEFT JOIN avis a ON a.id_livre = l.id
    GROUP BY l.id ORDER BY l.date_ajout DESC LIMIT 8
")->fetchAll();

// Stats globales
$stats = $db->query("
    SELECT
        (SELECT COUNT(*) FROM livres) AS nb_livres,
        (SELECT COUNT(*) FROM utilisateurs WHERE role='lecteur') AS nb_lecteurs,
        (SELECT COUNT(*) FROM liste_lecture) AS nb_emprunts,
        (SELECT COUNT(DISTINCT genre) FROM livres WHERE genre IS NOT NULL) AS nb_genres
")->fetch();

// Genres populaires
$genres = $db->query("
    SELECT genre, COUNT(*) AS total
    FROM livres WHERE genre IS NOT NULL
    GROUP BY genre ORDER BY total DESC LIMIT 6
")->fetchAll();

require_once 'includes/header.php';
?>

<!-- ══ HERO ══════════════════════════════════════════════ -->
<section style="min-height:85vh;display:flex;align-items:center;position:relative;overflow:hidden;">
  <div style="position:absolute;inset:0;z-index:0;">
    <div style="position:absolute;top:-20%;left:-10%;width:600px;height:600px;border-radius:50%;
      background:radial-gradient(circle,rgba(201,168,76,.12) 0%,transparent 70%);
      animation:flottant 8s ease-in-out infinite;"></div>
    <div style="position:absolute;bottom:-20%;right:-5%;width:500px;height:500px;border-radius:50%;
      background:radial-gradient(circle,rgba(201,168,76,.08) 0%,transparent 70%);
      animation:flottant 10s ease-in-out infinite reverse;"></div>
    <svg style="position:absolute;inset:0;width:100%;height:100%;opacity:.05" xmlns="http://www.w3.org/2000/svg">
      <defs><pattern id="grid" width="60" height="60" patternUnits="userSpaceOnUse">
        <path d="M60 0L0 0 0 60" fill="none" stroke="#c9a84c" stroke-width="0.5"/>
      </pattern></defs>
      <rect width="100%" height="100%" fill="url(#grid)"/>
    </svg>
  </div>

  <div class="conteneur" style="z-index:1;padding-top:60px;padding-bottom:60px;">
    <div style="max-width:680px;">
      <div style="display:inline-flex;align-items:center;gap:8px;background:rgba(201,168,76,.12);
        border:1px solid rgba(201,168,76,.3);border-radius:30px;padding:6px 16px;
        margin-bottom:28px;font-size:.85rem;color:var(--or);letter-spacing:.08em;">
        ✨ Propulsé par l'intelligence artificielle Mistral
      </div>
      <h1 style="margin-bottom:24px;line-height:1.15;">
        <span style="background:linear-gradient(135deg,var(--or),var(--or-clair));
          -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
          Votre bibliothèque,
        </span><br>
        <span style="color:var(--creme);">réinventée.</span>
      </h1>
      <p style="font-size:1.15rem;color:var(--gris);max-width:540px;margin-bottom:40px;">
        Explorez des milliers de livres, gérez vos emprunts et laissez notre assistant IA vous guider vers votre prochaine lecture.
      </p>
      <div style="display:flex;gap:16px;flex-wrap:wrap;">
        <a href="livres.php" class="btn btn-or btn-lg">📖 Explorer les livres</a>
        <?php if (!estConnecte()): ?>
          <a href="auth/register.php" class="btn btn-contour btn-lg">Créer un compte</a>
        <?php else: ?>
          <a href="wishlist.php" class="btn btn-contour btn-lg">Ma liste de lecture</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div style="position:absolute;right:5%;top:50%;transform:translateY(-50%);
    display:flex;gap:20px;align-items:flex-end;opacity:.2;pointer-events:none;">
    <?php foreach(['📗','📘','📕','📙'] as $i => $emoji): ?>
    <div style="font-size:<?= 4+$i ?>rem;animation:flottant <?= 5+$i ?>s ease-in-out infinite <?= $i*.5 ?>s reverse;">
      <?= $emoji ?>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<style>
@keyframes flottant { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-18px)} }
</style>

<!-- ══ CARROUSEL ══════════════════════════════════════════ -->
<?php if (!empty($livresCarrousel)): ?>
<section class="carrousel-section">

  <div class="conteneur" style="margin-bottom:28px;">
    <h2 class="section-titre">Diaporama des livres</h2>
    <div class="separateur"></div>
  </div>

  <!-- Piste — les cartes sont doublées côté PHP pour la boucle infinie CSS -->
  <div class="carrousel-scene" id="carrouselScene">
    <div class="carrousel-piste" id="carrouselPiste">
      <?php
      // On triple pour garantir la boucle sur tous les écrans
      $tripler = array_merge($livresCarrousel, $livresCarrousel, $livresCarrousel);
      foreach ($tripler as $c):
        $couv = urlCouverture($c['couverture'] ?? null);
      ?>
      <a href="details.php?id=<?= $c['id'] ?>" class="c-carte" title="<?= sanitize($c['titre']) ?>">
        <div class="c-livre">
          <?php if ($couv): ?>
            <img src="<?= $couv ?>" alt="<?= sanitize($c['titre']) ?>" class="c-img">
          <?php else: ?>
            <div class="c-placeholder">
              <span><?= mb_strtoupper(mb_substr($c['titre'], 0, 1)) ?></span>
            </div>
          <?php endif; ?>
          <div class="c-reflet"></div>
          <div class="c-hover">
            <p class="c-hover-titre"><?= sanitize($c['titre']) ?></p>
            <p class="c-hover-auteur">— <?= sanitize($c['auteur']) ?></p>
            <?php if ($c['note_moy'] > 0): ?>
            <p class="c-hover-note">
              <?= str_repeat('★', round($c['note_moy'])) ?><?= str_repeat('☆', 5-round($c['note_moy'])) ?>
            </p>
            <?php endif; ?>
            <span class="c-hover-btn">Voir →</span>
          </div>
        </div>
        <p class="c-sous-titre"><?= sanitize(mb_strimwidth($c['titre'], 0, 22, '…')) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Contrôles -->
  <div class="carrousel-controls">
    <button id="btnPrev" onclick="stepCarrousel(-1)" class="ctrl-btn" title="Précédent">‹</button>

    <button id="btnPause" onclick="togglePause()" class="ctrl-pill">⏸ Pause</button>

    <div style="display:flex;gap:6px;">
      <?php foreach([['Lente','60'],['Normale','35'],['Rapide','18']] as [$lab,$spd]): ?>
      <button onclick="setVitesse(<?= $spd ?>, this)"
        class="ctrl-speed <?= $spd==='35'?'actif':'' ?>"
        data-spd="<?= $spd ?>">
        <?= $lab ?>
      </button>
      <?php endforeach; ?>
    </div>

    <button id="btnNext" onclick="stepCarrousel(1)" class="ctrl-btn" title="Suivant">›</button>
  </div>

</section>
<?php endif; ?>

<style>
/* ══ CARROUSEL ══════════════════════════════════════════════ */
.carrousel-section {
  padding: 48px 0 40px;
  overflow: hidden;
  position: relative;
}

/* Dégradés masquants sur les bords */
.carrousel-scene {
  position: relative;
  overflow: hidden;
  padding: 16px 0 8px;
}
.carrousel-scene::before,
.carrousel-scene::after {
  content: '';
  position: absolute; top: 0; bottom: 0;
  width: clamp(60px, 8vw, 120px);
  z-index: 10; pointer-events: none;
}
.carrousel-scene::before { left:  0; background: linear-gradient(to right, var(--encre) 0%, transparent 100%); }
.carrousel-scene::after  { right: 0; background: linear-gradient(to left,  var(--encre) 0%, transparent 100%); }

/* Piste animée */
.carrousel-piste {
  display: flex;
  gap: 20px;
  width: max-content;
  padding: 0 20px 12px;
  animation: slide 35s linear infinite;
  will-change: transform;
}
.carrousel-piste.paused { animation-play-state: paused; }
.carrousel-piste:hover  { animation-play-state: paused; }

@keyframes slide {
  0%   { transform: translateX(0); }
  100% { transform: translateX(calc(-33.333%)); }
}

/* Carte */
.c-carte {
  flex-shrink: 0;
  width: 160px;
  text-decoration: none;
  display: flex;
  flex-direction: column;
  gap: 8px;
  cursor: pointer;
}

/* Livre (image + effets) */
.c-livre {
  width: 160px;
  height: 230px;
  border-radius: 6px 12px 12px 6px;
  position: relative;
  overflow: hidden;
  box-shadow:
    -4px 0 8px rgba(0,0,0,.4),
    0 8px 24px rgba(0,0,0,.5);
  transition: transform .35s cubic-bezier(.34,1.4,.64,1),
              box-shadow .35s ease;
  border: 1px solid rgba(201,168,76,.15);
}
.c-carte:hover .c-livre {
  transform: translateY(-12px) scale(1.05) rotate(-1deg);
  box-shadow:
    -6px 4px 16px rgba(0,0,0,.5),
    0 20px 40px rgba(0,0,0,.6),
    0 0 30px rgba(201,168,76,.2);
  border-color: rgba(201,168,76,.5);
}

/* Image de couverture */
.c-img {
  width: 100%; height: 100%;
  object-fit: cover; display: block;
  transition: transform .4s ease;
}
.c-carte:hover .c-img { transform: scale(1.06); }

/* Placeholder si pas de couverture */
.c-placeholder {
  width: 100%; height: 100%;
  background: linear-gradient(145deg, #1c1810, #2e2618);
  display: flex; align-items: center; justify-content: center;
}
.c-placeholder span {
  font-family: var(--font-titre);
  font-size: 5.5rem; font-weight: 700;
  background: linear-gradient(135deg, var(--or), var(--or-clair));
  -webkit-background-clip: text; -webkit-text-fill-color: transparent;
  background-clip: text; opacity: .55;
  user-select: none;
}

/* Tranche de livre (effet gauche) */
.c-livre::before {
  content: '';
  position: absolute; left: 0; top: 0; bottom: 0;
  width: 10px;
  background: linear-gradient(to right, rgba(0,0,0,.5), rgba(0,0,0,.1));
  z-index: 2;
}

/* Reflet brillant */
.c-reflet {
  position: absolute; inset: 0; z-index: 3;
  background: linear-gradient(130deg,
    rgba(255,255,255,.12) 0%,
    rgba(255,255,255,.03) 30%,
    transparent 60%);
  pointer-events: none;
}

/* Overlay info au survol */
.c-hover {
  position: absolute; inset: 0; z-index: 4;
  background: linear-gradient(to top,
    rgba(10,8,5,.97) 0%,
    rgba(10,8,5,.7)  55%,
    rgba(10,8,5,.1) 100%);
  display: flex; flex-direction: column; justify-content: flex-end;
  padding: 14px 12px;
  opacity: 0;
  transition: opacity .3s ease;
}
.c-carte:hover .c-hover { opacity: 1; }
.c-hover-titre {
  font-family: var(--font-titre); font-size: .85rem;
  color: var(--creme); font-weight: 700; margin: 0 0 3px;
  display: -webkit-box; -webkit-line-clamp: 2;
  -webkit-box-orient: vertical; overflow: hidden;
}
.c-hover-auteur { font-size: .72rem; color: var(--or); margin: 0 0 4px; }
.c-hover-note   { font-size: .8rem;  color: var(--or); margin: 0 0 8px; letter-spacing: 2px; }
.c-hover-btn {
  display: inline-block;
  font-size: .7rem; font-weight: 700; letter-spacing: .06em;
  text-transform: uppercase;
  background: var(--or); color: var(--noir);
  padding: 4px 12px; border-radius: 20px;
  align-self: flex-start;
}

/* Titre sous la carte */
.c-sous-titre {
  font-family: var(--font-titre); font-size: .78rem;
  color: var(--gris); text-align: center;
  margin: 0; white-space: nowrap;
  overflow: hidden; text-overflow: ellipsis;
  transition: color .2s;
}
.c-carte:hover .c-sous-titre { color: var(--or); }

/* ── Contrôles ── */
.carrousel-controls {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 12px;
  margin-top: 24px;
  flex-wrap: wrap;
}
.ctrl-btn {
  width: 38px; height: 38px; border-radius: 50%;
  background: rgba(201,168,76,.1);
  border: 1px solid rgba(201,168,76,.3);
  color: var(--or); font-size: 1.4rem; line-height: 1;
  cursor: pointer; transition: all .25s;
  display: flex; align-items: center; justify-content: center;
}
.ctrl-btn:hover { background: var(--or); color: var(--noir); transform: scale(1.1); }
.ctrl-pill {
  background: rgba(201,168,76,.1);
  border: 1px solid rgba(201,168,76,.3);
  color: var(--or); border-radius: 30px;
  padding: 8px 20px; cursor: pointer;
  font-family: var(--font-corps); font-size: .82rem;
  letter-spacing: .06em; text-transform: uppercase;
  transition: all .25s;
}
.ctrl-pill:hover { background: rgba(201,168,76,.25); }
.ctrl-speed {
  background: rgba(255,255,255,.05);
  border: 1px solid rgba(201,168,76,.15);
  color: var(--gris); border-radius: 20px;
  padding: 6px 14px; cursor: pointer;
  font-family: var(--font-corps); font-size: .78rem;
  transition: all .25s;
}
.ctrl-speed.actif,
.ctrl-speed:hover {
  background: rgba(201,168,76,.2);
  border-color: rgba(201,168,76,.5);
  color: var(--or);
}

/* Responsive */
@media (max-width: 768px) {
  .c-carte { width: 130px; }
  .c-livre  { width: 130px; height: 188px; }
  .carrousel-piste { gap: 14px; }
}
@media (max-width: 480px) {
  .c-carte { width: 110px; }
  .c-livre  { width: 110px; height: 158px; }
  .c-placeholder span { font-size: 4rem; }
}
</style>

<script>
/* ══ CARROUSEL ══════════════════════════════════════════════ */
const piste   = document.getElementById('carrouselPiste');
let   enPause = false;
let   vitesse = 20; // secondes

/* Pause / Reprendre */
function togglePause() {
  enPause = !enPause;
  piste.classList.toggle('paused', enPause);
  document.getElementById('btnPause').textContent = enPause ? '▶ Reprendre' : '⏸ Pause';
}

/* Vitesse */
function setVitesse(spd, btn) {
  vitesse = spd;
  piste.style.animationDuration = spd + 's';
  document.querySelectorAll('.ctrl-speed').forEach(b => b.classList.remove('actif'));
  btn.classList.add('actif');
}

/* Boutons ‹ › — déplacement d'une carte */
function stepCarrousel(dir) {
  const largeurCarte = 160 + 20; // width + gap
  const style = window.getComputedStyle(piste);
  const matrix = new DOMMatrix(style.transform);
  const xActuel = matrix.m41;
  piste.style.transition = 'transform .4s cubic-bezier(.4,0,.2,1)';
  piste.style.transform = `translateX(${xActuel + dir * -largeurCarte}px)`;
  setTimeout(() => { piste.style.transition = ''; }, 420);
  /* Reprendre l'animation après le step */
  if (!enPause) {
    piste.style.animationPlayState = 'paused';
    setTimeout(() => { piste.style.animationPlayState = 'running'; piste.style.transform = ''; }, 420);
  }
}

/* Drag souris */
let isDrag = false, startX = 0, offsetX = 0;
const scene = document.getElementById('carrouselScene');

scene.addEventListener('mousedown', e => {
  isDrag = true; startX = e.clientX;
  piste.style.animationPlayState = 'paused';
  scene.style.cursor = 'grabbing';
});
window.addEventListener('mouseup', () => {
  if (!isDrag) return;
  isDrag = false;
  scene.style.cursor = 'grab';
  if (!enPause) piste.style.animationPlayState = 'running';
});
scene.addEventListener('mousemove', e => {
  if (!isDrag) return;
  offsetX = e.clientX - startX;
  const matrix = new DOMMatrix(window.getComputedStyle(piste).transform);
  piste.style.transform = `translateX(${matrix.m41 + offsetX * .6}px)`;
  startX = e.clientX;
});

/* Touch mobile */
let touchStartX = 0;
scene.addEventListener('touchstart', e => {
  touchStartX = e.touches[0].clientX;
  piste.style.animationPlayState = 'paused';
}, { passive: true });
scene.addEventListener('touchend', () => {
  if (!enPause) piste.style.animationPlayState = 'running';
});
scene.addEventListener('touchmove', e => {
  const dx = e.touches[0].clientX - touchStartX;
  const matrix = new DOMMatrix(window.getComputedStyle(piste).transform);
  piste.style.transform = `translateX(${matrix.m41 + dx * .5}px)`;
  touchStartX = e.touches[0].clientX;
}, { passive: true });

/* Curseur grab */
scene.style.cursor = 'grab';
</script>

<!-- ══ STATS ══════════════════════════════════════════════ -->
<section style="padding:40px 0;border-top:1px solid rgba(201,168,76,.1);border-bottom:1px solid rgba(201,168,76,.1);">
  <div class="conteneur">
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:24px;text-align:center;" class="stats-grid">
      <?php foreach([
        ['📚',$stats['nb_livres'],   'Livres'],
        ['👥',$stats['nb_lecteurs'], 'Lecteurs'],
        ['🔄',$stats['nb_emprunts'], 'Emprunts'],
        ['🏷️',$stats['nb_genres'],  'Genres'],
      ] as [$ico,$val,$lab]): ?>
      <div style="padding:24px;border:1px solid rgba(201,168,76,.15);border-radius:var(--rayon-lg);
        background:rgba(201,168,76,.04);transition:all .3s;"
        onmouseover="this.style.borderColor='var(--or)';this.style.background='rgba(201,168,76,.08)'"
        onmouseout="this.style.borderColor='rgba(201,168,76,.15)';this.style.background='rgba(201,168,76,.04)'">
        <div style="font-size:2rem;margin-bottom:8px;"><?= $ico ?></div>
        <div style="font-family:var(--font-titre);font-size:2.2rem;font-weight:700;
          background:linear-gradient(135deg,var(--or),var(--or-clair));
          -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;">
          <?= number_format($val) ?>
        </div>
        <div style="font-size:.85rem;color:var(--gris);letter-spacing:.08em;text-transform:uppercase;">
          <?= $lab ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ LIVRES RÉCENTS ══════════════════════════════════════ -->
<section class="section">
  <div class="conteneur">
    <h2 class="section-titre">Dernières acquisitions</h2>
    <div class="separateur"></div>
    <div class="grille-livres">
      <?php foreach ($livresRecents as $livre):
        $urlCouv = urlCouverture($livre['couverture'] ?? null); ?>
      <a href="details.php?id=<?= $livre['id'] ?>" style="text-decoration:none;">
        <article class="carte-livre">
          <div class="carte-couverture">
            <?php if ($urlCouv): ?>
              <img src="<?= $urlCouv ?>" alt="<?= sanitize($livre['titre']) ?>" style="width:100%;height:100%;object-fit:cover;z-index:1;">
            <?php else: ?>
              <span style="font-size:4rem;z-index:1;">📖</span>
            <?php endif; ?>
            <?php if ($livre['nombre_exemplaire'] > 0): ?>
              <span class="carte-badge">Disponible</span>
            <?php endif; ?>
          </div>
          <div class="carte-corps">
            <div class="carte-genre"><?= sanitize($livre['genre'] ?? 'Littérature') ?></div>
            <div class="carte-titre"><?= sanitize($livre['titre']) ?></div>
            <div class="carte-auteur">— <?= sanitize($livre['auteur']) ?></div>
            <?php if ($livre['nb_avis'] > 0): ?>
            <div class="carte-etoiles">
              <?php for($i=1;$i<=5;$i++): ?>
                <span class="etoile <?= $i<=round($livre['note_moy'])?'':'vide' ?>">★</span>
              <?php endfor; ?>
              <span style="font-size:.75rem;color:var(--gris);margin-left:4px;">(<?= $livre['nb_avis'] ?>)</span>
            </div>
            <?php endif; ?>
            <div class="carte-pied">
              <span class="carte-dispo <?= $livre['nombre_exemplaire']>0?'disponible':'indisponible' ?>">
                <?= $livre['nombre_exemplaire']>0 ? $livre['nombre_exemplaire'].' ex.' : 'Indisponible' ?>
              </span>
              <span style="font-size:.8rem;color:var(--or);">Voir →</span>
            </div>
          </div>
        </article>
      </a>
      <?php endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:40px;">
      <a href="livres.php" class="btn btn-contour">Voir tous les livres →</a>
    </div>
  </div>
</section>

<!-- ══ GENRES ══════════════════════════════════════════════ -->
<section class="section" style="padding-top:0;">
  <div class="conteneur">
    <h2 class="section-titre">Explorer par genre</h2>
    <div class="separateur"></div>
    <div style="display:flex;flex-wrap:wrap;gap:12px;justify-content:center;">
      <?php
      $emojisGenres = ['Roman'=>'📖','Fantasy'=>'⚔️','Philosophie'=>'🧠','Histoire'=>'🏛️','Jeunesse'=>'🌟','Essai'=>'🔍','Conte'=>'✨','Littérature'=>'📚'];
      foreach ($genres as $genre):
        $emoji = '📚';
        foreach ($emojisGenres as $k => $e) {
          if (stripos($genre['genre'], $k) !== false) { $emoji = $e; break; }
        }
      ?>
      <a href="results.php?genre=<?= urlencode($genre['genre']) ?>"
        style="display:inline-flex;align-items:center;gap:8px;padding:12px 24px;border-radius:30px;
          border:1px solid rgba(201,168,76,.2);background:rgba(201,168,76,.05);
          color:var(--or-pale);font-size:.9rem;transition:all .3s;"
        onmouseover="this.style.borderColor='var(--or)';this.style.background='rgba(201,168,76,.12)';this.style.color='var(--or)'"
        onmouseout="this.style.borderColor='rgba(201,168,76,.2)';this.style.background='rgba(201,168,76,.05)';this.style.color='var(--or-pale)'">
        <?= $emoji ?> <?= sanitize($genre['genre']) ?>
        <span style="background:rgba(201,168,76,.2);color:var(--or);font-size:.75rem;padding:2px 8px;border-radius:20px;"><?= $genre['total'] ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ══ BANNIÈRE IA ══════════════════════════════════════════ -->
<section style="padding:80px 0;">
  <div class="conteneur">
    <div style="background:linear-gradient(135deg,var(--brun) 0%,rgba(201,168,76,.1) 100%);
      border:1px solid rgba(201,168,76,.3);border-radius:24px;padding:clamp(28px,5vw,60px);
      display:grid;grid-template-columns:1fr 1fr;gap:48px;align-items:center;">
      <div>
        <div style="font-size:.85rem;color:var(--or);letter-spacing:.1em;text-transform:uppercase;margin-bottom:16px;">
          ✨ Intelligence Artificielle
        </div>
        <h2 style="font-family:var(--font-titre);font-size:2rem;color:var(--creme);margin-bottom:16px;">
          Votre bibliothécaire IA, disponible 24h/24
        </h2>
        <p style="color:var(--gris);margin-bottom:24px;">
          Posez vos questions en langage naturel. Mistral analyse vos goûts, propose des recommandations personnalisées et résume les livres pour vous aider à choisir.
        </p>
        <button class="btn btn-or" onclick="toggleChat()">Démarrer une conversation →</button>
      </div>
      <div style="display:flex;flex-direction:column;gap:12px;">
        <?php foreach([
          ['👤','Utilisateur',"Recommande-moi un livre de philosophie facile à lire."],
          ['🤖','Mistral IA', "Je vous conseille «L'Étranger» de Camus — court, percutant et parfait pour découvrir la philosophie de l'absurde."],
          ['👤','Utilisateur',"Donne-moi un résumé du Petit Prince."],
        ] as [$ico,$nom,$texte]): ?>
        <div style="display:flex;gap:12px;align-items:flex-start;">
          <div style="width:32px;height:32px;border-radius:50%;flex-shrink:0;
            background:<?= $nom==='Mistral IA'?'linear-gradient(135deg,var(--or),var(--or-clair))':'rgba(255,255,255,.1)' ?>;
            display:flex;align-items:center;justify-content:center;font-size:.9rem;">
            <?= $ico ?>
          </div>
          <div style="background:<?= $nom==='Mistral IA'?'rgba(201,168,76,.1);border:1px solid rgba(201,168,76,.2)':'rgba(255,255,255,.05)' ?>;
            padding:10px 14px;border-radius:10px;font-size:.875rem;color:var(--or-pale);">
            <?= sanitize($texte) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>