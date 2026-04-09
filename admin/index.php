<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login();
require_role('admin');

$barang=0;$dipinjam=0;$pending=0;$beku=0;
$stmt=$mysqli->prepare("SELECT COUNT(*) c FROM barang");$stmt->execute();$barang=(int)$stmt->get_result()->fetch_assoc()['c'];
$stmt=$mysqli->prepare("SELECT COUNT(*) c FROM peminjaman WHERE status='disetujui'");$stmt->execute();$dipinjam=(int)$stmt->get_result()->fetch_assoc()['c'];
$stmt=$mysqli->prepare("SELECT COUNT(*) c FROM peminjaman WHERE status='menunggu'");$stmt->execute();$r1=(int)$stmt->get_result()->fetch_assoc()['c'];
$stmt=$mysqli->prepare("SELECT COUNT(*) c FROM pengembalian WHERE status='menunggu'");$stmt->execute();$r2=(int)$stmt->get_result()->fetch_assoc()['c'];
$pending=$r1+$r2;
$stmt=$mysqli->prepare("SELECT COUNT(*) c FROM users WHERE status='nonaktif'");$stmt->execute();$beku=(int)$stmt->get_result()->fetch_assoc()['c'];

$latest=[];
$stmt=$mysqli->prepare("SELECT p.peminjaman_id,u.nama AS nama_user,b.nama_barang,b.jenis_barang,p.tanggal_pinjam,p.tanggal_kembali,p.status,p.asset_no,p.no_seri,
 (SELECT g.foto_pengembalian FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id ORDER BY g.pengembalian_id DESC LIMIT 1) AS foto_after,
 (SELECT g2.catatan_admin FROM pengembalian g2 WHERE g2.peminjaman_id=p.peminjaman_id ORDER BY g2.pengembalian_id DESC LIMIT 1) AS catatan_admin,
 (SELECT g3.tanggal_pengembalian FROM pengembalian g3 WHERE g3.peminjaman_id=p.peminjaman_id ORDER BY g3.pengembalian_id DESC LIMIT 1) AS tgl_after,
 p.foto_peminjaman AS foto_before,
 p.alasan_peminjaman, p.alasan_penolakan
 FROM peminjaman p JOIN users u ON u.user_id=p.user_id JOIN barang b ON b.id_barang=p.id_barang ORDER BY p.peminjaman_id DESC LIMIT 5");
$stmt->execute();$latest=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Dashboard Admin</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px">Dashboard Admin</h1>
  <div class="muted" style="margin-bottom:14px">Selamat datang, <?php echo esc(current_user()['nama']); ?>!</div>
  <div class="grid grid-3">
    <div class="card"><div>Total Barang</div><div style="font-size:32px;font-weight:700"><?php echo $barang; ?></div></div>
    <div class="card"><div>Barang Dipinjam</div><div style="font-size:32px;font-weight:700"><?php echo $dipinjam; ?></div></div>
    <div class="card"><div>Permintaan Pending</div><div style="font-size:32px;font-weight:700"><?php echo $pending; ?></div></div>
    <div class="card"><div>Akun Dibekukan</div><div style="font-size:32px;font-weight:700"><?php echo $beku; ?></div></div>
  </div>
  <div class="section">
    <div class="section-header">Peminjaman Terbaru</div>
    <div class="section-body">
      <?php if(!$latest){ echo '<div class="muted">Belum ada data.</div>'; } else { ?>
      <div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Nama User</th><th>Barang</th><th>Tanggal Pinjam</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      <?php $no=1; foreach($latest as $it): ?>
        <tr>
          <td><?php echo $no++; ?></td>
          <td><?php echo esc($it['nama_user']); ?></td>
          <td><?php echo esc($it['nama_barang']); ?></td>
          <td><?php echo $it['tanggal_pinjam']?date('d-m-Y',strtotime($it['tanggal_pinjam'])):''; ?></td>
          <td><span class="badge <?php echo $it['status']==='disetujui'?'pri':($it['status']==='dikembalikan'?'ok':($it['status']==='ditolak'?'bad':'')); ?>"><?php echo esc($it['status']); ?></span></td>
          <td>
            <button class="btn medium" type="button"
              data-title="Detail Peminjaman Terbaru"
              data-nama="<?php echo esc($it['nama_barang']); ?>"
              data-jenis="<?php echo esc($it['jenis_barang']?:'-'); ?>"
              data-asset="<?php echo esc($it['asset_no']?:''); ?>"
              data-sn="<?php echo esc($it['no_seri']?:''); ?>"
              data-status="<?php echo esc($it['status']); ?>"
              data-tpinjam="<?php echo $it['tanggal_pinjam']?date('d-m-Y',strtotime($it['tanggal_pinjam'])):''; ?>"
              data-tkembali="<?php echo $it['tanggal_kembali']?date('d-m-Y',strtotime($it['tanggal_kembali'])):''; ?>"
              data-tkembaliaktual="<?php echo ($it['status']==='dikembalikan' && !empty($it['tgl_after']))?date('d-m-Y',strtotime($it['tgl_after'])):''; ?>"
              data-before="<?php echo $it['foto_before']?esc(upload_url($it['foto_before'])):''; ?>"
              data-after="<?php echo $it['foto_after']?esc(upload_url($it['foto_after'])):''; ?>"
              data-alasan="<?php echo esc($it['alasan_peminjaman']??''); ?>"
              data-catatanadmin="<?php echo isset($it['catatan_admin']) && trim((string)$it['catatan_admin'])!=='' ? esc($it['catatan_admin']) : ''; ?>"
              data-alasanpenolakan="<?php echo isset($it['alasan_penolakan']) && trim((string)$it['alasan_penolakan'])!=='' ? esc($it['alasan_penolakan']) : ''; ?>"
              onclick="openDetail(this)">Lihat Detail</button>
          </td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
      <?php } ?>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
</body></html>
