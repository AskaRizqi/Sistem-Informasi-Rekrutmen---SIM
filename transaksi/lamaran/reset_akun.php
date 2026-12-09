<?php
// Admin membuat akun portal untuk pelamar (atau mereset password yang lupa).
// Password sementara dibuat acak dan hanya ditampilkan SEKALI di pesan sukses.
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/akun_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/lamaran/index.php');
}
csrf_cek();

$id_lamaran = (int) ($_POST['id_lamaran'] ?? 0);
$stmt = mysqli_prepare($koneksi,
    "SELECT p.id_pelamar, p.nama_lengkap, p.email FROM lamaran a JOIN pelamar p ON a.id_pelamar = p.id_pelamar
     WHERE a.id_lamaran = ?");
mysqli_stmt_bind_param($stmt, 'i', $id_lamaran);
mysqli_stmt_execute($stmt);
$p = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$p) {
    set_flash('danger', 'Lamaran tidak ditemukan.');
    redirect('transaksi/lamaran/index.php');
}

try {
    $pw = password_acak(10);
    simpan_akun($koneksi, (int) $p['id_pelamar'], $pw);
    set_flash('success', "Akun portal untuk {$p['nama_lengkap']} siap. Login: {$p['email']} | Password sementara: $pw "
        . '(hanya tampil sekali, sampaikan ke pelamar dan sarankan menggantinya).');
} catch (mysqli_sql_exception $e) {
    set_flash('danger', 'Akun gagal dibuat: ' . $e->getMessage());
}
redirect('transaksi/lamaran/detail.php?id=' . $id_lamaran);
