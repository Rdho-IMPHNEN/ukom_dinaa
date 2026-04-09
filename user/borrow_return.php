<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('user');
$u=current_user(); $uid=(int)$u['user_id'];

$__stmt=$mysqli->prepare("SELECT status,freeze_end FROM users WHERE user_id=? LIMIT 1");
$__stmt->bind_param('i',$uid); $__stmt->execute(); $__row=$__stmt->get_result()->fetch_assoc();
if($__row){ $u['status']=$__row['status']; $u['freeze_end']=$__row['freeze_end']; $_SESSION['user']=array_merge($_SESSION['user'],$u); }
$is_frozen = (!empty($u['freeze_end']) && $u['freeze_end'] > date('Y-m-d'));

$barang=[]; $stmt=$mysqli->prepare("SELECT id_barang,nama_barang,jenis_barang FROM barang ORDER BY nama_barang"); $stmt->execute(); $res=$stmt->get_result(); while($r=$res->fetch_assoc()) $barang[]=$r;
$jenis_list=[]; foreach($barang as $b){ $jb=trim($b['jenis_barang']?:''); if($jb!=='' && !in_array($jb,$jenis_list,true)) $jenis_list[]=$jb; }
$has_active=false; $stmt=$mysqli->prepare("SELECT COUNT(*) c FROM peminjaman p WHERE user_id=? AND status='disetujui' AND NOT EXISTS (SELECT 1 FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id AND g.status IN ('menunggu', 'diterima'))"); $stmt->bind_param('i',$uid); $stmt->execute(); $c=$stmt->get_result()->fetch_assoc(); $has_active=((int)$c['c'])>0;
$msg=''; $err='';

