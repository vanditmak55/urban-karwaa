// Supabase + Maps configuration for the Urban Karwaa website.
// The anon key is a public client key (RLS-guarded) — safe to ship.
const SUPABASE_URL = 'https://lpnvbzlyyxjujnsaxnjt.supabase.co';
const SUPABASE_ANON =
  'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJpc3MiOiJzdXBhYmFzZSIsInJlZiI6ImxwbnZiemx5eXhqdWpuc2F4bmp0Iiwicm9sZSI6ImFub24iLCJpYXQiOjE3ODIxNDk1NzAsImV4cCI6MjA5NzcyNTU3MH0.G1d_9a6V0E_jNQ-cCaoHQXWQmfeiR76P2EhMXX2LxlE';

// Admin and driver each get their own isolated auth session: a separate
// localStorage key so signing in as one role never shows up as signed-in
// under another role or on the public passenger pages, even in a new tab.
//
// The tricky part is the Google OAuth *redirect*. `uk_login_role` is set in
// localStorage right before leaving for Google, so on the way back we know
// which role the returning callback belongs to. Only the matching client
// gets `detectSessionInUrl: true` for this page load, and only when the
// current URL actually looks like an OAuth callback (has a `code`/
// `access_token`/`error` param) — otherwise a stale leftover flag (e.g. from
// an abandoned login) would silently disable passenger Google sign-in on
// every later visit. This way an admin/driver session is written straight to
// its own storage key and *never* touches `sb`'s key, so no other tab's `sb`
// client (which syncs across tabs via that key) can ever pick it up.
const _authUrl = new URL(location.href);
const _looksLikeOAuthCallback =
  _authUrl.searchParams.has('code') || _authUrl.searchParams.has('error') ||
  /(access_token|error)=/.test(location.hash);
const _pendingLoginRole = localStorage.getItem('uk_login_role');
const _isAdminCallback = _looksLikeOAuthCallback && _pendingLoginRole === 'admin';
const _isDriverCallback = _looksLikeOAuthCallback && _pendingLoginRole === 'driver';

// Shared client: passenger auth (email/password + Google) and all table
// reads/writes (every table's RLS policy is fully open — see
// supabase_open_access.sql — so which client issues a `.from()` call doesn't
// matter, only which client holds which *session* does).
const sb = window.supabase.createClient(SUPABASE_URL, SUPABASE_ANON, {
  auth: { persistSession: true, autoRefreshToken: true, detectSessionInUrl: !_isAdminCallback && !_isDriverCallback },
});

const sbAdmin = window.supabase.createClient(SUPABASE_URL, SUPABASE_ANON, {
  auth: { persistSession: true, autoRefreshToken: true, detectSessionInUrl: _isAdminCallback, storageKey: 'uk-admin-auth' },
});
const sbDriver = window.supabase.createClient(SUPABASE_URL, SUPABASE_ANON, {
  auth: { persistSession: true, autoRefreshToken: true, detectSessionInUrl: _isDriverCallback, storageKey: 'uk-driver-auth' },
});
