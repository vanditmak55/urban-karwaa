<?php
// Urban Karwaa — admin auth: single hardcoded email/password (see config.php),
// no Supabase Auth involved. Session-based guard for every admin/*.php page.

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/security.php';

secure_session_start();
csrf_check();          // every admin POST must carry the token
csrf_protect_forms();  // adds the token to every admin POST form

function admin_attempt_login($email, $password) {
    $ok = hash_equals(ADMIN_EMAIL, trim((string) $email)) && hash_equals(ADMIN_PASSWORD, (string) $password);
    if ($ok) {
        session_regenerate_id(true);
        $_SESSION['is_admin'] = true;
    }
    return $ok;
}

function admin_logout() {
    unset($_SESSION['is_admin']);
}

function require_admin() {
    if (empty($_SESSION['is_admin'])) {
        header('Location: admin-login.php');
        exit;
    }
}
