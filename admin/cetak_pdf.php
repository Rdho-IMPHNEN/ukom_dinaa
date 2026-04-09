<?php

require_once __DIR__.'/../includes/auth.php';
require_login(); require_role('admin');
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../assets/lib/fpdf/fpdf.php';


$f_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$f_start  = isset($_GET['start']) ? trim($_GET['start']) : '';
$f_end    = isset($_GET['end']) ? trim($_GET['end']) : '';
$f_user   = isset($_GET['user']) ? (int)$_GET['user'] : 0;


$normalizeDate = function($s){
  $s = trim((string)$s); if ($s==='') return '';
  $fmts=['Y-m-d','d/m/Y','m/d/Y','d-m-Y','m-d-Y'];
  foreach($fmts as $fmt){ $dt=DateTime::createFromFormat($fmt,$s); if($dt && $dt->format($fmt)===$s){ return $dt->format('Y-m-d'); } }
  if (preg_match('/^\d{4}-\d{2}-\d{2}/',$s)) return substr($s,0,10);
  return '';
};

$startNorm = $normalizeDate($f_start);
$endNorm   = $normalizeDate($f_end);
$conds = ["1=1"]; $types=''; $vals=[];
if ($f_status !== '' && in_array($f_status,['menunggu','disetujui','ditolak','dikembalikan'])){ $conds[]='p.status=?'; $types.='s'; $vals[]=$f_status; }
if ($startNorm !== ''){ $conds[]='p.tanggal_pinjam >= ?'; $types.='s'; $vals[]=$startNorm; }
if ($endNorm !== ''){
  
  $dtEnd = DateTime::createFromFormat('Y-m-d', $endNorm);
  if ($dtEnd){ $f_end_next = $dtEnd->modify('+1 day')->format('Y-m-d'); } else { $f_end_next = $endNorm; }
  $conds[]='p.tanggal_pinjam < ?';
  $types.='s';
  $vals[]=$f_end_next;
}
if ($f_user > 0){ $conds[]='u.user_id = ?'; $types.='i'; $vals[]=$f_user; }
$where = implode(' AND ',$conds);


$sql = "SELECT p.peminjaman_id, b.nama_barang, u.nama AS nama_user, u.divisi AS departemen,
               p.asset_no, p.no_seri, p.status, p.tanggal_pinjam, p.tanggal_kembali, p.foto_peminjaman,
               p.alasan_peminjaman, p.alasan_penolakan,
               (SELECT g.foto_pengembalian FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id ORDER BY g.pengembalian_id DESC LIMIT 1) AS foto_pengembalian,
               (SELECT g2.catatan_admin FROM pengembalian g2 WHERE g2.peminjaman_id=p.peminjaman_id ORDER BY g2.pengembalian_id DESC LIMIT 1) AS catatan_admin,
               (SELECT g3.tanggal_pengembalian FROM pengembalian g3 WHERE g3.peminjaman_id=p.peminjaman_id ORDER BY g3.pengembalian_id DESC LIMIT 1) AS tgl_after
        FROM peminjaman p
        JOIN barang b ON b.id_barang=p.id_barang
        JOIN users u ON u.user_id=p.user_id
        WHERE $where
        ORDER BY p.peminjaman_id DESC";
$stmt=$mysqli->prepare($sql); if($types){ $stmt->bind_param($types, ...$vals); } $stmt->execute(); $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conv = function($s){ return iconv('UTF-8','ISO-8859-1//TRANSLIT', (string)$s); };


function indo_long_date($ts){
  $bulan=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  $d=(int)date('j',$ts); $m=$bulan[(int)date('n',$ts)-1]; $y=date('Y',$ts);
  return "$d $m $y";
}


function drawMultiCentered($pdf, $x, $y, $w, $h, $text, $pad=3.2, $lineH=5){
  $needed = measureTextHeight($pdf, $text, $w, $pad, $lineH); 
  $innerH = max($lineH, $h);
  $offsetY = $y + max(0, ($innerH - $needed)/2);
  $pdf->SetXY($x+$pad, $offsetY+$pad);
  $pdf->MultiCell($w-2*$pad, $lineH, $text, 0, 'C');
}


