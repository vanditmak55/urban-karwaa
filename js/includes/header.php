<?php
if (!isset($pageTitle)) {
    http_response_code(403);
    exit;
}
define('SITE_LOADED', true);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <!-- favicons Icons -->
    <link rel="apple-touch-icon" sizes="180x180" href="assets/images/urban-karwaa/logo.png" />
    <link rel="icon" type="image/png" sizes="32x32" href="assets/images/urban-karwaa/logo.png" />
    <link rel="icon" type="image/png" sizes="16x16" href="assets/images/urban-karwaa/logo.png" />
    <link rel="manifest" href="assets/images/favicons/site.webmanifest" />
    <meta name="description" content="HyperFly is an exclusive Private Jet, Air Charter, Chauffeur Limousine & Luxury Transport HTML Template crafted for the elite world of private travel. Designed with precision and luxury in mind, it’s perfect for private jet charter companies, air taxi operators, VIP flight services, luxury travel agencies, limousine businesses, chauffeur services, and high-end car hire operators who want to create a powerful online presence with ease." />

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
<?php if (empty($isHome)): ?>
        <section class="topbar">
            <ul class="list-unstyled topbar__info">
                <li class="topbar__info__item"><i aria-hidden="true" class="fas fa-envelope"></i><span class="topbar__info__item__text">Email :</span><a href="mailto:support@gmail.com">support@gmail.com</a> </li>
                <li class="topbar__info__item"><i aria-hidden="true" class="fas fa-phone"></i><span class="topbar__info__item__text">Call:</span><a href="tel:+1 (234) 456 8899">+1 (234) 456 8899</a></li>
            </ul><!-- /.list-unstyled topbar-one__info -->
            <div class="topbar__right">
                <div class="topbar__social">
                    <a href="https://www.facebook.com/"><i aria-hidden="true" class="fab fa-facebook-f"></i></a>
                    <a href="https://www.youtube.com/"><i aria-hidden="true" class="fab fa-youtube"></i></a>
                    <a href="https://www.pinterest.com/"><i aria-hidden="true" class="fab fa-pinterest"></i></a>
                    <a href="https://x.com/"><i aria-hidden="true" class="fab fa-twitter"></i></a>
                </div>
            </div>
        </section>

<?php endif; ?>
        <header class="main-header main-header--three sticky-header sticky-header--normal">
            <div class="main-header__inner">
                <div class="main-header__logo">
                    <a href="index.php" class="brand-logo">
                        <img src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa" width="44" height="44" class="brand-logo__icon">
                        <span class="brand-logo__text"><span class="brand-logo__text--dark">Urban</span> <span class="brand-logo__text--accent">Karwaa</span></span>
                    </a>
                </div><!-- /.main-header__logo -->
                <nav class="main-header__nav main-menu">
                    <ul class="main-menu__list">


                        <li><a href="index.php">Home</a></li>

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
                                <li><a href="about.php">About Company</a></li>
                                <li><a href="faq.php">Faqs</a></li>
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
                        <li><a href="blog-list-right.php">Insights</a></li>
                        <li><a href="contact.php">Contact</a></li>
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
