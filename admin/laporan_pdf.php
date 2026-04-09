<?php
require_once __DIR__.'/../includes/auth.php';
require_login(); require_role('admin');
require_once __DIR__.'/../assets/lib/fpdf/fpdf.php';

if(!function_exists('indo_long_date')){
  function indo_long_date($ts){
    $bulan=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $d=(int)date('j',$ts); $m=$bulan[(int)date('n',$ts)-1]; $y=date('Y',$ts);
    return "$d $m $y";
  }
}

class PdfWithFooter extends FPDF{ public $footerText=''; function Footer(){ $this->SetY(-12); $this->SetFont('Arial','',10); $this->Cell(0,6,$this->footerText,0,0,'R'); } }


$sql="SELECT b.nama_barang,u.nama,p.asset_no,p.no_seri,p.status,p.tanggal_pinjam,p.tanggal_kembali,
             p.foto_peminjaman AS foto_before,
             (SELECT g.foto_pengembalian FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id ORDER BY g.pengembalian_id DESC LIMIT 1) AS foto_after
      FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang JOIN users u ON u.user_id=p.user_id
      ORDER BY p.peminjaman_id DESC LIMIT 500";
$stmt=$mysqli->prepare($sql);$stmt->execute();$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);


$conv = function($s){ return iconv('UTF-8','ISO-8859-1//TRANSLIT', (string)$s); };

$pdf=new PdfWithFooter('P','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','',14);
$pdf->Cell(0,10,$conv('Laporan Peminjaman'),0,1);
$pdf->SetFont('Arial','B',9);
$pdf->Cell(20,6,$conv('Tanggal'),0,0,'L');
$pdf->Cell(3,6,$conv(':'),0,0,'L');
$pdf->SetFont('Arial','',9);
$pdf->Cell(0,6,$conv(date('d - m - Y')),0,1,'L');

$pdf->footerText = indo_long_date(time());

foreach($rows as $r){
  $sn = $r['no_seri'] ?? '';
  $line=sprintf('%s | %s | Asset:%s | SN:%s | Tanggal Pinjam:%s | Tanggal Kembali:%s | %s',
    $r['nama_barang'],$r['nama'],$r['asset_no']?:'-',$sn?:'-',$r['tanggal_pinjam'],$r['tanggal_kembali']?:'-',$r['status']);
  $pdf->Cell(0,8,$conv($line),0,1);
  
  $base = realpath(__DIR__.'/../assets/uploads');
  $x = $pdf->GetX(); $y = $pdf->GetY();
  $thumbW = 18; $gap = 4; $drawn=false;
  if(!empty($r['foto_before'])){
    $p = $base.DIRECTORY_SEPARATOR.$r['foto_before'];
    if(is_file($p)){ $pdf->Image($p, $x, $y, $thumbW, $thumbW*0.75); $x += $thumbW + $gap; $drawn=true; }
  }
  if(!empty($r['foto_after'])){
    $p2 = $base.DIRECTORY_SEPARATOR.$r['foto_after'];
    if(is_file($p2)){ $pdf->Image($p2, $x, $y, $thumbW, $thumbW*0.75); $drawn=true; }
  }
  if($drawn){ $pdf->Ln($thumbW*0.75 + 3); }
}


if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
@ini_set('zlib.output_compression','0');
if (function_exists('session_cache_limiter')) { @session_cache_limiter('private'); }
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('Content-Disposition: inline; filename="laporan.pdf"');
$pdf->Output('I','laporan.pdf');
exit;