function drawCellCenterFull($pdf, $x, $y, $w, $h, $text){
  $pdf->SetXY($x, $y + ($h-5)/2);
  $pdf->Cell($w, 5, trim($text), 0, 0, 'C');
}

class ReportPDF extends FPDF{
  public $footerText='';
  function Footer(){
    
    if($this->pageNo() == 1) {
      return;
    }
    $this->SetY(-12);
    $this->SetFont('Arial','',10);
    
    $footerText = $this->footerText;
    $this->Cell(0,6,$footerText,0,0,'R');
  }
}


function drawCellCentered($pdf, $x, $y, $w, $h, $text, $align='C', $pad=3.2){
  $pdf->SetXY($x+$pad, $y + ($h-5)/2); 
  $pdf->Cell($w-2*$pad, 5, $text, 0, 0, $align);
}



function drawCellFit($pdf, $x, $y, $w, $h, $text, $align='C', $pad=3.2, $family='Arial', $style='', $basePt=10, $minPt=8.5){
  $avail = $w - 2*$pad;
  $pt = $basePt;
  
  while($pt > $minPt){
    $pdf->SetFont($family, $style, $pt);
    if($pdf->GetStringWidth($text) <= $avail) break;
    $pt -= 0.5;
  }
  $pdf->SetXY($x+$pad, $y + ($h-5)/2);
  $pdf->Cell($avail, 5, $text, 0, 0, $align);
  
  $pdf->SetFont($family, $style, $basePt);
}


function drawMultiPadded($pdf, $x, $y, $w, $h, $text, $align='L', $pad=3.2){
  $pdf->SetXY($x+$pad, $y+$pad);
  $pdf->MultiCell($w-2*$pad, 5, $text, 0, $align);
}


function measureTextHeight($pdf, $text, $w, $pad=3, $lineH=5){
  $avail = max(1, $w - 2*$pad);
  $words = preg_split('/\s+/', (string)$text);
  $lines = 1; $cur = '';
  foreach($words as $i=>$wd){
    $probe = $cur === '' ? $wd : ($cur.' '.$wd);
    if($pdf->GetStringWidth($probe) <= $avail){
      $cur = $probe;
    } else {
      if($cur===''){ 
        
        $avg = max(1, floor(strlen($wd) * ($avail / max(1,$pdf->GetStringWidth($wd)))));
        $chunks = str_split($wd,$avg);
        $lines += count($chunks)-1; $cur = end($chunks);
      } else {
        $lines++; $cur = $wd;
      }
    }
  }
  // Avoid huge heights when a column is narrow or text is long (breaks PDF row layout).
  $lines = min($lines, 18);
  return min($lines * $lineH + 2*$pad, 72);
}


function computeColumnWidths($pdf, $headers, $rows, $contentW){
  
  
  $pad = 4.5; $fontPt = 12; $pdf->SetFont('Arial','', $fontPt);
  
  $min = [16, 28, 40, 32, 56, 42, 42, 50, 30, 26, 48, 42, 48, 48]; 
  $max = [26, 52, 100, 64, 130, 70, 70, 76, 54, 38, 120, 96, 110, 110];
  $demand = array_fill(0, 14, 0);
  
  for($i=0;$i<count($headers);$i++){
    $demand[$i] = max($demand[$i], min($max[$i], max($min[$i], $pdf->GetStringWidth($headers[$i]) + 2*$pad)));
  }
  
  $n=0; foreach($rows as $r){ if($n++>=25) break; $samples=[
      0=> (string)($n),
      1=> (string)($r['tanggal_pinjam']?:''),
      2=> (string)($r['nama_user']?:''),
      3=> (string)($r['departemen']?:''),
      4=> (string)($r['nama_barang']?:''),
      5=> (string)($r['asset_no']?:''),
      6=> (string)($r['no_seri']?:''),
      7=> '',
      8=> (string)($r['tanggal_kembali']?:''),
      9=> (string)($r['status']?:''),
      10=> (string)($r['alasan_peminjaman']?:''),
      11=> (string)($r['catatan_admin']?:''),
      12=> (string)($r['alasan_penolakan']?:''),
    ];
    foreach($samples as $i=>$txt){
      if($i==7) continue;
      $need = min($max[$i], max($min[$i], $pdf->GetStringWidth($txt) + 2*$pad));
      if($need > $demand[$i]) $demand[$i] = $need;
    }
  }
  
  $w = array_fill(0,14,0);
  $w[0] = $min[0];              
  $w[7] = max($min[7], $demand[7]); 
  if($w[7]==0) $w[7]=$min[7];
  
  $fixed = $w[0] + $w[7];
  $remaining = max(10, $contentW - $fixed);
  $sumDemand = 0; for($i=1;$i<14;$i++){ if($i==7) continue; $sumDemand += $demand[$i]; }
  for($i=1;$i<14;$i++){
    if($i==7) continue;
    $portion = ($sumDemand>0) ? ($demand[$i]/$sumDemand) : (1/10);
    $w[$i] = max($min[$i], min($max[$i], round($remaining * $portion, 2)));
  }
  
  $sum = array_sum($w);
  $diff = round($contentW - $sum, 2);
  $w[13] += $diff; 
  return $w;
}


