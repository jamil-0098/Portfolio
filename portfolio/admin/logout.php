<?php
require __DIR__ . '/../includes/bootstrap.php';

// Logging out requires POST + CSRF so another site can't log you out with an <img> tag.
if (is_post() && csrf_valid()) {
    admin_logout();
    flash('success', 'You have been logged out.');
}
redirect(url('admin/login.php'));
