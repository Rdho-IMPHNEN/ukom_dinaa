<?php


header('Content-Type: application/json');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';

try{
    if($_SERVER['REQUEST_METHOD']!=='POST') throw new Exception('Metode tidak diizinkan');
    require_login();
    $u = current_user(); 
    $uid = (int)$u['user_id'];

    if(!isset($_FILES['foto'])) throw new Exception('File foto tidak ditemukan');
    [$ok,$nameOrErr] = valid_image_upload($_FILES['foto']);
    if(!$ok) throw new Exception($nameOrErr);
    $stored = $nameOrErr; 

    $type = isset($_POST['type']) ? trim($_POST['type']) : '';
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if(!$type || !$id) throw new Exception('Parameter tidak lengkap');

    if($type==='peminjaman'){
        $cek = $mysqli->prepare('SELECT status, foto_peminjaman FROM peminjaman WHERE peminjaman_id=? AND user_id=?');
        $cek->bind_param('ii', $id, $uid);
        $cek->execute();
        $loan = $cek->get_result()->fetch_assoc();
        if (!$loan) {
            throw new Exception('Peminjaman tidak ditemukan/akses ditolak');
        }
        if (($loan['status'] ?? '') !== 'disetujui') {
            throw new Exception('Upload foto hanya setelah peminjaman disetujui admin.');
        }
        if (!empty($loan['foto_peminjaman'])) {
            throw new Exception('Foto peminjaman sudah ada.');
        }
        $stmt = $mysqli->prepare('UPDATE peminjaman SET foto_peminjaman=? WHERE peminjaman_id=? AND user_id=?');
        $stmt->bind_param('sii',$stored,$id,$uid);
        $stmt->execute();
        if($stmt->affected_rows<=0) throw new Exception('Gagal menyimpan atau tidak berhak');
        echo json_encode(['ok'=>true,'file'=>$stored]);
        exit;
    }
    if($type==='pengembalian'){
        
        $cek = $mysqli->prepare('SELECT id_barang,foto_peminjaman FROM peminjaman WHERE peminjaman_id=? AND user_id=?');
        $cek->bind_param('ii',$id,$uid);
        $cek->execute();
        $loan = $cek->get_result()->fetch_assoc();
        if(!$loan) throw new Exception('Peminjaman tidak ditemukan/akses ditolak');
        if(empty($loan['foto_peminjaman'])) throw new Exception('Harap upload foto peminjaman terlebih dahulu.');

        
        $base = realpath(__DIR__.'/../assets/uploads'); if($base===false){ $base = __DIR__.'/../assets/uploads'; }
        $sub = 'foto_pengembalian'; $dir = $base.DIRECTORY_SEPARATOR.$sub; if(!is_dir($dir)){ @mkdir($dir,0775,true); }
        $src = $base.DIRECTORY_SEPARATOR.$stored; $dst = $dir.DIRECTORY_SEPARATOR.$stored;
        if(is_file($src)){
            if(!@rename($src,$dst)) { @copy($src,$dst); @unlink($src); }
        }
        $storedPath = is_file($dst) ? ($sub.'/'.$stored) : $stored;

        
        $status = 'menunggu';
        $stmt = $mysqli->prepare('INSERT INTO pengembalian (peminjaman_id,foto_pengembalian,status,tanggal_pengembalian,catatan_admin) VALUES (?,?,?,NOW(),NULL)');
        $stmt->bind_param('iss',$id,$storedPath,$status);
        $stmt->execute();
        if($stmt->affected_rows<=0) throw new Exception('Gagal menyimpan pengembalian');

        echo json_encode(['ok'=>true,'file'=>$storedPath]);
        exit;
    }
    if($type==='barang'){
        
        require_role('admin');
        $stmt = $mysqli->prepare('UPDATE barang SET foto=? WHERE id_barang=?');
        $stmt->bind_param('si',$stored,$id);
        $stmt->execute();
        if($stmt->affected_rows<=0) throw new Exception('Gagal menyimpan foto barang');
        echo json_encode(['ok'=>true,'file'=>$stored]);
        exit;
    }

    throw new Exception('Tipe tidak didukung');

}catch(Exception $e){
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
