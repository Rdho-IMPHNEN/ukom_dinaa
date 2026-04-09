<?php
header('Content-Type: application/json');
require_once __DIR__.'/../includes/db.php';
session_start();

$stmt=$mysqli->prepare("UPDATE users SET status='aktif', freeze_end=NULL WHERE status='nonaktif' AND (freeze_end IS NULL OR freeze_end < CURDATE())");
$stmt->execute();

$stmt=$mysqli->prepare("SELECT DISTINCT user_id FROM peminjaman WHERE status='disetujui' AND tanggal_kembali < CURDATE()");
$stmt->execute(); $res=$stmt->get_result();
while($row=$res->fetch_assoc()){
  $uid=(int)$row['user_id'];
  $uStmt=$mysqli->prepare("UPDATE users SET status='nonaktif', freeze_end = DATE_ADD(CURDATE(), INTERVAL 14 DAY) WHERE user_id=?");
  $uStmt->bind_param('i',$uid); $uStmt->execute();
}

$stmtToday=$mysqli->prepare("SELECT DISTINCT user_id FROM peminjaman p WHERE p.status='disetujui' AND p.tanggal_kembali = CURDATE() AND NOT EXISTS (SELECT 1 FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id AND g.status IN ('menunggu', 'diterima'))");
$stmtToday->execute(); $resToday=$stmtToday->get_result();
while($rowToday=$resToday->fetch_assoc()){
  $uidToday=(int)$rowToday['user_id'];
  $uStmtToday=$mysqli->prepare("UPDATE users SET status='nonaktif', freeze_end = DATE_ADD(CURDATE(), INTERVAL 14 DAY) WHERE user_id=?");
  $uStmtToday->bind_param('i',$uidToday); $uStmtToday->execute();
}

if(isset($_SESSION['user']) && isset($_SESSION['user']['user_id'])){
  $uid=(int)$_SESSION['user']['user_id'];
  $q=$mysqli->prepare("SELECT user_id,nama,email,password,role,divisi,status,freeze_end FROM users WHERE user_id=? LIMIT 1");
  $q->bind_param('i',$uid);
  if($q->execute()){
    $urow=$q->get_result()->fetch_assoc();
    if($urow){ $_SESSION['user']=$urow; }
  }
}
$cu_overdue=false;
if(isset($_SESSION['user'])){
  $uid=(int)$_SESSION['user']['user_id'];
  $stmt=$mysqli->prepare("SELECT COUNT(*) c FROM peminjaman WHERE user_id=? AND status='disetujui' AND tanggal_kembali < CURDATE()");
  $stmt->bind_param('i',$uid); $stmt->execute(); $r=$stmt->get_result()->fetch_assoc();
  $cu_overdue=((int)$r['c'])>0;
  
  if(!$cu_overdue){
    $stmtToday=$mysqli->prepare("SELECT COUNT(*) c FROM peminjaman p WHERE p.user_id=? AND p.status='disetujui' AND p.tanggal_kembali = CURDATE() AND NOT EXISTS (SELECT 1 FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id AND g.status IN ('menunggu', 'diterima'))");
    $stmtToday->bind_param('i',$uid); $stmtToday->execute(); $rToday=$stmtToday->get_result()->fetch_assoc();
    $cu_overdue=((int)$rToday['c'])>0;
  }
}
echo json_encode(['ok'=>true,'current_user_overdue'=>$cu_overdue]);
