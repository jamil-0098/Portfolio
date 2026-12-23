<?php /* START FOOTER */
$footerSocials = db_all('SELECT * FROM social_links WHERE is_active = 1 AND show_in_footer = 1 ORDER BY sort_order, id');
?>
  <footer class="footer bg-dark text-white py-4">
    <div class="container">
      <div class="row align-items-center gy-3">
        <div class="col-md-6 text-center text-md-start">
          <p class="mb-0 small"><?= e(footer_text()) ?></p>
        </div>
        <div class="col-md-6">
          <div class="d-flex justify-content-center justify-content-md-end gap-3">
            <?php foreach ($footerSocials as $s): $mail = str_starts_with($s['url'], 'mailto:'); ?>
            <a href="<?= e($s['url']) ?>" class="footer-social-link" aria-label="<?= e($s['label']) ?>"<?= $mail ? '' : ' target="_blank" rel="noopener noreferrer"' ?>>
              <i class="bi <?= e($s['icon']) ?>"></i>
            </a>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
  </footer>
<?php /* END FOOTER */ ?>
