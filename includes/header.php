<?php
if (!isset($pageTitle)) {
    http_response_code(403);
    exit;
}
define('SITE_LOADED', true);

// Real on-disk directory of the running script (e.g. blog-details.php for
// both /blog-details.php?slug=x and the rewritten /blog/x URL), used as the
// <base> so relative asset/nav links resolve correctly no matter how deep
// the requested URL path is.
$siteBaseUrl = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';

require_once __DIR__ . '/env.php';
$siteUrl = rtrim(env('SITE_URL', 'https://urbankarwaa.arkinfosoft.in'), '/');
$seoPages = [
    'index' => ['home', 'Urban Karwaa is a premium office shuttle service for working professionals: fixed routes, punctual pickups and a comfortable, stress-free daily commute.'],
    'about' => ['about', 'Learn about Urban Karwaa, a professionally managed shared commuting service running scheduled minibuses on busy office corridors.'],
    'contact' => ['contact', 'Share your daily commute with Urban Karwaa and our team will suggest the best shuttle, route and shift schedule for your workday.'],
    'faq' => ['faq', 'Answers about booking an Urban Karwaa office shuttle, daily, weekly and monthly passes, corporate contracts, vehicles and timings.'],
    'blog-list-right' => ['blog-list-right', 'Insights from Urban Karwaa on office commuting, shared mobility and making the daily journey to work easier.'],
    'privacy-policy' => ['privacy-policy', 'How Urban Karwaa collects, uses and protects your personal information.'],
    'terms-conditions' => ['terms-conditions', 'Terms and conditions for using Urban Karwaa commuting services.'],
];
$seoPage = basename($_SERVER['SCRIPT_NAME'], '.php');
[$seoPath, $seoDescription] = $seoPages[$seoPage] ?? [null, $seoPages['index'][1]];
if ($seoPage === 'blog-details' && !empty($article)) {
    $seoPath = 'blog/' . rawurlencode($article['slug'] ?: $article['id']);
    $seoDescription = mb_substr(trim($article['summary'] ?: $article['body'] ?: $pageTitle), 0, 160);
}
$seoCanonical = $seoPath === null ? null : $siteUrl . '/' . $seoPath;
$googleVerification = env('GOOGLE_SITE_VERIFICATION', '');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <base href="<?php echo htmlspecialchars($siteBaseUrl); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <!-- favicons Icons -->
    <link rel="apple-touch-icon" sizes="180x180" href="assets/images/urban-karwaa/favicon-icon.png" />
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/urban-karwaa/favicon-icon.png" />
    <link rel="icon" type="image/png" sizes="16x16" href="assets/images/urban-karwaa/favicon-icon.png" />
    <link rel="manifest" href="assets/images/favicons/site.webmanifest" />
    <meta name="description" content="<?php echo htmlspecialchars($seoDescription); ?>" />
<?php if ($seoCanonical): ?>
    <link rel="canonical" href="<?php echo htmlspecialchars($seoCanonical); ?>" />
    <meta property="og:url" content="<?php echo htmlspecialchars($seoCanonical); ?>" />
<?php else: ?>
    <meta name="robots" content="noindex" />
<?php endif; ?>
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="Urban Karwaa" />
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle); ?>" />
    <meta property="og:description" content="<?php echo htmlspecialchars($seoDescription); ?>" />
<?php if ($googleVerification !== ''): ?>
    <meta name="google-site-verification" content="<?php echo htmlspecialchars($googleVerification); ?>" />
<?php endif; ?>
<?php $gaId = env('GA_MEASUREMENT_ID', 'G-F3EGJ5SG8N'); if (preg_match('/^G-[A-Z0-9]+$/', $gaId)): ?>
    <script>
    // Google Analytics loads only after the visitor accepts the cookie banner.
    (function () {
        function loadAnalytics() {
            if (window.gtag) return;
            var s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id=<?php echo $gaId; ?>';
            document.head.appendChild(s);
            window.dataLayer = window.dataLayer || [];
            window.gtag = function () { window.dataLayer.push(arguments); };
            window.gtag('js', new Date());
            window.gtag('config', '<?php echo $gaId; ?>');
        }
        if (/(?:^|; )uk_cookie_consent=accepted/.test(document.cookie)) loadAnalytics();
        document.addEventListener('click', function (e) {
            if (e.target.closest && e.target.closest('#cookie-consent-accept')) loadAnalytics();
        });
    })();
    </script>
<?php endif; ?>

    <!-- fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com/">
    <link rel="preconnect" href="https://fonts.gstatic.com/" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&amp;family=Manrope:wght@200..800&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Faster+One&amp;display=swap" rel="stylesheet">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.14.0-beta3/css/bootstrap-select.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/3.1/daterangepicker.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/jarallax/2.2.1/jarallax.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.carousel.min.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/assets/owl.theme.default.min.css" />

    <!-- template styles -->
    <link rel="stylesheet" href="assets/vendors/hyperfly-icons/style.css" />
    <link rel="stylesheet" href="css/hyperfly.css" />
