<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/config.php';
if (!function_exists('rewrite_root_paths')) {
    function rewrite_root_paths($buffer) {
        if (!is_string($buffer) || $buffer === '') {
            return $buffer;
        }
        if (stripos($buffer, '<html') === false) {
            return $buffer;
        }
        $base = rtrim(app_base_path(), '/');
        if ($base === '') {
            return $buffer;
        }
        $replace = [
            'href="/' => 'href="' . $base . '/',
            "href='/" => "href='" . $base . '/',
            'src="/' => 'src="' . $base . '/',
            "src='/" => "src='" . $base . '/',
            'action="/' => 'action="' . $base . '/',
            "action='/" => "action='" . $base . '/',
            "fetch('/" => "fetch('" . $base . '/',
            'fetch("/' => 'fetch("' . $base . '/',
            "location.href='/" => "location.href='" . $base . '/',
            'location.href="/' => 'location.href="' . $base . '/',
            "xhr.open('POST','/" => "xhr.open('POST','" . $base . '/',
            'xhr.open("POST","/' => 'xhr.open("POST","' . $base . '/',
        ];
        return strtr($buffer, $replace);
    }
}
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    ob_start('rewrite_root_paths');
}
function demo_dual_session_enabled(){ return true; }
function auth_context_role(){
    $roleFromGet = $_GET['role'] ?? '';
    if ($roleFromGet === 'admin' || $roleFromGet === 'user') return $roleFromGet;
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $baseAdmin = app_url('admin/');
    $baseUser = app_url('user/');
    if (str_starts_with($uri, $baseAdmin) || str_ends_with($uri, '/admin/')) return 'admin';
    if (str_starts_with($uri, $baseUser) || str_ends_with($uri, '/user/')) return 'user';
    return null;
}
function current_user($role = null){
    if (!demo_dual_session_enabled()){
        return $_SESSION['user'] ?? null;
    }
    $role = $role ?: auth_context_role();
    if ($role === 'admin') return $_SESSION['user_admin'] ?? null;
    if ($role === 'user') return $_SESSION['user_user'] ?? null;
    return $_SESSION['user'] ?? ($_SESSION['user_admin'] ?? ($_SESSION['user_user'] ?? null));
}
function require_login($role = null){
    $role = $role ?: auth_context_role();
    if (!current_user($role)) { app_redirect('login.php'); }
}
function require_role($role){
    $u = current_user($role);
    if (!$u || $u['role'] !== $role) { http_response_code(403); exit('Forbidden'); }
}
function login($email,$password,$expected_role=null){
    global $mysqli;
    $email = trim($email);
    $stmt = $mysqli->prepare("SELECT user_id,nama,email,password,role,divisi,status,freeze_end FROM users WHERE email=? LIMIT 1");
    $stmt->bind_param('s',$email);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($row = $res->fetch_assoc()){
        $dbpass = trim($row['password']);
        if (hash_equals($dbpass, trim($password))){
            if ($expected_role && $row['role'] !== $expected_role){
                return false;
            }
            if (demo_dual_session_enabled()){
                if ($row['role'] === 'admin'){
                    $_SESSION['user_admin'] = $row;
                }else{
                    $_SESSION['user_user'] = $row;
                }
            }
            $_SESSION['user'] = $row;
            return true;
        }
    }
    return false;
}
function logout($role = null){
    if (!demo_dual_session_enabled()){
        $_SESSION = [];
        if (ini_get('session.use_cookies')){
            $p = session_get_cookie_params();
            setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
        }
        session_destroy();
        return;
    }
    $role = $role ?: auth_context_role();
    if ($role === 'admin') unset($_SESSION['user_admin']);
    if ($role === 'user') unset($_SESSION['user_user']);
    if (!$role){
        unset($_SESSION['user_admin'], $_SESSION['user_user'], $_SESSION['user']);
    }
    if (empty($_SESSION['user_admin']) && empty($_SESSION['user_user'])){
        $_SESSION = [];
        if (ini_get('session.use_cookies')){
            $p = session_get_cookie_params();
            setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);
        }
        session_destroy();
        return;
    }
    $_SESSION['user'] = $_SESSION['user_admin'] ?? $_SESSION['user_user'];
}
