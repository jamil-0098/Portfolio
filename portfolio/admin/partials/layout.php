<?php
/**
 * Shared admin layout. Usage on each page:
 *   admin_header('Page title', 'nav-key');  ... page content ...  admin_footer();
 */

function admin_header(string $title, string $active = ''): void
{
    $unread = (int) db_val('SELECT COUNT(*) FROM messages WHERE is_read = 0');

    $nav = [
        'dashboard' => ['index.php',    'bi-speedometer2',  'Dashboard'],
        'projects'  => ['projects.php', 'bi-folder2-open',  'Projects'],
        'skills'    => ['skills.php',   'bi-bar-chart-line', 'Skills'],
        'timeline'  => ['timeline.php', 'bi-signpost-split', 'Education & experience'],
        'messages'  => ['messages.php', 'bi-envelope',      'Messages'],
        'socials'   => ['socials.php',  'bi-share',         'Social links'],
        'settings'  => ['settings.php', 'bi-sliders',       'Site settings'],
        'account'   => ['account.php',  'bi-person-gear',   'My account'],
    ];
    ?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($title) ?> · Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= e(url('assets/css/admin.css')) ?>">
</head>
<body class="admin-body">

<nav class="navbar navbar-dark bg-dark sticky-top">
  <div class="container-fluid">
    <div class="d-flex align-items-center">
      <button class="navbar-toggler d-lg-none me-2" type="button" data-bs-toggle="offcanvas"
              data-bs-target="#adminSidebar" aria-controls="adminSidebar" aria-label="Open menu">
        <span class="navbar-toggler-icon"></span>
      </button>
      <a class="navbar-brand fw-bold" href="<?= e(url('admin/index.php')) ?>">
        <i class="bi bi-layout-text-window-reverse me-1"></i> Portfolio Admin
      </a>
    </div>
    <div class="d-flex align-items-center gap-2">
      <a class="btn btn-outline-light btn-sm" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">
        <i class="bi bi-box-arrow-up-right me-1"></i><span class="d-none d-sm-inline">View site</span>
      </a>
      <form method="POST" action="<?= e(url('admin/logout.php')) ?>" class="m-0">
        <?= csrf_field() ?>
        <button class="btn btn-light btn-sm" type="submit">
          <i class="bi bi-box-arrow-right me-1"></i><span class="d-none d-sm-inline">Log out</span>
        </button>
      </form>
    </div>
  </div>
</nav>

<div class="container-fluid">
  <div class="row">
    <div class="col-lg-3 col-xl-2 p-0 admin-sidebar-col">
      <div class="offcanvas-lg offcanvas-start admin-sidebar" tabindex="-1" id="adminSidebar" aria-labelledby="adminSidebarLabel">
        <div class="offcanvas-header">
          <h5 class="offcanvas-title" id="adminSidebarLabel">Menu</h5>
          <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#adminSidebar" aria-label="Close"></button>
        </div>
        <div class="offcanvas-body p-0">
          <nav class="nav flex-column w-100 py-lg-3">
<?php foreach ($nav as $key => [$file, $icon, $label]): ?>
            <a class="nav-link admin-nav-link<?= $key === $active ? ' active' : '' ?>" href="<?= e(url('admin/' . $file)) ?>">
              <i class="bi <?= e($icon) ?> me-2"></i><?= e($label) ?>
              <?php if ($key === 'messages' && $unread > 0): ?>
              <span class="badge text-bg-danger rounded-pill ms-1"><?= $unread ?></span>
              <?php endif; ?>
            </a>
<?php endforeach; ?>
          </nav>
        </div>
      </div>
    </div>

    <main class="col-lg-9 col-xl-10 py-4 px-3 px-lg-4 admin-main">
      <h1 class="h3 fw-bold mb-4"><?= e($title) ?></h1>
      <?= render_flash() ?>
<?php
}

function admin_footer(): void
{
    ?>
    </main>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= e(url('assets/js/admin.js')) ?>"></script>
</body>
</html>
<?php
}

/** <option> list helper for <select>. */
function select_options(array $choices, string $selected): string
{
    $out = '';
    foreach ($choices as $value => $label) {
        $label = is_array($label) ? $label[0] : $label;
        $out  .= '<option value="' . e($value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $out;
}
