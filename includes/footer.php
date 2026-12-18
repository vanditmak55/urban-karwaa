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
                    <div class="col-md-6 col-xl-6">
                        <div class="footer-widget footer-widget--links" style="text-align:center">
                            <h2 class="footer-widget__title">Quick Link</h2>
                            <ul class="list-unstyled footer-widget__links">
                                <li><a href="./">Home</a></li>
                                <li><a href="about">About</a></li>
                                <li><a href="faq">FAQs</a></li>
                                <li><a href="contact">Contact Us</a></li>
                            </ul>
                        </div><!-- /.footer-widget -->
                    </div><!-- /.col-md-4 -->
                    <div class="col-md-6 col-xl-6">
                        <div class="footer-widget footer-widget--contact-three" style="text-align:center">
                            <h2 class="footer-widget__title">Get In Touch</h2>
                            <p class="footer-widget--contact-three__text">
                                <a href="mailto:supporturbankarwaa@gmail.com">supporturbankarwaa@gmail.com</a>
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
                <a href="./" aria-label="logo image" class="brand-logo">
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
                    <a href="mailto:supporturbankarwaa@gmail.com">supporturbankarwaa@gmail.com</a>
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

    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js" integrity="sha512-v2CJ7UaYy4JwqLDIrZUI/4hqeoQieOmAZNXBeQyjo21dadnwR+8ZaIJVT8EE2iyI61OV8e6M8PP2/4hpQINQ/g==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/js/bootstrap.bundle.min.js" integrity="sha512-7Pi/otdlbbCR+LnW+F7PwFcSDJOuUJB3OxtEHbg4vSMvzvJjde4Po1v4BR9Gdc9aXNUNFVUY+SK51wWT8WF0Gg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-select/1.14.0-beta3/js/bootstrap-select.min.js" integrity="sha512-yrOmjPdp8qH8hgLfWpSFhC/+R9Cj9USL8uJxYIveJZGAiedxyIxwNw4RsLDlcjNlIRR4kkHaDHSmNHAkxFTmgg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.30.1/moment.min.js" integrity="sha512-QoJS4DOhdmG8kbbHkxmB/rtPdN62cGWXAdAFWWJPvUFF1/zxcPSdAnn4HhYZSIlVoLVEJ0LesfNlusgm2bPfnA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-daterangepicker/3.1/daterangepicker.js" integrity="sha512-nAyaaTbZ7BpQ9HbWB6ZFPav14ekIZ/E1gHU8UC5q3FolFGzCPtFD0Er6VG5otVoWJtVGTenKUGufRjOkrLTyug==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jarallax/2.2.1/jarallax.min.js" integrity="sha512-q3LhUlXpvwtaAgWNbnqlMYe2wu9ELY4OVPxofREHs7zCDhw7YN7S46VOso6US3QgeehHNPh06h6E5/sFIMEDOA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/jquery.magnific-popup.min.js" integrity="sha512-IsNh5E3eYy3tr/JiX2Yx4vsCujtkhwl7SLqgnwLNgf04Hrt9BT9SXlLlZlWx+OK4ndzAoALhsMNcCmkggjZB1w==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-validate/1.19.5/jquery.validate.min.js" integrity="sha512-rstIgDs0xPgmG6RX1Aba4KV5cWJbAMcvRCVmglpam9SoHZiUCyQVDdH2LPlxoHtrv17XWblE/V/PP+Tr04hbtA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/OwlCarousel2/2.3.4/owl.carousel.min.js" integrity="sha512-bPs7Ae6pVvhOSiIcyUClR7/q2OAsRiovw4vAkX+zJbw3ShAeeqezq50RIIcIURq7Oa20rW2n2q+fyXBNcU9lrw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js" integrity="sha512-A7AYk1fGKX6S2SsHywmPkrnzTZHrgiVT7GcQkLGDe2ev0aWb8zejytzS8wjo7PGEXKqJOrjQ4oORtnimIRZBtw==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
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
            .cookie-consent__text {
                flex: 0 0 auto; /* in a column the 320px basis would become the height */
            }
            .cookie-consent__actions {
                justify-content: center;
            }
        }
    </style>
    <div id="cookie-consent" class="cookie-consent" role="dialog" aria-live="polite" aria-label="Cookie consent">
        <div class="cookie-consent__inner">
            <p class="cookie-consent__text">
                We use cookies to improve your experience and understand how our site is used. Analytics cookies are used only if you accept. Learn more in our <a href="privacy-policy">Privacy Policy</a>.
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
