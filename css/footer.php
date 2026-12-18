<?php
if (!defined('SITE_LOADED')) {
    http_response_code(403);
    exit;
}
?>
        <footer class="main-footer-four">
            <style>
                .main-footer-four__shape.bw-reveal-left {
                    clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%) !important;
                }
            </style>
            <div class="main-footer-four__shape bw-reveal-left">Urban Karwaa</div>
            <div class="container" style="position:relative">
                <div class="row">
                    <div class="col-md-6 col-xl-3">
                        <div class="footer-widget footer-widget--links">
                            <h2 class="footer-widget__title">Quick Link</h2>
                            <ul class="list-unstyled footer-widget__links">
                                <li><a href="index.php">Home</a></li>
                                <li><a href="about.php">About</a></li>
                                <li><a href="faq.php">FAQs</a></li>
                                <li><a href="contact.php">Contact Us</a></li>
                            </ul>
                        </div><!-- /.footer-widget -->
                    </div><!-- /.col-md-6 -->
                    <div class="col-md-6 col-xl-4">
                        <div class="footer-widget footer-widget--contact-three">
                            <h2 class="footer-widget__title">Location</h2>
                            <p class="footer-widget--contact-three__text">19 Washington Square N,<br>New York, NY 10011, USA</p>
                        </div><!-- /.footer-widget -->
                    </div><!-- /.col-md-6 -->
                    <div class="col-md-6 col-xl-5">
                        <div class="footer-widget footer-widget--contact-three" style="text-align:right">
                            <h2 class="footer-widget__title">Get In Touch</h2>
                            <p class="footer-widget--contact-three__text">
                                <a href="mailto:supporturbankarwaa@gmail.com">supporturbankarwaa@gmail.com</a><br>
                                <a href="tel:+1 (235) 614 2188">+1 (234) 568 9900</a>
                            </p>
                            <ul class="footer-widget__social" style="margin-top: 20px;justify-content:flex-end">
                                <li><a href="https://www.facebook.com/profile.php?id=61590866706076" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-facebook-f"></i></a></li>
                                <li><a href="https://www.instagram.com/urbankarva/" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-instagram"></i></a></li>
                                <li><a href="https://www.linkedin.com/company/urban-karwa/" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-linkedin-in"></i></a></li>
                            </ul>
                        </div><!-- /.footer-widget -->
                    </div><!-- /.col-md-6 -->
                </div><!-- /.row -->
                <div class="main-footer-four__border"></div>
            </div><!-- /.container -->
            <div class="container">
                <div class="footer-bottom-two footer-bottom-two--centered">
                    <a href="#" class="footer-bottom-two__backtop">
                        <i aria-hidden="true" class="fas fa-arrow-up"></i>
                        <span class="footer-bottom-two__backtop__text">Top</span>
                    </a>
                </div><!-- /.footer-bottom-two -->
            </div><!-- /.container -->
        </footer><!-- /.main-footer-four -->

    </div><!-- /.page-wrapper -->



    <div class="mobile-nav__wrapper">
        <div class="mobile-nav__overlay mobile-nav__toggler"></div>
        <!-- /.mobile-nav__overlay -->
        <div class="mobile-nav__content">
            <span class="mobile-nav__close mobile-nav__toggler"><i class="fa fa-times"></i></span>

            <div class="logo-box">
<?php if (!empty($isHome)): ?>
                <a href="index.php" aria-label="logo image" class="brand-logo">
                    <img width="44" height="44" src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa" class="brand-logo__icon">
                    <span class="brand-logo__text"><span class="brand-logo__text--dark">Urban</span> <span class="brand-logo__text--accent">Karwaa</span></span>
                </a>
<?php else: ?>
                <a href="index.php" aria-label="logo image"><img width="173" height="35" src="assets/images/urban-karwaa/logo.png" alt="Urban Karwaa"></a>
<?php endif; ?>
            </div>
            <!-- /.logo-box -->
            <div class="mobile-nav__container"></div>
            <!-- /.mobile-nav__container -->

            <ul class="mobile-nav__contact list-unstyled">
                <li>
                    <i class="fa fa-envelope"></i>
                    <a href="mailto:needhelp@urbankarwaa.com">needhelp@urbankarwaa.com</a>
                </li>
                <li>
                    <i class="fa fa-phone-alt"></i>
                    <a href="tel:666-888-0000">666 888 0000</a>
                </li>
            </ul><!-- /.mobile-nav__contact -->
            <div class="mobile-nav__social">
                <a href="https://www.facebook.com/profile.php?id=61590866706076" target="_blank" rel="noopener">
                    <i class="fab fa-facebook"></i>
                    <span class="sr-only">Facebook</span>
                </a>
                <a href="https://www.instagram.com/urbankarva/" target="_blank" rel="noopener">
                    <i class="fab fa-instagram"></i>
                    <span class="sr-only">Instagram</span>
                </a>
                <a href="https://www.linkedin.com/company/urban-karwa/" target="_blank" rel="noopener">
                    <i class="fab fa-linkedin"></i>
                    <span class="sr-only">Linkedin</span>
                </a>
            </div><!-- /.mobile-nav__social -->
        </div>
        <!-- /.mobile-nav__content -->
    </div>
    <!-- /.mobile-nav__wrapper -->
    <div class="search-popup">
        <div class="search-popup__overlay search-toggler"></div>
        <!-- /.search-popup__overlay -->
        <div class="search-popup__content">
            <form role="search" method="get" class="search-popup__form" action="#">
                <input type="text" id="search" placeholder="Search Here..." />
                <button type="submit" aria-label="search submit" class="hyperfly-btn">
