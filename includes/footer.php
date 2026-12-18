<?php
if (!defined('SITE_LOADED')) {
    http_response_code(403);
    exit;
}
?>
        <footer class="main-footer-four">
            <div class="main-footer-four__shape bw-reveal-left" data-aos="fade" data-aos-once="true">Urban Karwaa</div>
            <div class="container" style="position:relative">
                <div class="row footer-columns-divided">
                    <div class="col-md-4 col-xl-4">
                        <div class="footer-widget footer-widget--links" style="text-align:center">
                            <h2 class="footer-widget__title">Quick Link</h2>
                            <ul class="list-unstyled footer-widget__links">
                                <li><a href="home">Home</a></li>
                                <li><a href="about">About</a></li>
                                <li><a href="faq">FAQs</a></li>
                                <li><a href="contact">Contact Us</a></li>
                            </ul>
                        </div><!-- /.footer-widget -->
                    </div><!-- /.col-md-4 -->
                    <div class="col-md-4 col-xl-4">
                        <div class="footer-widget footer-widget--contact-three" style="text-align:center">
                            <h2 class="footer-widget__title">Location</h2>
                            <p class="footer-widget--contact-three__text">19 Washington Square N,<br>New York, NY 10011, USA</p>
                        </div><!-- /.footer-widget -->
                    </div><!-- /.col-md-4 -->
                    <div class="col-md-4 col-xl-4">
                        <div class="footer-widget footer-widget--contact-three" style="text-align:center">
                            <h2 class="footer-widget__title">Get In Touch</h2>
                            <p class="footer-widget--contact-three__text">
                                <a href="mailto:supporturbankarwaa@gmail.com">supporturbankarwaa@gmail.com</a><br>
                                <a href="tel:+1 (235) 614 2188">+1 (234) 568 9900</a>
                            </p>
                            <ul class="footer-widget__social" style="margin-top: 20px; justify-content:center;">
                                <li><a href="https://www.facebook.com/profile.php?id=61590866706076" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-facebook-f"></i></a></li>
                                <li><a href="https://www.instagram.com/urbankarva?igsh=MTF4OGo5eHcxaTE4bQ%3D%3D&amp;utm_source=qr" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-instagram"></i></a></li>
                                <li><a href="https://www.linkedin.com/company/urban-karwa/" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-linkedin-in"></i></a></li>
                            </ul>
                        </div><!-- /.footer-widget -->
                    </div><!-- /.col-md-4 -->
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
                <a href="home" aria-label="logo image" class="brand-logo">
                    <img width="44" height="44" src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa" class="brand-logo__icon">
                    <span class="brand-logo__text-wrap">
                        <span class="brand-logo__text"><span class="brand-logo__text--dark">Urban</span> <span class="brand-logo__text--accent">Karwaa</span></span>
                        <span class="brand-logo__subtitle">A Piark Tech Company</span>
                    </span>
                </a>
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
                <a href="https://www.instagram.com/urbankarva?igsh=MTF4OGo5eHcxaTE4bQ%3D%3D&amp;utm_source=qr" target="_blank" rel="noopener">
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
            <form role="search" method="get" class="search-popup__form" action="blog-list-right" autocomplete="off">
                <input type="text" id="search" name="q" placeholder="Search Here..." />
                <button type="submit" aria-label="search submit" class="hyperfly-btn">
<?php if (!empty($isHome)): ?>
                    <i><i class="fas fa-search"></i></i><span><i class="fas fa-search"></i></span>
<?php else: ?>
                    <i><i class="icon-search"></i></i><span><i class="icon-search"></i></span>
