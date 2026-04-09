<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('admin');
$qjenis = isset($_GET['jenis'])?trim($_GET['jenis']):'';
$sql = "SELECT id_barang,nama_barang,jenis_barang,stok,foto_barang FROM barang";
if($qjenis!==''){ $sql .= " WHERE jenis_barang LIKE ?"; $stmt=$mysqli->prepare($sql." ORDER BY id_barang DESC"); $like='%'.$qjenis.'%'; $stmt->bind_param('s',$like); }
else { $stmt=$mysqli->prepare($sql." ORDER BY id_barang DESC"); }
$stmt->execute(); $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css">
<link rel="stylesheet" href="/assets/css/chat.css">
<title>Data Barang</title></head>
<body data-user='<?php echo json_encode(current_user()); ?>'>
<?php include __DIR__.'/nav.php'; ?>
<div class="container">
  <h1 style="margin:6px 0 10px">Data Barang</h1>
  <div class="section">
    <div class="section-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
      <div>Daftar Barang</div>
      <a class="btn" href="/admin/barang_form.php">Tambah Barang</a>
    </div>
    <div class="section-body">
      <form method="get" class="inline" style="display:flex;gap:8px;align-items:center; margin-bottom:10px">
        <input class="input" id="liveJenis" type="text" name="jenis" placeholder="Cari jenis/nama…" value="<?php echo esc($qjenis); ?>" style="flex:1;min-width:280px">
        <button class="btn medium" type="submit" style="width:110px;display:inline-flex;justify-content:center">Filter</button>
        <button class="btn medium" type="button" style="width:110px;display:inline-flex;justify-content:center" onclick="location.href='/admin/barang_index.php'">Reset</button>
      </form>
      <div class="table-wrap">
        <table class="table table-sticky-action">
          <thead><tr>
            <th style="width:60px">No</th>
            <th>Nama</th>
            <th>Jenis</th>
            <th>Stok</th>
            <th>Foto</th>
            <th>Aksi</th>
          </tr></thead>
          <tbody id="barangTbody">
          <?php $no=1; foreach($rows as $r): ?>
            <tr>
              <td><?php echo $no++; ?></td>
              <td><?php echo esc($r['nama_barang']); ?></td>
              <td><?php echo esc($r['jenis_barang']); ?></td>
              <td><?php echo (int)$r['stok']; ?></td>
              <td>
                <?php if($r['foto_barang']){ $src=upload_url($r['foto_barang']); echo '<span class="thumb round" onclick="showImageModal(\''.esc($src).'\')"><img src="'.esc($src).'" alt="foto"></span>'; } else { echo '-'; } ?>
              </td>
              <td>
                <a class="btn medium" href="/admin/barang_form.php?id=<?php echo (int)$r['id_barang']; ?>">Edit</a>
                <a class="btn danger medium" href="/admin/barang_remove.php?id=<?php echo (int)$r['id_barang']; ?>" onclick="return confirm('Hapus barang ini?')">Hapus</a>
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
<script>
  (function(){
    const p=new URLSearchParams(location.search);
    const s=p.get('saved');
    if(s==='added'){ toast('Barang berhasil ditambahkan','ok'); }
    else if(s==='updated'){ toast('Perubahan berhasil disimpan','ok'); }
  })();
</script>
</body></html>
<script>
(function(){
  const input = document.getElementById('liveJenis');
  const tbody = document.getElementById('barangTbody');
  if(!input || !tbody) return;
  function doFilter(){
    const q = (input.value||'').toLowerCase().trim();
    const rows = tbody.querySelectorAll('tr');
    rows.forEach(tr=>{
      const namaCell = tr.children[1];
      const jenisCell = tr.children[2];
      const nama = namaCell ? (namaCell.textContent||'').toLowerCase() : '';
      const jenis = jenisCell ? (jenisCell.textContent||'').toLowerCase() : '';
      const ok = q==='' || nama.includes(q) || jenis.includes(q);
      tr.style.display = ok ? '' : 'none';
    });
  }
  input.addEventListener('input', doFilter);
})();
</script>
