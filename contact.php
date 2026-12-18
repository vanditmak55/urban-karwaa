<?php
$pageTitle = "Contact || Urban Karwaa";
include 'includes/header.php';
?>
        <section class="page-header">
            <div class="page-header__bg" style="background-image: url(assets/images/urban-karwaa/blog-list-hero.png);"></div><!-- /.page-header__bg -->
            <div class="container">
                <h2 class="page-header__title bw-split-in-right"> Contact Us</h2>
                <ul class="hyperfly-breadcrumb list-unstyled">
                    <li><a href="index.php">Urban Karwaa</a></li>
                    <li><span> Contact Us</span></li>
                </ul><!-- /.thm-breadcrumb list-unstyled -->
            </div><!-- /.container -->
        </section><!-- /.page-header -->

        <section class="contact-three">
            <div class="container">
                <div class="row">
                    <div class="col-lg-6">
                        <div class="contact-three__content">
                            <h3 class="sec-title__title bw-split-in-left">
                                Seamless Travel, One<br> Call Away – Reach Out<br> Today
                            </h3>
                            <div class="row gutter-y-30">
                                <div class="col-md-6" data-aos="fade-up" data-aos-delay="00">
                                    <div class="contact-three__item">
                                        <div class="contact-three__item__icon">
                                            <i aria-hidden="true" class="icon-location"></i>
                                        </div>
                                        <h4 class="contact-three__item__title">Location</h4>
                                        <p class="contact-three__item__text">
                                            19 Washington Square N, New<br> York, NY 10011, USA
                                        </p>
                                    </div>
                                </div><!-- col-md-6 -->
                                <div class="col-md-6" data-aos="fade-up" data-aos-delay="100">
                                    <div class="contact-three__item">
                                        <div class="contact-three__item__icon">
                                            <i aria-hidden="true" class="icon-email"></i>
                                        </div>
                                        <h4 class="contact-three__item__title">Support</h4>
                                        <p class="contact-three__item__text">
                                            <a href="mailto:supporturbankarwaa@gmail.com">supporturbankarwaa@gmail.com</a><br>
                                            <a href="www.hyperinfo.html">www.hyperinfo.com</a>
                                        </p>
                                    </div>
                                </div><!-- col-md-6 -->
                                <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                                    <div class="contact-three__item">
                                        <div class="contact-three__item__icon">
                                            <i aria-hidden="true" class="icon-call"></i>
                                        </div>
                                        <h4 class="contact-three__item__title">Get In Touch</h4>
                                        <p class="contact-three__item__text">
                                            <a href="tel:+12345268880">+1 (234) 526 8880</a><br>
                                            <a href="tel:+15637895550">+1 (563) 789 5550</a>
                                        </p>
                                    </div>
                                </div><!-- col-md-6 -->
                                <div class="col-md-6" data-aos="fade-up" data-aos-delay="300">
                                    <div class="contact-three__item">
                                        <div class="contact-three__item__icon">
                                            <i aria-hidden="true" class="icon-air-mobility"></i>
                                        </div>
                                        <h4 class="contact-three__item__title">Social Media</h4>
                                        <p class="contact-three__item__text">
                                            <span>
                                                <a href="https://www.facebook.com/profile.php?id=61590866706076" target="_blank" rel="noopener">
                                                    <i class="fab fa-facebook-f"></i>
                                                    <span class="sr-only">Facebook</span>
                                                </a>
                                                <a href="https://www.instagram.com/urbankarva?igsh=MTF4OGo5eHcxaTE4bQ%3D%3D&amp;utm_source=qr" target="_blank" rel="noopener">
                                                    <i class="fab fa-instagram"></i>
                                                    <span class="sr-only">Instagram</span>
                                                </a>
                                                <a href="https://www.linkedin.com/company/urban-karwa/" target="_blank" rel="noopener">
                                                    <i class="fab fa-linkedin-in"></i>
                                                    <span class="sr-only">Linkedin</span>
                                                </a>
                                            </span>
                                        </p>
                                    </div>
                                </div><!-- col-md-6 -->
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6" data-aos="fade-right" data-aos-delay="300">
                        <p class="sec-title__text mb-4">
                            Share a few details about your daily commute and our team will get back to you with the best shuttle, route, and shift schedule — tailored to your workday.
                        </p>
                        <form action="#" method="post" class="booking-form" id="bookingForm">
                            <div class="booking-form__group">
                                <label for="bookingName">Full Name <span class="booking-form__required">*</span></label>
                                <input type="text" id="bookingName" name="name" placeholder="Your full name" required>
                            </div><!-- /.booking-form__group -->
                            <div class="booking-form__group">
                                <label for="bookingEmail">Email <span class="booking-form__required">*</span></label>
                                <input type="email" id="bookingEmail" name="email" placeholder="you@example.com" required>
                            </div><!-- /.booking-form__group -->
                            <div class="booking-form__group">
                                <label for="bookingMobile">Mobile Number <span class="booking-form__required">*</span></label>
                                <input type="tel" id="bookingMobile" name="mobile" placeholder="10-digit number" required>
                            </div><!-- /.booking-form__group -->
                            <div class="booking-form__row">
                                <div class="booking-form__group">
                                    <label for="bookingPickup">Pickup Location <span class="booking-form__required">*</span></label>
                                    <input type="text" id="bookingPickup" name="pickup" placeholder="e.g. Satellite, Ahmedabad" required>
                                </div><!-- /.booking-form__group -->
                                <div class="booking-form__group">
                                    <label for="bookingDrop">Drop Location <span class="booking-form__required">*</span></label>
                                    <input type="text" id="bookingDrop" name="drop" placeholder="e.g. Gandhinagar Infocity" required>
                                </div><!-- /.booking-form__group -->
                            </div><!-- /.booking-form__row -->
                            <div class="booking-form__group">
                                <label for="bookingNeeds">Describe your needs</label>
                                <textarea id="bookingNeeds" name="needs" rows="4" placeholder="Anything specific we should know about your commute?"></textarea>
                            </div><!-- /.booking-form__group -->
                            <button type="submit" class="booking-form__submit">Submit</button>
                        </form><!-- /.booking-form -->
                        <div class="result"></div><!-- /.result -->
                    </div>
                </div>
            </div>
        </section>
        <script>
          (function () {
            var form = document.getElementById('bookingForm');
            if (!form) return;
            var result = form.parentElement.querySelector('.result');
            var submitBtn = form.querySelector('.booking-form__submit');

            form.addEventListener('submit', function (e) {
              e.preventDefault();
              var payload = {
                name: form.name.value.trim(),
                email: form.email.value.trim(),
                mobile: form.mobile.value.trim(),
                pickup: form.pickup.value.trim(),
                drop: form.drop.value.trim(),
                needs: form.needs.value.trim()
              };

              submitBtn.disabled = true;
              result.textContent = 'Sending...';

              fetch('api/submit-survey.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
              })
                .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, body: body }; }); })
                .then(function (r) {
                  submitBtn.disabled = false;
                  if (r.ok && r.body && r.body.ok) {
                    result.textContent = 'Thanks! We\'ve received your details and will be in touch soon.';
                    form.reset();
                  } else {
                    result.textContent = (r.body && r.body.error) || 'Something went wrong. Please try again.';
                  }
                })
                .catch(function () {
                  submitBtn.disabled = false;
                  result.textContent = 'Something went wrong. Please check your connection and try again.';
                });
            });
          })();
        </script>
<?php include 'includes/footer.php'; ?>
