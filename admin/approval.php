<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('admin');
$msg='';$err='';

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['type']??'')==='pinjam'){
  $pid=(int)($_POST['peminjaman_id']??0);
  $aksi=$_POST['aksi']??''; $asset=trim($_POST['asset_no']??''); $sn=trim($_POST['serial_no']??''); $alasan=trim($_POST['alasan']??'');
  if($aksi==='approve'){
    // Cek nomor aset dulu agar tidak salah pesan (mis. terbaca "sudah digunakan" saat aset kosong / belum dipilih).
    if ($asset === '') {
      $err = 'Nomor Aset harus dipilih';
    } elseif (!preg_match('/^[A-Z0-9\-\.\/]{2,64}$/', strtoupper($sn))) {
      $err = 'Format Nomor Seri tidak valid (gunakan huruf kapital/angka/-/.//, 2-64 karakter)';
    } else {
      $sn = strtoupper($sn);
      
      // Hanya pinjaman aktif lain yang memegang nomor yang sama (bukan baris pengajuan ini); setelah dikembalikan nomor bekas dipakai lagi.
      $check_asset = $mysqli->prepare("SELECT COUNT(*) as count FROM peminjaman WHERE asset_no = ? AND status = 'disetujui' AND peminjaman_id <> ?");
      $check_asset->bind_param('si', $asset, $pid);
      $check_asset->execute();
      $asset_used = $check_asset->get_result()->fetch_assoc();
      
      if ($asset_used && (int)$asset_used['count'] > 0) {
        $err = 'Nomor aset yang Anda pilih sudah dipakai untuk pinjaman aktif. Pilih nomor aset lain.';
      } else {
        
        $mysqli->begin_transaction();
        try {
          
          $q=$mysqli->prepare("SELECT p.id_barang, b.jenis_barang FROM peminjaman p JOIN barang b ON p.id_barang = b.id_barang WHERE p.peminjaman_id=? FOR UPDATE");
          $q->bind_param('i',$pid); $q->execute(); $row=$q->get_result()->fetch_assoc();
          if(!$row){ throw new Exception('Data peminjaman tidak ditemukan'); }
          $bid=(int)$row['id_barang'];
          $jenis_barang = $row['jenis_barang'];
          
          
          $expected_prefix = 'LGEIN-' . strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $jenis_barang), 0, 3)) . '-';
          if (strpos($asset, $expected_prefix) !== 0) {
            throw new Exception('Format Nomor Aset tidak valid untuk jenis barang ini');
          }
          
          
          $q2=$mysqli->prepare("SELECT stok FROM barang WHERE id_barang=? FOR UPDATE");
          $q2->bind_param('i',$bid); $q2->execute(); $srow=$q2->get_result()->fetch_assoc();
          if(!$srow || (int)$srow['stok']<=0){
            throw new Exception('Stok barang habis. Tidak dapat menyetujui.');
          }
          
          
          $stmt=$mysqli->prepare("UPDATE peminjaman SET status='disetujui', asset_no=?, no_seri=? WHERE peminjaman_id=?");
          $stmt->bind_param('ssi',$asset,$sn,$pid);
          $ok1=$stmt->execute();
          
          
          $u=$mysqli->prepare("UPDATE barang SET stok = stok - 1 WHERE id_barang=? AND stok>0");
          $u->bind_param('i',$bid); $u->execute(); $ok2=$u->affected_rows>0;
          
          if(!$ok1 || !$ok2){ 
            throw new Exception('Gagal menyetujui/kurangi stok'); 
          }
          
          $mysqli->commit();
          $_SESSION['flash_message'] = 'Peminjaman disetujui.';
          app_redirect('admin/approval.php');
        } catch(Exception $ex) {
          $mysqli->rollback();
          $err=$ex->getMessage();
        }
      }
    }
  }elseif($aksi==='tolak'){
    if(!$alasan){ $err='Mohon berikan alasan penolakan'; }
    else{
      $stmt=$mysqli->prepare("UPDATE peminjaman SET status='ditolak', alasan_penolakan=? WHERE peminjaman_id=?");
      $stmt->bind_param('si',$alasan,$pid);
      $ok=$stmt->execute();
      if($ok){
        $_SESSION['flash_message'] = 'Peminjaman ditolak.';
        app_redirect('admin/approval.php');
      }else{
        $msg='Gagal menolak peminjaman';
      }
    }
  }
}

