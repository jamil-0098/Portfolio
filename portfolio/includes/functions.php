<?php
/**
 * General helpers shared by the public site and the admin panel.
 * Requires PHP 8.1+.
 */

// --------------------------------------------------------------------------
// Whitelists (anything stored in the DB that ends up in a CSS class is checked
// against these lists, so admin input can never inject arbitrary markup)
// --------------------------------------------------------------------------

const COLOR_CHOICES = [
    'primary'   => 'Blue (primary)',
    'success'   => 'Green',
    'info'      => 'Cyan',
    'warning'   => 'Yellow',
    'danger'    => 'Red',
    'secondary' => 'Grey',
    'dark'      => 'Black',
];

const ICON_CHOICES = [
    'bi-phone'      => 'Phone / Mobile',
    'bi-server'     => 'Server / Backend',
    'bi-code-slash' => 'Code',
    'bi-database'   => 'Database',
    'bi-cpu'        => 'CPU / Hardware',
    'bi-tools'      => 'Tools',
    'bi-palette'    => 'Design',
    'bi-graph-up'   => 'Data / Analytics',
    'bi-cloud'      => 'Cloud',
    'bi-globe'      => 'Web',
    'bi-braces'     => 'Braces',
    'bi-terminal'   => 'Terminal',
    'bi-laptop'     => 'Laptop',
    'bi-gear'       => 'Gear',
    'bi-search'     => 'SEO / Search',
    'bi-robot'      => 'AI / Machine learning',
];

/** platform key => [label, bootstrap-icon class] */
const SOCIAL_PLATFORMS = [
    'github'        => ['GitHub',         'bi-github'],
    'linkedin'      => ['LinkedIn',       'bi-linkedin'],
    'twitter'       => ['X / Twitter',    'bi-twitter-x'],
    'facebook'      => ['Facebook',       'bi-facebook'],
    'instagram'     => ['Instagram',      'bi-instagram'],
    'youtube'       => ['YouTube',        'bi-youtube'],
    'telegram'      => ['Telegram',       'bi-telegram'],
    'whatsapp'      => ['WhatsApp',       'bi-whatsapp'],
    'discord'       => ['Discord',        'bi-discord'],
    'stackoverflow' => ['Stack Overflow', 'bi-stack-overflow'],
    'medium'        => ['Medium',         'bi-medium'],
    'behance'       => ['Behance',        'bi-behance'],
    'dribbble'      => ['Dribbble',       'bi-dribbble'],
    'codepen'       => ['CodePen',        'bi-codepen'],
    'email'         => ['Email',          'bi-envelope'],
    'website'       => ['Website',        'bi-globe'],
];

// --------------------------------------------------------------------------
// Config, URLs, output
// --------------------------------------------------------------------------

function config(string $key, $default = null)
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = is_file(ROOT_PATH . '/config/config.php') ? (require ROOT_PATH . '/config/config.php') : [];
    }
    return array_key_exists($key, $cfg) ? $cfg[$key] : $default;
}

/** Escape for HTML output. Use on EVERY dynamic value you print. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape and keep line breaks. */
function e_nl2br($value): string
{
    return nl2br(e($value), false);
}

/** Absolute-path URL inside the app, e.g. url('admin/login.php'). */
function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

/** URL for a stored image: external http(s) URLs pass through, local paths are prefixed. */
function media_url(?string $path): string
{
    $path = (string) $path;
    if ($path === '') {
        return '';
    }
    return preg_match('#^https?://#i', $path) ? $path : url($path);
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Trimmed POST string (never an array). */
function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function post_int(string $key, int $default = 0): int
{
    return filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT) !== false
        ? (int) $_POST[$key] : $default;
}

function post_bool(string $key): int
{
    return !empty($_POST[$key]) ? 1 : 0;
}

function str_len(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header(
        "Content-Security-Policy: default-src 'self'; " .
        "script-src 'self' https://cdn.jsdelivr.net; " .
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; " .
        "font-src 'self' https://cdn.jsdelivr.net; " .
        "img-src 'self' data: https:; " .
        "connect-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'self'"
    );
}

// --------------------------------------------------------------------------
// CSRF + flash messages
// --------------------------------------------------------------------------

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent);
}

