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

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <base href="<?php echo htmlspecialchars($siteBaseUrl); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <!-- favicons Icons -->
    <link rel="apple-touch-icon" sizes="180x180" href="assets/images/urban-karwaa/favicon-icon.png" />
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/urban-karwaa/favicon-icon.png" />
    <link rel="icon" type="image/png" sizes="16x16" href="assets/images/urban-karwaa/favicon-icon.png" />
<?php require __DIR__ . '/seo-head.php'; ?>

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
                    <a href="./" class="brand-logo">
                        <img src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa" width="44" height="44" class="brand-logo__icon">
                        <span class="brand-logo__text-wrap">
                            <span class="brand-logo__text"><span class="brand-logo__text--dark">Urban</span> <span class="brand-logo__text--accent">Karwaa</span></span>
                            <span class="brand-logo__subtitle">A Piark Tech Company</span>
                        </span>
                    </a>
                </div><!-- /.main-header__logo -->
                <nav class="main-header__nav main-menu">
                    <ul class="main-menu__list">


                        <li><a href="./">Home</a></li>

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
                </div><!-- /.main-header__right -->
            </div><!-- /.main-header__inner -->
        </header><!-- /.main-header -->
