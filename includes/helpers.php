<?php
function input($key){ return $_POST[$key] ?? ''; }
function get($key){ return $_GET[$key] ?? ''; }
function esc($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
function upload_url($path){
    $p = trim((string)$path);
    if ($p === '') return '';
    $p = str_replace('\\', '/', $p);
    if (preg_match('/^[A-Za-z]:\//', $p)) {
        $p = basename($p);
    }
    if (preg_match('/^https?:\/\//i', $p)) return $p;
    $p = ltrim($p, '/');
    if (str_starts_with($p, 'assets/uploads/')) {
        return '/' . $p;
    }
    if (str_starts_with($p, 'uploads/')) {
        return '/assets/' . $p;
    }
    return '/assets/uploads/' . $p;
}
function valid_image_upload($file){
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) return [false,'Upload gagal'];
    if ($file['size'] > 2*1024*1024) return [false,'Ukuran melebihi 2MB'];
    $fi = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fi->file($file['tmp_name']);
    $allowed = ['image/jpeg'=>'jpg','image/png'=>'png'];
    if (!isset($allowed[$mime])) return [false,'Tipe tidak didukung'];
    $ext = $allowed[$mime];
    $name = uniqid('img_', true).'.'.$ext;
    $dest = __DIR__.'/../assets/uploads/'.$name;
    if (!is_dir(dirname($dest))) mkdir(dirname($dest),0777,true);
    if (!move_uploaded_file($file['tmp_name'], $dest)) return [false,'Gagal menyimpan'];
    return [true,$name];
}


function generate_asset_number($jenis_barang, $mysqli) {
    
    $inisial = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $jenis_barang), 0, 3));
    if (empty($inisial)) {
        $inisial = 'XXX';
    }
    
    
    $prefix = 'LGEIN-' . $inisial . '-';
    $query = "SELECT MAX(CAST(SUBSTRING_INDEX(asset_no, '-', -1) AS UNSIGNED)) as max_num 
              FROM peminjaman 
              WHERE asset_no LIKE ?";
    $stmt = $mysqli->prepare($query);
    $like_prefix = $prefix . '%';
    $stmt->bind_param('s', $like_prefix);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $next_num = ($result && $result['max_num']) ? (int)$result['max_num'] + 1 : 1;
    
    
    return $prefix . str_pad($next_num, 4, '0', STR_PAD_LEFT);
}


function get_available_asset_numbers($id_barang, $jenis_barang, $mysqli) {
    $available = [];
    $max_attempts = 10; 
    $attempts = 0;
    
    
    $inisial = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $jenis_barang), 0, 3));
    if (empty($inisial)) {
        $inisial = 'XXX';
    }
    
    
    $prefix = 'LGEIN-' . $inisial . '-';
    $query = "SELECT MAX(CAST(SUBSTRING_INDEX(asset_no, '-', -1) AS UNSIGNED)) as max_num 
              FROM peminjaman 
              WHERE asset_no LIKE ?";
    $stmt = $mysqli->prepare($query);
    $like_prefix = $prefix . '%';
    $stmt->bind_param('s', $like_prefix);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $next_num = ($result && $result['max_num']) ? (int)$result['max_num'] + 1 : 1;
    
    
    for ($i = 0; $i < 5 && $attempts < $max_attempts; $i++) {
        $asset_no = $prefix . str_pad($next_num + $i, 4, '0', STR_PAD_LEFT);
        
        
        $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM peminjaman WHERE asset_no = ? AND status = 'disetujui'");
        $stmt->bind_param('s', $asset_no);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        
        if ($result && $result['count'] == 0 && !in_array($asset_no, $available)) {
            $available[] = $asset_no;
        } else {
            
            $i--;
        }
        
        $attempts++;
        
        
        if ($attempts >= $max_attempts && count($available) < 5) {
            break;
        }
    }
    
    
    if (empty($available)) {
        // Jangan menambahkan nomor bila masih dipinjam (pinjaman aktif); fallback lama bisa menawarkan aset yang bentrok.
        for ($s = 0; $s < 200; $s++) {
            $try = $prefix . str_pad($next_num + $s, 4, '0', STR_PAD_LEFT);
            $stmt = $mysqli->prepare("SELECT COUNT(*) as count FROM peminjaman WHERE asset_no = ? AND status = 'disetujui'");
            $stmt->bind_param('s', $try);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row && (int)$row['count'] === 0) {
                $available[] = $try;
                break;
            }
        }
    }
    
    return array_values(array_unique($available));
}