function drawImageContain($pdf, $imgPath, $boxX, $boxY, $boxW, $boxH){
  if(!$imgPath || !is_file($imgPath)) return false;
  $info = @getimagesize($imgPath);
  if(!$info || empty($info[0]) || empty($info[1])) return false;
  $iw = (float)$info[0]; $ih = (float)$info[1];
  if($iw<=0 || $ih<=0) return false;
  $scale = min($boxW/$iw, $boxH/$ih);
  
  
  $w = $iw * $scale; $h = $ih * $scale;
  $x = $boxX + ($boxW - $w)/2; $y = $boxY + ($boxH - $h)/2;
  $pdf->Image($imgPath, $x, $y, $w, $h);
  return true;
}

function render_top_header($pdf,$conv){
  $imgDir = realpath(__DIR__.'/../assets/img');
  $cands = ['logo_LG.png','logo.png','logo.jpg'];
  
  $left = 25; $right = $pdf->GetPageWidth()-25; $contentW = $right-$left;
  $pageW = $pdf->GetPageWidth();
  
  $blockTop = max(5, $pdf->GetY() - 10.0);
  
  $nameTxt = trim('PT LG Electronics Indonesia');
  $pdf->SetFont('Arial','B',28);
  $pdf->SetXY(0, $blockTop);
  $pdf->Cell($pageW,12,$conv($nameTxt),0,1,'C');
  
  $addr1 = trim('Block-G, MM2100 Industrial Town Cikarang Barat, Bekasi 17520, Jawa Barat – Indonesia');
  $addr2 = trim('Telp: (62-21) 8998228 (Hunting) Fax');
  $pdf->SetFont('Arial','',18);
  $pdf->Cell($pageW,8,$conv($addr1),0,1,'C');
  
  $telTxt = $conv($addr2);
  $pdf->SetXY(0, $pdf->GetY());
  $pdf->Cell($pageW,8,$telTxt,0,1,'C');
  
  $pdf->Ln(2);
  $pdf->SetDrawColor(0,0,0);
  
  $yText = $pdf->GetY();
  $yLine = $yText + 10.0;
  $pdf->SetY($yLine);
  $pdf->SetLineWidth(0.9); $pdf->Line($left, $yLine, $right, $yLine); $pdf->SetLineWidth(0.3);
  $pdf->Ln(6);
  
  $pdf->SetFont('Arial','B',26);
  $titleTxt = 'LAPORAN REKAPITULASI PERMINTAAN PEMINJAMAN BARANG IT';
  $titleIso = $conv($titleTxt);
  $titleW = $pdf->GetStringWidth($titleIso);
  $titleX = max(0, ($pageW - $titleW)/2 - 15.0);
  $pdf->SetXY($titleX, $pdf->GetY());
  $pdf->Cell($titleW,12,$titleIso,0,1,'L');
  
  $blockBottom = $pdf->GetY();
  $logoH = 40; $logoY = max(5, (($blockTop + $blockBottom)/2 - $logoH/2) - 30.0);
  if($imgDir){
    foreach($cands as $f){
      $p = $imgDir.DIRECTORY_SEPARATOR.$f;
      if(is_file($p)){ $pdf->Image($p, $left, $logoY, $logoH, $logoH); break; }
    }
  }
  
  $pdf->SetFont('Arial','B',16);
  $pdf->SetX($left); $pdf->Cell(30,8,$conv('Tanggal'),0,0,'L');
  $pdf->SetFont('Arial','',16); $pdf->Cell(3,8,$conv(':'),0,0,'L');
  $pdf->Cell($contentW-33,8,$conv(date('d - m - Y')),0,1,'L');
  
  $pdf->Ln(10);
}

