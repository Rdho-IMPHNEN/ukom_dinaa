<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login();
require_role('user');
$u=current_user();$uid=(int)$u['user_id'];

$__stmt=$mysqli->prepare("SELECT status,freeze_end FROM users WHERE user_id=? LIMIT 1");
$__stmt->bind_param('i',$uid); $__stmt->execute(); $__row=$__stmt->get_result()->fetch_assoc();
if($__row){ $u['status']=$__row['status']; $u['freeze_end']=$__row['freeze_end']; $_SESSION['user']=array_merge($_SESSION['user'],$u); }
$__is_frozen = (!empty($u['freeze_end']) && $u['freeze_end'] > date('Y-m-d'));

$__due_reminders = [];
$__reminder_stmt = $mysqli->prepare("
  SELECT p.peminjaman_id, b.nama_barang, p.tanggal_kembali, DATEDIFF(CURDATE(), p.tanggal_kembali) as days_overdue
  FROM peminjaman p 
  JOIN barang b ON b.id_barang = p.id_barang 
  WHERE p.user_id = ? 
  AND p.status = 'disetujui' 
  AND p.tanggal_kembali < CURDATE()
  AND NOT EXISTS (
    SELECT 1 FROM pengembalian g 
    WHERE g.peminjaman_id = p.peminjaman_id 
    AND g.status IN ('menunggu', 'diterima')
  )
");
$__reminder_stmt->bind_param('i', $uid);
$__reminder_stmt->execute();
$__due_reminders = $__reminder_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$__h1_reminders = [];
$__h1_stmt = $mysqli->prepare("
  SELECT p.peminjaman_id, b.nama_barang, p.tanggal_kembali, DATEDIFF(CURDATE(), p.tanggal_kembali) as days_active
  FROM peminjaman p 
  JOIN barang b ON b.id_barang = p.id_barang 
  WHERE p.user_id = ? 
  AND p.status = 'disetujui' 
  AND p.tanggal_kembali <= CURDATE()
  AND NOT EXISTS (
    SELECT 1 FROM pengembalian g 
    WHERE g.peminjaman_id = p.peminjaman_id 
    AND g.status IN ('menunggu', 'diterima')
  )
");
$__h1_stmt->bind_param('i', $uid);
$__h1_stmt->execute();
$__h1_reminders = $__h1_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$f_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$f_start = isset($_GET['start']) ? trim($_GET['start']) : '';
$f_end   = isset($_GET['end']) ? trim($_GET['end']) : '';
$normalizeDate = function($s){
  $s = trim((string)$s);
  if ($s==='') return '';
  $fmts = ['Y-m-d','d/m/Y','m/d/Y','d-m-Y','m-d-Y'];
  foreach($fmts as $fmt){
    $dt = DateTime::createFromFormat($fmt, $s);
    if ($dt && $dt->format($fmt) === $s) { return $dt->format('Y-m-d'); }
  }
  if (preg_match('/^\d{4}-\d{2}-\d{2}/',$s)) { return substr($s,0,10); }
  return '';
};
$startNorm = $normalizeDate($f_start);
$endNorm = $normalizeDate($f_end);
$conds=["p.user_id=?"]; $types='i'; $vals=[$uid];
if($f_status!=='' && in_array($f_status,['menunggu','disetujui','ditolak','dikembalikan'])){ $conds[]='p.status=?'; $types.='s'; $vals[]=$f_status; }
if($startNorm!==''){ $conds[]='DATE(p.tanggal_pinjam) >= ?'; $types.='s'; $vals[]=$startNorm; }
if($endNorm!==''){ $conds[]='DATE(p.tanggal_pinjam) <= ?'; $types.='s'; $vals[]=$endNorm; }
$where = implode(' AND ',$conds);
$sql="SELECT p.peminjaman_id, b.nama_barang, b.jenis_barang, p.asset_no, p.no_seri, p.tanggal_pinjam, p.tanggal_kembali, p.status,
       p.alasan_peminjaman, p.alasan_penolakan, p.foto_peminjaman AS foto_before,
       (SELECT foto_pengembalian FROM pengembalian pg WHERE pg.peminjaman_id=p.peminjaman_id ORDER BY pg.pengembalian_id DESC LIMIT 1) as foto_pengembalian,
       (SELECT tanggal_pengembalian FROM pengembalian pg3 WHERE pg3.peminjaman_id=p.peminjaman_id ORDER BY pg3.pengembalian_id DESC LIMIT 1) as tgl_after,
       (SELECT catatan_admin FROM pengembalian pg2 WHERE pg2.peminjaman_id=p.peminjaman_id ORDER BY pg2.pengembalian_id DESC LIMIT 1) as catatan_admin
      FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang WHERE $where ORDER BY p.peminjaman_id DESC";
$stmt=$mysqli->prepare($sql); $stmt->bind_param($types, ...$vals); $stmt->execute(); $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Riwayat Peminjaman</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/../includes/user_nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px">Riwayat Peminjaman</h1>
    
    
    <div class="section">
    <div class="section-header">Filter</div>
    <div class="section-body">
      <form method="get" class="grid filter-form-grid">
        <div>
          <label class="label">Status</label>
          <select class="input" name="status">
            <option value="">Semua Status</option>
            <?php foreach(['menunggu','disetujui','ditolak','dikembalikan'] as $s){ $sel=($f_status===$s)?'selected':''; echo "<option value=\"$s\" $sel>".ucfirst($s)."</option>"; } ?>
          </select>
        </div>
        <div>
          <label class="label">Tanggal Mulai</label>
          <input class="input" type="date" name="start" value="<?php echo esc($startNorm); ?>">
        </div>
        <div>
          <label class="label">Tanggal Akhir</label>
          <input class="input" type="date" name="end" value="<?php echo esc($endNorm); ?>">
        </div>
        <div class="report-filter-actions-wrap">
          <div class="report-filter-actions">
            <button class="btn small" type="submit">Filter</button>
            <a class="btn small secondary" href="/user/history.php">Reset</a>
            <a class="btn small" href="<?php echo '/user/history_pdf.php?status='.urlencode($f_status).'&start='.urlencode($startNorm).'&end='.urlencode($endNorm); ?>" target="_blank" rel="noopener">Cetak PDF</a>
          </div>
        </div>
      </form>
    </div>
  </div>
  <div class="section" style="margin-top:14px">
    <div class="section-header">Data Riwayat</div>
    <div class="section-body">
      <?php $showCatAdm = ($f_status==='dikembalikan'); $showTolak = ($f_status==='ditolak'); ?>
      <table class="table table-report">
        <thead><tr>
          <th style="padding:10px 12px;font-size:14px">No</th>
          <th style="padding:10px 12px;font-size:14px">Nama Barang</th>
          <th style="padding:10px 12px;font-size:14px">Status</th>
          <th style="padding:10px 12px;font-size:14px">Tanggal Pinjam</th>
          <th style="padding:10px 12px;font-size:14px">Aksi</th>
        </tr></thead>
        <tbody>
        <?php $no=1; foreach($rows as $r): ?>
          <tr>
            <td><?php echo $no++; ?></td>
            <td><?php echo esc($r['nama_barang']); ?></td>
            <td><?php echo esc($r['status']?:''); ?></td>
            <td><?php echo $r['tanggal_pinjam']?date('d-m-Y',strtotime($r['tanggal_pinjam'])):''; ?></td>
            <td>
              <button class="btn small" type="button"
                data-title="Detail Riwayat Peminjaman"
                data-nama="<?php echo esc($r['nama_barang']); ?>"
                data-jenis="<?php echo esc($r['jenis_barang']??''); ?>"
                data-asset="<?php echo esc($r['asset_no']??''); ?>"
                data-sn="<?php echo esc($r['no_seri']??''); ?>"
                data-status="<?php echo esc($r['status']?:''); ?>"
                data-tpinjam="<?php echo $r['tanggal_pinjam']?date('d-m-Y',strtotime($r['tanggal_pinjam'])):''; ?>"
                data-tkembali="<?php echo $r['tanggal_kembali']?date('d-m-Y',strtotime($r['tanggal_kembali'])):''; ?>"
                data-tkembaliaktual="<?php echo ($r['status']==='dikembalikan' && !empty($r['tgl_after']))?date('d-m-Y',strtotime($r['tgl_after'])):''; ?>"
                data-before="<?php echo $r['foto_before']?esc(upload_url($r['foto_before'])):''; ?>"
                data-after="<?php echo $r['foto_pengembalian']?esc(upload_url($r['foto_pengembalian'])):''; ?>"
                data-alasan="<?php echo esc($r['alasan_peminjaman']??''); ?>"
                data-catatanadmin="<?php echo isset($r['catatan_admin']) && trim((string)$r['catatan_admin'])!=='' ? esc($r['catatan_admin']) : ''; ?>"
                data-alasanpenolakan="<?php echo isset($r['alasan_penolakan']) && trim((string)$r['alasan_penolakan'])!=='' ? esc($r['alasan_penolakan']) : ''; ?>"
                onclick="openDetail(this)">Lihat Detail</button>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
</body></html>