<?php endif; ?>
                </button>
            </form>
            <div class="search-popup__results"></div>
            <!-- /.search-popup__results -->
        </div>
        <!-- /.search-popup__content -->
    </div>
    <!-- /.search-popup -->
    <aside class="sidebar-one">
        <div class="sidebar-one__overlay"></div>
        <div class="sidebar-one__content">
            <div class="sidebar-one__close"><i class="fa fa-times"></i></div>
            <div class="sidebar-one__logo">
                <a href="home" aria-label="logo image" class="brand-logo">
                    <img width="44" height="44" src="assets/images/urban-karwaa/logo-icon.png" alt="Urban Karwaa" class="brand-logo__icon">
                    <span class="brand-logo__text-wrap">
                        <span class="brand-logo__text"><span class="brand-logo__text--dark">Urban</span> <span class="brand-logo__text--accent">Karwaa</span></span>
                        <span class="brand-logo__subtitle">A Piark Tech Company</span>
                    </span>
                </a>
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
                <a href="https://www.instagram.com/urbankarva?igsh=MTF4OGo5eHcxaTE4bQ%3D%3D&amp;utm_source=qr" target="_blank" rel="noopener"><i aria-hidden="true" class="fab fa-instagram"></i></a>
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
    <!-- back-to-top + desktop "Pages" dropdown: must preventDefault on their
         href="#", otherwise the <base href> in <head> (needed for
         /blog/<slug> clean URLs) makes a bare "#" navigate to the base
         document instead of staying on the current page -->
    <script>
      (function () {
        var backTop = document.querySelector(".footer-bottom-two__backtop");
        if (backTop) {
          backTop.addEventListener("click", function (e) {
            e.preventDefault();
            window.scrollTo({ top: 0, behavior: "smooth" });
          });
        }

        var dropdownToggles = document.querySelectorAll(
          ".main-header__nav.main-menu > .main-menu__list > li.dropdown > a[href=\"#\"]"
        );
        dropdownToggles.forEach(function (link) {
          link.addEventListener("click", function (e) {
            e.preventDefault();
          });
        });
      })();
    </script>
    <!-- live search: fetches matching blog posts as you type, no Enter needed -->
    <script>
      (function () {
        var input = document.getElementById("search");
        var resultsBox = document.querySelector(".search-popup__results");
        if (!input || !resultsBox) return;

        var debounceTimer = null;
        var currentRequest = 0;

        function escapeHtml(str) {
          var div = document.createElement("div");
          div.textContent = str || "";
          return div.innerHTML;
        }

        function renderResults(data) {
          if (!data.results || !data.results.length) {
            resultsBox.innerHTML = '<p class="search-popup__results__empty">No matching posts found.</p>';
            resultsBox.classList.add("search-popup__results--visible");
            return;
          }
          var html = data.results.map(function (r) {
            return '<a class="search-popup__results__item" href="' + encodeURI(r.url) + '">' +
              '<span class="search-popup__results__title">' + escapeHtml(r.title) + '</span>' +
              (r.summary ? '<span class="search-popup__results__summary">' + escapeHtml(r.summary) + '</span>' : '') +
              '</a>';
          }).join("");
          resultsBox.innerHTML = html;
          resultsBox.classList.add("search-popup__results--visible");
        }

        input.addEventListener("input", function () {
          var q = input.value.trim();
          clearTimeout(debounceTimer);

          if (!q) {
            resultsBox.classList.remove("search-popup__results--visible");
            resultsBox.innerHTML = "";
            return;
          }

          debounceTimer = setTimeout(function () {
            var requestId = ++currentRequest;
            fetch("api/search-articles.php?q=" + encodeURIComponent(q))
              .then(function (res) { return res.json(); })
              .then(function (data) {
                if (requestId !== currentRequest) return; // a newer keystroke already fired
                renderResults(data);
              })
              .catch(function () {
                if (requestId !== currentRequest) return;
                resultsBox.innerHTML = '<p class="search-popup__results__empty">Search failed. Try again.</p>';
                resultsBox.classList.add("search-popup__results--visible");
              });
          }, 250);
        });
      })();
    </script>
