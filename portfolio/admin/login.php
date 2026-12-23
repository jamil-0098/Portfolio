<?php
require __DIR__ . '/../includes/bootstrap.php';

if (is_admin()) {
    redirect(url('admin/index.php'));
}

$error = '';
$username = '';

if (is_post()) {
    require_csrf();
    $username = post('username');
    $password = (string) ($_POST['password'] ?? '');

    if (login_blocked()) {
        $error = 'Too many failed attempts. Please wait ' . LOGIN_BLOCK_MINUTES . ' minutes and try again.';
    } elseif (attempt_login($username, $password)) {
        redirect(url('admin/index.php'));
    } else {
        $error = 'Incorrect username or password.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin login</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="container py-5" style="max-width: 420px;">
  <div class="text-center mb-4">
    <i class="bi bi-shield-lock fs-1 text-primary"></i>
    <h1 class="h4 fw-bold mt-2">Admin login</h1>
  </div>

  <?= render_flash() ?>
  <?php if ($error !== ''): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" class="card card-body p-4">
    <?= csrf_field() ?>
    <div class="mb-3">
      <label class="form-label" for="username">Username</label>
      <input class="form-control" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" autofocus required>
    </div>
    <div class="mb-4">
      <label class="form-label" for="password">Password</label>
      <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn-primary w-100" type="submit">Log in</button>
  </form>

  <p class="text-center mt-3"><a class="text-muted small" href="<?= e(url('index.php')) ?>">&larr; Back to the site</a></p>
</div>
</body>
</html>