$pdf = new ReportPDF('L','mm',[841,594]);
$pdf->AliasNbPages();
$pdf->SetMargins(25,25,25);
$pdf->AddPage();

$pdf->footerText = '';
render_top_header($pdf,$conv);


$pdf->SetFont('Arial','B',17);
$pdf->SetFillColor(128,0,0); 
$pdf->SetTextColor(255,255,255);
$h=32;

$lm = 25; $rm = 25; $pageContentW = $pdf->GetPageWidth() - $lm - $rm;
$tableW = round($pageContentW * 1.00, 2);
$leftX = $lm; $contentW = $tableW;
$headers = ['No','Tanggal Pinjam','Peminjam','Departemen','Nama Barang','Asset No','No Seri','Foto','Tanggal Kembali (Rencana)','Tanggal Pengembalian (Aktual)','Status','Alasan Peminjaman','Catatan Admin','Alasan Penolakan'];

$perc = [3,6,9,8,11,7,7,14,6,6,6,12,9,6]; $psum = array_sum($perc); $w=[]; foreach($perc as $p){ $w[] = round($contentW * $p / $psum, 2); }

$pdf->SetDrawColor(0,0,0);
$pdf->SetLineWidth(0.9);
$pdf->SetX($leftX);
foreach($headers as $i=>$t){ $pdf->Cell($w[$i],$h,'',1,0,'C',true); }
$yHeader = (float)$pdf->GetY();
$pdf->Ln();

$xp=[$leftX]; for($i=1;$i<count($w);$i++){ $xp[$i]=$xp[$i-1]+$w[$i-1]; }

// MultiCell -> Cell() can call AddPage() when y nears page bottom; that breaks table alignment.
$pdf->SetAutoPageBreak(false);
for($i=0;$i<count($headers);$i++){
  $yBase = ($i===8) ? ($yHeader + 0.5) : $yHeader;
  drawMultiCentered($pdf, $xp[$i], $yBase, $w[$i], $h, $conv($headers[$i]), 4.0, 6.5);
}

$pdf->SetY($yHeader + $h);