<?php if (!empty($extraScripts)) { echo $extraScripts; } ?>

    <!-- Cookie consent -->
    <style>
        .cookie-consent {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 100000;
            background: var(--hyperfly-black2, #0A0A0A);
            color: var(--hyperfly-white, #fff);
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.25);
            transform: translateY(100%);
            transition: transform 400ms ease;
        }
        .cookie-consent.is-visible {
            transform: translateY(0);
        }
        .cookie-consent__inner {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
        }
        .cookie-consent__text {
            margin: 0;
            font-size: 14px;
            line-height: 1.6;
            flex: 1 1 320px;
        }
        .cookie-consent__text a {
            color: var(--hyperfly-base2, #EB6253);
            text-decoration: underline;
        }
        .cookie-consent__actions {
            display: flex;
            gap: 12px;
            flex-shrink: 0;
        }
        .cookie-consent__btn {
            border: none;
            outline: none;
            cursor: pointer;
            padding: 10px 24px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 4px;
            font-family: var(--hyperfly-heading-font, "Inter", sans-serif);
            transition: 300ms;
            white-space: nowrap;
        }
        .cookie-consent__btn--accept {
            background: linear-gradient(90deg, var(--hyperfly-base, #E11617) 0%, var(--hyperfly-base2, #EB6253) 100%);
            color: var(--hyperfly-white, #fff);
        }
        .cookie-consent__btn--accept:hover {
            opacity: 0.9;
        }
        .cookie-consent__btn--decline {
            background: transparent;
            color: var(--hyperfly-white, #fff);
            border: 1px solid rgba(var(--hyperfly-white-rgb, 255, 255, 255), 0.3);
        }
        .cookie-consent__btn--decline:hover {
            background: rgba(var(--hyperfly-white-rgb, 255, 255, 255), 0.1);
        }
        @media (max-width: 575px) {
            .cookie-consent__inner {
                flex-direction: column;
                align-items: stretch;
                text-align: center;
            }
            .cookie-consent__actions {
                justify-content: center;
            }
        }
    </style>
    <div id="cookie-consent" class="cookie-consent" role="dialog" aria-live="polite" aria-label="Cookie consent">
        <div class="cookie-consent__inner">
            <p class="cookie-consent__text">
                We use cookies to improve your experience and understand how our site is used. By continuing, you agree to our use of cookies. Learn more in our <a href="privacy-policy">Privacy Policy</a>.
            </p>
            <div class="cookie-consent__actions">
                <button type="button" id="cookie-consent-accept" class="cookie-consent__btn cookie-consent__btn--accept">Accept</button>
                <button type="button" id="cookie-consent-decline" class="cookie-consent__btn cookie-consent__btn--decline">Decline</button>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var COOKIE_NAME = 'uk_cookie_consent';

            function getCookie(name) {
                var match = document.cookie.match(new RegExp('(?:^|; )' + name + '=([^;]*)'));
                return match ? decodeURIComponent(match[1]) : null;
            }

            function setCookie(name, value, days) {
                var expires = new Date();
                expires.setTime(expires.getTime() + days * 24 * 60 * 60 * 1000);
                document.cookie = name + '=' + encodeURIComponent(value) + ';expires=' + expires.toUTCString() + ';path=/;SameSite=Lax';
            }

            document.addEventListener('DOMContentLoaded', function () {
                var banner = document.getElementById('cookie-consent');
                if (!banner) return;

                if (!getCookie(COOKIE_NAME)) {
                    window.requestAnimationFrame(function () {
                        banner.classList.add('is-visible');
                    });
                }

                function hideBanner() {
                    banner.classList.remove('is-visible');
                }

                var acceptBtn = document.getElementById('cookie-consent-accept');
                var declineBtn = document.getElementById('cookie-consent-decline');

                if (acceptBtn) {
                    acceptBtn.addEventListener('click', function () {
                        setCookie(COOKIE_NAME, 'accepted', 365);
                        hideBanner();
                    });
                }
                if (declineBtn) {
                    declineBtn.addEventListener('click', function () {
                        setCookie(COOKIE_NAME, 'declined', 365);
                        hideBanner();
                    });
                }
            });
        })();
    </script>
</body>


</html>
