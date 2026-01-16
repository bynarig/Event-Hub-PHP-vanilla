<?php
/**
 * Obsluha chyb aplikace
 *
 * Nastavuje vlastní error handler pro zachytávání
 * a logování chyb. Poskytuje funkci pro kontrolu 404.
 *
 * @file error-handler.php
 * @author Yaroslav Shabelnyk
 * @version 1.0.0
 * @package EventHub
 */

// Set custom error handler
set_error_handler(function($errno, $errstr, $errfile, $errline) {
    // Don't handle suppressed errors
    if (!(error_reporting() & $errno)) {
        return false;
    }

    // Log the error
    error_log("Error [$errno]: $errstr in $errfile on line $errline");

    return true;
});




/**
 * Check if requested file exists (for direct file access)
 * This is useful when .htaccess is not supported
 */
function check404(): void
{
    // Get the requested path
    $requestUri = $_SERVER['REQUEST_URI'];
    $scriptName = $_SERVER['SCRIPT_NAME'];

    // Remove query string
    $requestPath = strtok($requestUri, '?');

    // Get document root and requested file
    $docRoot = $_SERVER['DOCUMENT_ROOT'];
    $requestedFile = $docRoot . $requestPath;

    // Check if this is a PHP file request that doesn't exist
    if (preg_match('/\.php$/', $requestPath)) {
        if (!file_exists($requestedFile)) {
            trigger404('Stránka "' . basename($requestPath) . '" nebyla nalezena.');
        }
    }
}

