<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/helpers.php';
require_login(); require_role('user');
require_once __DIR__.'/../assets/lib/fpdf/fpdf.php';

if(!function_exists('indo_long_date')){
  function indo_long_date($ts){
    $bulan=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $d=(int)date('j',$ts); $m=$bulan[(int)date('n',$ts)-1]; $y=date('Y',$ts);
    return "$d $m $y";
  }
}
class PdfWithFooter extends FPDF { 
    public $footerText='';
    
    function Footer(){ 
        $this->SetY(-12); 
        $this->SetFont('Arial','',10); 
        $this->Cell(0, 6, $this->footerText, 0, 0, 'R');
    }
}

$u=current_user(); $uid=(int)$u['user_id']; $dept = isset($u['divisi'])?$u['divisi']:'';
$f_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$f_start  = isset($_GET['start']) ? trim($_GET['start']) : '';
$f_end    = isset($_GET['end']) ? trim($_GET['end']) : '';
$normalizeDate = function($s){
  $s = trim((string)$s);
  if ($s==='') return '';
  $fmts = ['Y-m-d','d/m/Y','m/d/Y','d-m-Y','m-d-Y'];
  foreach($fmts as $fmt){
    $dt = DateTime::createFromFormat($fmt, $s);
    if ($dt && $dt->format($fmt) === $s) { return $dt->format('Y-m-d'); }
  }
  if (preg_match('/^\d{4}-\d{2}-\d{2}/',$s)) return substr($s,0,10);
  return '';
};
$startNorm = $normalizeDate($f_start);
$endNorm = $normalizeDate($f_end);
$conds=["p.user_id=?"]; $types='i'; $vals=[$uid];
if($f_status!=='' && in_array($f_status,['menunggu','disetujui','ditolak','dikembalikan'])){ $conds[]='p.status=?'; $types.='s'; $vals[]=$f_status; }
if($startNorm!==''){ $conds[]='DATE(p.tanggal_pinjam) >= ?'; $types.='s'; $vals[]=$startNorm; }
if($endNorm!==''){ $conds[]='DATE(p.tanggal_pinjam) <= ?'; $types.='s'; $vals[]=$endNorm; }
$where = implode(' AND ',$conds);
$sql = "SELECT p.peminjaman_id,b.nama_barang,p.asset_no,p.no_seri,p.status,p.tanggal_pinjam,p.tanggal_kembali,p.foto_peminjaman,
        p.alasan_peminjaman, p.alasan_penolakan,
        (SELECT g.foto_pengembalian FROM pengembalian g WHERE g.peminjaman_id=p.peminjaman_id ORDER BY g.pengembalian_id DESC LIMIT 1) AS foto_pengembalian,
        (SELECT g2.catatan_admin FROM pengembalian g2 WHERE g2.peminjaman_id=p.peminjaman_id ORDER BY g2.pengembalian_id DESC LIMIT 1) AS catatan_admin,
        (SELECT g3.tanggal_pengembalian FROM pengembalian g3 WHERE g3.peminjaman_id=p.peminjaman_id ORDER BY g3.pengembalian_id DESC LIMIT 1) AS tgl_after
        FROM peminjaman p JOIN barang b ON b.id_barang=p.id_barang WHERE $where ORDER BY p.peminjaman_id DESC";
$stmt=$mysqli->prepare($sql); $stmt->bind_param($types, ...$vals); $stmt->execute(); $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$conv = function($s){ return iconv('UTF-8','ISO-8859-1//TRANSLIT', (string)$s); };

function _measureTextHeightUser($pdf, $text, $w, $pad=0, $lineH=5.5){
  $avail = max(1, $w - 2*$pad);
  $words = preg_split('/\s+/', (string)$text);
  $lines = 1; $cur='';
  foreach($words as $wd){
    $probe = ($cur==='') ? $wd : ($cur.' '.$wd);
    if($pdf->GetStringWidth($probe) <= $avail){ $cur=$probe; }
    else { if($cur===''){ $lines++; } else { $lines++; $cur=$wd; } }
  }
  $lines = min($lines, 20);
  return min($lines * $lineH + 0, 90);
}

