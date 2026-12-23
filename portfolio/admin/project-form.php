<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

$id      = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$project = $id ? db_one('SELECT * FROM projects WHERE id = ?', [$id]) : null;
if ($id && !$project) {
    flash('danger', 'That project no longer exists.');
    redirect(url('admin/projects.php'));
}

$form = $project ?? [
    'title' => '', 'description' => '', 'image' => '', 'tags' => '',
    'live_url' => '', 'github_url' => '', 'is_active' => 1,
];
$errors = [];

if (is_post()) {
    require_csrf();

    $form['title']       = post('title');
    $form['description'] = post('description');
    $form['tags']        = str_replace("\r", '', (string) ($_POST['tags'] ?? ''));
    $form['live_url']    = post('live_url');
    $form['github_url']  = post('github_url');
    $form['is_active']   = post_bool('is_active');

    if ($form['title'] === '' || str_len($form['title']) > 150) {
        $errors[] = 'Title is required (max 150 characters).';
    }
    if ($form['description'] === '' || str_len($form['description']) > 2000) {
        $errors[] = 'Description is required (max 2000 characters).';
    }
    foreach (['live_url' => 'Live demo link', 'github_url' => 'GitHub link'] as $k => $label) {
        if ($form[$k] !== '' && !valid_url($form[$k])) {
            $errors[] = "$label must start with http:// or https://";
        }
    }
    if (str_len($form['tags']) > 1000) {
        $errors[] = 'Technologies list is too long.';
    }

    $oldImage = $project['image'] ?? null;
    $newImage = $oldImage;
    try {
        $newImage = resolve_image_input($oldImage);
    } catch (RuntimeException $ex) {
        $errors[] = $ex->getMessage();
    }

    if (!$errors) {
        // Store tags in a normalised form: "Name|colour" per line.
        $tagLines = array_map(static fn($t) => $t[0] . '|' . $t[1], parse_tags($form['tags']));
        $values = [
            $form['title'], $form['description'], $newImage,
            $tagLines ? implode("\n", $tagLines) : null,
            $form['live_url'] ?: null, $form['github_url'] ?: null, $form['is_active'],
        ];
        try {
            if ($project) {
                db_exec(
                    'UPDATE projects SET title=?, description=?, image=?, tags=?, live_url=?, github_url=?, is_active=? WHERE id=?',
                    [...$values, $id]
                );
                flash('success', 'Project updated.');
            } else {
                db_insert(
                    'INSERT INTO projects (title, description, image, tags, live_url, github_url, is_active, sort_order) VALUES (?,?,?,?,?,?,?,?)',
                    [...$values, next_sort_order('projects')]
                );
                flash('success', 'Project added.');
            }
            if ($oldImage !== $newImage) {
                delete_upload($oldImage);
            }
            redirect(url('admin/projects.php'));
        } catch (PDOException $ex) {
            error_log('Project save failed: ' . $ex->getMessage());
            $errors[] = 'Could not save the project. Please try again.';
        }
    }
    if ($errors && $newImage !== $oldImage && $newImage && !preg_match('#^https?://#i', $newImage)) {
        delete_upload($newImage); // don't keep an upload from a failed submit
    }
}

$currentImage = $project['image'] ?? '';
$title = $project ? 'Edit project' : 'Add project';
admin_header($title, 'projects');
?>

<?php foreach ($errors as $err): ?>
<div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<form method="POST" enctype="multipart/form-data" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) $id ?>">

  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card mb-4">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label" for="title">Title</label>
            <input class="form-control" id="title" name="title" maxlength="150" value="<?= e($form['title']) ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label" for="description">Description</label>
            <textarea class="form-control" id="description" name="description" rows="5" maxlength="2000" required><?= e($form['description']) ?></textarea>
            <div class="form-text">What it does and your role in it.</div>
          </div>
          <div class="mb-3">
            <label class="form-label" for="tags">Technologies</label>
            <textarea class="form-control font-monospace" id="tags" name="tags" rows="5" placeholder="React.js|success&#10;Firebase|warning&#10;MySQL"><?= e($form['tags']) ?></textarea>
            <div class="form-text">
              One per line, written as <code>Name|colour</code>. The colour is optional.
              Colours: <?= e(implode(', ', array_keys(COLOR_CHOICES))) ?>.
            </div>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="live_url">Live demo link</label>
              <input class="form-control" type="url" id="live_url" name="live_url" placeholder="https://" value="<?= e($form['live_url']) ?>">
              <div class="form-text">Leave empty to hide the “Live Demo” button.</div>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="github_url">GitHub link</label>
              <input class="form-control" type="url" id="github_url" name="github_url" placeholder="https://github.com/…" value="<?= e($form['github_url']) ?>">
              <div class="form-text">Leave empty to hide the “GitHub” button.</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card mb-4">
        <div class="card-header bg-white fw-bold">Project image</div>
        <div class="card-body">
          <img id="imgPreview" class="preview-img mb-3<?= $currentImage === '' ? ' d-none' : '' ?>" src="<?= e(media_url($currentImage)) ?>" alt="Current project image">
          <label class="form-label" for="image">Upload image</label>
          <input class="form-control mb-1" type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#imgPreview">
          <div class="form-text mb-3">JPG, PNG, WebP or GIF, up to 3 MB. Wide images (about 600×340) fit best.</div>

          <label class="form-label" for="image_url">…or image web address</label>
          <input class="form-control mb-3" type="url" id="image_url" name="image_url" placeholder="https://"
                 value="<?= preg_match('#^https?://#i', $currentImage) ? e($currentImage) : '' ?>">

          <?php if ($currentImage !== ''): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
            <label class="form-check-label" for="remove_image">Remove the image</label>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="card mb-4">
        <div class="card-body">
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1"<?= $form['is_active'] ? ' checked' : '' ?>>
            <label class="form-check-label" for="is_active">Visible on the site</label>
          </div>
        </div>
      </div>

      <div class="d-grid gap-2">
        <button class="btn btn-primary btn-lg" type="submit"><i class="bi bi-check2-circle me-1"></i> <?= $project ? 'Save changes' : 'Add project' ?></button>
        <a class="btn btn-outline-secondary" href="<?= e(url('admin/projects.php')) ?>">Cancel</a>
      </div>
    </div>
  </div>
</form>

<?php admin_footer();
