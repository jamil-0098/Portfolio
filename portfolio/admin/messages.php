<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
require __DIR__ . '/partials/layout.php';

const MESSAGES_PER_PAGE = 15;

if (is_post()) {
    require_csrf();
    $id     = post_int('id');
    $action = post('action');
    $back   = url('admin/messages.php');

    switch ($action) {
        case 'mark_unread':
            db_exec('UPDATE messages SET is_read = 0 WHERE id = ?', [$id]);
            flash('success', 'Marked as unread.');
            break;
        case 'mark_read':
            db_exec('UPDATE messages SET is_read = 1 WHERE id = ?', [$id]);
            break;
        case 'delete':
            db_exec('DELETE FROM messages WHERE id = ?', [$id]);
            flash('success', 'Message deleted.');
            break;
        case 'mark_all_read':
            db_exec('UPDATE messages SET is_read = 1 WHERE is_read = 0');
            flash('success', 'All messages marked as read.');
            break;
    }
    redirect($back);
}

// ---- Single message view -------------------------------------------------
$viewId = (int) ($_GET['view'] ?? 0);
if ($viewId) {
    $msg = db_one('SELECT * FROM messages WHERE id = ?', [$viewId]);
    if (!$msg) {
        flash('danger', 'Message not found.');
        redirect(url('admin/messages.php'));
    }
    if (!$msg['is_read']) {
        db_exec('UPDATE messages SET is_read = 1 WHERE id = ?', [$viewId]);
    }
    $reply = 'mailto:' . $msg['email'] . '?subject=' . rawurlencode('Re: ' . $msg['subject']);

    admin_header('Message', 'messages');
    ?>
<a href="<?= e(url('admin/messages.php')) ?>" class="btn btn-link px-0 mb-3"><i class="bi bi-arrow-left"></i> Back to inbox</a>

<div class="card">
  <div class="card-header bg-white">
    <h2 class="h5 mb-1"><?= e($msg['subject']) ?></h2>
    <div class="text-muted small">
      From <strong><?= e($msg['full_name']) ?></strong> &lt;<a href="mailto:<?= e($msg['email']) ?>"><?= e($msg['email']) ?></a>&gt;
      · <?= e(date('M j, Y \a\t H:i', strtotime($msg['created_at']))) ?>
    </div>
  </div>
  <div class="card-body">
    <div class="message-body"><?= e($msg['message']) ?></div>
  </div>
  <div class="card-footer bg-white d-flex flex-wrap gap-2 justify-content-between align-items-center">
    <div class="text-muted small">IP: <?= e($msg['ip_address']) ?></div>
    <form method="POST" class="d-flex gap-2 m-0">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= (int) $msg['id'] ?>">
      <a class="btn btn-primary" href="<?= e($reply) ?>"><i class="bi bi-reply me-1"></i> Reply by email</a>
      <button class="btn btn-outline-secondary" name="action" value="mark_unread"><i class="bi bi-envelope me-1"></i> Mark unread</button>
      <button class="btn btn-outline-danger" name="action" value="delete" data-confirm="Delete this message permanently?"><i class="bi bi-trash me-1"></i> Delete</button>
    </form>
  </div>
</div>
<?php
    admin_footer();
    exit;
}

// ---- Inbox list -----------------------------------------------------------
$filter = ($_GET['filter'] ?? '') === 'unread' ? 'unread' : 'all';
$where  = $filter === 'unread' ? 'WHERE is_read = 0' : '';
$total  = (int) db_val("SELECT COUNT(*) FROM messages $where");
$pages  = max(1, (int) ceil($total / MESSAGES_PER_PAGE));
$page   = min(max(1, (int) ($_GET['page'] ?? 1)), $pages);
$offset = ($page - 1) * MESSAGES_PER_PAGE;

// LIMIT/OFFSET are integers we computed ourselves, so inlining them is safe.
$rows = db_all(
    "SELECT id, full_name, email, subject, is_read, created_at FROM messages $where
     ORDER BY created_at DESC, id DESC LIMIT " . MESSAGES_PER_PAGE . " OFFSET $offset"
);

admin_header('Messages', 'messages');
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <div class="btn-group" role="group" aria-label="Filter">
    <a class="btn btn-outline-primary btn-sm<?= $filter === 'all' ? ' active' : '' ?>" href="<?= e(url('admin/messages.php')) ?>">All</a>
    <a class="btn btn-outline-primary btn-sm<?= $filter === 'unread' ? ' active' : '' ?>" href="<?= e(url('admin/messages.php?filter=unread')) ?>">Unread</a>
  </div>
  <form method="POST" class="m-0">
    <?= csrf_field() ?>
    <button class="btn btn-outline-secondary btn-sm" name="action" value="mark_all_read"><i class="bi bi-check2-all me-1"></i> Mark all as read</button>
  </form>
</div>

<div class="card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead class="table-light"><tr><th>From</th><th>Subject</th><th class="d-none d-md-table-cell">Received</th><th class="text-end">Actions</th></tr></thead>
      <tbody>
<?php if (!$rows): ?>
        <tr><td colspan="4" class="text-center text-muted py-5">No messages here yet.</td></tr>
<?php endif; ?>
<?php foreach ($rows as $m): ?>
        <tr class="<?= $m['is_read'] ? '' : 'msg-unread' ?>">
          <td>
            <?php if (!$m['is_read']): ?><i class="bi bi-circle-fill text-danger me-1" style="font-size:.5rem;vertical-align:middle" title="Unread"></i><?php endif; ?>
            <?= e($m['full_name']) ?>
            <div class="text-muted small fw-normal"><?= e($m['email']) ?></div>
          </td>
          <td><a class="text-decoration-none" href="<?= e(url('admin/messages.php?view=' . (int) $m['id'])) ?>"><?= e($m['subject']) ?></a></td>
          <td class="d-none d-md-table-cell text-muted small fw-normal"><?= e(date('M j, Y H:i', strtotime($m['created_at']))) ?></td>
          <td class="text-end text-nowrap">
            <form method="POST" class="d-inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
              <a class="btn btn-sm btn-primary" href="<?= e(url('admin/messages.php?view=' . (int) $m['id'])) ?>"><i class="bi bi-eye"></i> Open</a>
              <button class="btn btn-sm btn-outline-danger" name="action" value="delete" data-confirm="Delete this message permanently?" aria-label="Delete"><i class="bi bi-trash"></i></button>
            </form>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<nav class="mt-3" aria-label="Pages">
  <ul class="pagination justify-content-center">
    <?php for ($p = 1; $p <= $pages; $p++): ?>
    <li class="page-item<?= $p === $page ? ' active' : '' ?>">
      <a class="page-link" href="<?= e(url('admin/messages.php?page=' . $p . ($filter === 'unread' ? '&filter=unread' : ''))) ?>"><?= $p ?></a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<?php admin_footer();