</head>

<body class="custom-cursor">

    <div class="custom-cursor__cursor"></div>
    <div class="custom-cursor__cursor-two"></div>

    <div class="preloader">
        <div class="preloader__image" style="background-image: url(assets/images/urban-karwaa/logo.png);"></div>
    </div>
    <!-- /.preloader -->
    <div class="page-wrapper">
        <header class="main-header main-header--three sticky-header sticky-header--normal">
            <div class="main-header__inner">
                <div class="main-header__logo">
                    <a href="home" class="brand-logo">
                        <img src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa" width="44" height="44" class="brand-logo__icon">
                        <span class="brand-logo__text-wrap">
                            <span class="brand-logo__text"><span class="brand-logo__text--dark">Urban</span> <span class="brand-logo__text--accent">Karwaa</span></span>
                            <span class="brand-logo__subtitle">A Piark Tech Company</span>
                        </span>
                    </a>
                </div><!-- /.main-header__logo -->
                <nav class="main-header__nav main-menu">
                    <ul class="main-menu__list">


                        <li><a href="home">Home</a></li>

                        <!-- Services nav item (commented out for now -- not needed currently, re-enable by removing this comment wrapper when needed again)
                        <li class="dropdown">
                            <a href="#">Services</a>
                            <ul>
                                <li><a href="services.php">Services One</a></li>
                                <li><a href="services-carousel.php">Services One Carousel</a></li>
                                <li><a href="services-two.php">Services Two</a></li>
                                <li><a href="services-two-carousel.php">Services Two Carousel</a></li>
                                <li><a href="aircraft-management.php">Aircraft Management</a></li>
                                <li><a href="advance-air-mobility.php">Advance Air Mobility</a></li>
                                <li><a href="charter-services.php">Charter Services</a></li>
                                <li><a href="cargo-specialty-flights.php">Cargo & Specialty Flights</a></li>
                                <li><a href="aviation-consultancy.php">Aviation Consultancy</a></li>
                                <li><a href="aircraft-sourcing-sales.php">Aircraft Sourcing & Sales</a></li>
                            </ul>
                        </li>
                        Services nav item end -->
                        <li class="dropdown">
                            <a href="#">Pages</a>
                            <ul>
                                <li><a href="about">About Company</a></li>
                                <li><a href="faq">Faqs</a></li>
                                <li><a href="terms-conditions">Terms &amp; Conditions</a></li>
                                <li><a href="privacy-policy">Privacy Policy</a></li>
                            </ul>
                        </li>
                        <!-- Fleet, Destinations, Shop nav items (commented out for now -- not needed currently, re-enable by removing this comment wrapper when needed again)
                        <li class="dropdown">
                            <a href="#">Fleet</a>
                            <ul class="sub-menu">
                                <li><a href="fleet.php">Our Fleet</a></li>
                                <li><a href="fleet-left-sidebar.php">Fleet Left Sidebar</a></li>
                                <li><a href="fleet-right-sidebar.php">Fleet Right Sidebar</a></li>
                                <li><a href="fleet-details.php">Fleet Details</a></li>
                            </ul>
                        </li>
                        <li class="dropdown">
                            <a href="#">Destinations</a>
                            <ul class="sub-menu">
                                <li><a href="destinations.php">Destinations</a></li>
                                <li><a href="destinations-carousel.php">Destinations Carousel</a></li>
                                <li><a href="destinations-details.php">Destinations Details</a></li>
                            </ul>
                        </li>
                        <li class="dropdown">
                            <a href="#">Shop</a>
                            <ul class="sub-menu">
                                <li class="dropdown">
                                    <a href="#">Products</a>
                                    <ul class="sub-menu">
                                        <li><a href="products.php">No sidebar</a></li>
                                        <li><a href="products-left.php">Left sidebar</a></li>
                                        <li><a href="products-right.php">Right sidebar</a></li>
                                    </ul>
                                </li>
                                <li><a href="products-carousel.php">Products carousel</a></li>
                                <li><a href="product-details.php">Product details</a></li>
                                <li><a href="cart.php">Cart</a></li>
                                <li><a href="checkout.php">Checkout</a></li>
                            </ul>
                        </li>
                        Fleet, Destinations, Shop nav items end -->
                        <li><a href="blog-list-right">Insights</a></li>
                        <li><a href="contact">Contact</a></li>
                    </ul>
                </nav><!-- /.main-header__nav -->
                <div class="main-header__right">
                    <div class="mobile-nav__btn mobile-nav__toggler">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div><!-- /.mobile-nav__toggler -->
                    <div class="main-header--three__info">
                        <span class="main-header--three__info__icon"><i aria-hidden="true" class="fas fa-phone"></i></span>
                        <span class="main-header--three__info__text">Customer Care</span>
                        <a href="tel:+12356142188">+1 235 614 2188</a>
                    </div>
                </div><!-- /.main-header__right -->
            </div><!-- /.main-header__inner -->
        </header><!-- /.main-header -->
