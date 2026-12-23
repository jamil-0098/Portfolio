<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

/** Validate a category/skill POST; returns [errors, cleaned values]. */
function clean_category(): array
{
    $err   = [];
    $name  = post('name');
    $icon  = post('icon');
    $color = post('bar_color');
    if ($name === '' || str_len($name) > 100) {
        $err[] = 'Category name is required (max 100 characters).';
    }
    if (!array_key_exists($icon, ICON_CHOICES)) {
        $icon = 'bi-code-slash';
    }
    if (!array_key_exists($color, COLOR_CHOICES)) {
        $color = 'primary';
    }
    return [$err, [$name, $icon, $color]];
}

function clean_skill(): array
{
    $err  = [];
    $name = post('name');
    $pct  = filter_var($_POST['percent'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 100]]);
    if ($name === '' || str_len($name) > 100) {
        $err[] = 'Skill name is required (max 100 characters).';
    }
    if ($pct === false) {
        $err[] = 'Skill level must be a number between 0 and 100.';
    }
    return [$err, [$name, (int) $pct]];
}

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');

    switch ($action) {
        case 'add_category':
            [$err, $v] = clean_category();
            if ($err) { flash('danger', $err[0]); break; }
            db_insert('INSERT INTO skill_categories (name, icon, bar_color, sort_order) VALUES (?,?,?,?)', [...$v, next_sort_order('skill_categories')]);
            flash('success', 'Category added. Now add some skills to it.');
            break;

        case 'update_category':
            [$err, $v] = clean_category();
            if ($err) { flash('danger', $err[0]); break; }
            db_exec('UPDATE skill_categories SET name=?, icon=?, bar_color=?, is_active=? WHERE id=?', [...$v, post_bool('is_active'), $id]);
            flash('success', 'Category saved.');
            break;

        case 'delete_category':
            db_exec('DELETE FROM skill_categories WHERE id = ?', [$id]); // skills are removed by the FK cascade
            flash('success', 'Category and its skills deleted.');
            break;

        case 'move_category_up':
        case 'move_category_down':
            move_item('skill_categories', $id, $action === 'move_category_up' ? 'up' : 'down');
            break;

        case 'add_skill':
            $catId = post_int('category_id');
            if (!db_one('SELECT id FROM skill_categories WHERE id = ?', [$catId])) {
                flash('danger', 'That category does not exist.');
                break;
            }
            [$err, $v] = clean_skill();
            if ($err) { flash('danger', $err[0]); break; }
            db_insert('INSERT INTO skills (category_id, name, percent, sort_order) VALUES (?,?,?,?)', [$catId, ...$v, next_sort_order('skills', $catId)]);
            flash('success', 'Skill added.');
            break;

        case 'update_skill':
            [$err, $v] = clean_skill();
            if ($err) { flash('danger', $err[0]); break; }
            db_exec('UPDATE skills SET name=?, percent=? WHERE id=?', [...$v, $id]);
            flash('success', 'Skill saved.');
            break;

        case 'delete_skill':
            db_exec('DELETE FROM skills WHERE id = ?', [$id]);
            flash('success', 'Skill deleted.');
            break;

        case 'move_skill_up':
        case 'move_skill_down':
            move_item('skills', $id, $action === 'move_skill_up' ? 'up' : 'down', 'category_id');
            break;
    }
    redirect(url('admin/skills.php'));
}

$categories = db_all('SELECT * FROM skill_categories ORDER BY sort_order, id');
$byCat = [];
foreach (db_all('SELECT * FROM skills ORDER BY sort_order, id') as $s) {
    $byCat[$s['category_id']][] = $s;
}

admin_header('Skills', 'skills');
?>

<p class="text-muted">Each category becomes a column on your site. Drag-free ordering: use the arrows.</p>

<!-- Add category -->
<div class="card mb-4">
  <div class="card-header bg-white fw-bold">Add a category</div>
  <div class="card-body">
    <form method="POST" class="row g-2 align-items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_category">
      <div class="col-md-4">
        <label class="form-label small mb-1" for="new_cat_name">Name</label>
        <input class="form-control" id="new_cat_name" name="name" maxlength="100" placeholder="e.g. Tools &amp; Platforms" required>
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1" for="new_cat_icon">Icon</label>
        <select class="form-select" id="new_cat_icon" name="icon"><?= select_options(ICON_CHOICES, 'bi-code-slash') ?></select>
      </div>
      <div class="col-md-3">
        <label class="form-label small mb-1" for="new_cat_color">Bar colour</label>
        <select class="form-select" id="new_cat_color" name="bar_color"><?= select_options(COLOR_CHOICES, 'primary') ?></select>
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Add</button>
      </div>
    </form>
  </div>
</div>

<?php if (!$categories): ?>
<div class="alert alert-info">No categories yet. Add one above to start adding skills.</div>
<?php endif; ?>

