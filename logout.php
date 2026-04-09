<?php
require_once __DIR__.'/includes/auth.php';
$role = $_GET['role'] ?? null;
logout($role);
app_redirect('login.php');
