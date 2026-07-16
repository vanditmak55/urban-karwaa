// ===========================================================================
// Urban Karwaa — views. Each renders into #app and registers realtime subs via
// trackSub() so the router can clean them up on navigation.
// ===========================================================================

window._subs = [];
function trackSub(ch) { if (ch) window._subs.push(ch); return ch; }
function clearSubs() { window._subs.forEach(c => API.unwatch(c)); window._subs = []; if (window._geoWatch != null) { navigator.geolocation.clearWatch(window._geoWatch); window._geoWatch = null; } }

const E = UI.esc;
const qp = (k) => new URLSearchParams(location.search).get(k);

const Views = (() => {

  // -------------------------------------------------------- AUTH (modal)
  // Login / signup inside a modal container. Resolves true once signed in with
  // a complete profile, false if dismissed. Steps: credentials -> profile.
  function authModal() {
    return new Promise((resolve) => {
      window._authInFlight = true;
      let signup = false, resolved = false;
      const done = (val) => {
        if (resolved) return; resolved = true;
        window._authInFlight = false;
        m.close(); resolve(val);
      };
      const m = UI.modal('', { onClose: () => done(false) });

      const renderProfile = (profile) => {
        m.body.innerHTML = `
          <div class="center" style="margin-bottom:12px">
            <h2 style="margin:0 0 2px">One last step</h2>
            <div class="muted">Add your name & phone to confirm bookings.</div>
          </div>
          <label class="field"><span>Full name</span><input id="pn" value="${E(profile?.name || '')}"/></label>
          <label class="field"><span>Phone number</span><input id="pp" value="${E(profile?.phone || '')}"/></label>
          <button class="btn block" id="psave">Save & continue</button>`;
        UI.bindPhone(m.body.querySelector('#pp'));
        m.body.querySelector('#psave').onclick = async () => {
          const name = m.body.querySelector('#pn').value.trim();
          const phone = m.body.querySelector('#pp').value.trim();
          if (name.length < 3) return UI.toast('Enter your full name.');
          if (!UI.isPhone(phone)) { m.body.querySelector('#pp')._validatePhone(); return UI.toast('Please enter 10 digits'); }
          try {
            await API.users.save({ id: API.userId(), name, phone, email: state.session.user.email });
            state.profile = await API.users.load();
            UI.renderNav(state.profile);
            done(true);
          } catch (e) { UI.toast(e.message || 'Could not save'); }
        };
      };

      const afterAuth = async () => {
        const session = await API.auth.session();
        if (!session) return;
        state.session = session;
        API.setUserId(session.user.id);
        if (await API.users.isBlocked()) { UI.toast('Your account has been blocked.'); done(false); return; }
        state.profile = await API.users.load();
        UI.renderNav(state.profile);
        if (state.profile && state.profile.name && state.profile.phone) done(true);
        else renderProfile(state.profile);
      };

      const renderLogin = () => {
        m.body.innerHTML = `
          <div class="center" style="margin-bottom:16px">
            <img src="assets/UK_logo.png" style="width:56px;height:56px" onerror="this.style.display='none'"/>
            <h2 style="margin:8px 0 2px">${signup ? 'Create your account' : 'Welcome back'}</h2>
            <div class="muted">Sign in to book your seat</div>
          </div>
          <label class="field"><span>Email</span><input id="email" type="email" placeholder="you@example.com"/></label>
          <label class="field"><span>Password</span><input id="pass" type="password" placeholder="At least 6 characters"/></label>
          <button class="btn block" id="submit">${signup ? 'Create account' : 'Sign in'}</button>
          <div class="center" style="margin:12px 0">
            <button class="linkbtn" id="toggle" style="color:var(--terracotta);background:none;border:none;font-weight:600">
              ${signup ? 'Already have an account? Sign in' : "Don't have an account? Sign up"}</button>
          </div>
          <div class="center muted" style="margin:6px 0">— or —</div>
          <button class="btn ghost block" id="google">Continue with Google</button>`;
        m.body.querySelector('#toggle').onclick = () => { signup = !signup; renderLogin(); };
        m.body.querySelector('#google').onclick = async () => {
          try { await API.auth.signInGoogle(); } catch (e) { UI.toast(e.message || 'Google sign-in failed'); }
        };
        m.body.querySelector('#submit').onclick = async () => {
          const email = m.body.querySelector('#email').value.trim();
          const pass = m.body.querySelector('#pass').value;
          if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) return UI.toast('Enter a valid email.');
          if (pass.length < 6) return UI.toast('Password must be at least 6 characters.');
          const btn = m.body.querySelector('#submit'); btn.disabled = true; btn.textContent = 'Please wait…';
          try {
            if (signup) await API.auth.signUp(email, pass); else await API.auth.signIn(email, pass);
            await afterAuth();
          } catch (e) {
            btn.disabled = false; btn.textContent = signup ? 'Create account' : 'Sign in';
            const msg = (e.message || '').toLowerCase();
            if (msg.includes('invalid')) UI.toast('Incorrect email or password. If new, switch to Sign up.');
            else if (msg.includes('registered')) UI.toast('Email already registered. Switch to Sign in.');
            else UI.toast(e.message || 'Failed');
          }
        };
      };

      // Already signed in but profile incomplete -> jump to the profile step.
      if (state.session) afterAuth(); else renderLogin();
    });
  }

  function blocked() {
    UI.renderNav(null); UI.renderFooter(false);
    UI.mount(UI.el(`<div class="page narrow center"><h1 class="page-title">Account blocked</h1>
      <p class="muted">Your account has been blocked. Please contact the administrator.</p>
      <button class="btn" onclick="appLogout()">Back to home</button></div>`));
  }

  // ---------------------------------------------------------------- HOME (passenger)
  async function home() {
    UI.renderNav(state.profile); UI.renderFooter(true);
    const first = (state.profile?.name || '').trim().split(/\s+/)[0] || '';
    const root = UI.el(`<div></div>`);
    root.appendChild(UI.el(`
      <section class="hero" id="homeHero">
        <div class="hero-media" aria-hidden="true">
          <img src="assets/hero_shuttle_v5.png" alt="" />
          <div class="hero-overlay"></div>
        </div>
        <div class="hero-bottom-fade" aria-hidden="true"></div>
        <div class="container">
          <div class="hero-inner">
            <div class="hero-text">
              <div class="hero-accent hero-animate"></div>
              ${first ? `<div class="eyebrow hero-animate">Welcome back, ${E(first)}</div>` : `<div class="eyebrow hero-animate">Urban Karwaa &middot; Commute, calmly</div>`}
              <h1 class="hero-animate">A calmer way<br/>to work.</h1>
              <p class="lead hero-animate">Thoughtfully designed commutes for everyday professionals. Reserve a seat, track live, ride in comfort.</p>
            </div>
          </div>
        </div>
      </section>`));

    // Route strip — sits below the hero, in the warm-to-cream blend zone
    // where the photo fades out, a little above "Our Purpose". Not inside
    // .hero (which clips to its own box), so it can use the space that
    // opened up there instead of leaving it empty.
    root.appendChild(UI.el(`
      <div class="hero-road" id="heroRoad" aria-hidden="true">
        <svg viewBox="0 0 1000 180" preserveAspectRatio="none">
          <defs>
            <g id="heroPersonFigure">
              <rect x="-3.35" y="9.6" width="2.65" height="1.7" rx="0.8" fill="#14181f"></rect>
              <rect x="0.78" y="9.6" width="2.65" height="1.7" rx="0.8" fill="#14181f"></rect>
              <rect x="-2.73" y="3.4" width="2.18" height="6.5" rx="1.1" fill="#20293d"></rect>
              <rect x="0.7" y="3.4" width="2.18" height="6.5" rx="1.1" fill="#20293d"></rect>
              <rect x="-5.2" y="-5.2" width="1.6" height="6.8" rx="0.8" fill="#26324a"></rect>
              <path d="M-3.6 -5.2C-3.6 -6.6 -2.65 -7.5 -1.64 -7.3L-0.7 -6.7H0.7L1.64 -7.3C2.65 -7.5 3.6 -6.6 3.6 -5.2L3.28 3.6C3.28 4.4 2.73 5 2.11 5H-2.11C-2.73 5 -3.28 4.4 -3.28 3.6Z" fill="#2c3a56"></path>
              <path d="M-0.94 -6.9L0 -4.3L0.94 -6.9Z" fill="#eee6da"></path>
              <path d="M-0.43 -4.5L0 -3L0.43 -4.5Z" fill="#a5372c"></path>
              <rect x="3.6" y="-5.4" width="1.5" height="6" rx="0.75" fill="#26324a"></rect>
              <circle cx="0" cy="-9.7" r="2.7" fill="#c98a55"></circle>
              <path d="M-2.7 -10.3C-2.7 -12.1 -1.4 -13.1 0 -13.1C1.4 -13.1 2.7 -12.1 2.7 -10.3C2.7 -11.2 1.7 -11.6 0 -11.6C-1.7 -11.6 -2.7 -11.2 -2.7 -10.3Z" fill="#28211a"></path>
              <rect x="4.9" y="0.4" width="4.2" height="5.2" rx="1" fill="#5b3a1e"></rect>
              <rect x="6.2" y="-1.1" width="1.8" height="1.8" rx="0.5" fill="none" stroke="#3d2812" stroke-width="0.8"></rect>
              <rect x="4.9" y="2.4" width="4.2" height="0.9" fill="#432a15"></rect>
            </g>
          </defs>
          <g transform="translate(0, 50)">
          <path class="hero-route-path" d="M 4 100 C 70 70, 130 15, 220 45 C 310 75, 370 100, 430 90 C 520 72, 540 25, 630 15 C 720 5, 760 55, 840 60 C 900 64, 930 45, 996 40" />
          <circle class="hero-stop" cx="220" cy="45" r="5"></circle>
          <circle class="hero-stop" cx="840" cy="60" r="6"></circle>
          <g class="hero-shuttle-glyph">
            <defs><linearGradient id="sgHero" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FF7A5C"/><stop offset="1" stop-color="#D8492F"/></linearGradient></defs>
            <g transform="scale(2.1, 2.6)">
              <ellipse cx="0" cy="6.5" rx="8" ry="1.1" fill="rgba(43,24,48,.14)"></ellipse>
              <path d="M-8 4.5V-1.2C-8 -2.7 -7 -4 -5.6 -4H2.6C3.7 -4 4.8 -3.5 5.5 -2.6L7.6 0C8 0.5 8.2 1.1 8.2 1.7V4.5C8.2 5.1 7.7 5.6 7.1 5.6H-7.1C-7.7 5.6 -8 5.1 -8 4.5Z" fill="url(#sgHero)"></path>
              <path d="M-1.7 -2.6H2.2C2.9 -2.6 3.6 -2.3 4 -1.7L5.3 0H-1.7V-2.6Z" fill="#2B1830" opacity=".92"></path>
              <rect x="-6.7" y="-2.6" width="3.7" height="2.9" rx="0.6" fill="#2B1830" opacity=".92"></rect>
              <rect x="-7.4" y="1.2" width="2.2" height="1.3" rx="0.4" fill="#fff" opacity=".8"></rect>
              <circle cx="-4.4" cy="5.6" r="1.9" fill="#221714"></circle>
              <circle cx="-4.4" cy="5.6" r="0.8" fill="#7A6B5E"></circle>
              <circle cx="4.6" cy="5.6" r="1.9" fill="#221714"></circle>
              <circle cx="4.6" cy="5.6" r="0.8" fill="#7A6B5E"></circle>
            </g>
          </g>
          <use class="hero-person hero-person-board" href="#heroPersonFigure"></use>
          <use class="hero-person hero-person-alight" href="#heroPersonFigure"></use>
          </g>
        </svg>
      </div>`));

    // Our Promise (rolling marquee of promise cards)
    const promiseCards = [
      [`<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M2 7.5c1.5-1.7 3.5-1.7 5 0s3.5 1.7 5 0 3.5-1.7 5 0 3.5 1.7 5 0"/><path d="M2 13c1.5-1.7 3.5-1.7 5 0s3.5 1.7 5 0 3.5-1.7 5 0 3.5 1.7 5 0"/><path d="M2 18.5c1.5-1.7 3.5-1.7 5 0s3.5 1.7 5 0 3.5-1.7 5 0 3.5 1.7 5 0"/></svg></div>`, 'Calm Ride', 'Smoother journeys for a calmer you.'],
      ['assets/reserved_seat.png', 'Reserved Seat', 'Your space, when you need it.'],
      ['assets/reliable.png', 'Reliable', 'On time. Every time.'],
      ['assets/community.png', 'Community', 'Better commutes, stronger city.'],
      ['assets/petroleum_reduction.png', 'Reducing Fuel Usage', 'Shared rides mean fewer cars on the road.'],
      ['assets/carbon_reduction.png', 'Reducing Carbon Footprint', 'Lower emissions with every shared seat.'],
      ['assets/easy_tracking.png', 'Providing Ease to Commute', 'Live tracking keeps everyone in the loop.'],
      ['assets/less_congestion.png', 'Reducing Traffic Congestion', 'Fewer vehicles, smoother roads for all.'],
      [`<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12.5 2.5h6a2 2 0 0 1 2 2v6a2 2 0 0 1-.59 1.41l-8 8a2 2 0 0 1-2.82 0l-6-6a2 2 0 0 1 0-2.82l8-8A2 2 0 0 1 12.5 2.5z"/><circle cx="16.5" cy="7.5" r="1.5"/></svg></div>`, 'Affordable Fares', 'Fixed pricing, no surge — pay the driver directly.'],
    ];
    const promiseCardHTML = (icon, title, desc) => `
      <div class="promise-card">
        <div class="promise-icon">${icon.endsWith('.png') ? `<img src="${icon}" alt="${E(title)}"/>` : icon}</div>
        <h4>${E(title)}</h4>
        <p>${E(desc)}</p>
      </div>`;
    const PROMISE_PER_PAGE = 3;
    const promisePageCount = Math.ceil(promiseCards.length / PROMISE_PER_PAGE);
    root.appendChild(UI.el(`<section class="section reveal purpose-section"><div class="container">
      <h2 class="section-title center">Our Purpose</h2>
      <p class="section-subtitle center">Small details that make every commute a little easier.</p>
      <div class="promise-carousel">
        <div class="promise-viewport"><div class="promise-page" id="promisePage"></div></div>
      </div>
      <div class="carousel-dots" id="promiseDots">
        ${Array.from({ length: promisePageCount }).map((_, i) => `<button class="dot${i === 0 ? ' active' : ''}" data-page="${i}" aria-label="Go to slide ${i + 1}"></button>`).join('')}
      </div>
    </div></section>`));

    // articles section
    const articlesWrap = UI.el(`<section class="section reveal"><div class="container">
      <div style="display:flex;align-items:baseline;justify-content:space-between;margin-bottom:4px">
        <h2 class="section-title" style="margin-bottom:0">Insights</h2>
        <button class="btn ghost sm" onclick="navigate('/articles')">View more →</button>
      </div>
      <p class="section-subtitle">News, updates and stories from Urban Karwaa.</p>
      <div class="articles-grid" id="homeArticles"><div class="spinner"></div></div>
    </div></section>`);
    root.appendChild(articlesWrap);

    // how it works — steps shown in the draggable journey rail below
    const steps = [
      { title: 'Pick your stands', img: 'assets/step1.png', desc: 'Choose your pickup and drop-off bus stands and a departure time.' },
      { title: 'Confirm & pay', img: 'assets/step2.png', desc: 'Review the fare and confirm — a seat is assigned automatically.' },
      { title: 'Ride', img: 'assets/step3.png', desc: 'Show your booking, board at your stand and pay the driver.' },
    ];
    root.appendChild(UI.el(`<section class="section reveal"><div class="container">
      <div class="how-card">
        <div class="how-header">
          <h2 class="section-title center">How it works</h2>
          <p class="section-subtitle center">Drag the shuttle along your route, or just watch it ride.</p>
        </div>
        <div class="journey" id="journey">
          <div class="journey-rail" id="journeyRail">
            <div class="journey-line" aria-hidden="true"></div>
            ${steps.map((s, i) => `<button type="button" class="journey-stop${i === 0 ? ' active' : ''}" data-step="${i}" style="left:${[6, 50, 94][i]}%" aria-label="Step ${i + 1}: ${E(s.title)}"></button>`).join('')}
            <div class="journey-shuttle" id="journeyShuttle" style="left:6%" role="slider" tabindex="0"
                 aria-label="Journey step" aria-valuemin="1" aria-valuemax="${steps.length}" aria-valuenow="1">
              <svg viewBox="0 0 32 32">
                <defs><linearGradient id="sgJourney" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#FF7A5C"/><stop offset="1" stop-color="#D8492F"/></linearGradient></defs>
                <g transform="translate(16,16) scale(1.6)">
                  <ellipse cx="0" cy="6.5" rx="8.5" ry="1.2" fill="rgba(43,24,48,.14)"></ellipse>
                  <path d="M-8 4.5V-1.2C-8 -2.7 -7 -4 -5.6 -4H2.6C3.7 -4 4.8 -3.5 5.5 -2.6L7.6 0C8 0.5 8.2 1.1 8.2 1.7V4.5C8.2 5.1 7.7 5.6 7.1 5.6H-7.1C-7.7 5.6 -8 5.1 -8 4.5Z" fill="url(#sgJourney)"></path>
                  <path d="M-1.7 -2.6H2.2C2.9 -2.6 3.6 -2.3 4 -1.7L5.3 0H-1.7V-2.6Z" fill="#2B1830" opacity=".92"></path>
                  <rect x="-6.7" y="-2.6" width="3.7" height="2.9" rx="0.6" fill="#2B1830" opacity=".92"></rect>
                  <rect x="-7.4" y="1.2" width="2.2" height="1.3" rx="0.4" fill="#fff" opacity=".8"></rect>
                  <circle cx="-4.4" cy="5.6" r="1.9" fill="#221714"></circle>
                  <circle cx="-4.4" cy="5.6" r="0.8" fill="#7A6B5E"></circle>
                  <circle cx="4.6" cy="5.6" r="1.9" fill="#221714"></circle>
                  <circle cx="4.6" cy="5.6" r="0.8" fill="#7A6B5E"></circle>
                </g>
              </svg>
            </div>
          </div>
          <div class="journey-panel" id="journeyPanel">
            ${steps.map((s, i) => `
            <div class="journey-step${i === 0 ? ' active' : ''}" data-step="${i}">
              <span class="journey-count">0${i + 1} <i>/ 0${steps.length}</i></span>
              <img class="journey-icon" src="${s.img}" alt=""/>
              <h3 class="journey-title">${E(s.title)}</h3>
              <p class="journey-desc">${E(s.desc)}</p>
            </div>`).join('')}
          </div>
        </div>
      </div>
    </div></section>`));

    // survey section
    root.appendChild(UI.el(`<section class="section reveal"><div class="container">
      <div class="home-survey">
        <div class="home-survey-text">
          <h2 class="section-title center">Have suggestions?</h2>
          <p class="muted">Tell us a bit about yourself and we'll get in touch to help plan your commute.</p>
          <button class="btn" onclick="navigate('/survey')">Inquire Here →</button>
        </div>
      </div>
    </div></section>`));

    UI.mount(root);

    // Our Purpose carousel — 3 cards at a time, auto-advances every 5s
    (() => {
      const pageEl = root.querySelector('#promisePage');
      const dotsEl = root.querySelector('#promiseDots');
      if (!pageEl) return;
      let idx = 0, timer = null;
      const renderPage = () => {
        const start = idx * PROMISE_PER_PAGE;
        const slice = promiseCards.slice(start, start + PROMISE_PER_PAGE);
        pageEl.style.animation = 'none'; void pageEl.offsetWidth; pageEl.style.animation = '';
        pageEl.innerHTML = slice.map(c => promiseCardHTML(c[0], c[1], c[2])).join('');
        dotsEl.querySelectorAll('.dot').forEach((d, i) => d.classList.toggle('active', i === idx));
        UI.initTilt(pageEl);
      };
      const resetTimer = () => {
        clearInterval(timer);
        timer = setInterval(() => {
          if (!document.body.contains(pageEl)) { clearInterval(timer); return; }
          goTo(idx + 1);
        }, 5000);
      };
      function goTo(n) {
        idx = (n + promisePageCount) % promisePageCount;
        renderPage();
        resetTimer();
      }
      dotsEl.querySelectorAll('.dot').forEach(d => d.onclick = () => goTo(parseInt(d.dataset.page, 10)));
      renderPage();
      resetTimer();
    })();

    // How it works — a shuttle you can drag along the route line (or tap a
    // stop, or just let it ride itself). Mirrors the hero's route motif as a
    // real control instead of a generic phone-screen mockup.
    (() => {
      const journeyEl = root.querySelector('#journey');
      if (!journeyEl) return;
      const rail = journeyEl.querySelector('#journeyRail');
      const shuttle = journeyEl.querySelector('#journeyShuttle');
      const stops = [...journeyEl.querySelectorAll('.journey-stop')];
      const stepEls = [...journeyEl.querySelectorAll('.journey-step')];
      const STOP_PCT = stops.map(s => parseFloat(s.style.left));
      let idx = 0, dragging = false, timer = null, lastX = 0;

      const applyStep = (n) => {
        idx = (n + stepEls.length) % stepEls.length;
        shuttle.style.left = STOP_PCT[idx] + '%';
        shuttle.setAttribute('aria-valuenow', idx + 1);
        stops.forEach((s, i) => s.classList.toggle('active', i === idx));
        stepEls.forEach((s, i) => s.classList.toggle('active', i === idx));
      };
      const resetTimer = () => {
        clearInterval(timer);
        timer = setInterval(() => {
          if (!document.body.contains(rail)) { clearInterval(timer); return; }
          applyStep(idx + 1);
        }, 4500);
      };
      stops.forEach(s => s.onclick = () => { applyStep(parseInt(s.dataset.step, 10)); resetTimer(); });

      const pctFromClientX = (clientX) => {
        const r = rail.getBoundingClientRect();
        return Math.min(100, Math.max(0, ((clientX - r.left) / r.width) * 100));
      };
      const onMove = (e) => {
        if (!dragging) return;
        const pct = pctFromClientX(e.clientX);
        shuttle.style.left = pct + '%';
        const lean = Math.max(-22, Math.min(22, (e.clientX - lastX) * 2.2));
        shuttle.style.transform = `translateY(-2px) rotateY(${lean}deg)`;
        lastX = e.clientX;
      };
      const onUp = (e) => {
        if (!dragging) return;
        dragging = false;
        shuttle.classList.remove('dragging');
        shuttle.style.transform = '';
        const pct = pctFromClientX(e.clientX);
        let nearest = 0, best = Infinity;
        STOP_PCT.forEach((p, i) => { const d = Math.abs(p - pct); if (d < best) { best = d; nearest = i; } });
        applyStep(nearest);
        resetTimer();
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
      };
      shuttle.addEventListener('pointerdown', (e) => {
        dragging = true; lastX = e.clientX;
        shuttle.classList.add('dragging');
        clearInterval(timer);
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
      });
      shuttle.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowRight') { applyStep(idx + 1); resetTimer(); }
        if (e.key === 'ArrowLeft') { applyStep(idx - 1); resetTimer(); }
      });

      applyStep(0);
      resetTimer();
    })();

    // Hero stagger animation + the route line drawing itself in behind it.
    // The route strip now sits below the hero (often below the fold on
    // load), so it draws in when it actually scrolls into view rather than
    // on a blind timer that would finish before anyone sees it.
    requestAnimationFrame(() => {
      root.querySelectorAll('.hero-animate').forEach(el => el.classList.add('go'));
      const road = root.querySelector('#heroRoad');
      if (road) {
        const roadObs = new IntersectionObserver((entries) => {
          entries.forEach(entry => {
            if (entry.isIntersecting) { road.classList.add('go'); roadObs.unobserve(entry.target); }
          });
        }, { threshold: 0.3 });
        roadObs.observe(road);
      }

      // Work out exactly what % along the curved route the two stop dots sit at,
      // so the shuttle's offset-path animation pauses precisely on top of them.
      const svg = road && road.querySelector('svg');
      const mainPath = road && road.querySelector('.hero-route-path');
      if (svg && mainPath && mainPath.getTotalLength) {
        const ns = 'http://www.w3.org/2000/svg';
        const toStop1 = document.createElementNS(ns, 'path');
        toStop1.setAttribute('d', 'M 4 100 C 70 70, 130 15, 220 45');
        const toStop2 = document.createElementNS(ns, 'path');
        toStop2.setAttribute('d', 'M 4 100 C 70 70, 130 15, 220 45 C 310 75, 370 100, 430 90 C 520 72, 540 25, 630 15 C 720 5, 760 55, 840 60');
        svg.appendChild(toStop1);
        svg.appendChild(toStop2);
        const total = mainPath.getTotalLength();
        const pct1 = (toStop1.getTotalLength() / total) * 100;
        const pct2 = (toStop2.getTotalLength() / total) * 100;
        svg.removeChild(toStop1);
        svg.removeChild(toStop2);
        road.style.setProperty('--stop1-pct', pct1.toFixed(2) + '%');
        road.style.setProperty('--stop2-pct', pct2.toFixed(2) + '%');
      }
    });

    // Skeleton loaders while articles load
    const skeletonHTML = Array(2).fill(`
      <div class="skeleton-card">
        <div class="skeleton skeleton-cover"></div>
        <div class="skeleton-body">
          <div class="skeleton skeleton-line w-40"></div>
          <div class="skeleton skeleton-line title"></div>
          <div class="skeleton skeleton-line w-80"></div>
          <div class="skeleton skeleton-line w-60"></div>
        </div>
      </div>`).join('');

    // load latest articles on home
    (async () => {
      try {
        const ag = root.querySelector('#homeArticles');
        if (!ag) return;
        ag.innerHTML = skeletonHTML;
        const articles = await API.articles.all();
        if (!ag) return;
        if (!articles.length) { ag.innerHTML = `<p class="muted">No articles yet.</p>`; return; }
        ag.innerHTML = articles.slice(0, 2).map(a => `
          <div class="article-card" data-id="${E(a.id)}" style="cursor:pointer">
            ${a.coverImage ? `<div class="article-cover"><img src="${E(a.coverImage)}" alt="" /></div>` : `<div class="article-cover placeholder"><span>📄</span></div>`}
            <div class="article-card-body">
              <div class="article-meta">
                <span class="muted" style="font-size:11px">${new Date(a.publishedAt || a.createdAt).toLocaleDateString('en-IN', { day:'numeric', month:'short', year:'numeric' })}</span>
              </div>
              <h3 class="article-title">${E(a.title)}</h3>
              <p class="article-summary muted">${E((a.summary || '').length > 100 ? a.summary.slice(0,100) + '…' : (a.summary || ''))}</p>
            </div>
          </div>`).join('');
        const cards = [...ag.querySelectorAll('.article-card')];
        cards.forEach(card => {
          card.onclick = () => navigate(`/articles/view?id=${card.dataset.id}`);
        });
        // Animate cards in only once they actually scroll into view — this
        // section usually loads while still off-screen below the hero, so an
        // animation fired immediately on insert finishes before anyone sees it.
        const cardsObs = new IntersectionObserver((entries) => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              entry.target.classList.add('in-view');
              cardsObs.unobserve(entry.target);
            }
          });
        }, { threshold: 0.2 });
        cards.forEach(card => cardsObs.observe(card));
        UI.initTilt(ag);
      } catch (_) {}
    })();
  }

  function routeCard(r) {
    const origin = r.stops?.[0]?.name || '';
    const dest = r.stops?.[r.stops.length - 1]?.name || '';
    const card = UI.el(`<div class="card route-card">
      <div class="route-head">🚌 <span>${E(r.name)}</span></div>
      <div class="card-pad">
        <div style="font-weight:700;font-size:13.5px">${E(origin)} → ${E(dest)}</div>
        <div class="muted" style="font-size:12.5px;margin:8px 0">${(r.stops || []).length} stops · ${(r.departureSlots || []).length} departures</div>
        <div style="display:flex;justify-content:space-between;align-items:center;border-top:1px solid var(--hairline);padding-top:12px;margin-top:6px">
          <span class="price">₹${Number(r.fareInr || 0).toFixed(0)}</span>
          <button class="btn sm pulse-ring">Book seat</button>
        </div>
      </div></div>`);
    card.querySelector('button').onclick = () => bookFlow(r.id);
    return card;
  }

  async function bookFlow(routeId, seg) {
    // Booking requires login — prompt it on demand, then continue.
    const ok = await ensureAuth();
    if (!ok) return;
    let path = '/booking?route=' + encodeURIComponent(routeId);
    if (seg && seg.from) path += '&from=' + encodeURIComponent(seg.from);
    if (seg && seg.to) path += '&to=' + encodeURIComponent(seg.to);
    if (seg && seg.slot) path += '&slot=' + encodeURIComponent(seg.slot);
    navigate(path);
  }

  // ---------------------------------------------------------------- BOOK LIST
  async function bookList() {
    UI.renderNav(state.profile); UI.renderFooter(true);
    const skeletonRouteHTML = Array(4).fill(`
      <div class="skeleton-route-card">
        <div class="skeleton skeleton-route-head"></div>
        <div class="skeleton-route-body">
          <div class="skeleton skeleton-line w-80"></div>
          <div class="skeleton skeleton-line w-60"></div>
          <div class="skeleton-route-footer">
            <div class="skeleton skeleton-line" style="width:60px;height:20px"></div>
            <div class="skeleton skeleton-line" style="width:90px;height:32px;border-radius:10px"></div>
          </div>
        </div>
      </div>`).join('');
    const root = UI.el(`<div class="page wide"><h1 class="page-title">Book a shuttle</h1>
      <div class="grid" id="grid">${skeletonRouteHTML}</div></div>`);
    UI.mount(root);
    trackSub(API.routes.watch(routes => {
      const grid = document.getElementById('grid'); if (!grid) return;
      grid.innerHTML = routes.length ? '' : `<p class="muted">No routes available.</p>`;
      routes.forEach(r => grid.appendChild(routeCard(r)));
      UI.initTilt(grid);
    }));
  }


  // ---------------------------------------------------------------- BOOKING
  async function booking() {
    // Booking requires login; direct navigation is gated too.
    const authed = await ensureAuth();
    if (!authed) { navigate('/'); return; }
    UI.renderNav(state.profile); UI.renderFooter(false);
    UI.loading();
    const route = await API.routes.get(qp('route'));
    if (!route) { UI.mount(`<div class="page"><p>Route not found.</p></div>`); return; }
    const stops = route.stops || [];

    // Selection: pickup + drop bus stands + time (prefilled from the home hero
    // when provided). No seat selector, no passenger count — always 1 seat.
    let from = qp('from') || null, to = qp('to') || null, slot = qp('slot') || null;

    const root = UI.el(`<div class="page narrow"><h1 class="page-title">Book your seat</h1>
      <div class="form-card" style="margin-bottom:16px">
        <label class="field"><span>Pickup point</span>
          <select id="from"><option value="">Select pickup</option>
            ${stops.slice(0, -1).map(s => `<option value="${E(s.id)}">${E(s.name)}</option>`).join('')}</select></label>
        <label class="field"><span>Drop-off point</span>
          <select id="to" disabled><option value="">Select pickup first</option></select></label>
        <label class="field"><span>Departure time</span>
          <select id="slot" disabled><option value="">Select drop-off first</option></select></label>
      </div>
      <div class="form-card" style="margin-bottom:16px">
        <div class="summary-row"><span class="muted">Passenger</span><span>${E(state.profile.name || '')}</span></div>
        <div class="summary-row"><span class="muted">Phone</span><span>${E(state.profile.phone || '')}</span></div>
        <div class="summary-row"><span class="muted">Passengers</span><span>1</span></div>
        <div class="summary-row" style="border:none"><span class="muted">Fare</span><span class="price" id="fare">₹0</span></div>
      </div>
      <button class="btn block" id="confirm" disabled>Confirm booking</button>
    </div>`);
    UI.mount(root);

    const fromSel = root.querySelector('#from');
    const toSel = root.querySelector('#to');
    const slotSel = root.querySelector('#slot');
    const fareEl = root.querySelector('#fare');
    const confirmBtn = root.querySelector('#confirm');

    const buildTo = () => {
      const fi = from ? API.stopIndex(route, from) : -1;
      toSel.disabled = fi < 0;
      toSel.innerHTML = `<option value="">${fi < 0 ? 'Select pickup first' : 'Select drop-off'}</option>` +
        stops.map((s, i) => i > fi ? `<option value="${E(s.id)}" ${to === s.id ? 'selected' : ''}>${E(s.name)}</option>` : '').join('');
    };
    const buildSlots = () => {
      const ready = from && to && API.stopIndex(route, to) > API.stopIndex(route, from);
      const slots = ready ? API.futureSlots(route.departureSlots) : [];
      slotSel.disabled = !ready || !slots.length;
      slotSel.innerHTML = !ready ? `<option value="">Select drop-off first</option>`
        : (slots.length ? `<option value="">Select time</option>` + slots.map(s => `<option ${slot === s ? 'selected' : ''}>${E(s)}</option>`).join('')
          : `<option value="">No departures left today</option>`);
    };
    const updateFare = () => { fareEl.textContent = (from && to) ? `₹${API.segmentFare(route, from, to).toFixed(0)}` : '₹0'; };
    const validate = () => {
      confirmBtn.disabled = !(from && to && slot && API.stopIndex(route, to) > API.stopIndex(route, from));
    };

    fromSel.onchange = () => {
      from = fromSel.value || null;
      if (to && (!from || API.stopIndex(route, to) <= API.stopIndex(route, from))) to = null;
      slot = null;
      buildTo(); buildSlots(); updateFare(); validate();
    };
    toSel.onchange = () => { to = toSel.value || null; slot = null; buildSlots(); updateFare(); validate(); };
    slotSel.onchange = () => { slot = slotSel.value || null; validate(); };

    confirmBtn.onclick = async () => {
      confirmBtn.disabled = true; confirmBtn.textContent = 'Booking…';
      try {
        const activeTrip = await API.trips.findOrCreateTrip(route, slot);
        if (!activeTrip || !(activeTrip.seatLayout || []).length) {
          confirmBtn.disabled = false; confirmBtn.textContent = 'Confirm booking';
          return UI.toast('This departure is not available right now.');
        }
        const taken = await API.bookings.takenSeatIds(activeTrip.tripId);
        const seatId = API.firstFreeSeat(activeTrip.seatLayout, taken);
        if (!seatId) {
          confirmBtn.disabled = false; confirmBtn.textContent = 'Confirm booking';
          return UI.toast('Sorry, this departure is fully booked.');
        }
        const b = await API.bookings.create({
          route, departureSlot: slot, boardingStopId: from, dropStopId: to,
          userName: state.profile.name, userPhone: state.profile.phone,
          seatId, activeTrip,
        });
        navigate('/booked?booking=' + encodeURIComponent(b.bookingId));
      } catch (e) {
        confirmBtn.disabled = false; confirmBtn.textContent = 'Confirm booking';
        UI.toast(e.message || 'Booking failed');
      }
    };

    // Apply prefill / initial state.
    if (from) fromSel.value = from;
    buildTo();
    if (to) toSel.value = to;
    buildSlots();
    if (slot) slotSel.value = slot;
    updateFare(); validate();
  }

  // ------------------------------------------------------- CONFIRMATION
  // Post-booking screen: no map — just an animated confirmation + details.
  async function confirmation() {
    UI.renderNav(state.profile); UI.renderFooter(false);
    UI.loading();
    const booking = await API.bookings.get(qp('booking'));
    if (!booking) { UI.mount(`<div class="page"><p>Booking not found.</p></div>`); return; }
    const route = await API.routes.get(booking.routeId);
    const stopName = (id) => route?.stops?.find(s => s.id === id)?.name || '—';
    const fare = route ? API.segmentFare(route, booking.boardingStopId, booking.dropStopId) : 0;
    const seat = booking.seatId ? UI.seatLabelFromId(booking.seatId) : '—';
    const fmtDate = (ms) => ms ? new Date(ms).toLocaleDateString([], { weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' }) : '—';
    const cancelled = booking.status === 'cancelled';
    UI.mount(UI.el(`<div class="page narrow">
      <div class="confirm-wrap">
        <div class="confirm-check ${cancelled ? 'is-cancel' : ''}">
          <svg viewBox="0 0 52 52"><circle class="cc-circle" cx="26" cy="26" r="24"/><path class="cc-tick" d="M14 27l8 8 16-18"/></svg>
        </div>
        <h1 style="text-align:center;margin:6px 0 2px">${cancelled ? 'Booking cancelled' : 'Booking confirmed!'}</h1>
        <p class="muted center" style="margin:0 0 18px">${cancelled ? 'This booking is no longer active.' : `Your seat is reserved. Pay ₹${fare.toFixed(0)} to the driver.`}</p>

        ${cancelled ? '' : `<!-- Boarding Pass -->
        <div id="boardingPass" class="boarding-pass">
          <div class="bp-header">
            <div class="bp-brand">
              <img src="assets/UK_logo.png" alt="UK" />
              <div class="bp-brand-text">
                <span class="bp-urban">urban</span>
                <span class="bp-karwaa">karwaa</span>
              </div>
            </div>
            <div class="bp-accent"></div>
          </div>
          <div class="bp-details">
            <div class="bp-field"><span class="bp-label">Passenger</span><span class="bp-value">${E(booking.userName || '')}</span></div>
            <div class="bp-field"><span class="bp-label">Seat</span><span class="bp-value">${E(seat)}</span></div>
            <div class="bp-field"><span class="bp-label">From</span><span class="bp-value">${E(stopName(booking.boardingStopId))}</span></div>
            <div class="bp-field"><span class="bp-label">To</span><span class="bp-value">${E(stopName(booking.dropStopId))}</span></div>
            <div class="bp-field"><span class="bp-label">Departure</span><span class="bp-value">${E(booking.departureSlot)}</span></div>
            <div class="bp-field"><span class="bp-label">Date</span><span class="bp-value">${E(fmtDate(booking.createdAt))}</span></div>
          </div>
          <div class="bp-footer">
            <div class="bp-footer-left">
              <span class="bp-type">Commuter Pass</span>
              <span class="bp-city">Ahmedabad</span>
            </div>
            <div class="bp-fare">₹${fare.toFixed(0)}</div>
          </div>
        </div>
        <div class="bp-download-wrap">
          <button class="btn" id="downloadPass">⬇ Download Pass</button>
        </div>`}

        <div class="form-card" style="margin:16px 0 0">
          <div class="summary-row"><span class="muted">Journey</span><span style="font-weight:700;text-align:right">${E(stopName(booking.boardingStopId))} → ${E(stopName(booking.dropStopId))}</span></div>
          <div class="summary-row"><span class="muted">Route</span><span>${E(route?.name || '')}</span></div>
          <div class="summary-row"><span class="muted">Date</span><span>${E(fmtDate(booking.createdAt))}</span></div>
          <div class="summary-row"><span class="muted">Departure</span><span>${E(booking.departureSlot)}</span></div>
          <div class="summary-row"><span class="muted">Passenger</span><span>${E(booking.userName || '')}</span></div>
          <div class="summary-row"><span class="muted">Phone</span><span>${E(booking.userPhone || '')}</span></div>
          <div class="summary-row"><span class="muted">Passengers</span><span>1</span></div>
          <div class="summary-row"><span class="muted">Seat</span><span class="pill">Seat ${E(seat)}</span></div>
          <div class="summary-row" style="border:none"><span class="muted">Fare</span><span class="price">₹${fare.toFixed(0)}</span></div>
        </div>
        <div style="display:flex;gap:10px;margin-top:16px">
          ${cancelled ? '' : `<button class="btn ghost" id="cancelBk" style="flex:1">Cancel booking</button>`}
          <button class="btn" style="flex:1" onclick="navigate('/')">Done</button>
        </div>
      </div>
    </div>`));

    // Download pass as image using html2canvas
    const dlBtn = document.getElementById('downloadPass');
    if (dlBtn) {
      dlBtn.onclick = async () => {
        dlBtn.disabled = true; dlBtn.textContent = 'Generating…';
        try {
          // Dynamically load html2canvas if not already loaded
          if (!window.html2canvas) {
            await new Promise((resolve, reject) => {
              const s = document.createElement('script');
              s.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js';
              s.onload = resolve; s.onerror = reject;
              document.head.appendChild(s);
            });
          }
          const passEl = document.getElementById('boardingPass');
          const canvas = await html2canvas(passEl, {
            scale: 2,
            backgroundColor: null,
            useCORS: true,
            logging: false,
          });
          const link = document.createElement('a');
          link.download = `UrbanKarwaa_Pass_${seat}.png`;
          link.href = canvas.toDataURL('image/png');
          link.click();
        } catch (e) {
          console.error(e);
          UI.toast('Could not generate pass image. Try a screenshot instead.');
        } finally {
          dlBtn.disabled = false; dlBtn.textContent = '⬇ Download Pass';
        }
      };
    }

    const cancelBtn = document.getElementById('cancelBk');
    if (cancelBtn) cancelBtn.onclick = async () => {
      if (!confirm('Cancel this booking?')) return;
      try { await API.bookings.cancel(booking.bookingId); UI.toast('Booking cancelled'); confirmation(); }
      catch (e) { UI.toast(e.message || 'Could not cancel'); }
    };

    // ---- Live Tracking Map ----
    if (!cancelled && route && (route.stops || []).filter(s => s.lat && s.lng).length >= 2) {
      window.onMapsReady(() => initTrackingMap(booking, route));
    }
  }

  // ---- Google Maps live tracking ----
  function initTrackingMap(booking, route) {
    const mapWrap = document.createElement('div');
    mapWrap.style.cssText = 'margin-top:20px';
    mapWrap.innerHTML = `
      <div style="font-size:13px;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--ink-soft);margin-bottom:8px">Live Tracking</div>
      <div id="trackingMap" style="width:100%;height:300px;border-radius:14px;overflow:hidden;border:1.5px solid var(--hairline)"></div>
      <div id="trackingEta" class="muted" style="font-size:13px;margin-top:8px;text-align:center"></div>`;
    document.querySelector('.confirm-wrap').appendChild(mapWrap);

    const stops = (route.stops || []).filter(s => s.lat != null && s.lng != null);
    if (!stops.length || !window.google) return;

    const boardingStop = stops.find(s => s.id === booking.boardingStopId) || stops[0];
    const map = new google.maps.Map(document.getElementById('trackingMap'), {
      center: { lat: boardingStop.lat, lng: boardingStop.lng },
      zoom: 13,
      mapTypeControl: false,
      streetViewControl: false,
      fullscreenControl: true,
      styles: [
        { featureType: 'poi', elementType: 'labels', stylers: [{ visibility: 'off' }] },
        { featureType: 'transit', elementType: 'labels', stylers: [{ visibility: 'off' }] },
      ],
    });

    // --- Directions API: real road polyline through all stops ---
    const directionsService = new google.maps.DirectionsService();
    const directionsRenderer = new google.maps.DirectionsRenderer({
      map,
      suppressMarkers: true, // we draw our own stop markers
      polylineOptions: { strokeColor: '#2F3537', strokeOpacity: 0.7, strokeWeight: 4 },
    });

    if (stops.length >= 2) {
      const origin = { lat: stops[0].lat, lng: stops[0].lng };
      const destination = { lat: stops[stops.length - 1].lat, lng: stops[stops.length - 1].lng };
      const waypoints = stops.slice(1, -1).map(s => ({
        location: { lat: s.lat, lng: s.lng },
        stopover: true,
      }));
      directionsService.route({
        origin, destination, waypoints,
        travelMode: google.maps.TravelMode.DRIVING,
        optimizeWaypoints: false,
      }, (result, status) => {
        if (status === 'OK') {
          directionsRenderer.setDirections(result);
        } else {
          // Fallback: straight-line polyline if Directions fails
          new google.maps.Polyline({
            path: stops.map(s => ({ lat: s.lat, lng: s.lng })),
            strokeColor: '#2F3537', strokeOpacity: 0.5, strokeWeight: 3, map,
          });
        }
      });
    }

    // Stop markers
    stops.forEach((s, i) => {
      const isBoardingStop = s.id === booking.boardingStopId;
      const isDropStop = s.id === booking.dropStopId;
      const marker = new google.maps.Marker({
        position: { lat: s.lat, lng: s.lng },
        map,
        title: s.name,
        icon: {
          path: google.maps.SymbolPath.CIRCLE,
          scale: isBoardingStop ? 10 : isDropStop ? 9 : 6,
          fillColor: isBoardingStop ? '#E2543A' : isDropStop ? '#2F3537' : '#C9C6C1',
          fillOpacity: 1,
          strokeColor: '#fff',
          strokeWeight: 2,
        },
        zIndex: isBoardingStop ? 10 : isDropStop ? 9 : 1,
      });
      const label = isBoardingStop ? `🟠 Your boarding stop · ${s.name}`
        : isDropStop ? `⬛ Your drop-off · ${s.name}` : s.name;
      const infoWindow = new google.maps.InfoWindow({
        content: `<div style="font-family:Manrope,sans-serif;font-size:13px;padding:4px 2px">
          <b>${label}</b>
          ${s.offsetMinutes ? `<div style="color:#6B6966;margin-top:2px">${s.offsetMinutes} min from start</div>` : ''}
        </div>`,
      });
      marker.addListener('click', () => infoWindow.open(map, marker));
      if (isBoardingStop) infoWindow.open(map, marker);
    });

    // Shuttle marker
    let shuttleMarker = null;
    let tripData = null;

    // Distance Matrix ETA — real travel time from shuttle's current position to boarding stop
    const fetchDistanceMatrixEta = (currentPos, boardingStopPos, nextStopText = '') => {
      const service = new google.maps.DistanceMatrixService();
      service.getDistanceMatrix({
        origins: [currentPos],
        destinations: [boardingStopPos],
        travelMode: google.maps.TravelMode.DRIVING,
        drivingOptions: { departureTime: new Date(), trafficModel: 'bestguess' },
      }, (response, status) => {
        if (status !== 'OK') return;
        const etaEl = document.getElementById('trackingEta');
        if (!etaEl) return;
        const element = response.rows[0]?.elements[0];
        if (!element || element.status !== 'OK') return;
        const mins = Math.ceil(element.duration_in_traffic
          ? element.duration_in_traffic.value / 60
          : element.duration.value / 60);
        if (mins <= 1) {
          etaEl.textContent = `${nextStopText}🚌 Shuttle arriving now at your stop!`;
          etaEl.style.color = 'var(--terracotta)';
          etaEl.style.fontWeight = '700';
        } else {
          etaEl.textContent = `${nextStopText}🕐 Shuttle arriving at your stop in ~${mins} min (live traffic)`;
          etaEl.style.color = '';
          etaEl.style.fontWeight = '';
        }
      });
    };

    const updateShuttle = (trip) => {
      const etaEl = document.getElementById('trackingEta');
      if (!trip || trip.status === 'scheduled') {
        if (shuttleMarker) shuttleMarker.setVisible(false);
        if (etaEl) etaEl.textContent = 'Shuttle not yet departed.';
        return;
      }
      if (trip.status === 'completed') {
        if (shuttleMarker) shuttleMarker.setVisible(false);
        if (etaEl) etaEl.textContent = 'Trip completed.';
        return;
      }

      const progress = API.tripProgress(trip, route);
      const nextStop = progress ? stops[progress.nextIndex] : null;
      const nextStopText = nextStop ? `Next stop: ${nextStop.name}. ` : '';
      let pos = null;
      if (trip.currentLat != null && trip.currentLng != null) {
        pos = { lat: trip.currentLat, lng: trip.currentLng };
      } else if (progress && progress.pos && progress.pos.lat != null) {
        pos = { lat: progress.pos.lat, lng: progress.pos.lng };
      }
      if (!pos) return;

      if (!shuttleMarker) {
        shuttleMarker = new google.maps.Marker({
          position: pos, map, title: 'Shuttle',
          icon: {
            url: 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
              `<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36" viewBox="0 0 36 36">
                <circle cx="18" cy="18" r="18" fill="#2F3537"/>
                <text x="18" y="24" text-anchor="middle" font-size="18">🚌</text>
              </svg>`),
            scaledSize: new google.maps.Size(36, 36),
            anchor: new google.maps.Point(18, 18),
          },
          zIndex: 20,
        });
      } else {
        shuttleMarker.setPosition(pos);
        shuttleMarker.setVisible(true);
      }

      // Use Distance Matrix for real ETA if shuttle has live GPS, else fall back to schedule
      if (trip.currentLat != null && trip.currentLng != null) {
        const bs = stops.find(s => s.id === booking.boardingStopId);
        if (bs) fetchDistanceMatrixEta(pos, { lat: bs.lat, lng: bs.lng }, nextStopText);
      } else {
        const etaMins = API.scheduledPickupMinutes(trip, route, booking.boardingStopId);
        if (etaEl) {
          if (etaMins === null) etaEl.textContent = `${nextStopText}✅ Shuttle has passed your boarding stop.`;
          else if (etaMins <= 1) { etaEl.textContent = `${nextStopText}🚌 Shuttle arriving now!`; etaEl.style.color = 'var(--terracotta)'; }
          else etaEl.textContent = `${nextStopText}🕐 Estimated arrival at your stop in ~${etaMins} min`;
        }
      }
    };

    const startTracking = async () => {
      if (!booking.tripId) return;
      tripData = await API.trips.get(booking.tripId);
      if (tripData) updateShuttle(tripData);
      trackSub(API.trips.watch(booking.tripId, (trip) => {
        if (trip) { tripData = trip; updateShuttle(trip); }
      }));
      const animInterval = setInterval(() => {
        if (!document.getElementById('trackingMap')) { clearInterval(animInterval); return; }
        if (tripData) updateShuttle(tripData);
      }, 15000);
    };
    startTracking();
  }

  return { authModal, blocked, home, bookList, booking, confirmation };
})();
