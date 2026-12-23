<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

function clean_timeline(): array
{
    $err   = [];
    $title = post('title');
    $desc  = str_replace("\r", '', (string) ($_POST['description'] ?? ''));
    $date  = post('date_label');
    if ($title === '' || str_len($title) > 200) {
        $err[] = 'Title is required (max 200 characters).';
    }
    if (str_len($desc) > 2000) {
        $err[] = 'Description is too long (max 2000 characters).';
    }
    if (str_len($date) > 60) {
        $err[] = 'The date label is too long (max 60 characters).';
    }
    return [$err, [$title, trim($desc) !== '' ? trim($desc) : null, $date !== '' ? $date : null]];
}

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');

    switch ($action) {
        case 'add':
            [$err, $v] = clean_timeline();
            if ($err) { flash('danger', $err[0]); break; }
            db_insert('INSERT INTO timeline_items (title, description, date_label, sort_order) VALUES (?,?,?,?)', [...$v, next_sort_order('timeline_items')]);
            flash('success', 'Entry added.');
            break;

        case 'update':
            [$err, $v] = clean_timeline();
            if ($err) { flash('danger', $err[0]); break; }
            db_exec('UPDATE timeline_items SET title=?, description=?, date_label=?, is_active=? WHERE id=?', [...$v, post_bool('is_active'), $id]);
            flash('success', 'Entry saved.');
            break;

        case 'delete':
            db_exec('DELETE FROM timeline_items WHERE id = ?', [$id]);
            flash('success', 'Entry deleted.');
            break;

        case 'move_up':
        case 'move_down':
            move_item('timeline_items', $id, $action === 'move_up' ? 'up' : 'down');
            break;
    }
    redirect(url('admin/timeline.php'));
}

$items = db_all('SELECT * FROM timeline_items ORDER BY sort_order, id');

admin_header('Education & experience', 'timeline');
?>

<p class="text-muted">The vertical timeline under your skills. The date label (e.g. “2021 — Present”) is optional.</p>

<div class="card mb-4">
  <div class="card-header bg-white fw-bold">Add an entry</div>
  <div class="card-body">
    <form method="POST" class="row g-2">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="col-md-8">
        <label class="form-label small mb-1" for="new_title">Title</label>
        <input class="form-control" id="new_title" name="title" maxlength="200" placeholder="e.g. Junior Web Developer" required>
      </div>
      <div class="col-md-4">
        <label class="form-label small mb-1" for="new_date">Date label (optional)</label>
        <input class="form-control" id="new_date" name="date_label" maxlength="60" placeholder="2024 — Present">
      </div>
      <div class="col-12">
        <label class="form-label small mb-1" for="new_desc">Description</label>
        <textarea class="form-control" id="new_desc" name="description" rows="2" maxlength="2000"></textarea>
      </div>
      <div class="col-12">
        <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Add entry</button>
      </div>
    </form>
  </div>
</div>

<?php if (!$items): ?>
<div class="alert alert-info">No entries yet.</div>
<?php endif; ?>

<?php foreach ($items as $i => $t): $tid = (int) $t['id']; ?>
<div class="card mb-3">
  <div class="card-body">
    <form method="POST" class="row g-2 row-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $tid ?>">
      <button type="submit" name="action" value="update" class="visually-hidden" tabindex="-1" aria-hidden="true">Save</button>
      <div class="col-md-8">
        <label class="form-label small mb-1" for="t_title_<?= $tid ?>">Title</label>
        <input class="form-control fw-semibold" id="t_title_<?= $tid ?>" name="title" maxlength="200" value="<?= e($t['title']) ?>" required>
      </div>
      <div class="col-md-4">
        <label class="form-label small mb-1" for="t_date_<?= $tid ?>">Date label</label>
        <input class="form-control" id="t_date_<?= $tid ?>" name="date_label" maxlength="60" value="<?= e($t['date_label']) ?>">
      </div>
      <div class="col-12">
        <label class="form-label small mb-1" for="t_desc_<?= $tid ?>">Description</label>
        <textarea class="form-control" id="t_desc_<?= $tid ?>" name="description" rows="2" maxlength="2000"><?= e($t['description']) ?></textarea>
      </div>
      <div class="col-sm-4">
        <div class="form-check form-switch">
          <input class="form-check-input" type="checkbox" role="switch" id="t_active_<?= $tid ?>" name="is_active" value="1"<?= $t['is_active'] ? ' checked' : '' ?>>
          <label class="form-check-label" for="t_active_<?= $tid ?>">Visible</label>
        </div>
      </div>
      <div class="col-sm-8 text-sm-end text-nowrap">
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_up" formnovalidate aria-label="Move up"<?= $i === 0 ? ' disabled' : '' ?>><i class="bi bi-arrow-up"></i></button>
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_down" formnovalidate aria-label="Move down"<?= $i === count($items) - 1 ? ' disabled' : '' ?>><i class="bi bi-arrow-down"></i></button>
        <button class="btn btn-sm btn-primary" name="action" value="update">Save</button>
        <button class="btn btn-sm btn-outline-danger" name="action" value="delete" formnovalidate data-confirm="Delete this entry?" aria-label="Delete"><i class="bi bi-trash"></i></button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<?php admin_footer();