$pdf->SetFillColor(246,246,246); 
$pdf->SetTextColor(0,0,0);
$pdf->SetFont('Arial','',14);
$uploadDir = realpath(__DIR__.'/../assets/uploads');
$rowNo=0;
foreach($rows as $r){
  $rowNo++;
  
  $imgPinPath = $r['foto_peminjaman'] ? $uploadDir.DIRECTORY_SEPARATOR.$r['foto_peminjaman'] : '';
  $imgRetPath = $r['foto_pengembalian'] ? $uploadDir.DIRECTORY_SEPARATOR.$r['foto_pengembalian'] : '';
  $hasPin = ($imgPinPath && is_file($imgPinPath));
  $hasRet = ($imgRetPath && is_file($imgRetPath));
  
  
  $lineH = 5.8; $pad = 2.4;
  
  $wrapCols = [0,1,2,3,4,5,6,8,9,10,11,12,13];
  $texts = [
    0=>$rowNo,
    1=>$r['tanggal_pinjam']?:'-',
    2=>$r['nama_user']?:'-',
    3=>$r['departemen']?:'-',
    4=>$r['nama_barang']?:'-',
    5=>$r['asset_no']?:'-',
    6=>$r['no_seri']?:'-',
    7=>'',
    8=>($r['tanggal_kembali']?:'-'),
    9=>($r['tgl_after']?:'-'),
    10=> ($r['status']?:'-'),
    11=> ($r['alasan_peminjaman']?:'-'),
    12=> ($r['catatan_admin']?:'-'),
    13=> ($r['alasan_penolakan']?:'-'),
  ];
  $contentH = 0;
  foreach($wrapCols as $ci){
    $contentH = max($contentH, measureTextHeight($pdf, (string)$texts[$ci], $w[$ci], $pad, $lineH));
  }
  
  $baseMin = 20;
  $labelH = 4;
  $imgTarget = 25;
  $imgVPad = 3;
  $photoOuterPad = 2;
  $slotGap = 2;
  $needPhotoH = 0;
  if ($hasPin) {
    $needPhotoH += $labelH + $imgVPad + $imgTarget;
  }
  if ($hasRet) {
    if ($needPhotoH > 0) {
      $needPhotoH += $slotGap;
    }
    $needPhotoH += $labelH + $imgVPad + $imgTarget;
  }
  if ($needPhotoH > 0) {
    $needPhotoH += 2 * $photoOuterPad;
  }
  $rowH = max($contentH, $baseMin, $needPhotoH);
  // Never let one row exceed a reasonable slice of the page (prevents "floating" content vs header).
  $rowH = min($rowH, 130);

  $bottomLimit = $pdf->GetPageHeight() - 10; 
  if($pdf->GetY() + $rowH > $bottomLimit){
    $pdf->AddPage();
    render_top_header($pdf,$conv);
    
    $pdf->SetFont('Arial','B',17); $pdf->SetFillColor(128,0,0); $pdf->SetTextColor(255,255,255);
    $pdf->SetDrawColor(0,0,0); $pdf->SetLineWidth(0.9);
    $pdf->SetX($leftX); foreach($headers as $i=>$t){ $pdf->Cell($w[$i],$h,'',1,0,'C',true); }
    $yHeader = (float)$pdf->GetY(); $pdf->Ln();
    $xp=[$leftX]; for($i=1;$i<count($w);$i++){ $xp[$i]=$xp[$i-1]+$w[$i-1]; }
    
    for($i=0;$i<count($headers);$i++){
      $yBase2 = ($i===8) ? ($yHeader + 0.5) : $yHeader;
      drawMultiCentered($pdf, $xp[$i], $yBase2, $w[$i], $h, $conv($headers[$i]), 4.0, 6.5);
    }
    
    $pdf->SetY($yHeader + $h);
    
    $pdf->SetFillColor(255,255,255);
    $pdf->SetTextColor(0,0,0); $pdf->SetFont('Arial','',14);
  }
  $yStart = (float)$pdf->GetY();
  $maxFitRow = $bottomLimit - $yStart;
  if ($maxFitRow > 0 && $rowH > $maxFitRow) {
    $rowH = max($baseMin, $maxFitRow);
  }

  
  $pdf->SetLineWidth(0.9);
  $pdf->SetDrawColor(0,0,0);
  $pdf->SetX($leftX);
  for($i=0;$i<count($w);$i++){
    $pdf->Cell($w[$i],$rowH,'',1,0,'L',true);
  }
  $pdf->Ln(0);

  
  $xp = [$leftX];
  for($i=1;$i<count($w);$i++){ $xp[$i] = $xp[$i-1] + $w[$i-1]; }

  
  $pdf->SetFont('Arial','',14);
  
  $actualReturn = (isset($r['status']) && strtolower((string)$r['status'])==='dikembalikan' && !empty($r['tgl_after'])) ? $r['tgl_after'] : '';
  $cells = [
    $rowNo,
    ($r['tanggal_pinjam']?date('d-m-Y',strtotime($r['tanggal_pinjam'])):''),
    $r['nama_user']?:'',
    $r['departemen']?:'',
    $r['nama_barang']?:'',
    $r['asset_no']?:'',
    $r['no_seri']?:'',
    '',
    ($r['tanggal_kembali']?date('d-m-Y',strtotime($r['tanggal_kembali'])):''),
    ($actualReturn?date('d-m-Y',strtotime($actualReturn)):''),
    $r['status']?:'',
    ($r['alasan_peminjaman']?:''),
    ($r['catatan_admin']?:''),
    ($r['alasan_penolakan']?:''),
  ];
  
  for($i=0;$i<count($w);$i++){
    if($i==7) continue; 
    $raw = is_string($cells[$i]) ? preg_replace('/\s+/',' ', trim($cells[$i])) : $cells[$i];
    $text = $conv($raw);
    
    $cellPad = 2.0;
    $lhBody = 5.8;
    $align = 'C';
    
    if($i == 11) $align = 'J';
    if($i == 10) $align = 'J';
    
    $need = measureTextHeight($pdf, $text, $w[$i] - 2*$cellPad, $cellPad, $lhBody);
    $yTop = $yStart + max(0, ($rowH - $need) / 2);
    
    $pdf->SetXY($xp[$i] + $cellPad, $yTop);
    $pdf->MultiCell($w[$i] - 2*$cellPad, $lhBody, $text, 0, $align);
  }

  
  $xFoto = $xp[7];
  $imgPin = $imgPinPath;
  $imgRet = $imgRetPath;

  $pad = $photoOuterPad;
  $innerW = $w[7] - (2 * $pad);
  $frameW = min($imgTarget, $innerW);
  $frameH = $imgTarget;
  $frameX = $xFoto + (($w[7] - $frameW) / 2);
  $pdf->SetFont('Arial','B',9);

  $cy = $yStart + $pad;
  if ($hasPin) {
    drawCellCentered($pdf, $xFoto, $cy, $w[7], $labelH, $conv('Foto Pinjam'), 'C', 0);
    $frame1Y = $cy + $labelH + $imgVPad;
    if (!drawImageContain($pdf, $imgPin, $frameX, $frame1Y, $frameW, $frameH)) {
      drawCellCentered($pdf, $frameX, $frame1Y, $frameW, $frameH, $conv('Tidak ada'), 'C', 0);
    }
    $cy = $frame1Y + $frameH + $slotGap;
  }
  if ($hasRet) {
    drawCellCentered($pdf, $xFoto, $cy, $w[7], $labelH, $conv('Foto Kembali'), 'C', 0);
    $frame2Y = $cy + $labelH + $imgVPad;
    if (!drawImageContain($pdf, $imgRet, $frameX, $frame2Y, $frameW, $frameH)) {
      drawCellCentered($pdf, $frameX, $frame2Y, $frameW, $frameH, $conv('Tidak ada'), 'C', 0);
    }
  }

  
  $pdf->SetXY($leftX,$yStart+$rowH);
}

