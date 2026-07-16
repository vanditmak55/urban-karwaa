// ===========================================================================
// Urban Karwaa — UI helpers (DOM, navbar, footer, toast, avatar, seat map)
// ===========================================================================

const UI = (() => {
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  function el(html) {
    const t = document.createElement('template');
    t.innerHTML = html.trim();
    return t.content.firstElementChild;
  }

  let toastTimer = null;
  function toast(msg) {
    const t = document.getElementById('toast');
    t.innerHTML = `${esc(msg)}<div class="toast-bar"></div>`;
    t.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.classList.remove('show'), 3200);
  }

  function initials(name) {
    const n = (name || '').trim();
    if (!n) return 'U';
    return n.split(/\s+/).map(w => w[0]).slice(0, 2).join('').toUpperCase();
  }

  function avatarSrc(data) {
    if (!data) return null;
    if (data.startsWith('http')) return data;
    return `data:image/jpeg;base64,${data}`;
  }

  // Returns HTML string for a circular avatar (img or initials fallback).
  function avatarHTML(data, name, { size = 34, cls = 'av', fbCls = 'av-fallback' } = {}) {
    const src = avatarSrc(data);
    if (src) return `<img class="${cls}" src="${esc(src)}" alt="" style="width:${size}px;height:${size}px" />`;
    return `<div class="${fbCls}" style="width:${size}px;height:${size}px">${esc(initials(name))}</div>`;
  }

  // ---------------- navbar ----------------
  function renderNav(profile) {
    const nav = document.getElementById('navbar');
    const first = profile ? ((profile.name || '').trim().split(/\s+/)[0] || 'Account') : '';
    const account = profile
      ? `<div class="account"><div class="brand" style="gap:8px" onclick="navigate('/profile')">
            ${avatarHTML(profile.photoUrl, profile.name, { size: 34 })}
            <span style="font-weight:700;font-size:14px">${esc(first)}</span>
          </div></div>`
      : '';
    nav.innerHTML = `
      <div class="nav">
        <div class="nav-inner">
          <div class="brand" onclick="navigate('/')">
            <img src="assets/UK_logo.png" alt="UK" onerror="this.style.display='none'"/>
            <div class="brand-text">
              <span class="brand-name">Urban <span style="color:rgb(255,128,100)">Karwaa</span></span>
              <span class="brand-sub">A Piark Tech Company</span>
            </div>
          </div>
          <div class="nav-spacer"></div>
          <div class="nav-links">
            <button class="linkbtn" onclick="navigate('/articles')">Insights</button>
            <button class="btn sm" onclick="navigate('/survey')">Inquire Here</button>
            ${account}
          </div>
          <button class="hamburger" id="hamburgerBtn" onclick="(function(){const m=document.getElementById('mobileMenu');const open=m.classList.toggle('open');document.getElementById('hamburgerBtn').textContent=open?'✕':'☰';document.querySelector('.nav').classList.toggle('menu-open',open);})()">☰</button>
        </div>
        <div id="mobileMenu" class="mobile-menu">
          <button onclick="navigate('/')">Home</button>
          <button onclick="navigate('/articles')">Insights</button>
          <button onclick="navigate('/survey')">Inquire Here</button>
        </div>
      </div>`;
  }

  // Stretching the window back past the mobile breakpoint should close a
  // menu left open at a narrower width, so its state doesn't linger stale
  // for next time the hamburger becomes visible again. Registered once
  // (not inside renderNav, which reruns on every navigation) and looks up
  // #mobileMenu/#hamburgerBtn fresh each time since renderNav replaces them.
  const desktopMq = window.matchMedia('(min-width: 881px)');
  desktopMq.addEventListener('change', (e) => {
    if (!e.matches) return;
    const m = document.getElementById('mobileMenu');
    const btn = document.getElementById('hamburgerBtn');
    const navEl = document.querySelector('.nav');
    if (m) m.classList.remove('open');
    if (btn) btn.textContent = '☰';
    if (navEl) navEl.classList.remove('menu-open');
  });

  function renderFooter(show) {
    const f = document.getElementById('footer');
    if (!show) { f.innerHTML = ''; return; }
    f.innerHTML = `
      <div class="footer">
        <div class="container">
          <div class="footer-brand-bar">
            <div class="footer-skyline-wrap">
              <img src="assets/footer_skyline.png" alt="Ahmedabad skyline" class="footer-skyline" />
            </div>
            <div class="footer-left">
              <p>Designed for the city we love.</p>
              <p>Built for the people who keep it moving.</p>
            </div>
            <div class="footer-divider"></div>
            <div class="footer-links">
              <a onclick="navigate('/about')">Insights</a>
              <a onclick="navigate('/contact')">Contact</a>
              <a onclick="navigate('/help')">Help & FAQ</a>
            </div>
            <div class="footer-divider"></div>
            <div class="footer-right">
              <div class="footer-brand-name">URBAN KARWAA</div>
              <div class="footer-accent-bar"></div>
              <div class="footer-city">Ahmedabad, Gujarat.</div>
            </div>
          </div>
        </div>
      </div>`;
  }

  // ---------------- seat map ----------------
  const seatId = (r, c) => `r${r}s${c}`;
  const seatLabel = (r, c) => `${r + 1}${String.fromCharCode(65 + c)}`;
  function seatLabelFromId(id) {
    const m = /r(\d+)s(\d+)/.exec(id || '');
    if (!m) return id || '';
    return seatLabel(+m[1], +m[2]);
  }

  // Builds a seat-map element. layout = seats-per-row array.
  function seatMap(layout, taken, selected, onSelect) {
    const maxCols = layout.length ? Math.max(...layout) : 0;
    const wrap = el(`<div class="seatmap"></div>`);
    wrap.appendChild(el(`<div class="front"><span>🚍 FRONT</span><span>DRIVER</span></div>`));
    for (let r = 0; r < layout.length; r++) {
      const row = el(`<div class="seat-row"></div>`);
      for (let c = 0; c < maxCols; c++) {
        if (c >= layout[r]) { row.appendChild(el(`<div class="seat gap"></div>`)); continue; }
        const id = seatId(r, c);
        const isTaken = taken.has(id);
        const isSel = selected && (selected.has ? selected.has(id) : selected === id);
        const seat = el(`<div class="seat ${isTaken ? 'taken' : ''} ${isSel ? 'sel' : ''}" title="Seat ${seatLabel(r, c)}">
            <svg class="seat-ic" viewBox="0 0 36 36" width="22" height="22" aria-hidden="true">
              <rect x="10" y="3" width="16" height="19" rx="4" fill="currentColor" opacity=".92"/>
              <rect x="7" y="20" width="22" height="10" rx="3.5" fill="currentColor"/>
              <rect x="4.5" y="15" width="4.5" height="14" rx="2.2" fill="currentColor" opacity=".68"/>
              <rect x="27" y="15" width="4.5" height="14" rx="2.2" fill="currentColor" opacity=".68"/>
            </svg>
            <span class="seat-no">${seatLabel(r, c)}</span></div>`);
        if (!isTaken && onSelect) seat.addEventListener('click', () => onSelect(id));
        row.appendChild(seat);
      }
      wrap.appendChild(row);
    }
    return wrap;
  }

  const seatLegend = () => `<div class="legend">
      <span><i style="background:#fff;border-color:#b9c8ee"></i>Available</span>
      <span><i style="background:var(--terracotta);border-color:var(--terracotta)"></i>Selected</span>
      <span><i style="background:#d8dee9;border-color:#d8dee9"></i>Booked</span>
    </div>`;

  // ---------------- scroll-reveal (alternating left/right) ----------------
  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let revealObserver = null;
  function initReveal(container) {
    if (reducedMotion) {
      container.querySelectorAll('.reveal').forEach(el => el.classList.add('revealed'));
      return;
    }
    if (revealObserver) revealObserver.disconnect();
    const els = container.querySelectorAll('.reveal');
    if (!els.length) return;
    // Alternate slide direction for each reveal section
    els.forEach((el, i) => {
      if (!el.classList.contains('from-left') && !el.classList.contains('from-right')) {
        el.classList.add(i % 2 === 0 ? 'from-left' : 'from-right');
      }
    });
    revealObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('revealed');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    els.forEach(el => revealObserver.observe(el));
  }

  // ---------------- footer reveal ----------------
  function initFooterReveal() {
    const footer = document.querySelector('.footer');
    if (!footer || reducedMotion) { if (footer) footer.classList.add('footer-visible'); return; }
    const obs = new IntersectionObserver((entries) => {
      if (entries[0].isIntersecting) { footer.classList.add('footer-visible'); obs.disconnect(); }
    }, { threshold: 0.05 });
    obs.observe(footer);
  }

  // ---------------- nav progress bar ----------------
  // Inject once
  if (!document.getElementById('nav-progress')) {
    const bar = document.createElement('div');
    bar.id = 'nav-progress';
    document.body.prepend(bar);
  }
  function showProgress() {
    const bar = document.getElementById('nav-progress');
    if (!bar) return;
    bar.style.transition = 'none';
    bar.style.width = '0%';
    bar.classList.add('active');
    requestAnimationFrame(() => {
      bar.style.transition = 'width .6s cubic-bezier(.22,.68,0,1)';
      bar.style.width = '85%';
    });
  }
  function finishProgress() {
    const bar = document.getElementById('nav-progress');
    if (!bar) return;
    bar.style.transition = 'width .2s ease, opacity .3s ease .2s';
    bar.style.width = '100%';
    setTimeout(() => { bar.classList.remove('active'); bar.style.width = '0%'; }, 500);
  }
  window._showProgress  = showProgress;
  window._finishProgress = finishProgress;

  // ---------------- scroll effects (nav shrink + hero parallax) ----------------
  // Nav goes transparent (white text) while a .hero section sits under it —
  // only the home page has one — then solidifies once scrolled past it.
  // Synced on every mount (not just on scroll) so it's correct immediately,
  // before the user has scrolled at all.
  function syncNavOnHero() {
    const navEl = document.querySelector('.nav');
    if (!navEl) return;
    navEl.classList.toggle('nav-on-hero', !!document.querySelector('.hero'));
    navEl.classList.toggle('nav-scrolled', window.scrollY > 8);
  }
  if (!reducedMotion) {
    let ticking = false;
    const applyScrollEffects = () => {
      syncNavOnHero();
      const hero = document.querySelector('.hero');
      if (hero) {
        const rect = hero.getBoundingClientRect();
        const progress = Math.min(Math.max(-rect.top / (rect.height || 1), 0), 1);
        const sun = hero.querySelector('.hero-sun');
        if (sun) sun.style.setProperty('--sy', `${progress * 60}px`);
        const win = hero.querySelector('.hero-window');
        if (win) win.style.setProperty('--sy', `${progress * -24}px`);
      }
      ticking = false;
    };
    window.addEventListener('scroll', () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(applyScrollEffects);
    }, { passive: true });
  }

  // ---------------- card tilt (soft 3D on pointer move) ----------------
  // Applies to any card-like element across the app -- promise cards, route
  // cards, article cards, benefit tiles -- without each view needing its own
  // wiring. Skipped entirely under reduced-motion or on touch (no hover).
  const canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  function initTilt(container) {
    if (reducedMotion || !canHover) return;
    const els = container.querySelectorAll('.promise-card, .route-card, .article-card, .benefit');
    els.forEach(el => {
      el.addEventListener('pointermove', (e) => {
        const r = el.getBoundingClientRect();
        const px = (e.clientX - r.left) / r.width - .5;
        const py = (e.clientY - r.top) / r.height - .5;
        el.style.transform = `perspective(700px) rotateX(${(-py * 7).toFixed(2)}deg) rotateY(${(px * 9).toFixed(2)}deg) translateY(-4px)`;
      });
      el.addEventListener('pointerleave', () => { el.style.transform = ''; });
    });
  }

  function mount(node) {
    const app = document.getElementById('app');
    showProgress();
    const swap = () => {
      app.innerHTML = '';
      if (typeof node === 'string') app.innerHTML = node;
      else app.appendChild(node);
      window.scrollTo(0, 0);
      syncNavOnHero();
      requestAnimationFrame(() => {
        app.classList.remove('page-fading');
        finishProgress();
        initFooterReveal();
      });
      initReveal(app);
      initTilt(app);
    };
    if (reducedMotion) { swap(); return; }
    app.classList.add('page-fading');
    setTimeout(swap, 130);
  }

  function loading() {
    document.getElementById('app').innerHTML = `<div class="loading"><div class="spinner"></div></div>`;
  }

  // ---------------- modal ----------------
  // Overlay modal appended to <body> (survives UI.mount which only clears #app).
  // Returns { card, close }. content may be a DOM node or HTML string.
  function modal(content, opts = {}) {
    const overlay = el(`<div class="modal-overlay"></div>`);
    const card = el(`<div class="modal-card"></div>`);
    const closeBtn = el(`<button class="modal-close" aria-label="Close">✕</button>`);
    card.appendChild(closeBtn);
    const body = el(`<div class="modal-body"></div>`);
    if (typeof content === 'string') body.innerHTML = content; else if (content) body.appendChild(content);
    card.appendChild(body);
    overlay.appendChild(card);
    document.body.appendChild(overlay);
    document.body.style.overflow = 'hidden';
    let closed = false;
    const close = () => {
      if (closed) return; closed = true;
      overlay.remove(); document.body.style.overflow = '';
      if (opts.onClose) opts.onClose();
    };
    closeBtn.onclick = close;
    overlay.addEventListener('mousedown', (e) => { if (e.target === overlay && opts.dismissable !== false) close(); });
    return { overlay, card, body, close };
  }

  // ---------------- phone input ----------------
  // True only for exactly 10 digits.
  const isPhone = (s) => /^\d{10}$/.test((s || '').replace(/\D/g, ''));

  // Restrict an input to digits (max 10) and show an inline "Please enter 10
  // digits" message below it. Returns a validate(force) fn for use on submit.
  function bindPhone(input) {
    if (!input) return () => true;
    input.setAttribute('inputmode', 'numeric');
    input.setAttribute('maxlength', '10');
    input.setAttribute('autocomplete', 'tel');
    let err = input.parentElement.querySelector('.field-err');
    if (!err) { err = document.createElement('div'); err.className = 'field-err'; input.parentElement.appendChild(err); }
    const validate = (force = false) => {
      const digits = input.value.replace(/\D/g, '').slice(0, 10);
      if (input.value !== digits) input.value = digits;
      const ok = /^\d{10}$/.test(digits);
      const show = !ok && (digits.length > 0 || force);
      err.textContent = show ? 'Please enter 10 digits' : '';
      err.style.display = show ? 'block' : 'none';
      input.classList.toggle('invalid', show);
      return ok;
    };
    input.addEventListener('input', () => validate(false));
    input.addEventListener('blur', () => validate(false));
    input._validatePhone = () => validate(true);
    return input._validatePhone;
  }

  return { esc, el, toast, initials, avatarHTML, avatarSrc, renderNav, renderFooter,
    seatMap, seatLegend, seatId, seatLabel, seatLabelFromId, mount, loading,
    isPhone, bindPhone, modal, initTilt };
})();
