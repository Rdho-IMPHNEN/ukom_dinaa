<?php

/**
 * Fingerprint antrian approval: peminjaman & pengembalian berstatus menunggu.
 */
function approval_state_signature(mysqli $mysqli): string
{
    $stmt = $mysqli->prepare(
        'SELECT peminjaman_id FROM peminjaman WHERE status=\'menunggu\' ORDER BY peminjaman_id'
    );
    $stmt->execute();
    $pinjam = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt = $mysqli->prepare(
        'SELECT pengembalian_id, peminjaman_id FROM pengembalian WHERE status=\'menunggu\' ORDER BY pengembalian_id'
    );
    $stmt->execute();
    $kembali = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    return hash('sha256', json_encode(['pinjam' => $pinjam, 'kembali' => $kembali], JSON_UNESCAPED_UNICODE));
}