$pdf->SetAutoPageBreak(true, 25);

$pdf->Ln(6);
$pdf->SetFont('Arial','B',14);
$pdf->SetTextColor(0,0,0);

// Prevent signature block from being split/cut at page bottom.
$signatureBlockH = 44;
$bottomLimit = $pdf->GetPageHeight() - 25;
if(($pdf->GetY() + $signatureBlockH) > $bottomLimit){
  $pdf->AddPage();
  render_top_header($pdf, $conv);
}

$dateText = 'Bekasi, ' . $conv(indo_long_date(time()));
$contentW = $pdf->GetPageWidth() - 50;
$dateWidth = $pdf->GetStringWidth($dateText);
$rightMargin = 25;
$dateX = $pdf->GetPageWidth() - $rightMargin - $dateWidth;

$dateOnlyShift = 3;
$pdf->SetX($dateX + $dateOnlyShift);
$pdf->Cell($dateWidth, 8, $dateText, 0, 1, 'C');

$pdf->SetX($dateX);
$pdf->Cell($dateWidth, 8, 'Office Helpdesk', 0, 1, 'C');

$adminName = current_user()['nama'] ?? 'Admin';
$pdf->SetX($dateX);
$pdf->Cell($dateWidth, 20, '', 0, 1, 'C');

$lineY = $pdf->GetY();
$pdf->Line($dateX, $lineY, $dateX + $dateWidth, $lineY);
$pdf->SetY($lineY + 4);
$pdf->SetX($dateX);
$pdf->Cell($dateWidth, 8, $adminName, 0, 1, 'C');


// Suppress all error reporting to prevent headers already sent
error_reporting(0);
ini_set('display_errors', 0);

if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
@ini_set('zlib.output_compression','0');
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('Content-Disposition: inline; filename="laporan_peminjaman.pdf"');
$pdf->Output('I','laporan_peminjaman.pdf');
exit;
