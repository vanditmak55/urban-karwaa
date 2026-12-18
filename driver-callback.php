<?php
require_once __DIR__ . '/includes/driver_auth.php';
csrf_check();
csrf_protect_forms();

function driver_start_session_and_redirect($session) {
    $_SESSION['driver'] = [
        'id' => $session['user']['id'],
        'email' => $session['user']['email'] ?? '',
        'access_token' => $session['access_token'],
    ];
    header('Location: driver.php');
    exit;
}

// Case 1: Supabase reported an OAuth error (e.g. user cancelled consent).
if (!empty($_GET['error'])) {
    header('Location: driver-login.php?error=' . urlencode($_GET['error_description'] ?? $_GET['error']));
    exit;
}

// Case 2: the browser posted a token it pulled out of the URL fragment (see
// the fallback shim below) — verify it and start the session.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['access_token'])) {
    try {
        driver_start_session_and_redirect(driver_session_from_access_token($_POST['access_token']));
    } catch (Exception $e) {
        header('Location: driver-login.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// Case 3: normal PKCE redirect with ?code=.
if (!empty($_GET['code'])) {
    try {
        driver_start_session_and_redirect(driver_exchange_code($_GET['code']));
    } catch (Exception $e) {
        header('Location: driver-login.php?error=' . urlencode($e->getMessage()));
        exit;
    }
}

// Case 4: neither ?code= nor ?error= — this Supabase project's GoTrue likely
// returned the older implicit-flow tokens in the URL *fragment*
// (#access_token=...), which browsers never send to the server. The only way
// to read a fragment is client-side JS, so this tiny shim grabs it and POSTs
// it back here to Case 2 above — everything else about the session stays PHP.
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Signing in…</title></head>
<body>
<p>Signing you in…</p>
<form id="f" method="post"><input type="hidden" name="access_token" id="at"></form>
<script>
  const m = /access_token=([^&]+)/.exec(location.hash);
  if (m) {
    document.getElementById('at').value = decodeURIComponent(m[1]);
    document.getElementById('f').submit();
  } else {
    document.body.innerHTML = '<p>Sign-in failed: no token returned. <a href="driver-login.php">Try again</a>.</p>';
  }
</script>
</body>
</html>
