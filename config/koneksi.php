<?php
require_once __DIR__ . '/app.php';
require_once __DIR__ . '/helpers.php';

// Error MySQL dilempar sebagai exception supaya bisa ditangkap dengan try/catch
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = mysqli_connect('localhost', 'root', '', 'db_rekrutmen');
    mysqli_set_charset($koneksi, 'utf8mb4');
} catch (mysqli_sql_exception $e) {
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage()));
}
