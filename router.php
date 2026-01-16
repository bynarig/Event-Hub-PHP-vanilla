<?php
/**
 * Router pro PHP built-in server
 *
 * Použití: php -S localhost:8000 router.php
 *
 * Tento soubor zajišťuje správné směrování požadavků
 * včetně zobrazení 404 stránky pro neexistující soubory.
 *
 * @file router.php
 * @author Student ZWA
 * @version 1.0.0
 * @package EventHub
 */

$requestUri = $_SERVER['REQUEST_URI'];
$requestPath = parse_url($requestUri, PHP_URL_PATH);

// Remove leading slash
$requestPath = ltrim($requestPath, '/');

// If empty, serve index.php
if (empty($requestPath) || $requestPath === '/') {
    require __DIR__ . '/index.php';
    return true;
}

// Build the full file path
$filePath = __DIR__ . '/' . $requestPath;

// Check if it's a static file that exists
if (is_file($filePath)) {
    // Get file extension
    $extension = pathinfo($filePath, PATHINFO_EXTENSION);

    // For static assets, let PHP serve them directly
    $staticExtensions = ['css', 'js', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'ico', 'svg', 'woff', 'woff2', 'ttf', 'eot'];

    if (in_array(strtolower($extension), $staticExtensions)) {
        return false; // Let PHP built-in server handle it
    }

    // For PHP files, include them
    if ($extension === 'php') {
        require $filePath;
        return true;
    }

    // For other files, let PHP handle them
    return false;
}

// Check if it's a directory with index.php
if (is_dir($filePath) && is_file($filePath . '/index.php')) {
    require $filePath . '/index.php';
    return true;
}

// Check if adding .php extension makes it valid
if (is_file($filePath . '.php')) {
    require $filePath . '.php';
    return true;
}

// File not found - show 404
http_response_code(404);
$pageTitle = '404 - Stránka nenalezena';
require __DIR__ . '/404.php';
return true;