function render_top_header_user($pdf,$conv){
  $imgDir = realpath(__DIR__.'/../assets/img');
  $cands = ['logo_LG.png','logo.png','logo.jpg'];
  $pageW = $pdf->GetPageWidth();
  $pdf->SetY($pdf->GetY() - 19);
  $blockTop = max($pdf->GetY(), 5) + 32.0;
  $pdf->SetFont('Arial','B',28);
  $cmp = $conv('PT LG Electronics Indonesia');
  $pdf->SetXY(0, $blockTop);
  $pdf->Cell($pageW,12,$cmp,0,1,'C');
  $pdf->SetFont('Arial','',18);
  $addr = $conv('Block-G, MM2100 Industrial Town Cikarang Barat, Bekasi 17520, Jawa Barat – Indonesia');
  $addrW = $pdf->GetStringWidth($addr);
  $addrX = max(0, ($pageW - $addrW)/2 + 20.0);
  $pdf->SetXY($addrX, $pdf->GetY()+1);
  $pdf->Cell($addrW,8,$addr,0,1,'L');
  $tel = $conv('Telp: (62-21) 8998228 (Hunting) Fax');
  $pdf->SetXY(0, $pdf->GetY()+1);
  $pdf->Cell($pageW,8,$tel,0,1,'C');
  $yText=$pdf->GetY();
  $logoH=40; $nameLineH=12.0; $logoY = max(5, $blockTop + ($nameLineH - $logoH)/2 + 10.0);
  if($imgDir){ foreach($cands as $f){ $p=$imgDir.DIRECTORY_SEPARATOR.$f; if(is_file($p)){ $pdf->Image($p, 25, $logoY, $logoH, $logoH); break; } } }
  $yLine = $yText + 15.0;
  $pdf->SetY($yLine); $pdf->SetDrawColor(0,0,0); $pdf->SetLineWidth(0.7); $pdf->Line(25,$yLine,$pageW-25,$yLine); $pdf->SetLineWidth(0.2);
  $pdf->Ln(4);
  $pdf->SetFont('Arial','B',26);
  $title = $conv('LAPORAN REKAPITULASI PERMINTAAN PEMINJAMAN BARANG IT');
  $titleY = $pdf->GetY() + 5.0;
  $titleW = $pdf->GetStringWidth($title);
  $titleX = max(0, ($pageW - $titleW)/2 - 25.0);
  $pdf->SetXY($titleX, $titleY);
  $pdf->Cell($titleW,12,$title,0,1,'L');
  $pdf->Ln(8);
}

$pdf=new PdfWithFooter('L','mm',[841,594]);
$pdf->SetMargins(20,25,20);
$pdf->AddPage();
$pdf->footerText = '';
render_top_header_user($pdf,$conv);

$left=20; $right=20; $labelW=40; $colonW=5; $valueW=$pdf->GetPageWidth()-$left-$right-$labelW-$colonW-5;
$pdf->SetX($left);
$pdf->SetFont('Arial','B',18); $pdf->Cell(0,8,$conv('Informasi Peminjam'),0,1,'L');
$pdf->SetX($left);
$pdf->SetFont('Arial','B',18); $pdf->Cell($labelW,9,$conv('Nama'),0,0,'L');
$pdf->SetFont('Arial','',18); $pdf->Cell($colonW,9,$conv(':'),0,0,'L');
$pdf->Cell($valueW,9,$conv($u['nama']),0,1,'L');
$pdf->SetX($left);
$pdf->SetFont('Arial','B',18); $pdf->Cell($labelW,9,$conv('Departemen'),0,0,'L');
$pdf->SetFont('Arial','',18); $pdf->Cell($colonW,9,$conv(':'),0,0,'L');
$pdf->Cell($valueW,9,$conv($dept?:'-'),0,1,'L');
$pdf->SetX($left);
$pdf->SetFont('Arial','B',18); $pdf->Cell($labelW,9,$conv('Tanggal'),0,0,'L');
$pdf->SetFont('Arial','',18); $pdf->Cell($colonW,9,$conv(':'),0,0,'L');
$pdf->Cell($valueW,9,$conv(date('d-m-Y')),0,1,'L');
$pdf->Ln(8);

