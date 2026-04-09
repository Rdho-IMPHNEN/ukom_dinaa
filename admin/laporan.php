<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('admin');

$f_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$f_start  = isset($_GET['start']) ? trim($_GET['start']) : (isset($_GET['from']) ? trim($_GET['from']) : '');
$f_end    = isset($_GET['end']) ? trim($_GET['end']) : (isset($_GET['to']) ? trim($_GET['to']) : '');
$f_user   = isset($_GET['user']) ? (int)$_GET['user'] : 0;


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
$endNorm   = $normalizeDate($f_end);
$conds = ["1=1"]; $types=''; $vals=[];
if ($f_status !== '' && in_array($f_status,['menunggu','disetujui','ditolak','dikembalikan'])){ $conds[]='p.status=?'; $types.='s'; $vals[]=$f_status; }
if ($startNorm !== ''){ $conds[]='DATE(p.tanggal_pinjam) >= ?'; $types.='s'; $vals[]=$startNorm; }
if ($endNorm !== ''){
  
  $dtEnd = DateTime::createFromFormat('Y-m-d', $endNorm);
  if ($dtEnd){ $f_end_next = $dtEnd->modify('+1 day')->format('Y-m-d'); } else { $f_end_next = $endNorm; }
  $conds[]='DATE(p.tanggal_pinjam) < ?';
  $types.='s';
  $vals[]=$f_end_next;
}
if ($f_user > 0){ $conds[]='u.user_id = ?'; $types.='i'; $vals[]=$f_user; }
$where = implode(' AND ',$conds);
$sql="SELECT p.peminjaman_id,b.nama_barang,b.jenis_barang,u.nama,p.asset_no,p.no_seri,
p.alasan_peminjaman, p.alasan_penolakan,
p.status,p.tanggal_pinjam,p.tanggal_kembali,
p.foto_peminjaman AS foto_before,
(SELECT foto_pengembalian FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id ORDER BY g.pengembalian_id DESC LIMIT 1) foto_after,
(SELECT tanggal_pengembalian FROM pengembalian g2 WHERE g2.peminjaman_id=p.peminjaman_id ORDER BY g2.pengembalian_id DESC LIMIT 1) tgl_after,
(SELECT catatan_admin FROM pengembalian g3 WHERE g3.peminjaman_id=p.peminjaman_id ORDER BY g3.pengembalian_id DESC LIMIT 1) catatan_admin
FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang JOIN users u ON u.user_id=p.user_id WHERE $where ORDER BY p.peminjaman_id DESC";
$stmt=$mysqli->prepare($sql);
if ($types){
  $bind = [$types];
  foreach ($vals as $k => &$v) { $bind[] = &$vals[$k]; }
  call_user_func_array([$stmt, 'bind_param'], $bind);
}
$stmt->execute();
$res = $stmt->get_result();
$rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
$userOpts=[]; $us=$mysqli->prepare("SELECT user_id,nama FROM users ORDER BY nama"); $us->execute(); $userOpts=$us->get_result()->fetch_all(MYSQLI_ASSOC);

