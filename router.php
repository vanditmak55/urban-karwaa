<?php
// Dev-only router for `php -S`, mirroring the clean-URL rewrites in .htaccess
// (which only apply under Apache, not PHP's built-in server).

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Never serve secrets or server config (.htaccess's deny rules don't apply here).
if (preg_match('#(^|[/\\\\])\.|~\d|^/+App_Data([/\\\\]|$)|web\.config#i', $uri)) {
    http_response_code(403);
    exit('Forbidden');
}

// Serve existing files (css/js/images/*.php/etc.) as-is.
if ($uri !== '/' && file_exists(__DIR__ . $uri) && !is_dir(__DIR__ . $uri)) {
    return false;
}

if ($uri === '/sitemap.xml') {
    require __DIR__ . '/sitemap.php';
    return true;
}

// /home answers 200 (never redirects): browsers hold the old permanent redirect from / to /home.
if ($uri === '/' || $uri === '/home') {
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    require __DIR__ . '/index.php';
    return true;
}

if (preg_match('#^/blog/([^/]+)$#', $uri, $m)) {
    $_GET['slug'] = $m[1];
    $_SERVER['SCRIPT_NAME'] = '/blog-details.php';
    require __DIR__ . '/blog-details.php';
    return true;
}

$pages = ['about', 'contact', 'faq', 'privacy-policy', 'terms-conditions', 'blog-list-right'];
$trimmed = trim($uri, '/');
if (in_array($trimmed, $pages, true)) {
    $_SERVER['SCRIPT_NAME'] = "/$trimmed.php";
    require __DIR__ . "/$trimmed.php";
    return true;
}

// Unknown URL: answer 404 like the live server (php -S would otherwise show the home page).
http_response_code(404);
exit('Not found');
