<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('admin');
header('Content-Type: text/plain; charset=utf-8');

$log = [];
function step($msg){ global $log; $log[] = $msg; }

try{
  
  $q = $mysqli->query("SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME='peminjaman' AND COLUMN_NAME='no_seri'");
  $hasCol = (int)$q->fetch_assoc()['c'] > 0;
  if(!$hasCol){
    $sql = "ALTER TABLE peminjaman ADD COLUMN no_seri VARCHAR(100) NULL AFTER asset_no";
    if(!$mysqli->query($sql)) throw new Exception('Gagal menambah kolom no_seri: '.$mysqli->error);
    step('Kolom no_seri ditambahkan.');
  } else {
    step('Kolom no_seri sudah ada.');
  }

  
  $q = $mysqli->query("SELECT COUNT(*) c FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='peminjaman' AND INDEX_NAME='idx_peminjaman_no_seri'");
  $hasIdx = (int)$q->fetch_assoc()['c'] > 0;
  if(!$hasIdx){
    if(!$mysqli->query("CREATE INDEX idx_peminjaman_no_seri ON peminjaman(no_seri)")) throw new Exception('Gagal membuat index: '.$mysqli->error);
    step('Index idx_peminjaman_no_seri dibuat.');
  } else {
    step('Index idx_peminjaman_no_seri sudah ada.');
  }

  
  $upd = $mysqli->query("UPDATE peminjaman SET no_seri = TRIM(SUBSTRING_INDEX(SUBSTRING_INDEX(alasan_peminjaman,'SN:',-1),'\n',1)) WHERE (no_seri IS NULL OR no_seri='') AND alasan_peminjaman LIKE '%SN:%'");
  if($upd){ step('Backfill no_seri dari catatan selesai (jika ada data cocok).'); }

  
  $upDir = __DIR__.'/../assets/uploads';
  if(!is_dir($upDir)){
    if(!mkdir($upDir,0777,true)) throw new Exception('Gagal membuat folder uploads');
    step('Folder uploads dibuat.');
  }
  $writable = is_writable($upDir);
  step('Folder uploads writable: '.($writable?'YA':'TIDAK'));

  
  http_response_code(200);
  echo "Migration OK\n".implode("\n", $log);
}catch(Throwable $e){
  http_response_code(500);
  echo 'Migration FAILED: '.$e->getMessage();
}
