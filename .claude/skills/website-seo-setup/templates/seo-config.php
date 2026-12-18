<?php
// Per-site SEO settings. Nothing here is secret. Replace every value.
return [
    'site_url'  => 'https://example.in',          // live URL, no trailing slash
    'site_name' => 'Brand Name',
    'phone'     => '',                            // real number, or leave empty
    'email'     => '',
    'city'      => '',

    'ga_id'               => '',                  // G-XXXXXXX, empty = Analytics off
    'google_verification' => '',                  // only for the meta-tag method
    'consent_cookie'      => 'cookie_consent',    // cookie set to "accepted" by the banner
    'consent_button'      => '#cookie-consent-accept',

    // key = PHP file name without .php; 'path' = public URL path ('' is the home page)
    'pages' => [
        'index'   => ['path' => '',        'title' => 'Main Service in City | Brand', 'description' => 'What the business does, in 50-160 characters.'],
        'about'   => ['path' => 'about',   'title' => 'About Us | Brand',             'description' => ''],
        'contact' => ['path' => 'contact', 'title' => 'Contact Us | Brand',           'description' => ''],
    ],

    // Optional: return more public paths (blog posts, products) for the sitemap.
    'extra_paths' => null,
];
