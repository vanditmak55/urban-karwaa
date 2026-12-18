<?php
// Template: copy to includes/security.php. Use: secure_session_start(); csrf_field() in POST forms;
// csrf_check() before handling POST (or csrf_protect_forms() to inject tokens into all forms);
// rate_limit("login", 5, 900) on logins and public form endpoints.
// Shared security helpers: hardened sessions, CSRF tokens, simple rate limiting.

if (!function_exists('secure_session_start')) {
    function secure_session_start(): void {
        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    function csrf_token(): string {
        secure_session_start();
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    function csrf_field(): string {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token()) . '">';
    }

    // Rejects a POST without a valid token. Call before handling any POST.
    function csrf_check(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return;
        }
        $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
            http_response_code(403);
            exit('Your session expired. Go back, reload the page and try again.');
        }
    }

    // Adds the CSRF field to every POST form in the page output.
    function csrf_protect_forms(): void {
        $field = csrf_field(); // built now: sessions must not be started inside an output callback
        ob_start(static function ($html) use ($field) {
            return preg_replace('/(<form\b[^>]*method\s*=\s*["\']?post["\']?[^>]*>)/i', '$1' . $field, $html);
        });
    }

    // Allows $max hits per $seconds for $key from this IP. Returns false when over the limit.
    function rate_limit(string $key, int $max, int $seconds): bool {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $file = sys_get_temp_dir() . '/uk_rl_' . hash('sha256', $key . '|' . $ip);
        $now = time();
        $hits = [];
        if (is_file($file)) {
            $hits = array_filter((array) json_decode((string) @file_get_contents($file), true),
                static fn ($t) => is_int($t) && $t > $now - $seconds);
        }
        if (count($hits) >= $max) {
            return false;
        }
        $hits[] = $now;
        @file_put_contents($file, json_encode(array_values($hits)), LOCK_EX);
        return true;
    }
}
