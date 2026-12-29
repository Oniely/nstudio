<?php

function env_value($key, $default = null)
{
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

function env_flag($key, $default = false)
{
    $value = env_value($key);
    if ($value === null) {
        return $default;
    }
    return in_array(strtolower($value), ['1', 'on', 'true', 'yes'], true);
}

function is_production()
{
    return env_value('APP_ENV', 'production') === 'production';
}

function base_path($path = '')
{
    static $base = null;
    if ($base === null) {
        $trimmed = trim(env_value('APP_BASE_PATH', '/'), '/');
        $base = $trimmed === '' ? '/' : '/' . $trimmed . '/';
    }
    return $base . ltrim($path, '/');
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function product_image_url($file)
{
    return base_path('img/product/' . rawurlencode(basename((string) $file)));
}

// Older rows stored absolute XAMPP paths like /nstudio/img/profile/x.jpg.
function profile_image_url($path)
{
    if (!$path) {
        return '';
    }
    $relative = preg_replace('#^/?(nstudio/)?#', '', $path);
    return base_path($relative);
}

function db_settings()
{
    return [
        'host' => env_value('DB_HOST', '127.0.0.1'),
        'port' => (int) env_value('DB_PORT', '3306'),
        'user' => env_value('DB_USER', 'root'),
        'password' => env_value('DB_PASSWORD', ''),
        'name' => env_value('DB_NAME', 'ecommerce_db'),
        'ssl' => env_flag('DB_SSL'),
        'ssl_ca' => env_value('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt'),
    ];
}

function db_mysqli()
{
    static $conn = null;
    if ($conn === null) {
        $db = db_settings();
        $conn = mysqli_init();
        $flags = 0;
        if ($db['ssl']) {
            $conn->ssl_set(null, null, $db['ssl_ca'], null, null);
            $conn->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, true);
            $flags = MYSQLI_CLIENT_SSL;
        }
        $conn->real_connect($db['host'], $db['user'], $db['password'], $db['name'], $db['port'], null, $flags);
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function db_pdo()
{
    static $pdo = null;
    if ($pdo === null) {
        $db = db_settings();
        $dsn = "mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4";
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];
        if ($db['ssl']) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $db['ssl_ca'];
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
        }
        $pdo = new PDO($dsn, $db['user'], $db['password'], $options);
    }
    return $pdo;
}

function smtp_settings()
{
    return [
        'host' => env_value('SMTP_HOST'),
        'port' => (int) env_value('SMTP_PORT', '465'),
        'user' => env_value('SMTP_USER'),
        'password' => env_value('SMTP_PASSWORD'),
        'from' => env_value('SMTP_FROM', env_value('SMTP_USER')),
        'from_name' => env_value('SMTP_FROM_NAME', 'Nechma Studio'),
    ];
}

function smtp_configured()
{
    $smtp = smtp_settings();
    return $smtp['host'] && $smtp['user'] && $smtp['password'] && $smtp['from'];
}

if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_secure', $https ? '1' : '0');
    session_start();
}

function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Every POST must carry the session token, as a form field or an X-CSRF-Token header
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && PHP_SAPI !== 'cli') {
    $sent = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Invalid or missing CSRF token']);
        } else {
            echo 'Your session expired. Please go back, refresh the page and try again.';
        }
        exit();
    }
}

ini_set('display_errors', is_production() ? '0' : '1');
ini_set('log_errors', '1');

// Uncaught errors get a plain friendly page instead of a blank 500
set_exception_handler(function (Throwable $e) {
    error_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $dbDown = $e instanceof mysqli_sql_exception || $e instanceof PDOException || $e->getMessage() === 'Database connection failed.';
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code($dbDown ? 503 : 500);
        header('Content-Type: text/html; charset=utf-8');
        if ($dbDown) {
            header('Retry-After: 60');
        }
    }
    $title = $dbDown ? 'NStudio is taking a short break' : 'Something went wrong';
    $text = $dbDown ? 'The store is temporarily unavailable. Please try again in a minute.' : 'Please go back and try again.';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>NStudio</title></head><body style="font-family:system-ui,sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;color:#101010">'
        . '<div style="text-align:center;padding:2rem"><h1 style="font-weight:600">' . $title . '</h1><p>' . $text . '</p>'
        . '<p><a href="' . e(base_path()) . '" style="color:#101010">Back to the shop</a></p></div></body></html>';
});
