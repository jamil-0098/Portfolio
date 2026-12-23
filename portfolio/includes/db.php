<?php
/**
 * PDO connection + tiny query helpers. Always use placeholders (?), never
 * concatenate user input into SQL.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        config('db_host', 'localhost'),
        config('db_name', ''),
        config('db_charset', 'utf8mb4')
    );

    try {
        $pdo = new PDO($dsn, (string) config('db_user', ''), (string) config('db_pass', ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(503);
        exit(config('debug', false)
            ? 'Database connection failed: ' . htmlspecialchars($e->getMessage())
            : 'The site is temporarily unavailable. Please try again later.');
    }

    return $pdo;
}

function db_query(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** All rows. */
function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

/** First row or null. */
function db_one(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/** First column of the first row, or null. */
function db_val(string $sql, array $params = [])
{
    $val = db_query($sql, $params)->fetchColumn();
    return $val === false ? null : $val;
}

/** Run INSERT/UPDATE/DELETE; returns affected rows. */
function db_exec(string $sql, array $params = []): int
{
    return db_query($sql, $params)->rowCount();
}

/** Run INSERT; returns the new auto-increment id. */
function db_insert(string $sql, array $params = []): int
{
    db_query($sql, $params);
    return (int) db()->lastInsertId();
}

// --------------------------------------------------------------------------
// Settings (key/value table, cached per request)
// --------------------------------------------------------------------------

function settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache === null || $refresh) {
        $cache = [];
        foreach (db_all('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = (string) $row['setting_value'];
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function setting_on(string $key, bool $default = false): bool
{
    $all = settings();
    return array_key_exists($key, $all) ? $all[$key] === '1' : $default;
}

function save_setting(string $key, string $value): void
{
    db_exec(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
        [$key, $value]
    );
}
