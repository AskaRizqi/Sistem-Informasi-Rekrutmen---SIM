<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('wawancara/index.php');
}
csrf_cek();

$id = (int) ($_POST['id'] ?? 0);
$stmt = mysqli_prepare($koneksi, "SELECT id_lamaran FROM wawancara WHERE id_wawancara = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$w = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$w) {
    set_flash('warning', 'Data wawancara tidak ditemukan.');
    redirect('wawancara/index.php');
}
try {
    $stmt = mysqli_prepare($koneksi, "DELETE FROM wawancara WHERE id_wawancara = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    set_flash('success', 'Data wawancara berhasil dihapus.');
} catch (mysqli_sql_exception $e) {
    set_flash('danger', 'Data wawancara gagal dihapus: ' . $e->getMessage());
}
redirect('transaksi/lamaran/detail.php?id=' . (int) $w['id_lamaran'] . '#wawancara');
