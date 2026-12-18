<?php
// Urban Karwaa — driver auth: real Google sign-in via Supabase Auth (GoTrue),
// done fully server-side in PHP using the OAuth PKCE flow (no supabase-js).
// This is separate from admin_auth.php (which is hardcoded-credential only).

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/supabase.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function base64url_encode($raw) {
    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
}

function driver_callback_url() {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $base = dirname($_SERVER['SCRIPT_NAME']);
    $base = $base === '\\' || $base === '.' ? '' : $base;
    return $scheme . '://' . $_SERVER['HTTP_HOST'] . $base . '/driver-callback.php';
}

// Builds the "Continue with Google" URL and stashes the PKCE verifier in
// session so driver-callback.php can complete the exchange.
function driver_google_login_url() {
    $verifier = base64url_encode(random_bytes(64));
    $_SESSION['driver_code_verifier'] = $verifier;
    $challenge = base64url_encode(hash('sha256', $verifier, true));

    $params = http_build_query([
        'provider' => 'google',
        'redirect_to' => driver_callback_url(),
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
    ]);
    return SUPABASE_URL . '/auth/v1/authorize?' . $params;
}

// Exchanges the ?code= from the OAuth redirect for a real session, using the
// PKCE verifier stashed in driver_google_login_url(). Returns
// ['access_token' => ..., 'user' => ['id' => ..., 'email' => ...]] or throws.
function driver_exchange_code($code) {
    $verifier = $_SESSION['driver_code_verifier'] ?? null;
    if (!$verifier) throw new Exception('Missing PKCE verifier — please try signing in again.');

    $url = SUPABASE_URL . '/auth/v1/token?grant_type=pkce';
    $headers = ['apikey: ' . SUPABASE_ANON_KEY, 'Content-Type: application/json'];
    $res = supabase_curl($url, 'POST', $headers, ['auth_code' => $code, 'code_verifier' => $verifier]);
    unset($_SESSION['driver_code_verifier']);

    if ($res['status'] >= 400 || empty($res['body']['access_token'])) {
        throw new Exception('Google sign-in failed: ' . json_encode($res['body']));
    }
    return $res['body'];
}

// Fallback for when this Supabase project's GoTrue returns the classic
// implicit-flow tokens in the URL *fragment* (#access_token=...) instead of
// honoring the PKCE ?code= request — fragments never reach the server, so
// driver-callback.php hands them to a one-line JS shim that POSTs the token
// here to be verified and turned into a real PHP session.
function driver_session_from_access_token($accessToken) {
    $url = SUPABASE_URL . '/auth/v1/user';
    $headers = ['apikey: ' . SUPABASE_ANON_KEY, 'Authorization: Bearer ' . $accessToken];
    $res = supabase_curl($url, 'GET', $headers);
    if ($res['status'] >= 400 || empty($res['body']['id'])) {
        throw new Exception('Could not verify Google sign-in: ' . json_encode($res['body']));
    }
    return ['access_token' => $accessToken, 'user' => $res['body']];
}

// Mirrors the sister app's "claim" logic: a driver's own row by id if it
// already exists, otherwise an admin-pre-created row matching their email —
// which gets re-keyed to their real auth id so future lookups by id work.
function driver_claim($id, $email) {
    $own = sb_select('drivers', 'select=*&id=eq.' . urlencode($id));
    if ($own) return $own[0];
    $byEmail = sb_select('drivers', 'select=*&email=eq.' . urlencode(strtolower(trim($email))));
    if (!$byEmail) return null;
    $updated = sb_update('drivers', 'id=eq.' . urlencode($byEmail[0]['id']), ['id' => $id]);
    return $updated[0] ?? $byEmail[0];
}

function driver_logout() {
    unset($_SESSION['driver']);
}

function require_driver() {
    if (empty($_SESSION['driver']['id'])) {
        header('Location: driver-login.php');
        exit;
    }
}
