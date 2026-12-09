<?php
require_once __DIR__ . '/../config/akun_helper.php';
$pelamar = wajib_login_pelamar($koneksi);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('akun/ganti_password.php');
}
csrf_cek();

$stmt = mysqli_prepare($koneksi, "SELECT password_hash FROM akun_pelamar WHERE id_pelamar = ?");
mysqli_stmt_bind_param($stmt, 'i', $pelamar['id_pelamar']);
mysqli_stmt_execute($stmt);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$error = validasi_password((string) ($_POST['baru'] ?? ''), (string) ($_POST['konfirmasi'] ?? ''));
if (!$akun || !password_verify((string) ($_POST['lama'] ?? ''), $akun['password_hash'])) {
    array_unshift($error, 'Password saat ini salah.');
}
if ($error) {
    set_flash('danger', implode(' ', $error));
    redirect('akun/ganti_password.php');
}

simpan_akun($koneksi, $pelamar['id_pelamar'], $_POST['baru']);
session_regenerate_id(true);
set_flash('success', 'Password berhasil diganti.');
redirect('akun/index.php');