$pdf->SetFont('Arial','B',18);
$pdf->SetFillColor(128,0,0);
$pdf->SetTextColor(255,255,255);
$h=30; $lm=20; $rm=20; $contentW=$pdf->GetPageWidth()-$lm-$rm;
$perc=[6,8,12,9,7,8,11,11,10,10,10,8]; $psum=array_sum($perc); $w=[]; $acc=0; for($i=0;$i<count($perc);$i++){ $w[$i]=round($perc[$i]*$contentW/$psum,2); $acc+=$w[$i]; }
$diff=round($contentW-$acc,2); $w[count($w)-1]+=$diff;
$headers=['No','Tanggal Pinjam','Nama Barang','Asset No','No Seri','Foto','Tanggal Kembali (Rencana)','Tanggal Pengembalian (Aktual)','Status','Alasan Peminjaman','Catatan Admin','Alasan Penolakan'];
$pdf->SetDrawColor(0,0,0); $pdf->SetLineWidth(0.5);
$pdf->SetX($lm);
foreach($headers as $i=>$t){ 
  $pdf->Cell($w[$i],$h,'',1,0,'C',true); 
}
$yHeader=(float)$pdf->GetY(); $pdf->Ln();
$xp=[$lm]; for($i=1;$i<count($w);$i++){ $xp[$i]=$xp[$i-1]+$w[$i-1]; }
$lh=6.8; $padH=3.0; 
$pdf->SetFont('Arial','B',16);
$pdf->SetAutoPageBreak(false);
for($i=0;$i<count($headers);$i++){
  $txt = $conv($headers[$i]);
  $need = _measureTextHeightUser($pdf, $txt, $w[$i] - 2*$padH, $padH, $lh);
  $headerYOffset = ($i === 1) ? 1.4 : 0;
  $yTextTop = $yHeader + (($h - $need) / 2) + $headerYOffset;
  $pdf->SetXY($xp[$i]+$padH, $yTextTop);
  $pdf->MultiCell($w[$i]-2*$padH, $lh, $txt, 0, 'C');
}
$pdf->SetY($yHeader + $h);

