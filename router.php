<?php

declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$filePath = __DIR__ . $uri;

if ($uri !== '/' && is_file($filePath)) {
    return false; // sirve archivos estáticos directamente
}

if ($uri === '/bill' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/src/bill.php';
    exit;
}

if ($uri === '/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/index.html');
    exit;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['message' => 'Not Found']);
