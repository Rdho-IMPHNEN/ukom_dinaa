<?php
require_once __DIR__.'/includes/auth.php';
require_once __DIR__.'/includes/helpers.php';
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  $email=input('email'); $password=input('password');
  if($email&&$password){ if(login($email,$password)){ $u=$_SESSION['user'] ?? null; if($u && $u['role']==='admin'){ app_redirect('admin/'); } if($u && $u['role']==='user'){ app_redirect('user/'); } $err='Role akun tidak dikenali'; } else { $err='Email/Password salah'; } }
  else { $err='Lengkapi semua field'; }
}
$freeze=$_SESSION['freeze_msg']??'';
$logoPath = __DIR__ . '/assets/img/Logo_LG.png';
$logoExists = file_exists($logoPath);
?><!doctype html>
<html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<script>document.documentElement.setAttribute('data-theme','light');try{localStorage.setItem('pk_theme','light');}catch(e){}</script>
<link rel="stylesheet" href="/assets/css/style.css"><title>Login</title></head>
<body>
<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-login-header" style="position:relative;padding:0 20px;margin-bottom:10px;">
      <div style="display:flex;align-items:center;justify-content:center;position:relative;">
        <div class="auth-login-logo" style="position:absolute;left:-15px;top:50%;transform:translateY(-50%);">
          <div style="width:80px;height:80px;border-radius:50%;overflow:hidden;background:transparent;">
            <?php if($logoExists): ?>
              <img src="/assets/img/Logo_LG.png" alt="Logo" style="width:100%;height:100%;object-fit:cover;mix-blend-mode:multiply;background:transparent;">
            <?php else: ?>
              <div style="display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-weight:700;color:#444">PK</div>
            <?php endif; ?>
          </div>
        </div>
        <div class="auth-login-title-wrap" style="text-align:center;">
          <div class="auth-title" style="margin:0;">Login</div>
          <div class="auth-sub">Sistem Peminjaman Barang IT</div>
        </div>
      </div>
    </div>
    <?php if($err){ echo '<div class="badge bad">'.esc($err).'</div>'; } ?>
    <?php if($freeze){ echo '<div class="badge" style="background: var(--pri); color: white;">'.esc($freeze).'</div>'; unset($_SESSION['freeze_msg']); } ?>
    <form method="post" onsubmit="return requireFields(this,['email','password'])">
      <label class="label">Email</label>
      <input class="input" type="email" name="email" required autocomplete="username">
      <label class="label">Password</label>
      <input class="input" type="password" name="password" required autocomplete="current-password">
      <div class="auth-actions"><button class="btn" type="submit" style="min-width:160px">Login</button></div>
    </form>
  </div>
</div>
<script src="/assets/js/app.js"></script>
</body></html>
