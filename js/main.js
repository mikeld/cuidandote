// ── Menú hamburguesa móvil ────────────────────────────────────────
const hamburger = document.querySelector('.nav__hamburger');
const navLinks  = document.querySelector('.nav__links');

if (hamburger && navLinks) {
  hamburger.addEventListener('click', () => {
    const abierto = hamburger.classList.toggle('abierto');
    hamburger.setAttribute('aria-expanded', abierto);
    navLinks.classList.toggle('visible', abierto);
  });
  navLinks.querySelectorAll('a').forEach(a => {
    a.addEventListener('click', () => {
      hamburger.classList.remove('abierto');
      navLinks.classList.remove('visible');
      hamburger.setAttribute('aria-expanded', 'false');
    });
  });
}

// ── Nav scrolled (sombra reforzada) ───────────────────────────────
const nav = document.querySelector('.nav');
if (nav) {
  window.addEventListener('scroll', () => {
    nav.classList.toggle('scrolled', window.scrollY > 10);
  }, { passive: true });
}

// ── Flecha del hero: baja al siguiente bloque ─────────────────────
document.querySelectorAll('.hero__flecha').forEach(flecha => {
  const goDown = () => {
    const hero = flecha.closest('.hero');
    const next = hero?.nextElementSibling;
    if (!next) return;
    next.scrollIntoView({ behavior: 'smooth', block: 'start' });
  };

  flecha.addEventListener('click', goDown);
  flecha.addEventListener('keydown', e => {
    if (e.key !== 'Enter' && e.key !== ' ') return;
    e.preventDefault();
    goDown();
  });
});

// ── Scroll reveal ─────────────────────────────────────────────────
const revealEls = document.querySelectorAll('.reveal');
if (revealEls.length && 'IntersectionObserver' in window) {
  const observer = new IntersectionObserver(
    entries => entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        observer.unobserve(entry.target);
      }
    }),
    { threshold: 0.1 }
  );
  revealEls.forEach(el => observer.observe(el));
} else {
  revealEls.forEach(el => el.classList.add('visible'));
}

// ── Cookie banner ─────────────────────────────────────────────────
const banner = document.getElementById('cookie-banner');
function getCookie(name) {
  return document.cookie
    .split('; ')
    .find(row => row.startsWith(`${name}=`))
    ?.split('=')[1];
}
function setCookie(name, value) {
  const maxAge = 60 * 60 * 24 * 180;
  document.cookie = `${name}=${value}; max-age=${maxAge}; path=/; SameSite=Lax`;
}
const savedCookieChoice = getCookie('cookies_ok') || localStorage.getItem('cookies_ok');
if (savedCookieChoice && !getCookie('cookies_ok')) {
  setCookie('cookies_ok', savedCookieChoice);
}
if (banner && !savedCookieChoice) {
  banner.hidden = false;
  document.getElementById('cookie-accept')?.addEventListener('click', () => {
    localStorage.setItem('cookies_ok', 'accept');
    setCookie('cookies_ok', 'accept');
    banner.hidden = true;
  });
  document.getElementById('cookie-decline')?.addEventListener('click', () => {
    localStorage.setItem('cookies_ok', 'decline');
    setCookie('cookies_ok', 'decline');
    banner.hidden = true;
  });
}

// ── Formularios de contacto (AJAX) ────────────────────────────────
document.querySelectorAll('#form-contacto, #form-colaborar').forEach(form => {
  const feedback = form.querySelector('.form-feedback') || document.getElementById('form-feedback');
  const btn      = form.querySelector('button[type="submit"]');
  const initialBtnText = btn?.textContent || 'Enviar';

  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }
    btn.disabled   = true;
    btn.textContent = 'Enviando…';
    feedback.textContent = '';
    feedback.className   = 'form-feedback';

    try {
      const res  = await fetch('contact.php', { method: 'POST', body: new FormData(form) });
      const data = await res.json();
      feedback.textContent = data.msg;
      feedback.classList.add(data.ok ? 'ok' : 'err');
      if (data.ok) form.reset();
    } catch {
      feedback.textContent = 'Error de conexión. Contáctanos directamente por email o teléfono.';
      feedback.classList.add('err');
    } finally {
      btn.disabled    = false;
      btn.textContent = initialBtnText;
    }
  });
});

// ── Lightbox estático para galería (cuando no hay content.js) ──────
// content.js lo inicializa dinámicamente cuando existe galería en JSON;
// este bloque activa el lightbox en las imágenes ya presentes en el HTML
(function initStaticLightbox() {
  const imgs = document.querySelectorAll('[data-lightbox]');
  if (!imgs.length) return;

  const srcs = [...imgs].map(img => img.src);
  let current = 0;

  let lb = document.getElementById('lightbox');
  if (!lb) {
    lb = document.createElement('div');
    lb.id = 'lightbox';
    lb.innerHTML = `
      <button class="lb-close" aria-label="Cerrar">✕</button>
      <button class="lb-prev"  aria-label="Anterior">‹</button>
      <button class="lb-next"  aria-label="Siguiente">›</button>
      <img class="lb-img" src="" alt="Foto ampliada" />
      <span class="lb-counter"></span>`;
    document.body.appendChild(lb);
  }

  const lbImg     = lb.querySelector('.lb-img');
  const lbCounter = lb.querySelector('.lb-counter');

  function open(i) {
    current = (i + srcs.length) % srcs.length;
    lbImg.src = srcs[current];
    lbCounter.textContent = `${current + 1} / ${srcs.length}`;
    lb.classList.add('activo');
    document.body.style.overflow = 'hidden';
  }
  function close() {
    lb.classList.remove('activo');
    document.body.style.overflow = '';
  }

  lb.querySelector('.lb-close').onclick = close;
  lb.querySelector('.lb-prev').onclick  = () => open(current - 1);
  lb.querySelector('.lb-next').onclick  = () => open(current + 1);
  lb.addEventListener('click', e => { if (e.target === lb) close(); });
  document.addEventListener('keydown', e => {
    if (!lb.classList.contains('activo')) return;
    if (e.key === 'Escape')     close();
    if (e.key === 'ArrowLeft')  open(current - 1);
    if (e.key === 'ArrowRight') open(current + 1);
  });

  imgs.forEach((img, i) => img.addEventListener('click', () => open(i)));
})();
