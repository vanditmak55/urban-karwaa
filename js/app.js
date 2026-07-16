// ===========================================================================
// Urban Karwaa — app bootstrap + router
// ===========================================================================

const state = { session: null, profile: null };
let _booting = false;

// Remove leftover OAuth/auth params (code, state, error, tokens) from the URL
// after Supabase has processed them, keeping the current route path intact.
// Surfaces (rather than silently swallowing) an OAuth error redirect — e.g.
// Supabase rejecting the redirect_to URL — so a failed sign-in doesn't just
// look like an unexplained bounce back to the login screen.
function cleanAuthUrl() {
  try {
    const url = new URL(location.href);
    const params = ['code', 'state', 'error', 'error_description', 'error_code',
      'provider_token', 'provider_refresh_token', 'access_token', 'refresh_token',
      'expires_in', 'expires_at', 'token_type', 'type'];
    const errorDesc = url.searchParams.get('error_description') || url.searchParams.get('error');
    let changed = false;
    params.forEach(p => { if (url.searchParams.has(p)) { url.searchParams.delete(p); changed = true; } });
    if (location.hash && /(access_token|error|code)=/.test(location.hash)) { url.hash = ''; changed = true; }
    if (changed) history.replaceState({}, '', url.pathname + (url.search || ''));
    if (errorDesc) UI.toast(decodeURIComponent(errorDesc).replace(/\+/g, ' '));
  } catch (_) {}
}

// knownSession, when passed, is used as-is instead of calling
// API.auth.session() again — onAuthStateChange already hands us the current
// session directly, and re-fetching it independently right after an OAuth
// redirect can race Supabase's own session recovery and momentarily report
// no session, incorrectly bouncing a just-completed sign-in back to login.
async function bootstrap(knownSession) {
  if (_booting) return;
  _booting = true;
  try {
    UI.loading();
    const session = knownSession !== undefined ? knownSession : await API.auth.session();
    // Supabase has now had its chance to process any OAuth redirect; strip
    // leftover auth params so a stale code/token isn't re-tried on reload.
    cleanAuthUrl();

    // Admin/driver Google sign-in always redirects to '/' (the one URL
    // Supabase's redirect allowlist is guaranteed to accept) with an intent
    // flag set right before leaving for Google. That role's own isolated
    // client (see config.js) is the one that actually detected the redirect
    // and already holds the session under its own storage key — it never
    // touched `sb`, so this never shows up as signed-in under another role
    // or on the passenger pages, even in a new tab. Here we just check for
    // it and hand off to the right page.
    const pendingRole = localStorage.getItem('uk_login_role');
    if (pendingRole === 'admin' || pendingRole === 'driver') {
      localStorage.removeItem('uk_login_role');
      const roleAuth = pendingRole === 'admin' ? API.adminAuth : API.driverAuth;
      const roleSession = await roleAuth.session();
      if (roleSession) { navigate('/' + pendingRole); return; }
      // No session (e.g. the user denied access on Google's consent screen)
      // — fall through to normal routing below.
    }

    // The passenger flow currently has no login of its own (see js/views2.js
    // Views.admin/Views.driver for the only logins the site has) — this
    // branch is effectively dormant, kept only so re-enabling it later
    // doesn't require rebuilding the session bootstrap.
    state.session = session;
    if (session) {
      API.setUserId(session.user.id);
      if (await API.users.isBlocked()) { Views.blocked(); return; }
      state.profile = await API.users.load();
    } else {
      API.setUserId(null);
      state.profile = null;
    }
    route();
  } catch (e) {
    console.error(e);
    UI.mount(`<div class="page"><p>Something went wrong: ${UI.esc(e.message || e)}</p>
      <button class="btn" onclick="bootstrap()">Retry</button></div>`);
  } finally {
    _booting = false;
  }
}

// Ensure the user is signed in with a complete profile before a gated action
// (booking, profile page). Opens the login modal on demand. Resolves to true
// once authenticated + profile complete, false if the user dismisses it.
async function ensureAuth() {
  if (state.session) {
    if (!state.profile) state.profile = await API.users.load();
    if (state.profile && state.profile.name && state.profile.phone) return true;
  }
  return Views.authModal();
}