<?php foreach ($categories as $ci => $cat): $skills = $byCat[$cat['id']] ?? []; ?>
<div class="card mb-4">
  <div class="card-header bg-white">
    <form method="POST" class="row g-2 align-items-center row-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
      <!-- Default button for the Enter key (otherwise the first button, "move up", would fire) -->
      <button type="submit" name="action" value="update_category" class="visually-hidden" tabindex="-1" aria-hidden="true">Save</button>
      <div class="col-lg-3 col-md-6">
        <input class="form-control fw-semibold" name="name" maxlength="100" value="<?= e($cat['name']) ?>" aria-label="Category name" required>
      </div>
      <div class="col-lg-2 col-md-3 col-6">
        <select class="form-select" name="icon" aria-label="Icon"><?= select_options(ICON_CHOICES, $cat['icon']) ?></select>
      </div>
      <div class="col-lg-2 col-md-3 col-6">
        <select class="form-select" name="bar_color" aria-label="Bar colour"><?= select_options(COLOR_CHOICES, $cat['bar_color']) ?></select>
      </div>
      <div class="col-lg-2 col-6">
        <div class="form-check form-switch m-0">
          <input class="form-check-input" type="checkbox" role="switch" id="cat_active_<?= (int) $cat['id'] ?>" name="is_active" value="1"<?= $cat['is_active'] ? ' checked' : '' ?>>
          <label class="form-check-label small" for="cat_active_<?= (int) $cat['id'] ?>">Visible</label>
        </div>
      </div>
      <div class="col-lg-3 col-6 text-end text-nowrap">
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_category_up" formnovalidate aria-label="Move category up"<?= $ci === 0 ? ' disabled' : '' ?>><i class="bi bi-arrow-up"></i></button>
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_category_down" formnovalidate aria-label="Move category down"<?= $ci === count($categories) - 1 ? ' disabled' : '' ?>><i class="bi bi-arrow-down"></i></button>
        <button class="btn btn-sm btn-primary" name="action" value="update_category">Save</button>
        <button class="btn btn-sm btn-outline-danger" name="action" value="delete_category" formnovalidate
                data-confirm="Delete the category “<?= e($cat['name']) ?>” and ALL its skills?" aria-label="Delete category"><i class="bi bi-trash"></i></button>
      </div>
    </form>
  </div>

  <div class="card-body">
<?php if (!$skills): ?>
    <p class="text-muted mb-3">No skills in this category yet.</p>
<?php endif; ?>
<?php foreach ($skills as $si => $s): ?>
    <form method="POST" class="row g-2 align-items-center mb-2 row-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
      <button type="submit" name="action" value="update_skill" class="visually-hidden" tabindex="-1" aria-hidden="true">Save</button>
      <div class="col-lg-4 col-md-5">
        <input class="form-control" name="name" maxlength="100" value="<?= e($s['name']) ?>" aria-label="Skill name" required>
      </div>
      <div class="col-lg-4 col-md-7">
        <div class="d-flex align-items-center gap-2">
          <input type="range" class="form-range flex-grow-1" name="percent" min="0" max="100" step="5"
                 value="<?= (int) $s['percent'] ?>" data-output="#pct_<?= (int) $s['id'] ?>" aria-label="Skill level">
          <span class="small text-muted text-end" style="width:3rem" id="pct_<?= (int) $s['id'] ?>"><?= (int) $s['percent'] ?>%</span>
        </div>
      </div>
      <div class="col-lg-4 text-lg-end text-nowrap">
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_skill_up" formnovalidate aria-label="Move skill up"<?= $si === 0 ? ' disabled' : '' ?>><i class="bi bi-arrow-up"></i></button>
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_skill_down" formnovalidate aria-label="Move skill down"<?= $si === count($skills) - 1 ? ' disabled' : '' ?>><i class="bi bi-arrow-down"></i></button>
        <button class="btn btn-sm btn-primary" name="action" value="update_skill">Save</button>
        <button class="btn btn-sm btn-outline-danger" name="action" value="delete_skill" formnovalidate data-confirm="Delete the skill “<?= e($s['name']) ?>”?" aria-label="Delete skill"><i class="bi bi-trash"></i></button>
      </div>
    </form>
<?php endforeach; ?>

    <hr>
    <form method="POST" class="row g-2 align-items-center row-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add_skill">
      <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
      <div class="col-lg-4 col-md-5">
        <input class="form-control" name="name" maxlength="100" placeholder="New skill name" aria-label="New skill name" required>
      </div>
      <div class="col-lg-4 col-md-7">
        <div class="d-flex align-items-center gap-2">
          <input type="range" class="form-range flex-grow-1" name="percent" min="0" max="100" step="5" value="75"
                 data-output="#newpct_<?= (int) $cat['id'] ?>" aria-label="Skill level">
          <span class="small text-muted text-end" style="width:3rem" id="newpct_<?= (int) $cat['id'] ?>">75%</span>
        </div>
      </div>
      <div class="col-lg-4 text-lg-end">
        <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-plus-lg"></i> Add skill</button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<?php admin_footer();
