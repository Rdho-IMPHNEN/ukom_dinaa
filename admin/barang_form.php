<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('admin');
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$nama='';$jenis='';$stok=0;$foto='';$err='';$msg='';
if ($id){
  $stmt=$mysqli->prepare("SELECT nama_barang,jenis_barang,stok,foto_barang FROM barang WHERE id_barang=?");
  $stmt->bind_param('i',$id);$stmt->execute();$r=$stmt->get_result()->fetch_assoc();
  if($r){$nama=$r['nama_barang'];$jenis=$r['jenis_barang'];$stok=(int)$r['stok'];$foto=$r['foto_barang'];}
}
if($_SERVER['REQUEST_METHOD']==='POST'){
  $nama=trim($_POST['nama_barang']??'');
  $jenis=trim($_POST['jenis_barang']??'');
  
  $stok_post=isset($_POST['stok'])?(int)$_POST['stok']:null;
  if(!$nama){$err='Nama wajib diisi';}
  else{
    $newFoto=$foto;
    if(isset($_FILES['foto']) && $_FILES['foto']['error']===UPLOAD_ERR_OK){
      [$ok,$resf]=valid_image_upload($_FILES['foto']);
      if(!$ok){$err=$resf;} else {$newFoto=$resf;}
    }
    if(!$err){
      if($id){
        
        if($stok_post!==null){
          if($stok_post < $stok){ $err='Stok tidak boleh dikurangi dari sini.'; }
          else {
            $stmt=$mysqli->prepare("UPDATE barang SET nama_barang=?, jenis_barang=?, stok=?, foto_barang=? WHERE id_barang=?");
            $stmt->bind_param('ssisi',$nama,$jenis,$stok_post,$newFoto,$id);
            $ok=$stmt->execute();
          }
        } else {
          $stmt=$mysqli->prepare("UPDATE barang SET nama_barang=?, jenis_barang=?, foto_barang=? WHERE id_barang=?");
          $stmt->bind_param('sssi',$nama,$jenis,$newFoto,$id);
          $ok=$stmt->execute();
        }
        if(isset($ok) && $ok){ app_redirect('admin/barang_index.php?saved=updated'); }
      }else{
        
        if($stok_post===null || $stok_post<=0){ $err='Stok awal harus lebih dari 0'; }
        else{
          $stmt=$mysqli->prepare("INSERT INTO barang (nama_barang,jenis_barang,stok,foto_barang) VALUES (?,?,?,?)");
          $stmt->bind_param('ssis',$nama,$jenis,$stok_post,$newFoto);
          $ok=$stmt->execute(); if($ok){ $id=$stmt->insert_id; }
          if($ok){ app_redirect('admin/barang_index.php?saved=added'); }
        }
      }
      if(empty($err) && empty($ok)){ $err='Gagal menyimpan'; }
    }
  }
}
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title><?php echo $id?'Edit':'Tambah';?> Barang</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/nav.php'; ?>
<div class="container">
  <?php if($msg) echo '<div class="badge ok">'.esc($msg).'</div>'; ?>
  <?php if($err) echo '<div class="badge bad">'.esc($err).'</div>'; ?>
  <div class="card">
    <form method="post" enctype="multipart/form-data" onsubmit="return requireFields(this,['nama_barang'])">
      <label class="label">Nama Barang</label>
      <input class="input" type="text" name="nama_barang" value="<?php echo esc($nama); ?>" required>
      <label class="label">Jenis Barang</label>
      <input class="input" type="text" name="jenis_barang" value="<?php echo esc($jenis); ?>">
      <label class="label">Stok</label>
      <?php if($id){ ?>
        <input class="input" type="number" name="stok" value="<?php echo (int)$stok; ?>" min="<?php echo (int)$stok; ?>">
      <?php } else { ?>
        <input class="input" type="number" name="stok" placeholder="Masukkan jumlah stok awal" min="1">
      <?php } ?>
      <label class="label">Foto Barang</label>
      <input class="input" type="file" name="foto" accept="image/png,image/jpeg">
      <?php if($foto){ echo '<div style="margin-top:8px"><span class="thumb round"><img src="'.esc(upload_url($foto)).'" alt="foto"></span></div>'; } ?>
      <div class="form-actions-precise form-actions-compact"><button class="btn" type="submit">Simpan</button><a class="btn secondary" href="/admin/barang_index.php">Kembali</a></div>
    </form>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
<script>
  (function(){
    const s=document.querySelector('input[name="stok"]'); if(!s) return;
    <?php if($id){ ?>
      const current=<?php echo (int)$stok; ?>;
      s.addEventListener('input',()=>{
        const v=Number(s.value||0);
        if(v<current){ toast('Stok tidak boleh dikurangi dari sini','bad'); s.value=current; }
      });
    <?php } else { ?>
      s.addEventListener('input',()=>{ if(s.value==='0'){ s.value=''; } });
    <?php } ?>
  })();
</script>
</body></html>
