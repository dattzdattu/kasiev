<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('APP_ENV', 'local'); // local, stage, prod

if (APP_ENV === 'stage') {
    // for stage
    $siteUrl    = '';
    $apiCallUrl = '';
    $mediaPath  = '';
} elseif (APP_ENV === 'prod') {
    // for prod
    $siteUrl    = '';
    $apiCallUrl = '';
    $mediaPath  = '';
} else {
    // for localhost
    $siteUrl    = 'http://localhost/kasiev/';
    $apiCallUrl = 'http://localhost/kasiev_be/public/api/v1';
    $mediaPath  = '';
}

$kvConfig = [
    'env'            => APP_ENV,
    'siteUrl'        => $siteUrl,
    'apiBase'        => rtrim($apiCallUrl, '/'),
    'mediaPath'      => $mediaPath,
    'tokenKey'       => 'kasiev-token',
    'userKey'        => 'kasiev-user',
    'deviceName'     => 'KasiEV Web Portal',
    'defaultPerPage' => 10,
];

