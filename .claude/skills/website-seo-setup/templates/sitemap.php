<?php
// Serves /sitemap.xml from includes/seo-config.php.
$seo   = require __DIR__ . '/includes/seo-config.php';
$paths = array_column($seo['pages'], 'path');

if (is_callable($seo['extra_paths'])) {
    try {
        $paths = array_merge($paths, $seo['extra_paths']());
    } catch (Throwable $e) {
        // Still publish the static pages if the data source is down.
    }
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach (array_unique($paths) as $path) {
    $url = rtrim($seo['site_url'], '/') . '/' . ltrim($path, '/');
    echo '  <url><loc>', htmlspecialchars($url, ENT_XML1), "</loc></url>\n";
}
echo '</urlset>', "\n";
