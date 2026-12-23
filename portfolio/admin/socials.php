<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

function platform_choices(): array
{
    $out = [];
    foreach (SOCIAL_PLATFORMS as $key => [$label]) {
        $out[$key] = $label;
    }
    return $out;
}

function clean_social(): array
{
    $err      = [];
    $platform = post('platform');
    $url      = post('url');

    if (!array_key_exists($platform, SOCIAL_PLATFORMS)) {
        $err[] = 'Please choose a platform.';
        $platform = 'website';
    }
    [$defaultLabel, $icon] = SOCIAL_PLATFORMS[$platform];
    $label = post('label') !== '' ? post('label') : $defaultLabel;

    if (str_len($label) > 60) {
        $err[] = 'The label is too long (max 60 characters).';
    }
    if (!valid_url($url, ['http', 'https', 'mailto', 'tel'])) {
        $err[] = 'The link must start with https://, mailto: or tel:';
    }
    return [$err, [$platform, $label, $url, $icon, post_bool('show_in_contact'), post_bool('show_in_footer')]];
}

if (is_post()) {
    require_csrf();
    $action = post('action');
    $id     = post_int('id');

    switch ($action) {
        case 'add':
            [$err, $v] = clean_social();
            if ($err) { flash('danger', $err[0]); break; }
            db_insert(
                'INSERT INTO social_links (platform, label, url, icon, show_in_contact, show_in_footer, sort_order) VALUES (?,?,?,?,?,?,?)',
                [...$v, next_sort_order('social_links')]
            );
            flash('success', 'Link added.');
            break;

        case 'update':
            [$err, $v] = clean_social();
            if ($err) { flash('danger', $err[0]); break; }
            db_exec(
                'UPDATE social_links SET platform=?, label=?, url=?, icon=?, show_in_contact=?, show_in_footer=?, is_active=? WHERE id=?',
                [...$v, post_bool('is_active'), $id]
            );
            flash('success', 'Link saved.');
            break;

        case 'delete':
            db_exec('DELETE FROM social_links WHERE id = ?', [$id]);
            flash('success', 'Link deleted.');
            break;

        case 'move_up':
        case 'move_down':
            move_item('social_links', $id, $action === 'move_up' ? 'up' : 'down');
            break;
    }
    redirect(url('admin/socials.php'));
}

$links = db_all('SELECT * FROM social_links ORDER BY sort_order, id');

admin_header('Social links', 'socials');
?>

<p class="text-muted">Icons appear in the contact card and/or the footer. Use a full link such as
<code>https://github.com/yourname</code>, or <code>mailto:you@example.com</code> for email.</p>

<div class="card mb-4">
  <div class="card-header bg-white fw-bold">Add a link</div>
  <div class="card-body">
    <form method="POST" class="row g-2 align-items-end">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="add">
      <div class="col-md-3">
        <label class="form-label small mb-1" for="new_platform">Platform</label>
        <select class="form-select" id="new_platform" name="platform"><?= select_options(platform_choices(), 'github') ?></select>
      </div>
      <div class="col-md-5">
        <label class="form-label small mb-1" for="new_url">Link</label>
        <input class="form-control" id="new_url" name="url" maxlength="255" placeholder="https://" required>
      </div>
      <div class="col-md-2">
        <label class="form-label small mb-1" for="new_label">Label (optional)</label>
        <input class="form-control" id="new_label" name="label" maxlength="60">
      </div>
      <div class="col-md-2 d-grid">
        <button class="btn btn-primary" type="submit"><i class="bi bi-plus-lg"></i> Add</button>
      </div>
      <div class="col-12 d-flex gap-4">
        <div class="form-check"><input class="form-check-input" type="checkbox" id="new_c" name="show_in_contact" value="1" checked><label class="form-check-label" for="new_c">Show in contact card</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" id="new_f" name="show_in_footer" value="1" checked><label class="form-check-label" for="new_f">Show in footer</label></div>
      </div>
    </form>
  </div>
</div>

<?php if (!$links): ?>
<div class="alert alert-info">No social links yet.</div>
<?php endif; ?>

<?php foreach ($links as $i => $l): $lid = (int) $l['id']; ?>
<div class="card mb-3">
  <div class="card-body">
    <form method="POST" class="row g-2 align-items-center row-form">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $lid ?>">
      <button type="submit" name="action" value="update" class="visually-hidden" tabindex="-1" aria-hidden="true">Save</button>
      <div class="col-lg-1 col-2 text-center fs-3 text-primary"><i class="bi <?= e($l['icon']) ?>"></i></div>
      <div class="col-lg-2 col-10">
        <select class="form-select" name="platform" aria-label="Platform"><?= select_options(platform_choices(), $l['platform']) ?></select>
      </div>
      <div class="col-lg-4">
        <input class="form-control" name="url" maxlength="255" value="<?= e($l['url']) ?>" aria-label="Link" required>
      </div>
      <div class="col-lg-2">
        <input class="form-control" name="label" maxlength="60" value="<?= e($l['label']) ?>" aria-label="Label">
      </div>
      <div class="col-lg-3 d-flex flex-wrap gap-3">
        <div class="form-check"><input class="form-check-input" type="checkbox" id="c_<?= $lid ?>" name="show_in_contact" value="1"<?= $l['show_in_contact'] ? ' checked' : '' ?>><label class="form-check-label small" for="c_<?= $lid ?>">Contact</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" id="f_<?= $lid ?>" name="show_in_footer" value="1"<?= $l['show_in_footer'] ? ' checked' : '' ?>><label class="form-check-label small" for="f_<?= $lid ?>">Footer</label></div>
        <div class="form-check"><input class="form-check-input" type="checkbox" id="a_<?= $lid ?>" name="is_active" value="1"<?= $l['is_active'] ? ' checked' : '' ?>><label class="form-check-label small" for="a_<?= $lid ?>">Visible</label></div>
      </div>
      <div class="col-12 text-end text-nowrap">
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_up" formnovalidate aria-label="Move up"<?= $i === 0 ? ' disabled' : '' ?>><i class="bi bi-arrow-up"></i></button>
        <button class="btn btn-sm btn-outline-secondary" name="action" value="move_down" formnovalidate aria-label="Move down"<?= $i === count($links) - 1 ? ' disabled' : '' ?>><i class="bi bi-arrow-down"></i></button>
        <button class="btn btn-sm btn-primary" name="action" value="update">Save</button>
        <button class="btn btn-sm btn-outline-danger" name="action" value="delete" formnovalidate data-confirm="Delete this link?" aria-label="Delete"><i class="bi bi-trash"></i></button>
      </div>
    </form>
  </div>
</div>
<?php endforeach; ?>

<?php admin_footer();