if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['type']??'')==='kembali'){
  $gid=(int)($_POST['pengembalian_id']??0); $aksi=$_POST['aksi']??''; $cat=trim($_POST['catatan_admin']??''); $pid=(int)($_POST['peminjaman_id']??0);
  if($aksi==='approve'){
    
    $mysqli->begin_transaction();
    try{
      
      $q = $mysqli->prepare("SELECT p.id_barang, p.user_id, p.asset_no FROM peminjaman p WHERE p.peminjaman_id=? FOR UPDATE");
      $q->bind_param('i', $pid); 
      $q->execute(); 
      $row = $q->get_result()->fetch_assoc();
      
      if(!$row) { 
        throw new Exception('Data peminjaman tidak ditemukan'); 
      }
      
      $bid = (int)$row['id_barang'];
      $asset_no = $row['asset_no'] ?? '';
      $user_id = $row['user_id'] ?? 0;
      
      
      $stmt = $mysqli->prepare("UPDATE pengembalian SET status='diterima', catatan_admin=? WHERE pengembalian_id=?");
      $stmt->bind_param('si', $cat, $gid); 
      $ok1 = $stmt->execute();
      if(!$ok1) { 
        throw new Exception('Gagal update status pengembalian'); 
      }
      
      
      $upd_pinjam = $mysqli->prepare("UPDATE peminjaman SET status='dikembalikan' WHERE peminjaman_id=?");
      $upd_pinjam->bind_param('i', $pid);
      $ok2 = $upd_pinjam->execute();
      if(!$ok2) {
        throw new Exception('Gagal update status peminjaman');
      }
      
      
      if (!empty($asset_no)) {
        $u = $mysqli->prepare("UPDATE barang SET stok = stok + 1 WHERE id_barang=?");
        $u->bind_param('i', $bid); 
        $u->execute(); 
        $ok3 = $u->affected_rows > 0;
        
        if(!$ok3) {
          throw new Exception('Gagal menambah stok barang');
        }
      }
      
      
      if ($user_id) {
        $uf = $mysqli->prepare("UPDATE users SET freeze_end = NULL WHERE user_id = ?");
        $uf->bind_param('i', $user_id); 
        $uf->execute(); 
        $ok4 = $uf->affected_rows >= 0;
        
        if(!$ok4) {
          throw new Exception('Gagal mengaktifkan kembali akun pengguna');
        }
      }
      
      $mysqli->commit();
      $_SESSION['flash_message'] = 'Pengembalian disetujui.';
      app_redirect('admin/approval.php');
      
    } catch(Exception $ex) {
      $mysqli->rollback();
      $err = $ex->getMessage();
    }
  } elseif($aksi === 'tolak') {
    if(!$cat) { 
      $err = 'Alasan penolakan wajib'; 
    } else { 
      $stmt = $mysqli->prepare("UPDATE pengembalian SET status='ditolak', catatan_admin=? WHERE pengembalian_id=?"); 
      $stmt->bind_param('si', $cat, $gid); 
      $ok = $stmt->execute(); 
      if($ok){
        $_SESSION['flash_message'] = 'Pengembalian ditolak.';
        app_redirect('admin/approval.php');
      }else{
        $msg = 'Gagal menyimpan penolakan';
      }
    }
  }
}

