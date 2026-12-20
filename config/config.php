<?php
// Optional local .env loader (Render injects real environment variables directly).
$envFile = __DIR__ . '/../.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if ($k === '' || getenv($k) !== false) {
            continue;
        }
        if (strlen($v) >= 2 && (($v[0] === '"' && substr($v, -1) === '"') || ($v[0] === "'" && substr($v, -1) === "'"))) {
            $v = substr($v, 1, -1);
        }
        putenv("$k=$v");
        $_ENV[$k] = $v;
    }
}

function env_val(string $key, string $default = ''): string
{
    $v = getenv($key);
    return ($v === false || $v === '') ? $default : $v;
}

function env_bool(string $key, bool $default = false): bool
{
    $v = getenv($key);
    if ($v === false || $v === '') {
        return $default;
    }
    return filter_var($v, FILTER_VALIDATE_BOOLEAN);
}

$appEnv = strtolower(env_val('APP_ENV', 'production'));
define('APP_ENV', $appEnv);
define('APP_DEBUG', env_bool('APP_DEBUG', $appEnv !== 'production'));

// Timezone
date_default_timezone_set(env_val('APP_TIMEZONE', 'Asia/Kolkata'));

// Error reporting: log to stderr in production, never display raw internals to visitors.
ini_set('log_errors', '1');
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
}

// Detect HTTPS correctly behind Render's TLS-terminating reverse proxy.
$isHttps = (
    (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]) === 'https')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
);

// Secure session handling (web requests only).
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $sessionDir = env_val('SESSION_SAVE_PATH', '');
    if ($sessionDir !== '') {
        if (!is_dir($sessionDir)) {
            @mkdir($sessionDir, 0700, true);
        }
        if (is_dir($sessionDir) && is_writable($sessionDir)) {
            session_save_path($sessionDir);
        }
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Compute BASE URL path safely (works at root on Render, in XAMPP subfolders, and in CLI).
$explicitBase = getenv('APP_BASE_PATH');
if ($explicitBase !== false && $explicitBase !== '') {
    $basePath = '/' . trim($explicitBase, '/') . '/';
    if ($basePath === '//') {
        $basePath = '/';
    }
} else {
    $root = realpath(__DIR__ . '/..') ?: '';
    $doc = !empty($_SERVER['DOCUMENT_ROOT']) ? (realpath($_SERVER['DOCUMENT_ROOT']) ?: '') : '';
    $root = str_replace('\\', '/', $root);
    $doc = rtrim(str_replace('\\', '/', $doc), '/');
    if ($doc !== '' && $root !== '' && strpos($root, $doc) === 0) {
        $rel = trim(substr($root, strlen($doc)), '/');
        $basePath = $rel === '' ? '/' : '/' . $rel . '/';
    } else {
        $basePath = '/';
    }
}
define('BASE', $basePath);

// Parse database settings from DATABASE_URL / MYSQL_URL or individual DB_* environment variables.
$databaseUrl = env_val('DATABASE_URL', env_val('MYSQL_URL', ''));
if ($databaseUrl !== '') {
    $parts = parse_url($databaseUrl);
    if ($parts === false || empty($parts['host'])) {
        error_log('Modern School: Invalid DATABASE_URL format.');
        http_response_code(503);
        die('<h2>Database configuration error</h2><p>Please check your DATABASE_URL environment variable.</p>');
    }
    parse_str($parts['query'] ?? '', $urlQuery);
    $sslMode = strtolower((string)($urlQuery['ssl-mode'] ?? $urlQuery['sslmode'] ?? ''));
    $sslFromUrl = in_array($sslMode, ['required', 'verify_ca', 'verify_identity', 'true', '1'], true);
    $DB = [
        'host' => $parts['host'],
        'port' => (int)($parts['port'] ?? 3306),
        'name' => ltrim($parts['path'] ?? '', '/') ?: env_val('DB_NAME', 'smart_school'),
        'user' => isset($parts['user']) ? urldecode($parts['user']) : '',
        'pass' => isset($parts['pass']) ? urldecode($parts['pass']) : '',
        'ssl' => $sslFromUrl || env_bool('DB_SSL', false),
        'ssl_ca' => env_val('DB_SSL_CA', ''),
        'ssl_verify' => env_bool('DB_SSL_VERIFY', true),
    ];
} else {
    $DB = [
        'host' => env_val('DB_HOST', '127.0.0.1'),
        'port' => (int)env_val('DB_PORT', '3306'),
        'name' => env_val('DB_NAME', 'smart_school'),
        'user' => env_val('DB_USER', APP_ENV === 'production' ? '' : 'root'),
        'pass' => getenv('DB_PASS') !== false ? (string)getenv('DB_PASS') : '',
        'ssl' => env_bool('DB_SSL', false),
        'ssl_ca' => env_val('DB_SSL_CA', ''),
        'ssl_verify' => env_bool('DB_SSL_VERIFY', true),
    ];
}

// Create PDO connection (MySQL / MariaDB, with optional TLS for managed cloud MySQL).
$pdoOptions = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
    PDO::ATTR_TIMEOUT => 10,
];
if (!empty($DB['ssl'])) {
    if (!empty($DB['ssl_ca']) && is_file($DB['ssl_ca'])) {
        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $DB['ssl_ca'];
    } elseif (!empty($DB['ssl_verify']) && is_file('/etc/ssl/certs/ca-certificates.crt')) {
        $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
    }
    $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = (bool)$DB['ssl_verify'];
}

