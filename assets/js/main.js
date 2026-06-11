/* =========================================================
   Mercado Industrial — main.js
   - Menú móvil
   - Render de productos (destacados + nuevas publicaciones)
   - Favoritos
   - Filtros tipo pill
   ========================================================= */
(function () {
  'use strict';

  /* ---------------- Menú móvil ---------------- */
  const navToggle = document.getElementById('navToggle');
  const mobileMenu = document.getElementById('mobileMenu');

  if (navToggle && mobileMenu) {
    navToggle.addEventListener('click', function () {
      const open = navToggle.getAttribute('aria-expanded') === 'true';
      navToggle.setAttribute('aria-expanded', String(!open));
      mobileMenu.hidden = open;
    });
    // Cerrar al hacer clic en un enlace
    mobileMenu.addEventListener('click', function (e) {
      if (e.target.closest('a')) {
        navToggle.setAttribute('aria-expanded', 'false');
        mobileMenu.hidden = true;
      }
    });
  }

  /* ---------------- Carrusel del banner ---------------- */
  (function initCarousel() {
    const root = document.getElementById('carousel');
    const track = document.getElementById('carouselTrack');
    const dotsWrap = document.getElementById('carouselDots');
    const prevBtn = document.getElementById('carouselPrev');
    const nextBtn = document.getElementById('carouselNext');
    if (!root || !track || !dotsWrap) return;

    const slides = Array.prototype.slice.call(track.children);
    const total = slides.length;
    if (total === 0) return;

    let index = 0;
    let timer = null;
    const INTERVAL = 5000;

    // Crear puntos
    const dots = [];
    for (let i = 0; i < total; i++) {
      const dot = document.createElement('button');
      dot.type = 'button';
      dot.className = 'carousel__dot' + (i === 0 ? ' is-active' : '');
      dot.setAttribute('aria-label', 'Ir al banner ' + (i + 1));
      dot.addEventListener('click', function () { goTo(i); restart(); });
      dotsWrap.appendChild(dot);
      dots.push(dot);
    }

    function update() {
      track.style.transform = 'translateX(' + (-index * 100) + '%)';
      dots.forEach(function (d, i) { d.classList.toggle('is-active', i === index); });
    }
    function goTo(i) { index = (i + total) % total; update(); }
    function next() { goTo(index + 1); }
    function prev() { goTo(index - 1); }

    function play() {
      stop();
      if (total > 1) timer = setInterval(next, INTERVAL);
    }
    function stop() { if (timer) { clearInterval(timer); timer = null; } }
    function restart() { play(); }

    if (nextBtn) nextBtn.addEventListener('click', function () { next(); restart(); });
    if (prevBtn) prevBtn.addEventListener('click', function () { prev(); restart(); });

    // Pausar al pasar el mouse
    root.addEventListener('mouseenter', stop);
    root.addEventListener('mouseleave', play);

    // Pausar si la pestaña no está visible
    document.addEventListener('visibilitychange', function () {
      if (document.hidden) stop(); else play();
    });

    // Swipe táctil
    let startX = 0, dragging = false;
    track.addEventListener('touchstart', function (e) {
      startX = e.touches[0].clientX; dragging = true; stop();
    }, { passive: true });
    track.addEventListener('touchend', function (e) {
      if (!dragging) return;
      dragging = false;
      const dx = e.changedTouches[0].clientX - startX;
      if (Math.abs(dx) > 40) { dx < 0 ? next() : prev(); }
      play();
    });

    // Si solo hay un slide, ocultar controles
    if (total <= 1) {
      if (prevBtn) prevBtn.style.display = 'none';
      if (nextBtn) nextBtn.style.display = 'none';
      dotsWrap.style.display = 'none';
    }

    update();
    play();
  })();

  /* ---------------- Ilustraciones SVG de producto ----------------
     Iconos lineales que evitan imágenes rotas y mantienen el look industrial. */
  const ART = {
    drill: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 45h45v22H20z" fill="#FFE3D2" stroke="#E04E00"/><path d="M65 50h18l14-6v18l-14-6H65"/><path d="M30 67v20h14V67" fill="#fff"/><path d="M20 56h-9"/><circle cx="90" cy="53" r="3" fill="#E04E00" stroke="none"/></svg>',
    wrench: '<svg viewBox="0 0 120 120" fill="none" stroke="#555" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M84 30a14 14 0 0 0-18 17L34 79l9 9 32-32a14 14 0 0 0 17-18l-9 9-7-2-2-7z"/><path d="M40 74 30 84" stroke="#888"/></svg>',
    grinder: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><rect x="28" y="50" width="42" height="22" rx="6" fill="#E6F7EA" stroke="#178C2E"/><circle cx="84" cy="61" r="16" fill="#fff" stroke="#444"/><circle cx="84" cy="61" r="5" fill="#178C2E" stroke="none"/><path d="M28 61h-8"/></svg>',
    boot: '<svg viewBox="0 0 120 120" fill="none" stroke="#5b4636" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M40 30h16v34l28 14a8 8 0 0 1 4 7v6H40z" fill="#C9A27A"/><path d="M40 91h48" stroke="#3d2f23"/><path d="M56 64l14 7" /></svg>',
    multimeter: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><rect x="36" y="26" width="48" height="68" rx="8" fill="#FFE3D2" stroke="#E04E00"/><rect x="44" y="36" width="32" height="18" rx="3" fill="#fff"/><circle cx="60" cy="72" r="10" fill="#fff"/><path d="M60 72v-6"/></svg>',
    tape: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><rect x="28" y="44" width="52" height="36" rx="10" fill="#FDE68A" stroke="#B8860B"/><circle cx="46" cy="62" r="9" fill="#fff"/><path d="M80 56l14-4v18l-14-4z" fill="#fff"/></svg>',
    welder: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><rect x="32" y="40" width="40" height="44" rx="6" fill="#FFE3D2" stroke="#E04E00"/><path d="M40 50h24M40 58h24" stroke="#E04E00"/><path d="M72 60h16M88 60l8-6v14l-8-4" /></svg>',
    screwdrivers: '<svg viewBox="0 0 120 120" fill="none" stroke="#555" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M44 30v40M54 30v44M64 30v40" /><path d="M40 70h8v14h-8zM50 74h8v16h-8zM60 70h8v14h-8z" fill="#E6F7EA" stroke="#178C2E"/></svg>',
    bearing: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3"><circle cx="60" cy="60" r="30"/><circle cx="60" cy="60" r="14"/><circle cx="60" cy="35" r="4" fill="#888" stroke="none"/><circle cx="60" cy="85" r="4" fill="#888" stroke="none"/><circle cx="35" cy="60" r="4" fill="#888" stroke="none"/><circle cx="85" cy="60" r="4" fill="#888" stroke="none"/></svg>',
    square: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M34 32v54h54" fill="none" stroke="#178C2E"/><path d="M34 32 88 86" /><path d="M46 32v10M58 32v10" /></svg>',
    service: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><circle cx="60" cy="60" r="22"/><path d="M60 38v-8M60 90v-8M38 60h-8M90 60h-8M44 44l-6-6M82 82l-6-6M82 44l6-6M44 76l-6 6"/><circle cx="60" cy="60" r="7" fill="#FFE3D2" stroke="#E04E00"/></svg>',
    job: '<svg viewBox="0 0 120 120" fill="none" stroke="#444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><rect x="30" y="46" width="60" height="40" rx="6" fill="#E6F7EA" stroke="#178C2E"/><path d="M48 46v-6a6 6 0 0 1 6-6h12a6 6 0 0 1 6 6v6"/><path d="M30 64h60"/></svg>',
  };

  function favSVG() {
    return '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>';
  }
  function cartSVG() {
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="18" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>';
  }

  /* ---------------- Datos de productos ---------------- */
  const featured = [
    { art: 'drill', cat: 'Herramientas eléctricas', name: 'Taladro percutor 750W', store: 'FerreTools LTDA.', price: '$85.900 COP', tag: 'featured' },
    { art: 'wrench', cat: 'Herramientas manuales', name: 'Juego de llaves mixtas 12 piezas', store: 'InduFerretería', price: '$64.500 COP' },
    { art: 'grinder', cat: 'Herramientas eléctricas', name: 'Amoladora angular 4 1/2" 850W', store: 'ProHerramientas SAS', price: '$129.900 COP', tag: 'featured' },
    { art: 'boot', cat: 'EPP / Protección personal', name: 'Botín de seguridad dieléctrico', store: 'SeguriIndustria', price: '$119.900 COP' },
    { art: 'multimeter', cat: 'Medición', name: 'Multímetro digital 600V', store: 'InstruMed SAS', price: '$78.900 COP' },
  ];

  const latest = [
    { art: 'tape', cat: 'Herramientas manuales', name: 'Cinta métrica 5m x 25mm', store: 'FerreMax', price: '$18.900 COP', tag: 'new', type: 'herramientas' },
    { art: 'welder', cat: 'Soldadura', name: 'Soldadora inversora MMA 200A', store: 'SoldaPro', price: '$389.900 COP', tag: 'new', type: 'herramientas' },
    { art: 'screwdrivers', cat: 'Herramientas manuales', name: 'Set de destornilladores 6 piezas', store: 'TodoHerramientas', price: '$32.900 COP', type: 'herramientas' },
    { art: 'bearing', cat: 'Repuestos', name: 'Rodamiento rígido de bolas 6203', store: 'RepuIndustria', price: '$15.500 COP', type: 'repuestos' },
    { art: 'square', cat: 'Medición', name: 'Escuadra magnética 25 LB', store: 'Medición Total', price: '$24.900 COP', type: 'insumos' },
    { art: 'service', cat: 'Servicios técnicos', name: 'Servicio de mantenimiento industrial', store: 'TecniServ SAS', price: 'ask', type: 'servicios' },
    { art: 'job', cat: 'Empleos', name: 'Operario de almacén industrial', store: 'Logística Andina', price: 'ask', type: 'empleos', label: 'Ver oferta' },
    { art: 'multimeter', cat: 'Medición', name: 'Pinza amperimétrica 1000A', store: 'InstruMed SAS', price: '$96.500 COP', tag: 'new', type: 'insumos' },
    { art: 'wrench', cat: 'Herramientas manuales', name: 'Llave de impacto neumática 1/2"', store: 'AireTools', price: '$210.000 COP', type: 'herramientas' },
    { art: 'bearing', cat: 'Repuestos', name: 'Kit de retenes y empaques', store: 'RepuIndustria', price: '$42.000 COP', type: 'repuestos' },
  ];

  /* ---------------- Render ---------------- */
  function priceHTML(price) {
    if (price === 'ask') {
      return '<span class="product__price product__price--ask">Consultar precio</span>';
    }
    return '<span class="product__price">' + price + '</span>';
  }

  function tagHTML(tag) {
    if (tag === 'new') return '<span class="product__tag product__tag--new">Nuevo</span>';
    if (tag === 'featured') return '<span class="product__tag product__tag--featured">Destacado</span>';
    return '';
  }

  function cardHTML(p) {
    const btnLabel = p.label || 'Ver producto';
    return (
      '<article class="product"' + (p.type ? ' data-type="' + p.type + '"' : '') + '>' +
        '<div class="product__media">' +
          (ART[p.art] || '') +
          tagHTML(p.tag) +
          '<button class="product__fav" type="button" aria-label="Agregar a favoritos">' + favSVG() + '</button>' +
        '</div>' +
        '<div class="product__body">' +
          '<span class="product__cat">' + p.cat + '</span>' +
          '<h3 class="product__name">' + p.name + '</h3>' +
          '<span class="product__store">' + p.store + '</span>' +
          priceHTML(p.price) +
          '<button class="product__btn" type="button">' + btnLabel + ' ' + cartSVG() + '</button>' +
        '</div>' +
      '</article>'
    );
  }

  function render(targetId, list) {
    const el = document.getElementById(targetId);
    if (!el) return;
    el.innerHTML = list.map(cardHTML).join('');
  }

  render('featuredGrid', featured);
  render('latestGrid', latest);

  /* ---------------- Favoritos (delegación) ---------------- */
  document.addEventListener('click', function (e) {
    const fav = e.target.closest('.product__fav');
    if (fav) {
      fav.classList.toggle('is-active');
      const active = fav.classList.contains('is-active');
      fav.setAttribute('aria-label', active ? 'Quitar de favoritos' : 'Agregar a favoritos');
    }
  });

  /* ---------------- Filtros (pills) ---------------- */
  const pillsWrap = document.getElementById('pills');
  const latestGrid = document.getElementById('latestGrid');

  if (pillsWrap && latestGrid) {
    pillsWrap.addEventListener('click', function (e) {
      const pill = e.target.closest('.pill');
      if (!pill) return;

      pillsWrap.querySelectorAll('.pill').forEach(function (p) { p.classList.remove('is-active'); });
      pill.classList.add('is-active');

      const filter = pill.dataset.filter;
      latestGrid.querySelectorAll('.product').forEach(function (card) {
        const show = filter === 'todas' || card.dataset.type === filter;
        card.style.display = show ? '' : 'none';
      });
    });
  }
})();