/** Stop the request if the CSRF token is missing or wrong. */
function require_csrf(): void
{
    if (!csrf_valid()) {
        http_response_code(419);
        exit('Your session expired or the form was invalid. Go back, refresh the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function render_flash(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $type = in_array($f['type'], ['success', 'danger', 'warning', 'info'], true) ? $f['type'] : 'info';
        $out .= '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
              . e($f['message'])
              . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/** Re-fill a public form after a server-side validation failure (non-JS fallback). */
function old(string $key): string
{
    return (string) ($_SESSION['old'][$key] ?? '');
}

// --------------------------------------------------------------------------
// Validation helpers
// --------------------------------------------------------------------------

function valid_url(string $u, array $schemes = ['http', 'https']): bool
{
    $u = trim($u);
    if ($u === '' || strlen($u) > 255 || preg_match('/[\x00-\x20]/', $u)) {
        return false;
    }
    $parts = parse_url($u);
    if ($parts === false || empty($parts['scheme'])) {
        return false;
    }
    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, $schemes, true)) {
        return false;
    }
    if (in_array($scheme, ['http', 'https'], true) && empty($parts['host'])) {
        return false;
    }
    return true;
}

function valid_hex_color(string $c): bool
{
    return (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $c);
}

/**
 * Parse the "Name|colour" tag lines of a project into [[name, colour], …].
 * Unknown colours fall back to "secondary".
 */
function parse_tags(?string $text): array
{
    $tags = [];
    foreach (preg_split('/\R/', (string) $text) as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }
        $bits  = explode('|', $line, 2);
        $name  = trim($bits[0]);
        $color = trim($bits[1] ?? 'secondary');
        if ($name === '') {
            continue;
        }
        $tags[] = [$name, array_key_exists($color, COLOR_CHOICES) ? $color : 'secondary'];
    }
    return $tags;
}

// --------------------------------------------------------------------------
// Image uploads
// --------------------------------------------------------------------------

/**
 * Validate and store an uploaded image. Returns 'uploads/<random>.<ext>' or
 * null when no file was chosen. Throws RuntimeException with a readable message.
 */
function upload_image(string $field): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $f = $_FILES[$field];

    if (is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The image could not be uploaded (it may be larger than the server allows).');
    }
    if ($f['size'] > 3 * 1024 * 1024) {
        throw new RuntimeException('The image must be 3 MB or smaller.');
    }
    if (!is_uploaded_file($f['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext  = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'][$mime] ?? null;
    if ($ext === null || @getimagesize($f['tmp_name']) === false) {
        throw new RuntimeException('Only JPG, PNG, WebP or GIF images are allowed.');
    }

    $dir = ROOT_PATH . '/uploads';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        throw new RuntimeException('The uploads folder could not be created.');
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('The uploads folder is not writable. Check its permissions.');
    }
    return 'uploads/' . $name;
}

