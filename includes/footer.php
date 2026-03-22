<?php // includes/footer.php ?>

<!-- ── Chat IA flottant ── -->
<button class="chat-bouton" id="chatBtn" title="Assistant IA" onclick="toggleChat()">📚</button>

<div class="chat-fenetre" id="chatFenetre">
  <div class="chat-entete">
    <div class="chat-avatar">🤖</div>
    <div>
      <div class="chat-nom">Mistral — Assistant</div>
      <div class="chat-statut">Bibliothécaire IA · En ligne</div>
    </div>
    <button onclick="toggleChat()" style="margin-left:auto;background:none;border:none;color:var(--gris);cursor:pointer;font-size:1.2rem;">✕</button>
  </div>
  <div class="chat-messages" id="chatMessages">
    <div class="msg-bulle msg-ia">
      Bonsoir ! Je suis votre assistant littéraire. Posez-moi vos questions sur nos livres, demandez des recommandations, ou faites-moi chercher un titre pour vous. 📖
    </div>
  </div>
  <div class="chat-pied">
    <input type="text" id="chatInput" placeholder="Posez votre question…"
           onkeydown="if(event.key==='Enter') envoyerMessage()">
    <button onclick="envoyerMessage()">➤</button>
  </div>
</div>

<!-- ── Footer ── -->
<footer>
  <div class="footer-inner">
    <div>
      <div class="footer-logo">📚 Book-In</div>
      <p class="footer-desc">Votre bibliothèque en ligne — des milliers de livres à portée de main, avec l'aide de l'intelligence artificielle.</p>
    </div>
    <div>
      <div class="footer-titre">Navigation</div>
      <ul class="footer-liens">
        <li><a href="/index.php">Accueil</a></li>
        <li><a href="/livres.php">Tous les livres</a></li>
        <li><a href="/documents.php">Documents</a></li>
        <li><a href="/results.php">Recherche</a></li>
      </ul>
    </div>
    <div>
      <div class="footer-titre">Mon espace</div>
      <ul class="footer-liens">
        <li><a href="/wishlist.php">Ma liste de lecture</a></li>
        <li><a href="/profil.php">Mon profil</a></li>
        <li><a href="/auth/login.php">Connexion</a></li>
      </ul>
    </div>
  </div>

  <!--  Réseaux sociaux et légaux  -->
  <div style="margin-top:28px;padding-top:24px;border-top:1px solid rgba(201,168,76,.1);
    display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px;">

    <span style="font-size:.85rem;color:var(--gris);">Suivez-nous sur les réseaux</span>

    <div style="display:flex;gap:10px;align-items:center;">

      <!-- ── GitHub ── -->
      <a href="https://github.com/JusteAgbo05"
         target="_blank" rel="noopener" title="GitHub" class="rs-icone">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
          <path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57
            0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695
            -.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99
            .105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225
            -.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405
            c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225
            0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3
            0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/>
        </svg>
      </a>

      <!-- ── LinkedIn ── -->
      <a href="https://www.linkedin.com/in/juste-agbo-922154328?utm_source=share&utm_campaign=share_via&utm_content=profile&utm_medium=android_app"
         target="_blank" rel="noopener" title="LinkedIn"
         class="rs-icone rs-linkedin">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
          <path d="M20.447 20.452h-3.554v-5.569c0-1.328-.027-3.037-1.852-3.037-1.853 0-2.136 1.445
            -2.136 2.939v5.667H9.351V9h3.414v1.561h.046c.477-.9 1.637-1.85 3.37-1.85 3.601 0 4.267
            2.37 4.267 5.455v6.286zM5.337 7.433a2.062 2.062 0 01-2.063-2.065 2.064 2.064 0 112.063
            2.065zm1.782 13.019H3.555V9h3.564v11.452zM22.225 0H1.771C.792 0 0 .774 0 1.729v20.542
            C0 23.227.792 24 1.771 24h20.451C23.2 24 24 23.227 24 22.271V1.729C24 .774 23.2 0
            22.222 0h.003z"/>
        </svg>
      </a>

      <!-- ── Twitter / X ── -->
      <a href="https://x.com/just_vivien05"
         target="_blank" rel="noopener" title="Twitter / X"
         class="rs-icone rs-twitter">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
          <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-4.714-6.231-5.401 6.231H2.746
            l7.73-8.835L1.254 2.25H8.08l4.253 5.622 5.911-5.622zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>
        </svg>
      </a>

      <!-- ── Facebook ── -->
      <a href="https://www.facebook.com/juste.agbo.2025"
         target="_blank" rel="noopener" title="Facebook"
         class="rs-icone rs-facebook">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
          <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125
            11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235
            2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385
            C19.612 23.027 24 18.062 24 12.073z"/>
        </svg>
      </a>

      <!-- ── WhatsApp ── -->
      <a href="https://wa.me/2290150133738"
         target="_blank" rel="noopener" title="WhatsApp"
         class="rs-icone rs-whatsapp">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
          <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15
            -.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475
            -.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52
            .149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207
            -.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372
            -.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2
            5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719
            2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004
            a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0
            01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825
            9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815
            0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305
            -1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821
            11.821 0 00-3.48-8.413z"/>
        </svg>
      </a>

    </div>
  </div>

  <div class="footer-bas">
    <span>© <?= date('Y') ?> Book-In — Projet D-CLIC</span>
    <span>Réalisé par Juste Agbo</span>
  </div>

  <!-- ── Barre légale ── -->
  <div style="margin-top:18px;padding-top:16px;border-top:1px solid rgba(201,168,76,.06);
    display:flex;flex-wrap:wrap;gap:6px 20px;align-items:center;">

    <a href="/termes.php"      style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Termes</a>
    <a href="/vie_privee.php"  style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Vie privée</a>
    <a href="/securite.php"    style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Sécurité</a>
    <a href="/statut.php"      style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Statut</a>
    <a href="/communaute.php"  style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Communauté</a>
    <a href="/documents.php"   style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Docs</a>
    <a href="/contact.php"     style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Contact</a>
    <a href="/cookies.php"     style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Gérer les cookies</a>
    <a href="/mes_donnees.php" style="font-size:.78rem;color:var(--gris);transition:color .2s;" onmouseover="this.style.color='var(--or)'" onmouseout="this.style.color='var(--gris)'">Ne partagez pas mes informations personnelles</a>

  </div>
