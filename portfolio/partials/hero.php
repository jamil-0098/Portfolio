<?php /* START HERO */
$profileImage = setting('profile_image');
$heroName     = setting('hero_name', setting('site_name'));
?>
    <section id="home" class="hero-section d-flex align-items-center">
      <div class="container">
        <div class="row align-items-center g-5">
          <div class="col-lg-7 order-2 order-lg-1">
            <?php if (setting('hero_greeting') !== ''): ?>
            <p class="hero-greeting text-primary fw-semibold mb-2"><?= e(setting('hero_greeting')) ?></p>
            <?php endif; ?>
            <h1 class="display-3 fw-bold mb-3"><?= e($heroName) ?></h1>
            <p class="lead text-muted mb-4"><?= e_nl2br(setting('hero_text')) ?></p>
            <div class="d-flex flex-wrap gap-3">
              <?php if (section_visible('projects') && setting('hero_btn_primary') !== ''): ?>
              <a href="#projects" class="btn btn-primary btn-lg px-4"><?= e(setting('hero_btn_primary')) ?></a>
              <?php endif; ?>
              <?php if (section_visible('contact') && setting('hero_btn_secondary') !== ''): ?>
              <a href="#contact" class="btn btn-outline-dark btn-lg px-4"><?= e(setting('hero_btn_secondary')) ?></a>
              <?php endif; ?>
            </div>
          </div>
          <div class="col-lg-5 order-1 order-lg-2 text-center">
            <div class="profile-image-wrapper mx-auto">
              <?php if ($profileImage !== ''): ?>
              <img
                src="<?= e(media_url($profileImage)) ?>"
                alt="<?= e($heroName) ?>"
                class="img-fluid profile-image"
                width="400"
                height="400"
              >
              <?php else: ?>
              <div class="profile-image profile-placeholder" role="img" aria-label="<?= e($heroName) ?>">
                <?= e(function_exists('mb_substr') ? mb_strtoupper(mb_substr($heroName, 0, 1)) : strtoupper(substr($heroName, 0, 1))) ?>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </section>
<?php /* END HERO */ ?>