$pdf->SetTextColor(0,0,0); $pdf->SetFont('Arial','',17);
$uploadDir = realpath(__DIR__.'/../assets/uploads');
$rowNo=0;
foreach($rows as $r){
  $rowNo++;
  $pinPath = $r['foto_peminjaman'] ? $uploadDir.DIRECTORY_SEPARATOR.$r['foto_peminjaman'] : '';
  $retPath = $r['foto_pengembalian'] ? $uploadDir.DIRECTORY_SEPARATOR.$r['foto_pengembalian'] : '';
  $hasPinImg = $pinPath && is_file($pinPath) && @getimagesize($pinPath);
  $hasRetImg = $retPath && is_file($retPath) && @getimagesize($retPath);

  $tglP = $r['tanggal_pinjam']?date('d-m-Y', strtotime($r['tanggal_pinjam'])):'';
  $tglPlan = $r['tanggal_kembali']?date('d-m-Y', strtotime($r['tanggal_kembali'])):'';
  $tglActual = (isset($r['status']) && strtolower((string)$r['status'])==='dikembalikan' && !empty($r['tgl_after']))
              ? date('d-m-Y',strtotime($r['tgl_after'])) : '';
  $cellsPre=[ $rowNo, $tglP, $r['nama_barang']?:'', $r['asset_no']?:'', $r['no_seri']?:'', '', $tglPlan, $tglActual, $r['status']?:'', ($r['alasan_peminjaman']?:''), ($r['catatan_admin']?:''), ($r['alasan_penolakan']?:'') ];
  $cellPadPre = 3.0;
  $lhBodyPre = 6.5;
  $maxTextH = 0;
  for($ci=0;$ci<count($w);$ci++){
    if($ci==5) continue;
    $txt = is_string($cellsPre[$ci]) ? trim($cellsPre[$ci]) : $cellsPre[$ci];
    $txt = $conv($txt);
    $need = _measureTextHeightUser($pdf, $txt, $w[$ci] - 2*$cellPadPre, $cellPadPre, $lhBodyPre);
    $maxTextH = max($maxTextH, $need);
  }
  $padFPre = 3.0;
  $gapPre = 3.0;
  $labelHPre = 8;
  $photoSlotMax = 40;
  $photoStackH = 0;
  if ($hasPinImg) {
    $photoStackH += $labelHPre + $photoSlotMax + 1;
  }
  if ($hasRetImg) {
    if ($hasPinImg) {
      $photoStackH += $gapPre;
    }
    $photoStackH += $labelHPre + $photoSlotMax + 1;
  }
  $rowH = max($maxTextH + 6, $photoStackH + 2 * $padFPre, 14);
  $rowH = min($rowH, 130);

  $bottomLimit=$pdf->GetPageHeight()-25;
  if($pdf->GetY()+$rowH>$bottomLimit){
    $pdf->AddPage(); $pdf->footerText=''; render_top_header_user($pdf,$conv);
    $pdf->SetFont('Arial','B',16); $pdf->SetFillColor(128,0,0); $pdf->SetTextColor(255,255,255);
    $pdf->SetDrawColor(0,0,0); $pdf->SetLineWidth(0.5);
    $pdf->SetX($lm);
    foreach($headers as $i=>$t){ 
      $pdf->Cell($w[$i],$h,'',1,0,'C',true); 
    }
    $yHeader=(float)$pdf->GetY(); $pdf->Ln(); $xp=[$lm]; for($i=1;$i<count($w);$i++){ $xp[$i]=$xp[$i-1]+$w[$i-1]; }
    $lh=6.8; $padH=3.0;
    for($i=0;$i<count($headers);$i++){
      $txt = $conv($headers[$i]);
      $need = _measureTextHeightUser($pdf, $txt, $w[$i] - 2*$padH, $padH, $lh);
      $headerYOffset = ($i === 1) ? 1.4 : 0;
      $yTextTop = $yHeader + (($h - $need) / 2) + $headerYOffset;
      $pdf->SetXY($xp[$i]+$padH, $yTextTop);
      $pdf->MultiCell($w[$i]-2*$padH, $lh, $txt, 0, 'C');
    }
    $pdf->SetTextColor(0,0,0); $pdf->SetFont('Arial','',17);
    $pdf->SetY($yHeader + $h);
  }
  $yStart=(float)$pdf->GetY();
  $maxFitRow = $bottomLimit - $yStart;
  if ($maxFitRow > 0 && $rowH > $maxFitRow) {
    $rowH = max(14, $maxFitRow);
  }
  $pdf->SetDrawColor(0,0,0);
  $pdf->SetFillColor(255,255,255);
  $pdf->SetLineWidth(0.5);
  $pdf->SetX($lm);
  for($i=0;$i<count($w);$i++){ 
    $pdf->Cell($w[$i],$rowH,'',1,0,'L',true); 
  }
  $pdf->Ln(0);
  $xp=[$lm]; for($i=1;$i<count($w);$i++){ $xp[$i]=$xp[$i-1]+$w[$i-1]; }
  $cells=[ $rowNo, $tglP, $r['nama_barang']?:'', $r['asset_no']?:'', $r['no_seri']?:'', '', $tglPlan, $tglActual, $r['status']?:'', ($r['alasan_peminjaman']?:''), ($r['catatan_admin']?:''), ($r['alasan_penolakan']?:'') ];
  $align = array_fill(0, count($w), 'C');
  $pad = 4.0;
  $vpad = max(0, ($rowH - 8.0) / 2);
  
  $pdf->SetX($lm);
  for($i=0;$i<count($w);$i++){
    if($i==5) continue;
    
    $pdf->SetFont('Arial','',15);
    $cellPad = 3.0;
    $lhBody = 6.5;
    $txt = is_string($cells[$i]) ? trim($cells[$i]) : $cells[$i];
    $txt = $conv($txt);
    
    $align = 'C';
    if($i == 9 || $i == 10) $align = 'L';
    
    $need = _measureTextHeightUser($pdf, $txt, $w[$i] - 2*$cellPad, $cellPad, $lhBody);
    $yTop = $yStart + max(0, ($rowH - $need) / 2);
    
    $pdf->SetXY($xp[$i] + $cellPad, $yTop);
    $pdf->MultiCell($w[$i] - 2*$cellPad, $lhBody, $txt, 0, $align);
  }
  $xFoto=$xp[5];
  $padF = 3.0;
  $gap = 3.0;
  $labelH = 8;
  $framePad = 2.0;
  $areaW = $w[5] - 6;
  $areaH = $photoSlotMax;

  $pin = $pinPath;
  $ret = $retPath;

  $pdf->SetFont('Arial','B',12);
  $pdf->SetTextColor(0,0,0);

  $drawPhotoSlot = function($photoPath, $startY, $label) use ($pdf, $xFoto, $w, $areaW, $areaH, $labelH, $framePad, $conv) {
    if (!$photoPath || !is_file($photoPath)) {
      return $startY;
    }
    $dim = @getimagesize($photoPath);
    if (!$dim || $dim[0] <= 0 || $dim[1] <= 0) {
      return $startY;
    }
    $pdf->SetXY($xFoto, $startY);
    $pdf->Cell($w[5], $labelH, $conv($label), 0, 0, 'C');
    $frameX = $xFoto + (($w[5] - $areaW) / 2);
    $frameY = $startY + $labelH + 1;
    $maxImgW = $areaW - (2 * $framePad);
    $maxImgH = $areaH - (2 * $framePad);
    $ratio = $dim[0] / $dim[1];
    if ($ratio > $maxImgW / $maxImgH) {
      $imgW = $maxImgW;
      $imgH = $maxImgW / $ratio;
    } else {
      $imgH = $maxImgH;
      $imgW = $maxImgH * $ratio;
    }
    $imgX = $frameX + $framePad + (($maxImgW - $imgW) / 2);
    $imgY = $frameY + $framePad + (($maxImgH - $imgH) / 2);
    $pdf->Image($photoPath, $imgX, $imgY, $imgW, $imgH);
    return $startY + $labelH + $areaH + 1;
  };

  $nextY = $yStart + $padF;
  $nextY = $drawPhotoSlot($pin, $nextY, 'Pinjam');
  $nextY = $drawPhotoSlot($ret, $nextY + ($hasPinImg && $hasRetImg ? $gap : 0), 'Kembali');
  $pdf->SetXY(10,$yStart+$rowH);
}