</footer>

<style>
/* ── Icônes réseaux sociaux ── */
.rs-icone {
  width: 40px; height: 40px;
  border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  background: rgba(255,255,255,.06);
  border: 1px solid rgba(255,255,255,.12);
  color: var(--or-pale);
  transition: all .3s cubic-bezier(.4,0,.2,1);
  flex-shrink: 0;
  text-decoration: none;
}
.rs-icone:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 20px rgba(0,0,0,.35);
  color: var(--or-pale); /* surcharge par variante ci-dessous */
}
.rs-icone:hover                { background:rgba(255,255,255,.14); border-color:var(--or);      color:var(--or);      }
.rs-linkedin:hover             { background:rgba(10,102,194,.2);   border-color:#0a66c2;        color:#0a66c2;        }
.rs-twitter:hover              { background:rgba(255,255,255,.14); border-color:#e7e7e7;        color:#e7e7e7;        }
.rs-facebook:hover             { background:rgba(24,119,242,.2);   border-color:#1877f2;        color:#1877f2;        }
.rs-whatsapp:hover             { background:rgba(37,211,102,.2);   border-color:#25d366;        color:#25d366;        }
</style>

<script>
/* ── Menu mobile ── */
function toggleMenu() {
  document.getElementById('navLinks').classList.toggle('ouvert');
}

/* ── Chat IA ── */
function toggleChat() {
  document.getElementById('chatFenetre').classList.toggle('ouvert');
  if (document.getElementById('chatFenetre').classList.contains('ouvert')) {
    document.getElementById('chatInput').focus();
  }
}

async function envoyerMessage() {
  const input = document.getElementById('chatInput');
  const msg   = input.value.trim();
  if (!msg) return;
  input.value = '';

  ajouterBulle(msg, 'user');
  const loader = ajouterChargement();

  try {
    const res = await fetch('/ia/chat.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ message: msg, contexte: document.title })
    });
    const data = await res.json();
    loader.remove();
    ajouterBulle(data.reponse || data.erreur, 'ia');
  } catch(e) {
    loader.remove();
    ajouterBulle('Connexion impossible avec l\'assistant.', 'ia');
  }
}

function ajouterBulle(texte, type) {
  const zone = document.getElementById('chatMessages');
  const bulle = document.createElement('div');
  bulle.className = `msg-bulle msg-${type}`;
  bulle.textContent = texte;
  zone.appendChild(bulle);
  zone.scrollTop = zone.scrollHeight;
  return bulle;
}

function ajouterChargement() {
  const zone = document.getElementById('chatMessages');
  const div = document.createElement('div');
  div.className = 'msg-bulle msg-ia msg-chargement';
  div.innerHTML = '<span></span><span></span><span></span>';
  zone.appendChild(div);
  zone.scrollTop = zone.scrollHeight;
  return div;
}

/* ── Animations au scroll ── */
const observer = new IntersectionObserver((entries) => {
  entries.forEach(e => {
    if (e.isIntersecting) {
      e.target.style.opacity = '1';
      e.target.style.transform = 'translateY(0)';
    }
  });
}, { threshold: 0.1 });

document.querySelectorAll('.carte-livre, .section').forEach(el => {
  el.style.opacity = '0';
  el.style.transform = 'translateY(30px)';
  el.style.transition = 'opacity .5s ease, transform .5s ease';
  observer.observe(el);
});
</script>
</body>
</html>