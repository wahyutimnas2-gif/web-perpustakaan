<?php
// includes/koneksi.php - koneksi PHP ke MySQL
// Sesuaikan user/password dengan MySQL Anda (Laragon default: root & kosong)
$host = 'localhost';
$user = 'root';
$pass = '';
$db   = 'perpustakaan';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = mysqli_connect($host, $user, $pass, $db);
    mysqli_set_charset($conn, 'utf8mb4');
} catch (mysqli_sql_exception $ex) {
    die('Koneksi database gagal: ' . htmlspecialchars($ex->getMessage())
        . '<br>Pastikan MySQL menyala dan file perpustakaan.sql sudah di-import.');
}
