<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$requestHost = strtolower((string) parse_url('http://'.($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST));

if (in_array($requestHost, ['localhost', '127.0.0.1', '::1'], true)) {
    $appEnvironment = 'local';
} elseif ($requestHost === 'kasiev.freehosting.dev') {
    $appEnvironment = 'stage';
} else {
    $appEnvironment = 'prod';
}

if (! defined('APP_ENV')) {
    define('APP_ENV', $appEnvironment);
}

if (APP_ENV === 'stage') {
    // for stage
    $siteUrl    = 'https://kasiev.freehosting.dev/';
    $apiCallUrl = 'https://kasiev-be-v6r0.ethiodeploy.xyz/api/v1';
    $mediaPath = '';
} elseif (APP_ENV === 'prod') {
    // for prod
    $siteUrl = '';
    $apiCallUrl = '';
    $mediaPath = '';
} else {
    // for localhost
    $siteUrl = 'http://localhost/kasiev/';
    $apiCallUrl = 'http://127.0.0.1:8000/api/v1';
    $mediaPath = '';
}

$kvConfig = [
    'env' => APP_ENV,
    'siteUrl' => $siteUrl,
    'apiBase' => rtrim($apiCallUrl, '/'),
    'mediaPath' => $mediaPath,
    'tokenKey' => 'kasiev-token',
    'userKey' => 'kasiev-user',
    'deviceName' => 'KasiEV Web Portal',
    'defaultPerPage' => 10,
    'sessionIdleTimeoutSeconds' => 1800,
];

