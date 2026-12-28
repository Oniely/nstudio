<?php

require_once __DIR__ . '/includes/config.php';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');

try {
    db_pdo()->query('SELECT 1');
    echo 'ok';
} catch (Throwable $e) {
    error_log('healthz: database check failed: ' . $e->getMessage());
    http_response_code(503);
    echo 'database unavailable';
}
