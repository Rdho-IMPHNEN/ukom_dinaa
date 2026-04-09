<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('admin');

$q = isset($_GET['q'])?trim($_GET['q']):'';
$s = isset($_GET['status'])?trim($_GET['status']):'';
$r = isset($_GET['role'])?trim($_GET['role']):'';

$sql = "SELECT user_id,nama,divisi,role,status,freeze_end FROM users";
$conds = [];$types='';$vals=[];
if($q!==''){ $conds[]='(nama LIKE ? OR divisi LIKE ?)'; $types.='ss'; $like='%'.$q.'%'; $vals[]=$like; $vals[]=$like; }
if($s!=='' && in_array($s,['aktif','nonaktif'])){ $conds[]='status=?'; $types.='s'; $vals[]=$s; }
if($r!=='' && in_array($r,['admin','user'])){ $conds[]='role=?'; $types.='s'; $vals[]=$r; }
if($conds){ $sql.=' WHERE '.implode(' AND ',$conds);} 
$sql.=' ORDER BY user_id DESC';
$stmt=$mysqli->prepare($sql); if($types){ $stmt->bind_param($types,...$vals); } $stmt->execute(); $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Data User</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px">Data User</h1>
  <div class="section">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
      <div>Daftar User</div>
      <a class="btn" href="/admin/user_form.php">Tambah User</a>
    </div>
    <div class="section-body">
      <form method="get" class="inline" style="display:flex;gap:8px;align-items:center;margin-bottom:10px">
        <input class="input" type="text" name="q" placeholder="Cari nama/divisi…" value="<?php echo esc($q); ?>" style="flex:1;min-width:220px">
        <select class="input" name="status">
          <option value="">Semua Status</option>
          <option value="aktif" <?php echo $s==='aktif'?'selected':''; ?>>aktif</option>
          <option value="nonaktif" <?php echo $s==='nonaktif'?'selected':''; ?>>nonaktif</option>
        </select>
        <select class="input" name="role">
          <option value="">Semua Role</option>
          <option value="user" <?php echo $r==='user'?'selected':''; ?>>user</option>
          <option value="admin" <?php echo $r==='admin'?'selected':''; ?>>admin</option>
        </select>
        <button class="btn medium" type="submit" style="width:110px;display:inline-flex;justify-content:center">Filter</button>
        <button class="btn medium" type="button" style="width:110px;display:inline-flex;justify-content:center" onclick="location.href='/admin/user_index.php'">Reset</button>
      </form>
      <div class="table-wrap"><table class="table table-sticky-action">
        <thead><tr>
          <th>No</th>
          <th>Nama</th>
          <th>Divisi</th>
          <th>Role</th>
          <th>Status</th>
          <th>Beku s/d</th>
          <th>Aksi</th>
        </tr></thead>
        <tbody>
        <?php $no=1; foreach($rows as $u): ?>
          <tr>
            <td><?php echo $no++; ?></td>
            <td><?php echo esc($u['nama']); ?></td>
            <td><?php echo esc($u['divisi']?:'-'); ?></td>
            <td><?php echo esc($u['role']); ?></td>
            <td><span class="badge <?php echo $u['status']==='aktif'?'ok':'bad'; ?>"><?php echo esc($u['status']); ?></span></td>
            <td><?php echo esc($u['freeze_end']?:'-'); ?></td>
            <td>
              <a class="btn medium" href="/admin/user_form.php?id=<?php echo (int)$u['user_id']; ?>">Edit</a>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
</div>
<script src="/assets/js/app.js"></script>
<script src="/assets/js/chat.js"></script>
</body></html>
