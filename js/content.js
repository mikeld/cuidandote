// Carga contenido dinámico e inyecta datos según la página
(async () => {
  let data;
  try {
    let res = await fetch('content.php', { cache: 'no-store' });
    if (!res.ok) res = await fetch('content.json', { cache: 'no-store' });
    if (!res.ok) return;
    data = await res.json();
  } catch { return; }

  const page = document.body.dataset.page;
  const temasMenu = ['azul', 'turquesa', 'rosa'];
  const temaMenu = temasMenu.includes(data.inicio?.tema_menu) ? data.inicio.tema_menu : 'azul';
  document.body.classList.remove('tema-menu-azul', 'tema-menu-turquesa', 'tema-menu-rosa');
  document.body.classList.add(`tema-menu-${temaMenu}`);

  const navLogo = document.querySelector('.nav__logo img');
  if (navLogo) {
    const logoSrc = {
      azul: 'assets/logo-fondo-azul.png',
      turquesa: 'assets/logo-fondo-turquesa.png',
      rosa: 'assets/logo-fondo-rosa.png'
    }[temaMenu];
    navLogo.src = logoSrc;
  }

  // ── Helpers ──────────────────────────────────────────────────────
  function set(id, html) {
    const el = document.getElementById(id);
    if (el) el.innerHTML = html;
  }
  function attr(id, attribute, value) {
    const el = document.getElementById(id);
    if (el) el.setAttribute(attribute, value);
  }
  function formatMission(text = '') {
    const clean = String(text).trim();
    const match = clean.match(/^(.+?[.!?])\s+(.+)$/s);
    if (!match) return clean;
    return `<span>${match[1]}</span><strong>${match[2]}</strong>`;
  }
  function escapeHtml(text = '') {
    return String(text).replace(/[&<>"']/g, char => ({
      '&': '&amp;',
      '<': '&lt;',
      '>': '&gt;',
      '"': '&quot;',
      "'": '&#039;'
    }[char]));
  }
  function youtubeId(id = '') {
    const clean = String(id).trim();
    return /^[a-zA-Z0-9_-]{6,}$/.test(clean) ? clean : '';
  }

  // ── INICIO ────────────────────────────────────────────────────────
  if (page === 'inicio') {
    const d = data.inicio;
    set('mision-texto', formatMission(d.mision_texto));
    set('premio-titulo', d.premio_titulo);
    set('premio-texto', d.premio_texto);

    const videoEl = document.getElementById('inicio-video');
    if (videoEl) {
      if (d.video_id) {
        videoEl.innerHTML = `
          <div class="video-embed">
            <iframe src="https://www.youtube.com/embed/${d.video_id}"
                    title="Vídeo CUIDANDO-T" frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
          </div>`;
      } else {
        videoEl.innerHTML = `<div class="video-placeholder">VÍDEO</div>`;
      }
    }
  }

  // ── QUIÉNES SOMOS ─────────────────────────────────────────────────
  if (page === 'quienes') {
    const d = data.quienes_somos;
    const contacto = data.contacto || {};
    set('colaborar-email', `<a href="mailto:${contacto.email}">${contacto.email}</a>`);
    set('colaborar-tel', `<a href="tel:+${contacto.whatsapp}">${contacto.telefono}</a>`);

    const colaboradores = data.colaboradores || {};
    set('colaborar-titulo', escapeHtml(colaboradores.titulo || '¿Quieres colaborar con nosotras?'));
    set('colaborar-texto', escapeHtml(colaboradores.texto || 'Si compartes nuestros valores y quieres sumarte al proyecto, cuéntanos cómo te gustaría participar.'));
    const interesEl = document.getElementById('c-interes');
    if (interesEl && colaboradores.opciones?.length) {
      interesEl.innerHTML = '<option value="">Selecciona una opción</option>' +
        colaboradores.opciones
          .map(opcion => `<option>${escapeHtml(opcion)}</option>`)
          .join('');
    }

    // Galería
    const galEl = document.getElementById('galeria-grid');
    if (galEl && d.galeria?.length) {
      galEl.innerHTML = d.galeria.map((img, i) =>
        `<button class="galeria-item ${i === 0 ? 'galeria-item--grande' : ''}"
                 type="button" data-lightbox="${i}"
                 aria-label="Abrir foto de galería ${i + 1}">
           <img src="assets/galeria/${img}" alt="Foto galería ${i+1}" loading="lazy" />
         </button>`
      ).join('');
      initLightbox(d.galeria.map(img => `assets/galeria/${img}`));
    }

    // Vídeos
    const vidEl = document.getElementById('videos-container');
    if (vidEl) {
      const videos = (d.video_ids || [])
        .map((id, i) => ({
          id: youtubeId(id),
          titulo: escapeHtml(d.video_titulos?.[i] || `Vídeo ${i + 1}`)
        }))
        .filter(video => video.id);

      const section = vidEl.closest('.seccion-videos');
      if (!videos.length) {
        if (section) section.hidden = true;
      } else {
        if (section) section.hidden = false;
        vidEl.innerHTML = videos.map(video => `
          <article class="video-card">
            <div class="video-embed">
              <iframe src="https://www.youtube.com/embed/${video.id}"
                      title="${video.titulo}" frameborder="0"
                      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                      allowfullscreen></iframe>
            </div>
            <p class="video-card__titulo">${video.titulo}</p>
          </article>
        `).join('');
      }
    }
  }

  // ── SERVICIOS ─────────────────────────────────────────────────────
  if (page === 'servicios') {
    const lista = data.servicios?.lista;
    const el = document.getElementById('servicios-lista');
    if (el && lista?.length) {
      el.innerHTML = lista.map((s, i) => `
        <li class="servicio-card">
          <span class="servicio-card__numero">${String(i + 1).padStart(2, '0')}</span>
          <span class="servicio-card__texto">${escapeHtml(s)}</span>
        </li>
      `).join('');
    }
  }

  // ── CONTACTO ─────────────────────────────────────────────────────
  if (page === 'contacto') {
    const d = data.contacto;
    set('contacto-zonas', d.zonas);
    set('contacto-email', `<a href="mailto:${d.email}">${d.email}</a>`);
    set('contacto-tel',   `<a href="tel:+${d.whatsapp}">${d.telefono}</a>`);

    // Testimonios
    const testEl = document.getElementById('testimonios-lista');
    if (testEl && d.testimonios?.length) {
      testEl.innerHTML = d.testimonios.map(t => `
        <div class="testimonio">
          <blockquote>«${t.texto}»</blockquote>
          <cite>— ${t.autor}</cite>
        </div>`).join('');
    }

    // Redes sociales
    attr('link-instagram', 'href', d.instagram);
    attr('link-facebook',  'href', d.facebook);
    attr('link-whatsapp',  'href', `https://wa.me/${d.whatsapp}`);
  }
})();

// ── Lightbox ──────────────────────────────────────────────────────
function initLightbox(images) {
  let current = 0;

  // Crear overlay si no existe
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

  const img     = lb.querySelector('.lb-img');
  const counter = lb.querySelector('.lb-counter');

  function open(i) {
    current = (i + images.length) % images.length;
    img.src = images[current];
    counter.textContent = `${current + 1} / ${images.length}`;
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
    if (e.key === 'Escape')    close();
    if (e.key === 'ArrowLeft') open(current - 1);
    if (e.key === 'ArrowRight') open(current + 1);
  });

  // Conectar clics en las imágenes de galería
  document.querySelectorAll('[data-lightbox]').forEach(el => {
    el.addEventListener('click', () => open(+el.dataset.lightbox));
  });
}