if($_SERVER['REQUEST_METHOD']==='POST' && get('act')==='upload_pinjam'){
  $pid=(int)($_POST['peminjaman_id']??0);
  $errUp='';
  $q=$mysqli->prepare("SELECT p.user_id,p.status,p.foto_peminjaman FROM peminjaman p WHERE p.peminjaman_id=?");
  $q->bind_param('i',$pid); $q->execute(); $row=$q->get_result()->fetch_assoc();
  if(!$row || (int)$row['user_id']!==$uid){ $errUp='Data tidak ditemukan'; }
  elseif($row['status']!=='disetujui'){ $errUp='Upload foto hanya setelah peminjaman disetujui admin'; }
  elseif(!empty($row['foto_peminjaman'])){ $errUp='Foto peminjaman sudah ada'; }
  else{
    if(!isset($_FILES['foto_peminjaman']) || $_FILES['foto_peminjaman']['error']!==UPLOAD_ERR_OK){ $errUp='File tidak valid'; }
    else{
      $f=$_FILES['foto_peminjaman'];
      if($f['size']>2*1024*1024){ $errUp='Maksimal 2MB'; }
      else{
        $fi=new finfo(FILEINFO_MIME_TYPE); $mime=$fi->file($f['tmp_name']);
        $ext=($mime==='image/jpeg'?'jpg':($mime==='image/png'?'png':''));
        if(!$ext){ $errUp='Hanya JPG/PNG'; }
        else{
          $base=realpath(__DIR__.'/../assets/uploads'); if($base===false){ $base=__DIR__.'/../assets/uploads'; }
          $sub='foto_peminjaman'; $path=$base.DIRECTORY_SEPARATOR.$sub; if(!is_dir($path)){ @mkdir($path,0775,true); }
          $name='pinjam_'.date('Ymd_His').'_'.$uid.'_'.$pid.'.'.$ext; $dest=$path.DIRECTORY_SEPARATOR.$name;
          if(move_uploaded_file($f['tmp_name'],$dest)){
            $rel=$sub.'/'.$name;
            $up=$mysqli->prepare("UPDATE peminjaman SET foto_peminjaman=? WHERE peminjaman_id=? AND user_id=?");
            $up->bind_param('sii',$rel,$pid,$uid);
            if($up->execute()){ app_redirect('user/borrow_return.php?uploaded=1'); }
            else { $errUp='Gagal update database'; }
          } else { $errUp='Gagal menyimpan file'; }
        }
      }
    }
  }
  if($errUp){ app_redirect('user/borrow_return.php?uploaded=0&err='.urlencode($errUp)); }
}
if($_SERVER['REQUEST_METHOD']==='POST' && get('act')==='pinjam'){
  if($is_frozen){ $err='Akun Anda dibekukan hingga '.esc($u['freeze_end']).'. Tidak dapat mengajukan peminjaman baru.'; }
  else if($has_active){ $err='Anda masih memiliki barang yang belum dikembalikan. Silakan kembalikan terlebih dahulu sebelum meminjam lagi.'; }
  else { $id_barang=(int)($_POST['id_barang']??0); $tgl_pinjam=trim($_POST['tanggal_pinjam']??''); $tgl_kembali=trim($_POST['tanggal_kembali']??''); $alasan=trim($_POST['alasan']??''); if(!$id_barang||!$tgl_pinjam||!$tgl_kembali){ $err='Lengkapi semua field wajib'; } else if(!preg_match('/^\d{4}-\d{2}-\d{2}$/',$tgl_pinjam)||!preg_match('/^\d{4}-\d{2}-\d{2}$/',$tgl_kembali)){ $err='Format tanggal tidak valid (YYYY-MM-DD)'; } else if(strtotime($tgl_kembali)<strtotime($tgl_pinjam)){ $err='Tanggal kembali tidak boleh sebelum tanggal pinjam'; } else { $stmt=$mysqli->prepare("INSERT INTO peminjaman (user_id,id_barang,tanggal_pinjam,tanggal_kembali,status,alasan_peminjaman) VALUES (?,?,?,?, 'menunggu', ?)"); $stmt->bind_param('iisss',$uid,$id_barang,$tgl_pinjam,$tgl_kembali,$alasan); if($stmt->execute()) $msg='Pengajuan peminjaman dikirim dan menunggu persetujuan admin.'; else $err='Gagal mengajukan.'; } }
}
$pinjaman_aktif=[]; $stmt=$mysqli->prepare("SELECT p.peminjaman_id,b.nama_barang,b.jenis_barang,p.asset_no,p.no_seri,p.tanggal_pinjam,p.tanggal_kembali,p.foto_peminjaman,p.status FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang WHERE p.user_id=? AND p.status IN ('menunggu','disetujui') ORDER BY FIELD(p.status,'menunggu','disetujui'), p.peminjaman_id DESC"); $stmt->bind_param('i',$uid); $stmt->execute(); $res=$stmt->get_result(); while($r=$res->fetch_assoc()) $pinjaman_aktif[]=$r;

$returns=[]; $stmt=$mysqli->prepare("SELECT g.pengembalian_id,g.peminjaman_id,g.status,g.foto_pengembalian,p.tanggal_pinjam,p.tanggal_kembali,p.foto_peminjaman,p.asset_no,p.no_seri,b.nama_barang,b.jenis_barang FROM pengembalian g JOIN peminjaman p ON p.peminjaman_id=g.peminjaman_id JOIN barang b ON b.id_barang=p.id_barang WHERE p.user_id=? AND g.status='menunggu' ORDER BY g.pengembalian_id DESC"); $stmt->bind_param('i',$uid); $stmt->execute(); $res=$stmt->get_result(); while($r=$res->fetch_assoc()) $returns[]=$r;

$eligible=[]; $q=$mysqli->prepare("SELECT p.peminjaman_id,b.nama_barang,b.jenis_barang,p.asset_no,p.no_seri,p.tanggal_pinjam,p.tanggal_kembali,p.foto_peminjaman FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang WHERE p.user_id=? AND p.status='disetujui' AND p.foto_peminjaman IS NOT NULL AND p.foto_peminjaman<>'' AND NOT EXISTS (SELECT 1 FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id AND g.status IN ('menunggu','diterima')) ORDER BY p.peminjaman_id DESC"); $q->bind_param('i',$uid); $q->execute(); $res2=$q->get_result(); while($r=$res2->fetch_assoc()) $eligible[]=$r;

