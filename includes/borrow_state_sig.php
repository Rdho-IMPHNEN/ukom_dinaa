<?php

/**
 * Fingerprint peminjaman + pengembalian user (berubah saat admin approve/tolak, upload foto, dll.).
 */
function borrow_state_signature(mysqli $mysqli, int $user_id): string
{
    $parts = [];

    $stmt = $mysqli->prepare(
        'SELECT peminjaman_id, status, IFNULL(foto_peminjaman, \'\') AS fp FROM peminjaman WHERE user_id=? ORDER BY peminjaman_id'
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $parts['peminjaman'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt = $mysqli->prepare(
        'SELECT g.pengembalian_id, g.peminjaman_id, g.status FROM pengembalian g '
        . 'INNER JOIN peminjaman p ON p.peminjaman_id = g.peminjaman_id AND p.user_id = ? '
        . 'ORDER BY g.pengembalian_id'
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $parts['pengembalian'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    return hash('sha256', json_encode($parts, JSON_UNESCAPED_UNICODE));
}