/** Delete a file we generated ourselves. Seeded/manual files are never touched. */
function delete_upload(?string $path): void
{
    if ($path && preg_match('#^uploads/[a-f0-9]{20}\.(jpg|png|webp|gif)$#', $path)) {
        $full = ROOT_PATH . '/' . $path;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

/**
 * Work out the new image value from a form: uploaded file > pasted URL >
 * "remove" checkbox > keep current. Throws RuntimeException on bad input.
 */
function resolve_image_input(?string $current, string $fileKey = 'image', string $urlKey = 'image_url', string $removeKey = 'remove_image'): ?string
{
    $uploaded = upload_image($fileKey);
    if ($uploaded !== null) {
        return $uploaded;
    }
    // An explicit "remove" wins over a URL box that was pre-filled with the current image.
    if (!empty($_POST[$removeKey])) {
        return null;
    }
    $url = post($urlKey);
    if ($url !== '') {
        if (!valid_url($url)) {
            throw new RuntimeException('The image URL must start with http:// or https://');
        }
        return $url;
    }
    return $current;
}

// --------------------------------------------------------------------------
// Ordering (move an item up/down inside its list)
// --------------------------------------------------------------------------

function move_item(string $table, int $id, string $direction, ?string $scopeColumn = null): void
{
    if (!in_array($table, ['projects', 'skill_categories', 'skills', 'timeline_items', 'social_links'], true)) {
        return;
    }
    $row = db_one("SELECT * FROM `$table` WHERE id = ?", [$id]);
    if (!$row) {
        return;
    }
    $where  = '';
    $params = [];
    if ($scopeColumn === 'category_id') {
        $where  = 'WHERE category_id = ?';
        $params = [$row['category_id']];
    }
    $ids = array_map('intval', array_column(db_all("SELECT id FROM `$table` $where ORDER BY sort_order, id", $params), 'id'));
    $pos = array_search($id, $ids, true);
    $swap = $direction === 'up' ? $pos - 1 : $pos + 1;
    if ($pos === false || !isset($ids[$swap])) {
        return;
    }
    [$ids[$pos], $ids[$swap]] = [$ids[$swap], $ids[$pos]];

    db()->beginTransaction();
    foreach ($ids as $i => $itemId) {
        db_exec("UPDATE `$table` SET sort_order = ? WHERE id = ?", [($i + 1) * 10, $itemId]);
    }
    db()->commit();
}

function next_sort_order(string $table, ?int $categoryId = null): int
{
    if (!in_array($table, ['projects', 'skill_categories', 'skills', 'timeline_items', 'social_links'], true)) {
        return 10;
    }
    $max = $categoryId !== null
        ? db_val("SELECT MAX(sort_order) FROM `$table` WHERE category_id = ?", [$categoryId])
        : db_val("SELECT MAX(sort_order) FROM `$table`");
    return ((int) $max) + 10;
}

// --------------------------------------------------------------------------
// Public-site helpers
// --------------------------------------------------------------------------

function skills_visible(): bool
{
    static $v = null;
    if ($v === null) {
        $v = setting_on('show_skills', true) && (int) db_val(
            'SELECT COUNT(*) FROM skills s JOIN skill_categories c ON c.id = s.category_id WHERE c.is_active = 1'
        ) > 0;
    }
    return $v;
}

function timeline_visible(): bool
{
    static $v = null;
    if ($v === null) {
        $v = setting_on('show_timeline', true)
            && (int) db_val('SELECT COUNT(*) FROM timeline_items WHERE is_active = 1') > 0;
    }
    return $v;
}

/** Should this landing-page section (and its nav link) be shown? */
function section_visible(string $name): bool
{
    switch ($name) {
        case 'projects':
            static $p = null;
            return $p ??= setting_on('show_projects', true)
                && (int) db_val('SELECT COUNT(*) FROM projects WHERE is_active = 1') > 0;
        case 'skills':
            return skills_visible() || timeline_visible();
        case 'contact':
            return setting_on('show_contact', true);
        default:
            return true;
    }
}

function footer_text(): string
{
    return str_replace('{year}', date('Y'), setting('footer_text', '© {year} ' . setting('site_name')));
}

// --- Theme colour -----------------------------------------------------------

function hex_to_rgb(string $hex): array
{
    $hex = ltrim($hex, '#');
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}

/** Darken (negative) or lighten (positive) a #rrggbb colour by a fraction. */
function shade_hex(string $hex, float $amount): string
{
    $rgb = hex_to_rgb($hex);
    foreach ($rgb as &$c) {
        $c = $amount < 0
            ? (int) round($c * (1 + $amount))
            : (int) round($c + (255 - $c) * $amount);
        $c = max(0, min(255, $c));
    }
    return sprintf('#%02x%02x%02x', ...$rgb);
}

function is_light_hex(string $hex): bool
{
    [$r, $g, $b] = hex_to_rgb($hex);
    return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 160;
}

/** Inline <style> that re-themes Bootstrap's "primary" colour from the admin setting. */
function theme_css(): string
{
    $c = setting('primary_color', '#0d6efd');
    if (!valid_hex_color($c)) {
        $c = '#0d6efd';
    }
    $c     = strtolower($c);
    $rgb   = implode(',', hex_to_rgb($c));
    $hover = shade_hex($c, -0.10);
    $act   = shade_hex($c, -0.20);
    $dark  = shade_hex($c, -0.35);
    // At the default blue keep the original blue-to-violet photo ring; otherwise use a darker shade.
    $accent = $c === '#0d6efd' ? '#6610f2' : $dark;
    $text  = is_light_hex($c) ? '#000' : '#fff';

    return ":root{--theme-primary:$c;--theme-primary-rgb:$rgb;--theme-primary-dark:$dark;--theme-accent:$accent;"
         . "--bs-primary:$c;--bs-primary-rgb:$rgb;--bs-link-color:$c;--bs-link-hover-color:$hover}"
         . ".btn-primary{--bs-btn-bg:$c;--bs-btn-border-color:$c;--bs-btn-color:$text;"
         . "--bs-btn-hover-bg:$hover;--bs-btn-hover-border-color:$hover;--bs-btn-hover-color:$text;"
         . "--bs-btn-active-bg:$act;--bs-btn-active-border-color:$act;--bs-btn-active-color:$text;"
         . "--bs-btn-disabled-bg:$c;--bs-btn-disabled-border-color:$c;--bs-btn-disabled-color:$text;"
         . "--bs-btn-focus-shadow-rgb:$rgb}";
}

// --------------------------------------------------------------------------
// Contact-form email notification (optional; uses PHP mail())
// --------------------------------------------------------------------------

function send_notification(array $msg): void
{
    $to = setting('contact_email');
    if (!setting_on('notify_by_email') || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    $clean = static fn(string $s): string => trim(preg_replace('/[\r\n]+/', ' ', $s));
    $host  = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost') ?: 'localhost';

    $subject = '[' . setting('site_name') . '] ' . $clean($msg['subject']);
    $body    = "New message from your portfolio contact form\n\n"
             . 'Name:    ' . $clean($msg['full_name']) . "\n"
             . 'Email:   ' . $clean($msg['email']) . "\n"
             . 'Subject: ' . $clean($msg['subject']) . "\n\n"
             . $msg['message'] . "\n";
    $headers = 'From: no-reply@' . $host . "\r\n"
             . 'Reply-To: ' . $clean($msg['email']) . "\r\n"
             . "Content-Type: text/plain; charset=UTF-8\r\n";

    @mail($to, $subject, $body, $headers);
}