require_once __DIR__.'/../includes/borrow_state_sig.php';
$borrow_page_sig = borrow_state_signature($mysqli, $uid);
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Peminjaman & Pengembalian</title></head>
<body class="page-borrow-return" data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/../includes/user_nav.php'; ?>
<div class="container form-user-page">
  <?php if($msg) echo '<div class="badge ok badge-page-msg form-user-flash" role="status">'.esc($msg).'</div>'; ?>
  <?php if($err) echo '<div class="badge bad form-user-flash">'.esc($err).'</div>'; ?>
  
  <h1 style="margin:6px 0 10px">Form Peminjaman & Pengembalian</h1>

  <div class="grid grid-3">
    <div class="card">
      <h3 style="margin-top:0">Ajukan Peminjaman</h3>
      <form method="post" action="?act=pinjam" onsubmit="return requireFields(this,['id_barang','tanggal_pinjam','tanggal_kembali'])">
        <label class="label">Jenis Barang</label>
        <select class="input" id="jenis_select" <?php echo ($has_active||$is_frozen)?'disabled':''; ?>>
          <option value="">-- Pilih Jenis --</option>
          <?php foreach($jenis_list as $j){ echo '<option value="'.esc($j).'">'.esc($j).'</option>'; } ?>
        </select>
        <label class="label">Nama Barang</label>
        <select class="input" name="id_barang" id="barang_select" <?php echo ($has_active||$is_frozen)?'disabled':''; ?>>
          <option value="">-- Pilih Barang --</option>
          <?php foreach($barang as $b){ $jb=esc($b['jenis_barang']?:''); echo '<option data-jenis="'.$jb.'" value="'.(int)$b['id_barang'].'">'.esc($b['nama_barang']).'</option>'; } ?>
        </select>
        <label class="label">Tanggal Pinjam</label>
        <input class="input" type="date" name="tanggal_pinjam" <?php echo ($has_active||$is_frozen)?'disabled':''; ?> required>
        <label class="label">Tanggal Kembali</label>
        <input class="input" type="date" name="tanggal_kembali" <?php echo ($has_active||$is_frozen)?'disabled':''; ?> required>
        <label class="label">Alasan</label>
        <textarea class="input" name="alasan" rows="3" placeholder="Keperluan peminjaman" <?php echo ($has_active||$is_frozen)?'disabled':''; ?>></textarea>
        <div class="form-submit-row"><button class="btn small" type="submit" <?php echo ($has_active||$is_frozen)?'disabled':''; ?>>Ajukan Peminjaman</button></div>
      </form>
    </div>


    <div class="card">
      <h3 style="margin-top:0">Upload Foto Barang</h3>
      <?php if(!$pinjaman_aktif){ echo '<div class="badge form-user-hint">Tidak ada pengajuan/pinjaman yang dapat dilengkapi foto.</div>'; } ?>
      <?php foreach($pinjaman_aktif as $p): ?>
        <div style="border-top:1px solid #e5e7eb;padding-top:12px;margin-top:12px">
          <div><strong><?php echo esc($p['nama_barang']); ?></strong></div>
          <div class="muted borrow-detail-grid">
            <div>Jenis</div><div>: <?php echo esc($p['jenis_barang']?:'-'); ?></div>
            <div>Asset No</div><div>: <?php echo esc($p['asset_no']?:'-'); ?></div>
            <div>Nomor Seri</div><div>: <?php echo esc($p['no_seri']?:'-'); ?></div>
            <div>Tanggal Pinjam</div><div>: <?php echo $p['tanggal_pinjam']?date('d-m-Y',strtotime($p['tanggal_pinjam'])):''; ?></div>
            <div>Tanggal Kembali</div><div>: <?php echo $p['tanggal_kembali']?date('d-m-Y',strtotime($p['tanggal_kembali'])):''; ?></div>
          </div>
          <?php if(!empty($p['foto_peminjaman'])): ?>
            <div class="muted" style="margin-top:6px">Foto Peminjaman</div>
            <span class="thumb round" onclick="showImageModal('<?php echo esc(upload_url($p['foto_peminjaman'])); ?>')"><img src="<?php echo esc(upload_url($p['foto_peminjaman'])); ?>" alt="foto"></span>
          <?php elseif(($p['status']??'')==='menunggu'): ?>
            <p class="muted" style="margin-top:10px;line-height:1.45">Upload foto peminjaman dapat dilakukan setelah admin menyetujui pengajuan ini.</p>
          <?php else: ?>
            <form method="post" action="?act=upload_pinjam" enctype="multipart/form-data" style="margin-top:8px">
              <input type="hidden" name="peminjaman_id" value="<?php echo (int)$p['peminjaman_id']; ?>">
              <label class="label">Upload Foto Peminjaman</label>
              <input class="input" id="file_pinjam_<?php echo (int)$p['peminjaman_id']; ?>" type="file" name="foto_peminjaman" accept="image/png,image/jpeg" onchange="previewImage(this,'prev_pinjam_<?php echo (int)$p['peminjaman_id']; ?>')" required>
              <img id="prev_pinjam_<?php echo (int)$p['peminjaman_id']; ?>" style="display:none;width:120px;border-radius:8px;margin-top:8px" alt="preview">
              <div class="form-submit-row"><button class="btn small" type="submit">Upload</button></div>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>


    <div class="card">
      <h3 style="margin-top:0">Kembalikan Barang</h3>
      <?php if(!$returns && !$eligible){ echo '<div class="badge form-user-hint">Tidak ada pengembalian barang.</div>'; } ?>
      <?php foreach($returns as $g): ?>
        <?php if(empty($g['foto_peminjaman'])) continue; ?>
        <div style="border-top:1px solid #e5e7eb;padding-top:12px;margin-top:12px">
          <div><strong><?php echo esc($g['nama_barang']); ?></strong></div>
          <div class="muted borrow-detail-grid">
            <div>Jenis</div><div>: <?php echo esc($g['jenis_barang']?:'-'); ?></div>
            <div>Asset No</div><div>: <?php echo esc($g['asset_no']?:'-'); ?></div>
            <div>Nomor Seri</div><div>: <?php echo esc($g['no_seri']?:'-'); ?></div>
            <div>Tanggal Pinjam</div><div>: <?php echo $g['tanggal_pinjam']?date('d-m-Y',strtotime($g['tanggal_pinjam'])):''; ?></div>
            <div>Tanggal Kembali</div><div>: <?php echo $g['tanggal_kembali']?date('d-m-Y',strtotime($g['tanggal_kembali'])):''; ?></div>
          </div>
          <?php if(!empty($g['foto_peminjaman'])): ?>
            <div class="muted" style="margin-top:6px">Foto Peminjaman</div>
            <span class="thumb round" onclick="showImageModal('<?php echo esc(upload_url($g['foto_peminjaman'])); ?>')"><img src="<?php echo esc(upload_url($g['foto_peminjaman'])); ?>" alt="foto"></span>
          <?php endif; ?>
          <div class="badge form-user-hint form-user-hint--pri" style="margin-top:8px">Pengembalian sudah terkirim dan menunggu approval admin. Anda tidak dapat mengirim ulang.</div>
        </div>
      <?php endforeach; ?>
      <?php foreach($eligible as $e): ?>
        <div style="border-top:1px solid #e5e7eb;padding-top:12px;margin-top:12px">
          <div><strong><?php echo esc($e['nama_barang']); ?></strong></div>
          <div class="muted borrow-detail-grid">
            <div>Jenis</div><div>: <?php echo esc($e['jenis_barang']?:'-'); ?></div>
            <div>Asset No</div><div>: <?php echo esc($e['asset_no']?:'-'); ?></div>
            <div>Nomor Seri</div><div>: <?php echo esc($e['no_seri']?:'-'); ?></div>
            <div>Tanggal Pinjam</div><div>: <?php echo $e['tanggal_pinjam']?date('d-m-Y',strtotime($e['tanggal_pinjam'])):''; ?></div>
            <div>Tanggal Kembali</div><div>: <?php echo $e['tanggal_kembali']?date('d-m-Y',strtotime($e['tanggal_kembali'])):''; ?></div>
          </div>
          <?php if(!empty($e['foto_peminjaman'])): ?>
            <div class="muted" style="margin-top:6px">Foto Peminjaman</div>
            <span class="thumb round" onclick="showImageModal('<?php echo esc(upload_url($e['foto_peminjaman'])); ?>')"><img src="<?php echo esc(upload_url($e['foto_peminjaman'])); ?>" alt="foto"></span>
          <?php endif; ?>
          <label class="label">Foto Pengembalian</label>
          <input class="input" type="file" id="file_<?php echo (int)$e['peminjaman_id']; ?>" accept="image/png,image/jpeg" onchange="previewImage(this,'prev_<?php echo (int)$e['peminjaman_id']; ?>')">
          <img id="prev_<?php echo (int)$e['peminjaman_id']; ?>" style="display:none;width:120px;border-radius:8px;margin-top:8px" alt="preview">
          <div class="progress" id="prog_<?php echo (int)$e['peminjaman_id']; ?>"><div class="bar"></div></div>
          <div class="form-submit-row"><button class="btn small" type="button" id="btn_kembali_<?php echo (int)$e['peminjaman_id']; ?>" onclick="uploadReturn(<?php echo (int)$e['peminjaman_id']; ?>)">Kembalikan Barang</button></div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
