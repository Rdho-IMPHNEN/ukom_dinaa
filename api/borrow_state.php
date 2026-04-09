<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/borrow_state_sig.php';

if (!current_user()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}
$u = current_user();
if (($u['role'] ?? '') !== 'user') {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}
$uid = (int)$u['user_id'];

echo json_encode([
    'ok' => true,
    'sig' => borrow_state_signature($mysqli, $uid),
], JSON_UNESCAPED_UNICODE);