$flash = $_SESSION['flash_message'] ?? '';
unset($_SESSION['flash_message']);
$pinjam=[]; $stmt=$mysqli->prepare("SELECT p.peminjaman_id,p.id_barang,u.nama,b.nama_barang,b.jenis_barang,p.tanggal_pinjam,p.tanggal_kembali FROM peminjaman p JOIN users u ON u.user_id=p.user_id JOIN barang b ON b.id_barang=p.id_barang WHERE p.status='menunggu' ORDER BY p.peminjaman_id DESC"); $stmt->execute(); $pinjam=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$kembali=[]; $stmt=$mysqli->prepare("SELECT g.pengembalian_id,g.peminjaman_id,u.nama,b.nama_barang,p.tanggal_pinjam,g.tanggal_pengembalian,g.foto_pengembalian,p.foto_peminjaman FROM pengembalian g JOIN peminjaman p ON p.peminjaman_id=g.peminjaman_id JOIN users u ON u.user_id=p.user_id JOIN barang b ON b.id_barang=p.id_barang WHERE g.status='menunggu' ORDER BY g.pengembalian_id DESC"); $stmt->execute(); $kembali=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);

require_once __DIR__.'/../includes/approval_state_sig.php';
$approval_page_sig = approval_state_signature($mysqli);
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Approval</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px">Approval Peminjaman & Pengembalian</h1>
  <?php if($flash) echo '<div class="badge ok badge-page-msg" role="status">'.esc($flash).'</div>'; ?>
  <?php if($err) echo '<div class="badge bad">'.esc($err).'</div>'; ?>
  <div class="section">
    <div class="section-header">Peminjaman Menunggu Approval<?php $c=count($pinjam); echo $c>0? ' ('.$c.')':''; ?></div>
    <div class="section-body">
      <div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Barang</th><th>User</th><th>Tanggal Pinjam</th><th>Tanggal Kembali</th><th>Aksi</th></tr></thead><tbody>
      <?php $no=1; foreach($pinjam as $p): ?>
        <tr>
          <td><?php echo $no++; ?></td>
          <td><?php echo esc($p['nama_barang']); ?></td>
          <td><?php echo esc($p['nama']); ?></td>
          <td><?php echo $p['tanggal_pinjam']?date('d-m-Y',strtotime($p['tanggal_pinjam'])):''; ?></td>
          <td><?php echo $p['tanggal_kembali']?date('d-m-Y',strtotime($p['tanggal_kembali'])):''; ?></td>
          <td>
            <details>
              <summary class="btn xsmall">Lihat Detail</summary>
              <div style="padding:8px 0">
                <form method="post">
                  <input type="hidden" name="type" value="pinjam">
                  <input type="hidden" name="peminjaman_id" value="<?php echo (int)$p['peminjaman_id']; ?>">
                  <label class="label">Nomor Aset</label>
                  <select class="input" name="asset_no" required>
                    <option value="">-- Pilih Nomor Aset --</option>
                    <?php 
                    
                    $available_assets = get_available_asset_numbers($p['id_barang'], $p['jenis_barang'], $mysqli);
                    foreach ($available_assets as $asset) {
                        echo '<option value="' . esc($asset) . '">' . esc($asset) . '</option>';
                    }
                    ?>
                  </select>
                  <label class="label">Nomor Seri</label>
                  <input class="input" type="text" name="serial_no" required placeholder="Contoh: ABC-12345" pattern="[A-Z0-9\-\.\/]{2,64}" title="Gunakan huruf kapital/angka/-/.//, 2-64 karakter">
                  <div style="margin-top:8px"><button class="btn xsmall" name="aksi" value="approve">Approve</button></div>
                </form>
                <form method="post" style="margin-top:8px">
                  <input type="hidden" name="type" value="pinjam">
                  <input type="hidden" name="peminjaman_id" value="<?php echo (int)$p['peminjaman_id']; ?>">
                  <label class="label">Alasan Penolakan</label>
                  <input class="input" type="text" name="alasan" required>
                  <div style="margin-top:8px"><button class="btn xsmall" name="aksi" value="tolak">Tolak</button></div>
                </form>
              </div>
            </details>
          </td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
    </div>
  </div>
  <div class="section" style="margin-top:14px">
    <div class="section-header">Pengembalian Menunggu Approval<?php $ck=count($kembali); echo $ck>0? ' ('.$ck.')':''; ?></div>
    <div class="section-body">
      <div class="table-wrap"><table class="table"><thead><tr><th>No</th><th>Barang</th><th>User</th><th>Tanggal Pinjam</th><th>Tanggal Kembali</th><th>Foto</th><th>Aksi</th></tr></thead><tbody>
      <?php $no=1; foreach($kembali as $g): ?>
        <tr>
          <td><?php echo $no++; ?></td>
          <td><?php echo esc($g['nama_barang']); ?></td>
          <td><?php echo esc($g['nama']); ?></td>
          <td><?php echo $g['tanggal_pinjam']?date('d-m-Y',strtotime($g['tanggal_pinjam'])):''; ?></td>
          <td><?php echo $g['tanggal_pengembalian']?date('d-m-Y',strtotime($g['tanggal_pengembalian'])):''; ?></td>
          <td>
            <div style="display:grid;grid-template-columns:1fr;row-gap:6px;justify-items:center">
              <div class="muted" style="font-weight:600;font-size:12px">Foto Pinjam</div>
              <?php if(!empty($g['foto_peminjaman'])){ $src1=upload_url($g['foto_peminjaman']); echo '<span class="thumb round" onclick="showImageModal(\''.esc($src1).'\')"><img src="'.esc($src1).'" alt="pinjam"></span>'; } ?>
              <div class="muted" style="font-weight:600;font-size:12px">Foto Kembali</div>
              <?php if(!empty($g['foto_pengembalian'])){ $src2=upload_url($g['foto_pengembalian']); echo '<span class="thumb round" onclick="showImageModal(\''.esc($src2).'\')"><img src="'.esc($src2).'" alt="kembali"></span>'; } ?>
            </div>
          </td>
          <td>
            <details>
              <summary class="btn xsmall">Lihat Detail</summary>
              <div style="padding:8px 0">
                <form method="post">
                  <input type="hidden" name="type" value="kembali">
                  <input type="hidden" name="pengembalian_id" value="<?php echo (int)$g['pengembalian_id']; ?>">
                  <input type="hidden" name="peminjaman_id" value="<?php echo (int)$g['peminjaman_id']; ?>">
                  <label class="label">Catatan Admin</label>
                  <input class="input" type="text" name="catatan_admin">
                  <div style="margin-top:8px"><button class="btn xsmall" name="aksi" value="approve">Approve</button></div>
                </form>
                <form method="post" style="margin-top:8px">
                  <input type="hidden" name="type" value="kembali">
                  <input type="hidden" name="pengembalian_id" value="<?php echo (int)$g['pengembalian_id']; ?>">
                  <input type="hidden" name="peminjaman_id" value="<?php echo (int)$g['peminjaman_id']; ?>">
                  <label class="label">Alasan Penolakan</label>
                  <input class="input" type="text" name="catatan_admin" required>
                  <div style="margin-top:8px"><button class="btn xsmall" name="aksi" value="tolak">Tolak</button></div>
                </form>
              </div>
            </details>
          </td>
        </tr>
      <?php endforeach; ?></tbody></table></div>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
<script>
(function(){
  var el = document.querySelector('.container > .badge-page-msg.badge.ok');
  if(!el) return;
  setTimeout(function(){
    el.style.transition = 'opacity .2s ease';
    el.style.opacity = '0';
    setTimeout(function(){ if(el.parentNode) el.remove(); }, 200);
  }, 1500);
})();
</script>
<script>
(function(){
  var initialSig = <?php echo json_encode($approval_page_sig, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
  var intervalMs = 5000;
  function tick(){
    if (document.hidden) return;
    fetch('/api/admin_approval_state.php', { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json' } })
      .then(function(r){
        if (!r.ok) return null;
        return r.json();
      })
      .then(function(d){
        if (!d || !d.ok || !d.sig || d.sig === initialSig) return;
        location.reload();
      })
      .catch(function(){});
  }
  setInterval(tick, intervalMs);
  setTimeout(tick, 800);
  document.addEventListener('visibilitychange', function(){
    if (!document.hidden) {
      tick();
      setTimeout(tick, 400);
    }
  });
  window.addEventListener('focus', function(){
    if (!document.hidden) tick();
  });
  window.addEventListener('pageshow', function(ev){
    if (ev.persisted) tick();
  });
})();
</script>
</body></html>