<script>
(function(){
  var el = document.querySelector('.container > .badge-page-msg.badge.ok');
  if(!el) return;
  var hideMs = 2000;
  setTimeout(function(){
    el.style.transition = 'opacity .35s ease';
    el.style.opacity = '0';
    setTimeout(function(){ if(el.parentNode) el.remove(); }, 350);
  }, hideMs);
})();
</script>
<script>
 (function(){
   const p=new URLSearchParams(location.search);
   if(p.get('uploaded')==='1'){ toast('Foto peminjaman berhasil diunggah','ok'); }
   else if(p.get('uploaded')==='0'){ toast(decodeURIComponent(p.get('err')||'Gagal mengunggah'),'bad'); }
   // Hapus ?uploaded=… dari URL agar reload otomatis (mis. setelah admin approve kembalian) tidak memunculkan toast lagi.
   if(p.has('uploaded')){ history.replaceState(null, '', location.pathname + location.hash); }
 })();
</script>
<script>
(function(){
  var initialSig = <?php echo json_encode($borrow_page_sig, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); ?>;
  var intervalMs = 5000;
  function hasPendingFileInput(){
    var inputs = document.querySelectorAll('input[type=file]');
    for (var i = 0; i < inputs.length; i++) {
      if (inputs[i].disabled) continue;
      if (inputs[i].files && inputs[i].files.length) return true;
    }
    return false;
  }
  function tick(){
    if (document.hidden) return;
    if (hasPendingFileInput()) return;
    fetch('/api/borrow_state.php', { credentials: 'same-origin', cache: 'no-store' })
      .then(function(r){ return r.json(); })
      .then(function(d){
        if (!d || !d.ok || !d.sig || d.sig === initialSig) return;
        location.reload();
      })
      .catch(function(){});
  }
  setInterval(tick, intervalMs);
  setTimeout(tick, 2500);
  document.addEventListener('visibilitychange', function(){
    if (!document.hidden) tick();
  });
})();
</script>
<script>
(function(){
  const jenisSel=document.getElementById('jenis_select');
  const barangSel=document.getElementById('barang_select');
  if(!jenisSel||!barangSel) return;
  function applyFilter(){
    const j=jenisSel.value.trim();
    const opts=[...barangSel.options];
    let any=false;
    opts.forEach((op,i)=>{
      if(i===0){ op.hidden=false; return; }
      const match = !j || (op.getAttribute('data-jenis')===j);
      op.hidden = !match;
      if(match) any=true;
    });

    if(barangSel.selectedIndex>0){
      const cur=barangSel.options[barangSel.selectedIndex];
      if(cur.hidden) barangSel.selectedIndex=0;
    }
  }
  jenisSel.addEventListener('change',applyFilter);
})();
</script>
</body></html>
