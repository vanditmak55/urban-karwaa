<?php
require_once __DIR__ . '/includes/supabase.php';

$siteUrl = rtrim(env('SITE_URL', 'https://urbankarwaa.arkinfosoft.in'), '/');
$paths = ['home', 'about', 'contact', 'faq', 'blog-list-right', 'privacy-policy', 'terms-conditions'];

try {
    foreach (sb_select('articles', 'select=id,slug') as $a) {
        $paths[] = 'blog/' . rawurlencode($a['slug'] ?: $a['id']);
    }
} catch (Exception $e) {
    // Still publish the static pages if Supabase is unreachable.
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
foreach ($paths as $path) {
    echo '  <url><loc>', htmlspecialchars("$siteUrl/$path", ENT_XML1), "</loc></url>\n";
}
echo '</urlset>', "\n";
