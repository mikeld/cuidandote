// Carga content.json e inyecta contenido dinámico según la página
(async () => {
  let data;
  try {
    const res = await fetch('/content.json');
    if (!res.ok) return;
    data = await res.json();
  } catch { return; }

  const page = document.body.dataset.page;

  // ── Helpers ──────────────────────────────────────────────────────
  function set(id, html) {
    const el = document.getElementById(id);
    if (el) el.innerHTML = html;
  }
  function attr(id, attribute, value) {
    const el = document.getElementById(id);
    if (el) el.setAttribute(attribute, value);
  }

  // ── INICIO ────────────────────────────────────────────────────────
  if (page === 'inicio') {
    const d = data.inicio;
    set('mision-texto', d.mision_texto);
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

    // Galería
    const galEl = document.getElementById('galeria-grid');
    if (galEl && d.galeria?.length) {
      galEl.innerHTML = d.galeria.map((img, i) =>
        `<img src="assets/galeria/${img}" alt="Foto galería ${i+1}"
              loading="lazy" data-lightbox="${i}"
              style="cursor:pointer" />`
      ).join('');
      initLightbox(d.galeria.map(img => `assets/galeria/${img}`));
    }

    // Vídeos
    const vidEl = document.getElementById('videos-container');
    if (vidEl) {
      vidEl.innerHTML = (d.video_ids || []).map((id, i) => id
        ? `<div class="video-embed">
             <iframe src="https://www.youtube.com/embed/${id}"
                     title="Vídeo ${i+1}" frameborder="0"
                     allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                     allowfullscreen></iframe>
           </div>`
        : `<div class="video-placeholder">VÍDEO ${i+1}</div>`
      ).join('');
    }
  }

  // ── SERVICIOS ─────────────────────────────────────────────────────
  if (page === 'servicios') {
    const lista = data.servicios?.lista;
    const el = document.getElementById('servicios-lista');
    if (el && lista?.length) {
      el.innerHTML = lista.map(s => `<li>${s}</li>`).join('');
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
