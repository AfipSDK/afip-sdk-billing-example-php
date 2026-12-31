<?php

declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$publicDir = realpath(__DIR__ . '/public');
$filePath = realpath(__DIR__ . '/public' . $uri);

// Only files inside /public are served: realpath resolves ".." and symlinks, so a path that
// walks out of the directory (or does not exist) is rejected before reading anything
$insidePublic = $publicDir !== false
    && $filePath !== false
    && str_starts_with($filePath, $publicDir . DIRECTORY_SEPARATOR);

if ($uri !== '/' && $insidePublic && is_file($filePath)) {
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);
    $mime = match ($ext) {
        'css' => 'text/css; charset=utf-8',
        'js' => 'application/javascript; charset=utf-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg', 'jpeg' => 'image/jpeg',
        default => 'application/octet-stream',
    };

    header('Content-Type: ' . $mime);
    readfile($filePath);
    exit;
}

if ($uri === '/bill' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require __DIR__ . '/bill.php';
    exit;
}

if ($uri === '/') {
    header('Content-Type: text/html; charset=utf-8');
    readfile(__DIR__ . '/public/index.html');
    exit;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['message' => 'Not Found']);
