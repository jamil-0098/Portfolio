<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

$counts = [
    'projects' => (int) db_val('SELECT COUNT(*) FROM projects'),
    'skills'   => (int) db_val('SELECT COUNT(*) FROM skills'),
    'timeline' => (int) db_val('SELECT COUNT(*) FROM timeline_items'),
    'unread'   => (int) db_val('SELECT COUNT(*) FROM messages WHERE is_read = 0'),
    'messages' => (int) db_val('SELECT COUNT(*) FROM messages'),
];
$recent = db_all('SELECT id, full_name, subject, is_read, created_at FROM messages ORDER BY created_at DESC, id DESC LIMIT 5');
$installerStillThere = is_file(ROOT_PATH . '/install.php');

admin_header('Dashboard', 'dashboard');
?>

<?php if ($installerStillThere): ?>
<div class="alert alert-danger d-flex gap-2 align-items-start" role="alert">
  <i class="bi bi-exclamation-triangle-fill"></i>
  <div><strong>Security:</strong> <code>install.php</code> is still on your server. Delete it now
  (it refuses to run again, but there is no reason to leave it there).</div>
</div>
<?php endif; ?>

<p class="text-muted">Welcome back, <strong><?= e($_SESSION['admin_name'] ?? 'admin') ?></strong>.</p>

<div class="row g-3 mb-4">
  <?php foreach ([
      ['Projects',          $counts['projects'], 'bi-folder2-open',   'projects.php', 'primary'],
      ['Skills',            $counts['skills'],   'bi-bar-chart-line', 'skills.php',   'success'],
      ['Timeline entries',  $counts['timeline'], 'bi-signpost-split', 'timeline.php', 'info'],
      ['Unread messages',   $counts['unread'],   'bi-envelope',       'messages.php', 'danger'],
  ] as [$label, $n, $icon, $link, $color]): ?>
  <div class="col-6 col-xl-3">
    <a href="<?= e(url('admin/' . $link)) ?>" class="card stat-card h-100 text-decoration-none text-body">
      <div class="card-body d-flex justify-content-between align-items-center">
        <div>
          <div class="stat-number"><?= $n ?></div>
          <div class="text-muted small mt-1"><?= e($label) ?></div>
        </div>
        <i class="bi <?= e($icon) ?> fs-2 text-<?= e($color) ?>"></i>
      </div>
    </a>
  </div>
  <?php endforeach; ?>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card h-100">
      <div class="card-header bg-white fw-bold d-flex justify-content-between">
        <span>Latest messages</span>
        <a href="<?= e(url('admin/messages.php')) ?>" class="small">View all (<?= $counts['messages'] ?>)</a>
      </div>
      <div class="list-group list-group-flush">
        <?php if (!$recent): ?>
        <div class="list-group-item text-muted">No messages yet. They appear here when someone uses your contact form.</div>
        <?php endif; ?>
        <?php foreach ($recent as $m): ?>
        <a class="list-group-item list-group-item-action<?= $m['is_read'] ? '' : ' msg-unread' ?>"
           href="<?= e(url('admin/messages.php?view=' . (int) $m['id'])) ?>">
          <div class="d-flex justify-content-between">
            <span><?= $m['is_read'] ? '' : '<i class="bi bi-circle-fill text-danger me-2" style="font-size:.5rem;vertical-align:middle"></i>' ?><?= e($m['full_name']) ?></span>
            <small class="text-muted"><?= e(date('M j, H:i', strtotime($m['created_at']))) ?></small>
          </div>
          <div class="text-muted small text-truncate"><?= e($m['subject']) ?></div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card h-100">
      <div class="card-header bg-white fw-bold">Quick actions</div>
      <div class="list-group list-group-flush">
        <a class="list-group-item list-group-item-action" href="<?= e(url('admin/project-form.php')) ?>"><i class="bi bi-plus-circle me-2 text-primary"></i>Add a project</a>
        <a class="list-group-item list-group-item-action" href="<?= e(url('admin/skills.php')) ?>"><i class="bi bi-plus-circle me-2 text-primary"></i>Add or edit skills</a>
        <a class="list-group-item list-group-item-action" href="<?= e(url('admin/settings.php')) ?>"><i class="bi bi-image me-2 text-primary"></i>Change profile photo &amp; hero text</a>
        <a class="list-group-item list-group-item-action" href="<?= e(url('admin/socials.php')) ?>"><i class="bi bi-share me-2 text-primary"></i>Update social links</a>
        <a class="list-group-item list-group-item-action" href="<?= e(url('admin/settings.php')) ?>#theme"><i class="bi bi-palette me-2 text-primary"></i>Change theme colour</a>
      </div>
    </div>
  </div>
</div>

<?php admin_footer();
