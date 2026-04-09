<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('admin');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg=''; $err='';
$uRow = ['user_id'=>0,'nama'=>'','email'=>'','divisi'=>'','role'=>'user','status'=>'aktif','freeze_end'=>null];

if($id>0){
  $stmt=$mysqli->prepare("SELECT user_id,nama,email,divisi,role,status,freeze_end FROM users WHERE user_id=?");
  $stmt->bind_param('i',$id); $stmt->execute(); $res=$stmt->get_result();
  if($res && $res->num_rows){ $uRow=$res->fetch_assoc(); } else { $err='User tidak ditemukan'; }
}

if($_SERVER['REQUEST_METHOD']==='POST'){
  $nama=trim($_POST['nama']??'');
  $email=trim($_POST['email']??'');
  $divisi=trim($_POST['divisi']??'');
  $role=trim($_POST['role']??'user'); if(!in_array($role,['admin','user'])) $role='user';
  $status=trim($_POST['status']??'aktif'); if(!in_array($status,['aktif','nonaktif'])) $status='aktif';
  $freeze_end=trim($_POST['freeze_end']??''); if($freeze_end==='') $freeze_end=null;
  $password=trim($_POST['password']??'');

  if(!$nama||!$email||!$divisi){ $err='Nama, Email, dan Divisi wajib diisi'; }
  elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){ $err='Format email tidak valid'; }
  else{
    
    if($id>0){ $stmt=$mysqli->prepare("SELECT COUNT(*) c FROM users WHERE email=? AND user_id<>?"); $stmt->bind_param('si',$email,$id); }
    else { $stmt=$mysqli->prepare("SELECT COUNT(*) c FROM users WHERE email=?"); $stmt->bind_param('s',$email); }
    $stmt->execute(); $c=(int)$stmt->get_result()->fetch_assoc()['c'];
    if($c>0){ $err='Email sudah digunakan'; }
  }

  if(!$err){
    if($id>0){
      if($password!==''){
        $stmt=$mysqli->prepare("UPDATE users SET nama=?,email=?,divisi=?,role=?,status=?,freeze_end=?,password=? WHERE user_id=?");
        $stmt->bind_param('sssssssi',$nama,$email,$divisi,$role,$status,$freeze_end,$password,$id);
      }else{
        $stmt=$mysqli->prepare("UPDATE users SET nama=?,email=?,divisi=?,role=?,status=?,freeze_end=? WHERE user_id=?");
        $stmt->bind_param('ssssssi',$nama,$email,$divisi,$role,$status,$freeze_end,$id);
      }
      if($stmt->execute()){ $msg='Perubahan disimpan'; $uRow=array_merge($uRow,compact('nama','email','divisi','role','status')); $uRow['freeze_end']=$freeze_end; }
      else { $err='Gagal menyimpan'; }
    } else {
      if($password===''){ $err='Password wajib diisi untuk user baru'; }
      else{
        $stmt=$mysqli->prepare("INSERT INTO users(nama,email,password,role,divisi,status,freeze_end) VALUES(?,?,?,?,?,?,?)");
        $stmt->bind_param('sssssss',$nama,$email,$password,$role,$divisi,$status,$freeze_end);
        if($stmt->execute()){ app_redirect('admin/user_index.php?saved=added'); }
        else { $err='Gagal menambah user'; }
      }
    }
  }
}
?>
<!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title><?php echo $id>0?'Edit User':'Tambah User'; ?></title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px"><?php echo $id>0?'Edit User':'Tambah User'; ?></h1>
  <?php if($msg) echo '<div class="badge ok">'.esc($msg).'</div>'; ?>
  <?php if($err) echo '<div class="badge bad">'.esc($err).'</div>'; ?>
  <div class="card">
    <form method="post" class="form-grid-2" onsubmit="return requireFields(this,['nama','email','divisi'<?php echo $id>0?'':',\'password\''; ?>])">
      <div>
        <label class="label">Nama</label>
        <input class="input" type="text" name="nama" value="<?php echo esc($uRow['nama']); ?>" required>
      </div>
      <div>
        <label class="label">Email</label>
        <input class="input" type="email" name="email" value="<?php echo esc($uRow['email']); ?>" required>
      </div>
      <div>
        <label class="label">Divisi</label>
        <input class="input" type="text" name="divisi" value="<?php echo esc($uRow['divisi']); ?>" required>
      </div>
      <div>
        <label class="label">Role</label>
        <select class="input" name="role">
          <option value="user" <?php echo $uRow['role']==='user'?'selected':''; ?>>user</option>
          <option value="admin" <?php echo $uRow['role']==='admin'?'selected':''; ?>>admin</option>
        </select>
      </div>
      <div>
        <label class="label">Status</label>
        <select class="input" name="status">
          <option value="aktif" <?php echo $uRow['status']==='aktif'?'selected':''; ?>>aktif</option>
          <option value="nonaktif" <?php echo $uRow['status']==='nonaktif'?'selected':''; ?>>nonaktif</option>
        </select>
      </div>
      <div>
        <label class="label">Bekukan sampai</label>
        <input class="input" type="date" name="freeze_end" value="<?php echo esc($uRow['freeze_end']); ?>">
      </div>
      <div style="grid-column:1/-1">
        <label class="label"><?php echo $id>0?'Reset Password (opsional)':'Password'; ?></label>
        <input class="input" type="text" name="password" placeholder="<?php echo $id>0?'Biarkan kosong jika tidak mengubah':''; ?>">
      </div>
      <div class="form-actions-precise" style="grid-column:1/-1">
        <button class="btn" type="submit">Simpan</button>
        <a class="btn secondary" href="/admin/user_index.php">Kembali</a>
      </div>
    </form>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
</body></html>
