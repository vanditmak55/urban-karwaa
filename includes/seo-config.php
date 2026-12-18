<?php
// Per-site SEO settings. Nothing here is secret.
require_once __DIR__ . '/env.php';

return [
    'site_url'  => rtrim(env('SITE_URL', 'https://urbankarwaa.arkinfosoft.in'), '/'),
    'site_name' => 'Urban Karwaa',
    'phone'     => '',  // add the real number here
    'email'     => 'supporturbankarwaa@gmail.com',
    'city'      => 'Ahmedabad',
    'address'   => [],  // add the real address: ['street' => '', 'locality' => '', 'region' => '', 'postal' => '', 'country' => 'IN']
    'og_image'  => 'assets/images/urban-karwaa/og-image.jpg',
    'logo'      => 'assets/images/urban-karwaa/logo.png',

    'ga_id'               => env('GA_MEASUREMENT_ID', 'G-F3EGJ5SG8N'),
    'google_verification' => env('GOOGLE_SITE_VERIFICATION', ''),
    'consent_cookie'      => 'uk_cookie_consent',
    'consent_button'      => '#cookie-consent-accept',

    // key = PHP file name without .php; 'path' = public URL path ('' is the home page)
    'pages' => [
        'index'            => ['path' => '', 'title' => 'Premium Office Shuttle Service in Ahmedabad | Urban Karwaa', 'description' => 'Urban Karwaa is a premium office shuttle service for working professionals: fixed routes, punctual pickups and a comfortable, stress-free daily commute.'],
        'about'            => ['path' => 'about', 'title' => 'About Our Office Shuttle Service | Urban Karwaa', 'description' => 'Learn about Urban Karwaa, a professionally managed shared commuting service running scheduled minibuses on busy office corridors.'],
        'contact'          => ['path' => 'contact', 'title' => 'Book an Office Shuttle in Ahmedabad | Urban Karwaa', 'description' => 'Share your daily commute with Urban Karwaa and our team will suggest the best shuttle, route and shift schedule for your workday.'],
        'faq'              => ['path' => 'faq', 'title' => 'Office Shuttle FAQs: Passes and Timings | Urban Karwaa', 'description' => 'Answers about booking an Urban Karwaa office shuttle, daily, weekly and monthly passes, corporate contracts, vehicles and timings.'],
        'blog-list-right'  => ['path' => 'blog-list-right', 'title' => 'Office Commute Insights and Tips | Urban Karwaa', 'description' => 'Insights from Urban Karwaa on office commuting, shared mobility and making the daily journey to work easier.'],
        'privacy-policy'   => ['path' => 'privacy-policy', 'title' => 'Privacy Policy | Urban Karwaa', 'description' => 'How Urban Karwaa collects, uses and protects your personal information when you book or ask about our office shuttle.'],
        'terms-conditions' => ['path' => 'terms-conditions', 'title' => 'Terms and Conditions | Urban Karwaa', 'description' => 'Terms and conditions for booking and riding with Urban Karwaa, the shared office commuting service for working professionals.'],
    ],

    // Blog posts for the sitemap.
    'extra_paths' => static function () {
        require_once __DIR__ . '/supabase.php';
        return array_map(static fn ($a) => 'blog/' . rawurlencode($a['slug'] ?: $a['id']),
            sb_select('articles', 'select=id,slug'));
    },
];