if (isset($_GET['debug'])){
  echo '<pre style="white-space:pre-wrap">WHERE: '.htmlspecialchars($where)."\n";
  echo 'types: '.htmlspecialchars($types)."\n";
  echo 'params: '.htmlspecialchars(json_encode($vals))."\n";
  echo 'mysqli_error: '.htmlspecialchars($stmt->error ?: '(none)')."\n";
  echo 'row_count: '.count($rows)."\n";
  $samples = array_slice(array_map(function($r){return $r['tanggal_pinjam'] ?? '';}, $rows),0,5);
  echo 'sample_tanggal_pinjam: '.htmlspecialchars(json_encode($samples))."</pre>";
}
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Report</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px">Report</h1>
  <div class="section">
    <div class="section-header">Filter</div>
    <div class="section-body">
      <form method="get" class="grid filter-form-grid">
        <div>
          <label class="label">Tanggal Mulai</label>
          <input class="input" type="date" name="start" value="<?php echo esc($startNorm); ?>">
        </div>
        <div>
          <label class="label">Tanggal Akhir</label>
          <input class="input" type="date" name="end" value="<?php echo esc($endNorm); ?>">
        </div>
        <div>
          <label class="label">Status</label>
          <select class="input" name="status">
            <option value="">Semua Status</option>
            <?php foreach(['menunggu','disetujui','ditolak','dikembalikan'] as $s){ $sel = ($f_status===$s)?'selected':''; echo "<option value=\"$s\" $sel>".ucfirst($s)."</option>"; } ?>
          </select>
        </div>
        <div>
          <label class="label">User</label>
          <select class="input" name="user">
            <option value="0">Semua User</option>
            <?php foreach($userOpts as $u){ $sel = ($f_user===(int)$u['user_id'])?'selected':''; echo '<option value="'.(int)$u['user_id'].'" '.$sel.'>'.esc($u['nama']).'</option>'; } ?>
          </select>
        </div>
        <div class="filter-form-actions-row">
          <button class="btn medium" type="submit">Filter</button>
          <a class="btn secondary medium" href="/admin/laporan.php">Reset</a>
          <a class="btn medium" href="<?php echo '/admin/cetak_pdf.php?status='.urlencode($f_status).'&start='.urlencode($startNorm).'&end='.urlencode($endNorm).'&user='.urlencode((string)$f_user); ?>" target="_blank">Cetak PDF</a>
        </div>
      </form>
    </div>
  </div>
  <div class="section" style="margin-top:14px">
    <div class="section-header">Data Report</div>
    <div class="section-body">
      <div class="table-wrap">
      <?php $showCatAdm = ($f_status==='dikembalikan'); $showTolak = ($f_status==='ditolak'); ?>
      <table class="table table-sticky-action table-report">
        <thead><tr>
          <th style="padding:10px 12px;font-size:14px">No</th>
          <th style="padding:10px 12px;font-size:14px">Barang</th>
          <th style="padding:10px 12px;font-size:14px">User</th>
          <th style="padding:10px 12px;font-size:14px">Status</th>
          <th style="padding:10px 12px;font-size:14px">Tanggal Pinjam</th>
          <th style="padding:10px 12px;font-size:14px">Aksi</th>
        </tr></thead>
        <tbody>
        <?php $no=1; foreach($rows as $r): ?>
          <tr>
            <td><?php echo $no++; ?></td>
            <td><?php echo esc($r['nama_barang']); ?></td>
            <td><?php echo esc($r['nama']); ?></td>
            <td><?php echo esc($r['status']); ?></td>
            <td><?php echo $r['tanggal_pinjam']?date('d-m-Y',strtotime($r['tanggal_pinjam'])):''; ?></td>
            <td>
              <button class="btn medium" type="button"
                data-title="Detail Report Peminjaman"
                data-nama="<?php echo esc($r['nama_barang']); ?>"
                data-asset="<?php echo esc($r['asset_no']?:''); ?>"
                data-jenis="<?php echo esc($r['jenis_barang']?:'-'); ?>"
                data-sn="<?php echo esc($r['no_seri']?:''); ?>"
                data-status="<?php echo esc($r['status']); ?>"
                data-tpinjam="<?php echo $r['tanggal_pinjam']?date('d-m-Y',strtotime($r['tanggal_pinjam'])):''; ?>"
                data-tkembali="<?php echo $r['tanggal_kembali']?date('d-m-Y',strtotime($r['tanggal_kembali'])):''; ?>"
                data-tkembaliaktual="<?php echo ($r['status']==='dikembalikan' && !empty($r['tgl_after']))?date('d-m-Y',strtotime($r['tgl_after'])):''; ?>"
                data-before="<?php echo $r['foto_before']?esc(upload_url($r['foto_before'])):''; ?>"
                data-after="<?php echo $r['foto_after']?esc(upload_url($r['foto_after'])):''; ?>"
                data-alasan="<?php $alasan = trim((string)($r['alasan_peminjaman']??'')); if(preg_match('/^\s*SN\s*:/i',$alasan)) $alasan=''; echo esc($alasan); ?>"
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
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
</body></html>