// Open the login modal from the navbar "Login" button (no pending action).
function openLogin() {
  ensureAuth().then((ok) => { if (ok) route(); });
}
window.ensureAuth = ensureAuth;
window.openLogin = openLogin;

function route() {
  clearSubs();
  const path = (location.pathname.replace(/\/+$/, '') || '/');
  switch (path) {
    case '/': Views.home(); break;
    case '/book': Views.bookList(); break;
    case '/booking': Views.booking(); break;
    case '/booked': Views.confirmation(); break;
    case '/track': Views.confirmation(); break;
    case '/bookings': Views.myBookings(); break;
    case '/admin': Views.admin(); break;
    case '/driver': Views.driver(); break;
    case '/profile': Views.profile(); break;
    case '/about': Views.staticPage('About Urban Karwaa',
      `<p>Urban Karwaa is a premium fixed-route shuttle service for Ahmedabad, built for everyday professionals who deserve a calmer commute. Reserve a seat, track your ride live, and travel in comfort — every single day.</p>
       <h3 style="margin:24px 0 8px">Our Mission</h3>
       <p>To make daily commuting in Ahmedabad calmer, more reliable and more dignified — replacing the stress of unpredictable travel with a seat you can count on, at a time you choose.</p>
       <h3 style="margin:24px 0 8px">What We Do</h3>
       <p>We run fixed-route shuttles across Ahmedabad's busiest commuter corridors, connecting residential neighbourhoods to business and tech hubs. Every seat is reserved in advance, every departure runs on a fixed schedule, and every ride can be tracked live from pickup to drop-off.</p>
       <h3 style="margin:24px 0 8px">Why It Matters</h3>
       <p>Better commutes mean less time lost to traffic and uncertainty, and more time for the people and work that matter. We're building Urban Karwaa for the city we love, and for the people who keep it moving.</p>`); break;
    case '/contact': Views.staticPage('Contact Us',
      `<p>Questions or feedback? Email <b>hello@urbankarwa.example</b> or reach us in the app.</p>`); break;
    case '/help': Views.staticPage('Help & FAQ',
      `<p><b>How do I book?</b><br/>Pick your pickup and drop-off bus stands and a departure time, then confirm. A seat is assigned automatically and fares are paid directly to the driver.</p>
       <p><b>What do I get after booking?</b><br/>A confirmation with your journey, date, time, seat number and fare. Show it when you board.</p>`); break;
    case '/articles': Views.articles(); break;
    case '/articles/view': Views.articleView(qp('id')); break;
    case '/survey': Views.survey(); break;
    default: Views.home();
  }
}

function navigate(path) {
  if (location.pathname + location.search === path) { route(); return; }
  history.pushState({}, '', path);
  route();
}

async function appLogout() {
  try { await API.auth.signOut(); } catch (_) {}
  navigate('/');
  // auth listener will re-bootstrap to a logged-out home page.
}

// expose for inline handlers
window.navigate = navigate;
window.appLogout = appLogout;
window.bootstrap = bootstrap;

window.addEventListener('popstate', route);

// Re-bootstrap on real auth transitions. While the login modal is active it
// handles sign-in itself (and any pending booking), so skip SIGNED_IN here to
// avoid re-rendering over it.
API.auth.onChange((event, session) => {
  if (window._authInFlight && event === 'SIGNED_IN') return;
  if (['SIGNED_IN', 'SIGNED_OUT', 'USER_UPDATED'].includes(event)) bootstrap(session);
});

// Admin/driver views read their session directly from adminAuth/driverAuth
// (not from `state`), so a plain re-route (not a full bootstrap) is enough
// to reflect e.g. signing out of one admin tab in another admin tab.
API.adminAuth.onChange((event) => {
  if (['SIGNED_IN', 'SIGNED_OUT'].includes(event) && location.pathname.replace(/\/+$/, '') === '/admin') route();
});
API.driverAuth.onChange((event) => {
  if (['SIGNED_IN', 'SIGNED_OUT'].includes(event) && location.pathname.replace(/\/+$/, '') === '/driver') route();
});

bootstrap();
