<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('user');
$u=current_user(); $uid=(int)$u['user_id'];

$__stmt=$mysqli->prepare("SELECT status,freeze_end FROM users WHERE user_id=? LIMIT 1");
$__stmt->bind_param('i',$uid); $__stmt->execute(); $__row=$__stmt->get_result()->fetch_assoc();
if($__row){ $u['status']=$__row['status']; $u['freeze_end']=$__row['freeze_end']; $_SESSION['user']=array_merge($_SESSION['user'],$u); }

$__cntStmt=$mysqli->prepare("SELECT COUNT(*) c FROM peminjaman WHERE user_id=? AND status='disetujui' AND tanggal_kembali < CURDATE()");
$__cntStmt->bind_param('i',$uid); $__cntStmt->execute(); $__c=$__cntStmt->get_result()->fetch_assoc();
if((int)($__c['c']??0) > 0){ $__up=$mysqli->prepare("UPDATE users SET freeze_end = DATE_ADD(CURDATE(), INTERVAL 14 DAY) WHERE user_id=?"); $__up->bind_param('i',$uid); $__up->execute(); }

$__dueTodayStmt=$mysqli->prepare("SELECT COUNT(*) c FROM peminjaman p WHERE p.user_id=? AND p.status='disetujui' AND p.tanggal_kembali = CURDATE() AND NOT EXISTS (SELECT 1 FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id AND g.status IN ('menunggu', 'diterima'))");
$__dueTodayStmt->bind_param('i',$uid); $__dueTodayStmt->execute(); $__cToday=$__dueTodayStmt->get_result()->fetch_assoc();
if((int)($__cToday['c']??0) > 0){ $__upToday=$mysqli->prepare("UPDATE users SET freeze_end = DATE_ADD(CURDATE(), INTERVAL 14 DAY) WHERE user_id=?"); $__upToday->bind_param('i',$uid); $__upToday->execute(); }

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
$menunggu=$dipinjam=$dikembalikan=0;
$stmt=$mysqli->prepare("SELECT status,COUNT(*) c FROM peminjaman WHERE user_id=? GROUP BY status"); $stmt->bind_param('i',$uid); $stmt->execute(); $res=$stmt->get_result();
while($r=$res->fetch_assoc()){ if($r['status']==='menunggu')$menunggu=(int)$r['c']; if($r['status']==='disetujui')$dipinjam=(int)$r['c']; if($r['status']==='dikembalikan')$dikembalikan=(int)$r['c']; }
$latest=[]; $stmt=$mysqli->prepare("SELECT p.peminjaman_id,b.nama_barang,b.jenis_barang,p.asset_no,p.no_seri,p.tanggal_pinjam,p.tanggal_kembali,p.status,
  p.foto_peminjaman AS foto_before,
  (SELECT foto_pengembalian FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id ORDER BY g.pengembalian_id DESC LIMIT 1) AS foto_after,
  (SELECT catatan_admin FROM pengembalian g2 WHERE g2.peminjaman_id=p.peminjaman_id ORDER BY g2.pengembalian_id DESC LIMIT 1) AS catatan_admin,
  (SELECT tanggal_pengembalian FROM pengembalian g3 WHERE g3.peminjaman_id=p.peminjaman_id ORDER BY g3.pengembalian_id DESC LIMIT 1) AS tgl_after,
  p.alasan_peminjaman, p.alasan_penolakan
  FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang WHERE p.user_id=? ORDER BY p.peminjaman_id DESC LIMIT 5"); $stmt->bind_param('i',$uid); $stmt->execute(); $latest=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pending_returns=0; $stmt=$mysqli->prepare("SELECT COUNT(*) c FROM pengembalian g JOIN peminjaman p ON p.peminjaman_id=g.peminjaman_id WHERE p.user_id=? AND g.status='menunggu'"); $stmt->bind_param('i',$uid); $stmt->execute(); $pending_returns=(int)$stmt->get_result()->fetch_assoc()['c'];
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Dashboard User</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/../includes/user_nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px">Dashboard User</h1>
  <div class="muted" style="margin-bottom:14px">Selamat datang, <?php echo esc($u['nama']); ?>!</div>
  <?php if($__is_frozen): ?>
    <div class="account-status-alert" style="margin-bottom:20px; padding:16px; background: linear-gradient(135deg, #dc2626, #ef4444); color: white; border-radius:12px; border-left:4px solid #991b1b; box-shadow:0 4px 12px rgba(220,38,38,0.15);">
      <div style="display: flex; align-items: center; gap:12px;">
        <div style="font-size:24px;">🔒</div>
        <div>
          <strong style="font-size:16px; display:block; margin-bottom:4px;">Status Akun Dibekukan</strong>
          <div style="font-size:14px; line-height:1.5;">
            Akun Anda saat ini dibekukan hingga <strong><?php echo date('d F Y', strtotime($u['freeze_end'])); ?></strong>. 
            Anda tidak dapat mengajukan peminjaman baru selama masa pembekuan berlangsung.
          </div>
        </div>
      </div>
    </div>
  <?php endif; ?>
  
  <?php if(!empty($__h1_reminders)): ?>
    <div id="h1ReminderPopup" class="h1-reminder-popup" style="position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: var(--card); border: 1px solid var(--border); border-radius:12px; box-shadow:var(--shadow); padding:24px; max-width:400px; z-index:9999; animation:slideIn 0.3s ease-out;">
      <div style="text-align: center; margin-bottom:20px;">
        <div style="width: 48px; height: 48px; background: var(--pri); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 12px; font-size: 24px;">📅</div>
        <h3 style="margin: 0 0 8px 0; color: var(--fg); font-size: 18px; font-weight: 600;">Pengingat Pengembalian</h3>
        <p style="margin: 0; color: var(--muted); font-size: 14px;">Segera kembalikan barang Anda</p>
      </div>
      
      <div style="background: var(--bg); border: 1px solid var(--border); border-radius:8px; padding:12px; margin-bottom:16px;">
        <?php 
        $first_reminder = $__h1_reminders[0];
        $return_date = date('d F Y', strtotime($first_reminder['tanggal_kembali']));
        ?>
        <div style="display: flex; align-items: center; gap:8px; color: var(--fg); font-size: 14px;">
          <span style="color: var(--pri);">•</span>
          <span><?php echo esc($first_reminder['nama_barang']); ?></span>
          <span style="margin-left: auto; color: var(--pri); font-size: 12px; font-weight: 500;"><?php echo $return_date; ?></span>
        </div>
      </div>
      
      <div style="text-align: center;">
        <button onclick="closeH1Reminder()" style="background: var(--pri); color: white; border: none; padding: 10px 24px; border-radius:8px; font-size:14px; font-weight:500; cursor: pointer; transition: transform 0.2s;">
          OK
        </button>
      </div>
    </div>
    
    <div id="h1ReminderOverlay" style="position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); z-index:9998;" onclick="closeH1Reminder()"></div>
    
    <script>
      function closeH1Reminder() {
        const popup = document.getElementById('h1ReminderPopup');
        const overlay = document.getElementById('h1ReminderOverlay');
        if (popup) popup.style.display = 'none';
        if (overlay) overlay.style.display = 'none';
      }
    </script>
    
    <style>
      @keyframes slideIn {
        from {
          opacity: 0;
          transform: translate(-50%, -50%) scale(0.9);
        }
        to {
          opacity: 1;
          transform: translate(-50%, -50%) scale(1);
        }
      }
      
      .h1-reminder-popup button:hover {
        transform: translateY(-1px);
      }
    </style>
  <?php endif; ?>
  
                <div class="grid grid-3">
    <div class="card"><div>Menunggu Persetujuan</div><div style="font-size:32px;font-weight:700"><?php echo $menunggu; ?></div></div>
    <div class="card"><div>Sedang Dipinjam</div><div style="font-size:32px;font-weight:700"><?php echo $dipinjam; ?></div></div>
    <div class="card"><div>Sudah Dikembalikan</div><div style="font-size:32px;font-weight:700"><?php echo $dikembalikan; ?></div></div>
  </div>
  <div class="section">
    <div class="section-header">Peminjaman Terbaru</div>
    <div class="section-body">
      <?php if(!$latest){ echo '<div class="muted">Belum ada data.</div>'; } else { ?>
      <div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Barang</th><th>Tanggal Pinjam</th><th>Tanggal Kembali</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
      <?php $no=1; foreach($latest as $it): ?>
      <tr>
        <td><?php echo $no++; ?></td>
        <td><?php echo esc($it['nama_barang']); ?></td>
        <td><?php echo $it['tanggal_pinjam']?date('d-m-Y',strtotime($it['tanggal_pinjam'])):''; ?></td>
        <td><?php echo $it['tanggal_kembali']?date('d-m-Y',strtotime($it['tanggal_kembali'])):'-'; ?></td>
        <td><span class="badge <?php echo $it['status']==='dikembalikan'?'ok':($it['status']==='disetujui'?'pri':'bad'); ?>"><?php echo esc($it['status']); ?></span></td>
        <td class="td-actions">
          <div class="table-action-btns">
          <?php if($it['status']==='disetujui' && empty($it['foto_before'])): ?>
            <a class="btn small" href="/user/borrow_return.php" title="Upload Foto Peminjaman">Upload Foto Pinjam</a>
          <?php endif; ?>
          <button class="btn small" type="button"
            data-title="Detail Peminjaman Terbaru"
            data-nama="<?php echo esc($it['nama_barang']); ?>"
            data-jenis="<?php echo esc($it['jenis_barang']??'-'); ?>"
            data-asset="<?php echo esc($it['asset_no']??'-'); ?>"
            data-sn="<?php echo esc($it['no_seri']??'-'); ?>"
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
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody></table></div>
      <?php } ?>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
</body></html>
