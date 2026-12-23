<?php /* START SKILLS */
if (!section_visible('skills')) { return; }

$categories = [];
if (skills_visible()) {
    $categories = db_all('SELECT * FROM skill_categories WHERE is_active = 1 ORDER BY sort_order, id');
    $byCat = [];
    foreach (db_all('SELECT * FROM skills ORDER BY sort_order, id') as $s) {
        $byCat[$s['category_id']][] = $s;
    }
}
$timeline = timeline_visible()
    ? db_all('SELECT * FROM timeline_items WHERE is_active = 1 ORDER BY sort_order, id')
    : [];
?>
    <section id="skills" class="section-padding">
      <div class="container">
        <div class="section-heading text-center mb-5">
          <h2 class="display-6 fw-bold"><?= e(setting('skills_title')) ?></h2>
          <?php if (setting('skills_subtitle') !== ''): ?>
          <p class="text-muted mx-auto section-subtitle"><?= e(setting('skills_subtitle')) ?></p>
          <?php endif; ?>
        </div>

<?php if ($categories): ?>
        <div class="row g-5 mb-5">
<?php foreach ($categories as $cat):
        $skills = $byCat[$cat['id']] ?? [];
        if (!$skills) { continue; }
        $barColor = array_key_exists($cat['bar_color'], COLOR_CHOICES) ? $cat['bar_color'] : 'primary';
        $icon     = array_key_exists($cat['icon'], ICON_CHOICES) ? $cat['icon'] : 'bi-code-slash';
?>
          <div class="col-lg-6">
            <h3 class="h5 fw-bold mb-4">
              <i class="bi <?= e($icon) ?> me-2 text-primary"></i><?= e($cat['name']) ?>
            </h3>
<?php foreach ($skills as $s): $pct = max(0, min(100, (int) $s['percent'])); ?>
            <div class="skill-item mb-4">
              <div class="d-flex justify-content-between mb-1">
                <span class="fw-medium"><?= e($s['name']) ?></span>
                <span class="text-muted small"><?= $pct ?>%</span>
              </div>
              <div class="progress" role="progressbar" aria-label="<?= e($s['name']) ?> proficiency" aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-<?= e($barColor) ?>" style="width: <?= $pct ?>%"></div>
              </div>
            </div>
<?php endforeach; ?>
          </div>
<?php endforeach; ?>
        </div>
<?php endif; ?>

<?php if ($timeline): ?>
        <!-- Experience / Education Timeline -->
        <div class="row justify-content-center">
          <div class="col-lg-8">
            <h3 class="h5 fw-bold mb-4 text-center"><?= e(setting('timeline_title')) ?></h3>
            <div class="timeline">
<?php foreach ($timeline as $t): ?>
              <div class="timeline-item">
                <div class="timeline-marker"></div>
                <div class="timeline-content">
                  <?php if (!empty($t['date_label'])): ?>
                  <span class="timeline-date"><?= e($t['date_label']) ?></span>
                  <?php endif; ?>
                  <h4 class="h6 fw-bold mb-1"><?= e($t['title']) ?></h4>
                  <?php if (!empty($t['description'])): ?>
                  <p class="text-muted mb-0 small"><?= e_nl2br($t['description']) ?></p>
                  <?php endif; ?>
                </div>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </div>
<?php endif; ?>
      </div>
    </section>
<?php /* END SKILLS */ ?>
