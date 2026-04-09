<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/approval_state_sig.php';

// URI /api/* has no /admin/ prefix; must use explicit admin session (dual-login safe).
$u = current_user('admin');
if (!$u || ($u['role'] ?? '') !== 'admin') {
    http_response_code($u ? 403 : 401);
    echo json_encode(['ok' => false, 'error' => $u ? 'forbidden' : 'unauthorized']);
    exit;
}

echo json_encode([
    'ok' => true,
    'sig' => approval_state_signature($mysqli),
], JSON_UNESCAPED_UNICODE);
