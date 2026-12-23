<?php /* START PROJECTS */
if (!section_visible('projects')) { return; }
$projects = db_all('SELECT * FROM projects WHERE is_active = 1 ORDER BY sort_order, id');
?>
    <section id="projects" class="section-padding bg-light">
      <div class="container">
        <div class="section-heading text-center mb-5">
          <h2 class="display-6 fw-bold"><?= e(setting('projects_title')) ?></h2>
          <?php if (setting('projects_subtitle') !== ''): ?>
          <p class="text-muted mx-auto section-subtitle"><?= e(setting('projects_subtitle')) ?></p>
          <?php endif; ?>
        </div>

        <div class="row g-4">
<?php foreach ($projects as $p): ?>
          <div class="col-md-4">
            <article class="card project-card h-100 shadow-sm border-0">
              <?php if (!empty($p['image'])): ?>
              <img
                src="<?= e(media_url($p['image'])) ?>"
                class="card-img-top project-card-img"
                alt="<?= e($p['title']) ?> project screenshot"
                width="600"
                height="340"
                loading="lazy"
              >
              <?php else: ?>
              <div class="project-card-img project-card-placeholder" aria-hidden="true"><i class="bi bi-image"></i></div>
              <?php endif; ?>
              <div class="card-body d-flex flex-column">
                <h3 class="card-title h5 fw-bold"><?= e($p['title']) ?></h3>
                <p class="card-text text-muted flex-grow-1"><?= e_nl2br($p['description']) ?></p>
                <?php $tags = parse_tags($p['tags']); if ($tags): ?>
                <div class="mb-3">
                  <?php foreach ($tags as [$tagName, $tagColor]): ?>
                  <span class="badge text-bg-<?= e($tagColor) ?> me-1"><?= e($tagName) ?></span>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($p['live_url']) || !empty($p['github_url'])): ?>
                <div class="d-flex gap-2 mt-auto">
                  <?php if (!empty($p['live_url'])): ?>
                  <a href="<?= e($p['live_url']) ?>" class="btn btn-primary btn-sm flex-fill" target="_blank" rel="noopener noreferrer" aria-label="Live demo of <?= e($p['title']) ?>">Live Demo</a>
                  <?php endif; ?>
                  <?php if (!empty($p['github_url'])): ?>
                  <a href="<?= e($p['github_url']) ?>" class="btn btn-outline-dark btn-sm flex-fill" target="_blank" rel="noopener noreferrer" aria-label="GitHub repository for <?= e($p['title']) ?>">GitHub</a>
                  <?php endif; ?>
                </div>
                <?php endif; ?>
              </div>
            </article>
          </div>
<?php endforeach; ?>
        </div>
      </div>
    </section>
<?php /* END PROJECTS */ ?>
