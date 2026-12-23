<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

$adminId = (int) $_SESSION['admin_id'];
$admin   = db_one('SELECT id, username, last_login FROM admins WHERE id = ?', [$adminId]);
if (!$admin) {
    admin_logout();
    redirect(url('admin/login.php'));
}

$errors = [];

if (is_post()) {
    require_csrf();

    $current  = (string) ($_POST['current_password'] ?? '');
    $username = post('username');
    $new      = (string) ($_POST['new_password'] ?? '');
    $new2     = (string) ($_POST['new_password2'] ?? '');

    $row = db_one('SELECT password_hash FROM admins WHERE id = ?', [$adminId]);
    if (!$row || !password_verify($current, $row['password_hash'])) {
        $errors[] = 'Your current password is incorrect.';
    }
    if (!preg_match('/^[A-Za-z0-9_.\-]{3,60}$/', $username)) {
        $errors[] = 'Username must be 3–60 characters (letters, numbers, . _ -).';
    } elseif (db_one('SELECT id FROM admins WHERE username = ? AND id <> ?', [$username, $adminId])) {
        $errors[] = 'That username is already taken.';
    }
    if ($new !== '') {
        if (strlen($new) < 8) {
            $errors[] = 'The new password must be at least 8 characters.';
        }
        if ($new !== $new2) {
            $errors[] = 'The new passwords do not match.';
        }
    }

    if (!$errors) {
        if ($new !== '') {
            db_exec('UPDATE admins SET username = ?, password_hash = ? WHERE id = ?', [$username, password_hash($new, PASSWORD_DEFAULT), $adminId]);
        } else {
            db_exec('UPDATE admins SET username = ? WHERE id = ?', [$username, $adminId]);
        }
        session_regenerate_id(true);
        $_SESSION['admin_name'] = $username;
        flash('success', $new !== '' ? 'Username and password updated.' : 'Username updated.');
        redirect(url('admin/account.php'));
    }
    $admin['username'] = $username;
}

admin_header('My account', 'account');
?>

<?php foreach ($errors as $err): ?>
<div class="alert alert-danger"><?= e($err) ?></div>
<?php endforeach; ?>

<div class="row">
  <div class="col-lg-6">
    <form method="POST" class="card card-body" autocomplete="off">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="username">Username</label>
        <input class="form-control" id="username" name="username" value="<?= e($admin['username']) ?>" autocomplete="username" required>
      </div>
      <hr>
      <div class="mb-3">
        <label class="form-label" for="new_password">New password <span class="text-muted fw-normal">(leave empty to keep the current one)</span></label>
        <input class="form-control" type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password">
        <div class="form-text">At least 8 characters. A long passphrase is best.</div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="new_password2">Repeat new password</label>
        <input class="form-control" type="password" id="new_password2" name="new_password2" minlength="8" autocomplete="new-password">
      </div>
      <hr>
      <div class="mb-4">
        <label class="form-label" for="current_password">Current password <span class="text-danger">*</span></label>
        <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        <div class="form-text">Required to confirm any change.</div>
      </div>
      <button class="btn btn-primary" type="submit"><i class="bi bi-check2-circle me-1"></i> Save changes</button>
    </form>
    <?php if ($admin['last_login']): ?>
    <p class="text-muted small mt-3">Last login: <?= e(date('M j, Y H:i', strtotime($admin['last_login']))) ?></p>
    <?php endif; ?>
  </div>
</div>

<?php admin_footer();
