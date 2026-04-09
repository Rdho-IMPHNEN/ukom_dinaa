<?php
require_once __DIR__.'/../includes/auth.php';
require_login();
require_role('admin');
$path = $_SERVER['REQUEST_URI'] ?? '';
?>
<button type="button" class="app-nav-toggle" id="app-nav-toggle" aria-label="Buka menu" aria-expanded="false" aria-controls="app-sidebar">☰</button>
<div class="sheet-backdrop" id="app-nav-backdrop" aria-hidden="true"></div>
<nav class="sidebar" id="app-sidebar" role="navigation" aria-label="Menu admin">
  <div class="logo">Sistem Peminjaman<br>Barang IT</div>
  <div class="menu">
    <a class="<?php echo str_contains($path,'/admin/') && !str_contains($path,'barang_') && !str_contains($path,'approval') && !str_contains($path,'laporan') && !str_contains($path,'user_') ? 'active' : ''; ?>" href="/admin/"><span>Dashboard</span></a>
    <a class="<?php echo str_contains($path,'barang_') ? 'active' : ''; ?>" href="/admin/barang_index.php"><span>Data Barang</span></a>
    <a class="<?php echo str_contains($path,'user_') ? 'active' : ''; ?>" href="/admin/user_index.php"><span>Data User</span></a>
    <a class="<?php echo str_contains($path,'approval') ? 'active' : ''; ?>" href="/admin/approval.php"><span>Approval</span></a>
    <a class="<?php echo str_contains($path,'laporan') ? 'active' : ''; ?>" href="/admin/laporan.php"><span>Report</span></a>
    <a href="/logout.php?role=admin"><span>Logout</span></a>
  </div>
</nav>
<script>(function(){
document.body.classList.add('has-sidebar');
var b=document.getElementById('app-nav-toggle');
var side=document.getElementById('app-sidebar');
var bd=document.getElementById('app-nav-backdrop');
if(b&&side){
  function setNav(open){
    document.body.classList.toggle('nav-open',open);
    b.setAttribute('aria-expanded',open?'true':'false');
    if(bd) bd.setAttribute('aria-hidden',open?'false':'true');
  }
  b.addEventListener('click',function(){ setNav(!document.body.classList.contains('nav-open')); });
  if(bd) bd.addEventListener('click',function(){ setNav(false); });
  side.querySelectorAll('a').forEach(function(a){ a.addEventListener('click',function(){ setNav(false); }); });
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') setNav(false); });
  window.addEventListener('resize',function(){
    try{ if(window.matchMedia('(min-width:901px)').matches) setNav(false); }catch(x){}
  });
}
})();</script>
