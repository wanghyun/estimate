<?php
require_once __DIR__ . '/functions.php';
est_require_login();

header('Content-Type: application/json; charset=utf-8');

$actionType = trim($_POST['action_type'] ?? '');

if ($actionType === '') {
    echo json_encode([
        'success' => false,
        'message' => 'action_type이 없습니다.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$result = est_api_post($_POST);

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
exit;