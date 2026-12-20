<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$status = 'ok';
$dbState = 'not_configured';
$httpCode = 200;

$databaseUrl = getenv('DATABASE_URL') ?: getenv('MYSQL_URL') ?: '';
$dbHost = getenv('DB_HOST') ?: '';

if ($databaseUrl !== '' || $dbHost !== '') {
    try {
        if ($databaseUrl !== '') {
            $parts = parse_url($databaseUrl);
            if ($parts === false || empty($parts['host'])) {
                throw new RuntimeException('Invalid DATABASE_URL');
            }
            $host = $parts['host'];
            $port = (int)($parts['port'] ?? 3306);
            $name = ltrim($parts['path'] ?? '', '/');
            $user = isset($parts['user']) ? urldecode($parts['user']) : '';
            $pass = isset($parts['pass']) ? urldecode($parts['pass']) : '';
            parse_str($parts['query'] ?? '', $query);
            $sslMode = strtolower((string)($query['ssl-mode'] ?? $query['sslmode'] ?? ''));
            $useSsl = in_array($sslMode, ['required', 'verify_ca', 'verify_identity', 'true', '1'], true)
                || filter_var(getenv('DB_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN);
        } else {
            $host = $dbHost;
            $port = (int)(getenv('DB_PORT') ?: 3306);
            $name = getenv('DB_NAME') ?: 'smart_school';
            $user = getenv('DB_USER') ?: '';
            $pass = getenv('DB_PASS') ?: '';
            $useSsl = filter_var(getenv('DB_SSL') ?: 'false', FILTER_VALIDATE_BOOLEAN);
        }

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ];
        if ($useSsl) {
            $sslCa = getenv('DB_SSL_CA') ?: '';
            $verify = filter_var(getenv('DB_SSL_VERIFY') ?: 'true', FILTER_VALIDATE_BOOLEAN);
            if ($sslCa !== '' && is_file($sslCa)) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
            } elseif ($verify && is_file('/etc/ssl/certs/ca-certificates.crt')) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = '/etc/ssl/certs/ca-certificates.crt';
            }
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $verify;
        }

        $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, $options);
        $pdo->query('SELECT 1');
        $dbState = 'connected';
    } catch (Throwable $e) {
        error_log('Health check DB error: ' . $e->getMessage());
        $dbState = 'unreachable';
        if (isset($_GET['strict'])) {
            $status = 'error';
            $httpCode = 503;
        }
    }
}

http_response_code($httpCode);
echo json_encode([
    'status' => $status,
    'db' => $dbState,
]);
