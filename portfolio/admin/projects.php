<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

if (is_post()) {
    require_csrf();
    $id     = post_int('id');
    $action = post('action');

    switch ($action) {
        case 'move_up':
        case 'move_down':
            move_item('projects', $id, $action === 'move_up' ? 'up' : 'down');
            break;

        case 'toggle':
            db_exec('UPDATE projects SET is_active = 1 - is_active WHERE id = ?', [$id]);
            flash('success', 'Visibility updated.');
            break;

        case 'delete':
            $row = db_one('SELECT image FROM projects WHERE id = ?', [$id]);
            if ($row) {
                db_exec('DELETE FROM projects WHERE id = ?', [$id]);
                delete_upload($row['image']);
                flash('success', 'Project deleted.');
            }
            break;
    }
    redirect(url('admin/projects.php'));
}

$projects = db_all('SELECT * FROM projects ORDER BY sort_order, id');

admin_header('Projects', 'projects');
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <p class="text-muted mb-0">Shown on the site in this order. Hidden projects stay saved but are not public.</p>
  <a href="<?= e(url('admin/project-form.php')) ?>" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add project</a>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr><th style="width:90px">Image</th><th>Project</th><th class="d-none d-md-table-cell">Links</th><th>Status</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
<?php if (!$projects): ?>
        <tr><td colspan="5" class="text-center text-muted py-5">No projects yet. Click “Add project” to create your first one.</td></tr>
<?php endif; ?>
<?php foreach ($projects as $i => $p): ?>
        <tr>
          <td>
            <?php if ($p['image']): ?>
            <img class="thumb" src="<?= e(media_url($p['image'])) ?>" alt="">
            <?php else: ?>
            <div class="thumb d-flex align-items-center justify-content-center text-muted"><i class="bi bi-image"></i></div>
            <?php endif; ?>
          </td>
          <td>
            <div class="fw-semibold"><?= e($p['title']) ?></div>
            <div class="small">
              <?php foreach (parse_tags($p['tags']) as [$tn, $tc]): ?>
              <span class="badge text-bg-<?= e($tc) ?>"><?= e($tn) ?></span>
              <?php endforeach; ?>
            </div>
          </td>
          <td class="d-none d-md-table-cell small">
            <?= $p['live_url'] ? '<i class="bi bi-check-circle text-success"></i> Live demo<br>' : '<span class="text-muted"><i class="bi bi-dash-circle"></i> Live demo</span><br>' ?>
            <?= $p['github_url'] ? '<i class="bi bi-check-circle text-success"></i> GitHub' : '<span class="text-muted"><i class="bi bi-dash-circle"></i> GitHub</span>' ?>
          </td>
          <td>
            <?= $p['is_active'] ? '<span class="badge text-bg-success">Visible</span>' : '<span class="badge text-bg-secondary">Hidden</span>' ?>
          </td>
          <td class="text-end text-nowrap">
            <form method="POST" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
              <button class="btn btn-sm btn-outline-secondary" name="action" value="move_up" title="Move up" aria-label="Move up"<?= $i === 0 ? ' disabled' : '' ?>><i class="bi bi-arrow-up"></i></button>
              <button class="btn btn-sm btn-outline-secondary" name="action" value="move_down" title="Move down" aria-label="Move down"<?= $i === count($projects) - 1 ? ' disabled' : '' ?>><i class="bi bi-arrow-down"></i></button>
              <button class="btn btn-sm btn-outline-secondary" name="action" value="toggle" title="Show / hide" aria-label="Show or hide"><i class="bi <?= $p['is_active'] ? 'bi-eye-slash' : 'bi-eye' ?>"></i></button>
              <a class="btn btn-sm btn-primary" href="<?= e(url('admin/project-form.php?id=' . (int) $p['id'])) ?>"><i class="bi bi-pencil"></i> Edit</a>
              <button class="btn btn-sm btn-outline-danger" name="action" value="delete" data-confirm="Delete “<?= e($p['title']) ?>” permanently?" aria-label="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php admin_footer();
