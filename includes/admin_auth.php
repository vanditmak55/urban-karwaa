<?php
// Urban Karwaa — admin auth: single hardcoded email/password (see config.php),
// no Supabase Auth involved. Session-based guard for every admin/*.php page.

require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function admin_attempt_login($email, $password) {
    $ok = hash_equals(ADMIN_EMAIL, trim($email)) && hash_equals(ADMIN_PASSWORD, $password);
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
