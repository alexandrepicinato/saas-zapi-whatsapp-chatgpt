<?php

require __DIR__ . '/_boot.php';

header('Content-Type: application/json; charset=utf-8');

try {
    \App\Core\Database::pdo()->query('SELECT 1');
    echo json_encode(['ok' => true, 'database' => 'ok']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