$pdf->SetAutoPageBreak(true, 20);

$pdf->Ln(20);

$adminName = 'IT Administrator';
try {
    $adminStmt = $mysqli->prepare("SELECT nama FROM users WHERE role = 'admin' LIMIT 1");
    $adminStmt->execute();
    $adminResult = $adminStmt->get_result();
    if ($adminRow = $adminResult->fetch_assoc()) {
        $adminName = $adminRow['nama'];
    }
} catch (Exception $e) {
}

if ($adminName === 'IT Administrator') {
    try {
        $adminStmt2 = $mysqli->prepare("SELECT nama FROM users WHERE role LIKE '%admin%' LIMIT 1");
        $adminStmt2->execute();
        $adminResult2 = $adminStmt2->get_result();
        if ($adminRow2 = $adminResult2->fetch_assoc()) {
            $adminName = $adminRow2['nama'];
        }
    } catch (Exception $e) {
    }
}

$signatureSectionHeight = 120;
$bottomLimit = $pdf->GetPageHeight() - 20;
if ($pdf->GetY() + $signatureSectionHeight > $bottomLimit) {
    $pdf->AddPage();
    $pdf->footerText = '';
    render_top_header_user($pdf, $conv);
}

$pageWidth = (float)$pdf->GetPageWidth();
$pageHeight = (float)$pdf->GetPageHeight();
$leftMargin = 20;
$rightMargin = 20;
$usableWidth = $pageWidth - $leftMargin - $rightMargin;

