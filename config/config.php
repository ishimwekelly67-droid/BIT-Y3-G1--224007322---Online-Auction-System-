<?php
declare(strict_types=1);

define('APP_NAME', 'BidSquare');
define('WHATSAPP_CONTACT', '250785693093');
$appRoot = realpath(dirname(__DIR__));
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
$relativePath = $appRoot && $documentRoot && str_starts_with($appRoot, $documentRoot)
    ? substr(str_replace('\\', '/', $appRoot), strlen(str_replace('\\', '/', $documentRoot)))
    : '';
$encodedPath = implode('/', array_map('rawurlencode', array_filter(explode('/', $relativePath), 'strlen')));
define('BASE_URL', $encodedPath === '' ? '' : '/' . $encodedPath);
define('UPLOAD_DIR', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'uploads');
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);

date_default_timezone_set('Africa/Kigali');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}
