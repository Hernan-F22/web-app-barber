<?php

declare(strict_types=1);

/**
 * Vercel PHP Front Controller Router
 * Mengarahkan request /, /index.php, /admin/*.php ke file masing-masing
 * karena Vercel CLI hanya mengizinkan serverless function di dalam folder api/.
 */

$rootDir = dirname(__DIR__);
$uriPath = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$uriPath = '/' . ltrim($uriPath, '/');

// Normalisasi trailing slash selain root
$trimmed = rtrim($uriPath, '/');
if ($trimmed === '') {
    $trimmed = '/';
}

// 1. Beranda
if ($trimmed === '/' || $trimmed === '/index.php') {
    chdir($rootDir);
    require $rootDir . '/index.php';
    exit;
}

// 2. Folder Admin
$adminDir = __DIR__ . '/admin';

if ($trimmed === '/admin') {
    chdir($adminDir);
    require $adminDir . '/login.php';
    exit;
}

$allowedAdminPages = [
    '/admin/login.php'     => 'login.php',
    '/admin/logout.php'    => 'logout.php',
    '/admin/dashboard.php' => 'dashboard.php',
    '/admin/receipt.php'   => 'receipt.php',
];

if (isset($allowedAdminPages[$trimmed])) {
    $target = $adminDir . '/' . $allowedAdminPages[$trimmed];
    if (is_file($target)) {
        chdir($adminDir);
        require $target;
        exit;
    }
}

// 3. Fallback 404
chdir($rootDir);
require $rootDir . '/404.php';