$dateFont = 18;
$blockFont = 19;
$nameFont = 18;
$rowH = 9.5;
$pdf->SetFont('Arial','',$dateFont);
$dateText = $conv('Bekasi, '.indo_long_date(time()));
$pdf->SetXY($leftMargin, $pdf->GetY());
$pdf->Cell($usableWidth, 10, $dateText, 0, 1, 'R');
$pdf->Ln(6);

$blockWidth = min(250, ($usableWidth / 2) - 30);
$leftCenterX = $leftMargin + ($usableWidth * 0.25);
$rightCenterX = $leftMargin + ($usableWidth * 0.75);
$rightCenterX -= 20;
$leftColX = $leftCenterX - ($blockWidth / 2);
$rightColX = $rightCenterX - ($blockWidth / 2);
$colWidth = $blockWidth;
$sigTopY = $pdf->GetY();
$nameGap = 34;

$drawSignatureBlock = function($centerX, $colX, $titleTop, $titleBottom, $personName, $titleBottomOffsetX = 0, $nameOffsetX = 0) use ($pdf, $conv, $blockFont, $nameFont, $rowH, $sigTopY, $nameGap, $colWidth) {
    $pdf->SetFont('Arial','',$blockFont);
    $t1 = $conv($titleTop);
    $t2 = $conv($titleBottom);
    $t1W = $pdf->GetStringWidth($t1);
    $t2W = $pdf->GetStringWidth($t2);
    $pdf->SetXY($centerX - ($t1W / 2), $sigTopY);
    $pdf->Cell($t1W, $rowH, $t1, 0, 1, 'L');
    $pdf->SetXY($centerX - ($t2W / 2) + $titleBottomOffsetX, $sigTopY + $rowH);
    $pdf->Cell($t2W, $rowH, $t2, 0, 1, 'L');

    $nameBaseY = $sigTopY + ($rowH * 2) + $nameGap;
    $nameLabel = $conv($personName);
    $pdf->SetFont('Arial','',$nameFont);
    $nameW = $pdf->GetStringWidth($nameLabel);
    $lineW = min(max($nameW + 16, 110), $colWidth * 0.82);
    $lineX = $centerX - ($lineW / 2);
    $pdf->SetDrawColor(0,0,0);
    $pdf->SetLineWidth(0.55);
    $pdf->Line($lineX, $nameBaseY, $lineX + $lineW, $nameBaseY);
    $pdf->SetLineWidth(0.2);
    $pdf->SetXY($colX + $nameOffsetX, $nameBaseY + 2);
    $pdf->Cell($colWidth, 9, $nameLabel, 0, 1, 'C');
    return $nameBaseY;
};

$leftNameBaseY = $drawSignatureBlock($leftCenterX, $leftColX, 'Mengetahui,', 'Office Helpdesk', $adminName ?: 'IT Administrator');
$rightNameBaseY = $drawSignatureBlock($rightCenterX, $rightColX, 'Hormat saya,', 'Peminjam', $u['nama'], -4, 4);

$pdf->SetY(min($pageHeight - 20, max($leftNameBaseY, $rightNameBaseY) + 14));


if (function_exists('ob_get_level')) { while (ob_get_level() > 0) { @ob_end_clean(); } }
@ini_set('zlib.output_compression','0');
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
$fname='Laporan_Riwayat_User_'.date('Y-m-d').'.pdf';
$pdf->Output('I',$fname);
