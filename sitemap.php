<?php
// Serves /sitemap.xml from includes/seo-config.php.
$seo = require __DIR__ . '/includes/seo-config.php';
$base = rtrim($seo['site_url'], '/');

$entries = [];
foreach ($seo['pages'] as $key => $page) {
    $file = __DIR__ . "/$key.php";
    $entries[$page['path']] = is_file($file) ? date('Y-m-d', filemtime($file)) : null;
}
try {
    foreach ($seo['extra_paths']() as $extra) {
        $entries[$extra] = null;
    }
} catch (Throwable $e) {
    // Still publish the static pages if the database is down.
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($entries as $path => $date) {
    echo '  <url><loc>', htmlspecialchars("$base/$path", ENT_XML1), '</loc>',
        $date ? "<lastmod>$date</lastmod>" : '', "</url>\n";
}
echo '</urlset>', "\n";
