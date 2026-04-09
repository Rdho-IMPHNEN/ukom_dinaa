<?php
require_once __DIR__.'/../includes/auth.php';
require_login(); require_role('admin');
$id=(int)($_GET['id']??0);
if($id){ $stmt=$mysqli->prepare("DELETE FROM barang WHERE id_barang=?"); $stmt->bind_param('i',$id); $stmt->execute(); }
app_redirect('admin/barang_index.php');
