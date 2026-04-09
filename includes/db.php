<?php
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'pinjam_kembalibarang';
mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    http_response_code(500);
    error_log('Database connection failed: ' . $mysqli->connect_error);
    exit('Koneksi database gagal. Periksa konfigurasi Laragon/phpMyAdmin.');
}
$mysqli->set_charset('utf8mb4');
