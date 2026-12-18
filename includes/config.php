<?php
// Urban Karwaa — Supabase + app configuration.
// Same Supabase project as the main booking app (E:\vandit\urban_karwa_site_new),
// so this admin/driver panel manages the exact same live data.
//
// All secrets live in .env (see .env.example for the required keys) and are
// loaded here via includes/env.php — nothing sensitive is hardcoded below.

require_once __DIR__ . '/env.php';

define('SUPABASE_URL', env('SUPABASE_URL'));
define('SUPABASE_ANON_KEY', env('SUPABASE_ANON_KEY'));

// TODO: replace with a Maps key for THIS site (Maps JavaScript API, Places API,
// Directions API, Roads API, Distance Matrix API all enabled, billing on).
// The .env value is copied from the sister project and is very likely
// HTTP-referrer-restricted to its own domain — it will probably fail to load
// here until you either widen that key's allowed referrers or swap in your own.
define('MAPS_API_KEY', env('MAPS_API_KEY'));

// TODO: change these in .env before using this outside of local testing.
define('ADMIN_EMAIL', env('ADMIN_EMAIL'));
define('ADMIN_PASSWORD', env('ADMIN_PASSWORD'));
