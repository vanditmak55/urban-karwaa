<?php
// Require this inside <head>. A dynamic page can set, before the header is included:
//   $seoOverride = ['path' => 'blog/slug', 'title' => '...', 'description' => '...'];
$seo  = require __DIR__ . '/seo-config.php';
$key  = basename($_SERVER['SCRIPT_NAME'], '.php');
$page = $seoOverride ?? ($seo['pages'][$key] ?? null);
$e    = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES);

$title       = ($page['title'] ?? '') ?: $seo['site_name'];
$description = ($page['description'] ?? '') ?: ($seo['pages']['index']['description'] ?? '');
$canonical   = $page === null ? null : rtrim($seo['site_url'], '/') . '/' . ltrim($page['path'], '/');
?>
<title><?= $e($title) ?></title>
<meta name="description" content="<?= $e($description) ?>">
<?php if ($canonical !== null): ?>
<link rel="canonical" href="<?= $e($canonical) ?>">
<meta property="og:url" content="<?= $e($canonical) ?>">
<?php else: ?>
<meta name="robots" content="noindex">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= $e($seo['site_name']) ?>">
<meta property="og:title" content="<?= $e($title) ?>">
<meta property="og:description" content="<?= $e($description) ?>">
<?php if ($seo['google_verification'] !== ''): ?>
<meta name="google-site-verification" content="<?= $e($seo['google_verification']) ?>">
<?php endif; ?>
<?php if ($key === 'index'): ?>
<script type="application/ld+json"><?= json_encode(array_filter([
    '@context'   => 'https://schema.org',
    '@type'      => 'LocalBusiness',
    'name'       => $seo['site_name'],
    'url'        => rtrim($seo['site_url'], '/') . '/',
    'telephone'  => $seo['phone'],
    'email'      => $seo['email'],
    'areaServed' => $seo['city'],
]), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>
<?php if (preg_match('/^G-[A-Z0-9]+$/', $seo['ga_id'])): ?>
<script>
// Google Analytics loads only after the visitor accepts the cookie banner.
(function () {
    var id = <?= json_encode($seo['ga_id']) ?>;
    var cookie = <?= json_encode($seo['consent_cookie'], JSON_HEX_TAG) ?> + '=accepted';
    var button = <?= json_encode($seo['consent_button'], JSON_HEX_TAG) ?>;
    function loadAnalytics() {
        if (window.gtag) return;
        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + id;
        document.head.appendChild(s);
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', id);
    }
    if (document.cookie.split('; ').indexOf(cookie) !== -1) loadAnalytics();
    document.addEventListener('click', function (e) {
        if (e.target.closest && e.target.closest(button)) loadAnalytics();
    });
})();
</script>
<?php endif; ?>
