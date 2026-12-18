<?php
require_once __DIR__ . '/../includes/supabase.php';
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
if ($q === '') {
    echo json_encode(['results' => [], 'total' => 0]);
    exit;
}

try {
    $articles = sb_select('articles', 'select=*&order=publishedAt.desc.nullslast&order=createdAt.desc');
} catch (Exception $e) {
    echo json_encode(['results' => [], 'total' => 0]);
    exit;
}

$needle = mb_strtolower($q);
$matches = array_values(array_filter($articles, function ($a) use ($needle) {
    $haystack = mb_strtolower($a['title'] ?? '');
    return mb_strpos($haystack, $needle) !== false;
}));

$results = array_map(function ($a) {
    return [
        'title' => $a['title'] ?? 'Untitled',
        'summary' => $a['summary'] ?? '',
        'url' => 'blog/' . rawurlencode($a['slug'] ?: $a['id']),
    ];
}, array_slice($matches, 0, 8));

echo json_encode(['results' => $results, 'total' => count($matches)]);
