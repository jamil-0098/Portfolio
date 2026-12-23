<?php /* START CONTACT */
if (!section_visible('contact')) { return; }

$contactSocials = db_all('SELECT * FROM social_links WHERE is_active = 1 AND show_in_contact = 1 ORDER BY sort_order, id');
$email     = setting('contact_email');
$location  = setting('contact_location');
$education = setting('contact_education');
$flash     = render_flash();
?>
    <section id="contact" class="section-padding bg-light">
      <div class="container">
        <div class="section-heading text-center mb-5">
          <h2 class="display-6 fw-bold"><?= e(setting('contact_title')) ?></h2>
          <?php if (setting('contact_subtitle') !== ''): ?>
          <p class="text-muted mx-auto section-subtitle"><?= e(setting('contact_subtitle')) ?></p>
          <?php endif; ?>
        </div>

        <div class="row g-5">
          <!-- Contact Form -->
          <div class="col-lg-7">
            <?= $flash ?>
            <form id="contactForm" method="POST" action="<?= e(url('contact-process.php')) ?>" novalidate>
              <?= csrf_field() ?>
              <!-- Honeypot: real visitors never see or fill this field -->
              <div class="visually-hidden" aria-hidden="true">
                <label for="website">Leave this field empty</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
              </div>

              <div class="row g-3">
                <div class="col-md-6">
                  <label for="fullName" class="form-label">Full Name</label>
                  <input type="text" class="form-control" id="fullName" name="full_name" maxlength="100"
                         placeholder="Your full name" value="<?= e(old('full_name')) ?>" required>
                  <div class="invalid-feedback" data-error-for="full_name">Please enter your name.</div>
                </div>
                <div class="col-md-6">
                  <label for="email" class="form-label">Email</label>
                  <input type="email" class="form-control" id="email" name="email" maxlength="190"
                         placeholder="you@example.com" value="<?= e(old('email')) ?>" required>
                  <div class="invalid-feedback" data-error-for="email">Please enter a valid email address.</div>
                </div>
                <div class="col-12">
                  <label for="subject" class="form-label">Subject</label>
                  <input type="text" class="form-control" id="subject" name="subject" maxlength="150"
                         placeholder="What is this regarding?" value="<?= e(old('subject')) ?>" required>
                  <div class="invalid-feedback" data-error-for="subject">Please enter a subject.</div>
                </div>
                <div class="col-12">
                  <label for="message" class="form-label">Message</label>
                  <textarea class="form-control" id="message" name="message" rows="5" maxlength="5000"
                            placeholder="Write your message here..." required><?= e(old('message')) ?></textarea>
                  <div class="invalid-feedback" data-error-for="message">Please write a message (at least 10 characters).</div>
                </div>
                <div class="col-12">
                  <button type="submit" class="btn btn-primary btn-lg px-5" id="contactSubmit">
                    <i class="bi bi-send me-2"></i><span class="btn-label">Send Message</span>
                  </button>
                </div>
                <div class="col-12">
                  <div id="formStatus" role="status" aria-live="polite"></div>
                </div>
              </div>
            </form>
          </div>

          <!-- Contact Info -->
          <div class="col-lg-5">
            <div class="contact-info-card p-4 h-100">
              <h3 class="h5 fw-bold mb-4"><?= e(setting('contact_info_title')) ?></h3>
              <ul class="list-unstyled contact-info-list">
                <?php if ($email !== ''): ?>
                <li class="mb-4">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-envelope-fill text-primary me-3 fs-5"></i>
                    <div>
                      <span class="d-block fw-medium">Email</span>
                      <a href="mailto:<?= e($email) ?>" class="text-muted text-decoration-none"><?= e($email) ?></a>
                    </div>
                  </div>
                </li>
                <?php endif; ?>
                <?php if ($location !== ''): ?>
                <li class="mb-4">
                  <div class="d-flex align-items-start">
                    <i class="bi bi-geo-alt-fill text-primary me-3 fs-5"></i>
                    <div>
                      <span class="d-block fw-medium">Location</span>
                      <span class="text-muted"><?= e($location) ?></span>
                    </div>
                  </div>
                </li>
                <?php endif; ?>
                <?php if ($education !== ''): ?>
                <li>
                  <div class="d-flex align-items-start">
                    <i class="bi bi-mortarboard-fill text-primary me-3 fs-5"></i>
                    <div>
                      <span class="d-block fw-medium">Education</span>
                      <span class="text-muted"><?= e($education) ?></span>
                    </div>
                  </div>
                </li>
                <?php endif; ?>
              </ul>
              <?php if ($contactSocials): ?>
              <hr class="my-4">
              <h4 class="h6 fw-bold mb-3"><?= e(setting('social_title')) ?></h4>
              <div class="d-flex flex-wrap gap-3">
                <?php foreach ($contactSocials as $s): $mail = str_starts_with($s['url'], 'mailto:'); ?>
                <a href="<?= e($s['url']) ?>" class="social-link" aria-label="<?= e($s['label']) ?>"<?= $mail ? '' : ' target="_blank" rel="noopener noreferrer"' ?>>
                  <i class="bi <?= e($s['icon']) ?>"></i>
                </a>
                <?php endforeach; ?>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>
<?php
unset($_SESSION['old']);
/* END CONTACT */