try {
    $dsn = "mysql:host={$DB['host']};port={$DB['port']};dbname={$DB['name']};charset=utf8mb4";
    $db = new PDO($dsn, $DB['user'], $DB['pass'], $pdoOptions);
} catch (PDOException $x) {
    error_log('Modern School DB connection failed: ' . $x->getMessage());
    if (PHP_SAPI === 'cli') {
        throw $x;
    }
    http_response_code(503);
    $detail = APP_DEBUG
        ? '<p>' . htmlspecialchars($x->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>'
        : '<p>Please verify your database environment variables (<code>DATABASE_URL</code> or <code>DB_HOST</code>/<code>DB_NAME</code>/<code>DB_USER</code>/<code>DB_PASS</code>) and ensure the schema is initialized.</p>';
    die('<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Service unavailable - Modern School</title></head><body style="font-family:system-ui,sans-serif;max-width:600px;margin:10vh auto;padding:1.5rem;color:#26332f"><h2>Database connection failed</h2>' . $detail . '</body></html>');
}

// Email settings (loaded strictly from environment variables — never commit secrets).
// On Render FREE tier, outbound SMTP ports 25/465/587 are blocked.
// Use BREVO_API_KEY or RESEND_API_KEY (HTTPS port 443) on Render Free, or SMTP_* on paid plans / locally.
$MAIL = [
    'driver' => strtolower(env_val('MAIL_DRIVER', 'auto')), // auto | resend | brevo | smtp
    'resend_api_key' => env_val('RESEND_API_KEY', ''),
    'brevo_api_key' => env_val('BREVO_API_KEY', ''),
    'host' => env_val('SMTP_HOST', 'smtp.gmail.com'),
    'username' => env_val('SMTP_USER', ''),
    'password' => env_val('SMTP_PASS', ''),
    'port' => (int)env_val('SMTP_PORT', '587'),
    'encryption' => env_val('SMTP_ENCRYPTION', 'tls'),
    'from_email' => env_val('SMTP_FROM_EMAIL', env_val('MAIL_FROM_EMAIL', env_val('SMTP_USER', ''))),
    'from_name' => env_val('SMTP_FROM_NAME', env_val('MAIL_FROM_NAME', 'Modern School')),
];

define('OTP_DEMO', env_bool('OTP_DEMO', false));
define('ALLOW_SETUP', env_bool('ALLOW_SETUP', false));