<?php if (!empty($isHome)): ?>
                    <i><i class="fas fa-search"></i></i><span><i class="fas fa-search"></i></span>
<?php else: ?>
                    <i><i class="icon-search"></i></i><span><i class="icon-search"></i></span>
<?php endif; ?>
                </button>
            </form>
        </div>
        <!-- /.search-popup__content -->
    </div>
    <!-- /.search-popup -->
    <aside class="sidebar-one">
        <div class="sidebar-one__overlay"></div>
        <div class="sidebar-one__content">
            <div class="sidebar-one__close"><i class="fa fa-times"></i></div>
            <div class="sidebar-one__logo">
<?php if (!empty($isHome)): ?>
                <a href="index.php" aria-label="logo image" class="brand-logo">
                    <img width="44" height="44" src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa" class="brand-logo__icon">
                    <span class="brand-logo__text"><span class="brand-logo__text--dark">Urban</span> <span class="brand-logo__text--accent">Karwaa</span></span>
                </a>
<?php else: ?>
                <a href="index.php" aria-label="logo image">
                    <img width="173" height="35" src="assets/images/urban-karwaa/logo.png" alt="Urban Karwaa">
                </a>
<?php endif; ?>
            </div>
            <p class="sidebar-one__text">
                Mauris ut enim sit amet lacus ornare ullamcor. Praesent placerat nequ puru rhoncu tincidunt odio ultrices. Sed feugiat feugiat felis.
            </p>
            <h4 class="sidebar-one__title">
                Contact Us
            </h4>
            <ul class="sidebar-one__info">
                <li><span aria-hidden="true" class="fas fa-map-marker-alt"></span>85 Ketch Harbour RoadBensalem, PA 19020</li>
                <li><span aria-hidden="true" class="fas fa-envelope"></span><a href="mailto:needhelp@company.com">needhelp@company.com</a></li>
                <li><span aria-hidden="true" class="fas fa-phone-alt"></span><a href="tel:09969569535">099 695 695 35</a></li>
            </ul>
            <div class="sidebar-one__social">
                <a href="https://www.facebook.com/profile.php?id=61590866706076" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-facebook-f"></i></a>
                <a href="https://www.instagram.com/urbankarva/" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-instagram"></i></a>
                <a href="https://www.linkedin.com/company/urban-karwa/" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-linkedin-in"></i></a>
            </div>
            <h4 class="sidebar-one__title">Newsletter:</h4>
            <form data-url="#" class="sidebar-one__newsletter mc-form" novalidate="true">
                <input type="text" name="EMAIL" placeholder="Email">
                <button type="submit" class="fas fa-paper-plane">
                    <span class="sr-only">subscribe now</span>
                </button>
            </form>
        </div>
    </aside>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.14.0-beta3/js/bootstrap-select.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.30.1/moment.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/3.1/daterangepicker.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jarallax/2.2.1/jarallax.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <!-- safety shim: plugins the original paid template bundled that have no reliable CDN build (mailchimp signup, in-view "appear" trigger) -->
    <script>
      (function ($) {
        $.fn.ajaxChimp = $.fn.ajaxChimp || function () { return this; };
        $.fn.appear = $.fn.appear || function (fn) { return this.each(function () { if (fn) fn.call(this); }); };
        $.fn.validate = $.fn.validate || function () { return this; };
        $.fn.owlCarousel = $.fn.owlCarousel || function () { return this; };
        $.fn.slick = $.fn.slick || function () { return this; };
        $.fn.tilt = $.fn.tilt || function () { return this; };
        $.fn.circleProgress = $.fn.circleProgress || function () { return this; };
        $.fn.datepicker = $.fn.datepicker || function () { return this; };
        $.fn.daterangepicker = $.fn.daterangepicker || function () { return this; };
        window.AOS = window.AOS || { init: function () {} };
        window.tns = window.tns || function () {};
      })(jQuery);
    </script>
    <!-- template js -->
    <script src="js/hyperfly.js"></script>
<?php if (!empty($extraScripts)) { echo $extraScripts; } ?>
</body>


</html>
