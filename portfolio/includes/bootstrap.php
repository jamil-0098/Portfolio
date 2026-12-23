<?php
/**
 * Bootstrap: loaded first by every public and admin page.
 * Sets up paths, helpers, database access, session and security headers.
 */

define('ROOT_PATH', dirname(__DIR__));
define('LOCK_FILE', ROOT_PATH . '/config/installed.lock');

// Base URL path (works in the web root or inside a sub-folder such as /portfolio/).
$__dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
if (substr($__dir, -6) === '/admin') {
    $__dir = substr($__dir, 0, -6);
}
define('BASE_URL', $__dir . '/');
unset($__dir);

require ROOT_PATH . '/includes/functions.php';

error_reporting(E_ALL);
ini_set('display_errors', config('debug', false) ? '1' : '0');
ini_set('log_errors', '1');

require ROOT_PATH . '/includes/db.php';
require ROOT_PATH . '/includes/auth.php';

start_secure_session();
send_security_headers();

// First run: send the visitor to the installer.
if (!is_file(LOCK_FILE) && basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'install.php') {
    redirect(url('install.php'));
}
