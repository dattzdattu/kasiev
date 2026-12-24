<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Method not allowed.']);
    exit;
}

$token = trim((string) ($_POST['token'] ?? ''));
if ($token === '') {
    unset($_SESSION['kasiev_api_token'], $_SESSION['kasiev_auth_permissions']);
    echo json_encode(['ok' => true]);
    exit;
}
if (strlen($token) > 512) {
    http_response_code(422);
    echo json_encode(['message' => 'A valid token is required.']);
    exit;
}

session_regenerate_id(true);
unset($_SESSION['kasiev_auth_permissions']);
$_SESSION['kasiev_api_token'] = $token;
echo json_encode(['ok' => true]);
