<?php
require_once __DIR__ . '/../config/akun_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('akun/daftar.php');
}
csrf_cek();
if (!empty($_POST['website'])) { // jebakan bot
    redirect('lamar.php');
}

$p = ambil_input_pelamar($_POST);
$pw = (string) ($_POST['password'] ?? '');
$error = array_merge(validasi_pelamar($p), validasi_password($pw, (string) ($_POST['konfirmasi'] ?? '')));

if (!$error) {
    $stmt = mysqli_prepare($koneksi,
        "SELECT p.id_pelamar, a.id_akun FROM pelamar p LEFT JOIN akun_pelamar a ON a.id_pelamar = p.id_pelamar
         WHERE p.email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $p['email']);
    mysqli_stmt_execute($stmt);
    $ada = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if ($ada && $ada['id_akun']) {
        $error[] = 'Email ini sudah terdaftar. Silakan masuk.';
    } elseif ($ada) {
        // Data pelamar lama tanpa akun: tidak boleh diambil alih hanya dengan mengetik emailnya
        $error[] = 'Email ini sudah tercatat sebagai pelamar sebelumnya. Hubungi tim HR untuk mengaktifkan akun Anda.';
    }
}

if ($error) {
    $_SESSION['akun_old'] = $_POST;
    unset($_SESSION['akun_old']['password'], $_SESSION['akun_old']['konfirmasi']);
    $_SESSION['akun_error'] = implode(' ', $error);
    redirect('akun/daftar.php');
}

mysqli_begin_transaction($koneksi);
try {
    $id = buat_pelamar($koneksi, $p);
    simpan_akun($koneksi, $id, $pw);
    mysqli_commit($koneksi);
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);
    $_SESSION['akun_old'] = $_POST;
    unset($_SESSION['akun_old']['password'], $_SESSION['akun_old']['konfirmasi']);
    $_SESSION['akun_error'] = 'Akun gagal dibuat. Silakan coba lagi.';
    redirect('akun/daftar.php');
}

session_regenerate_id(true);
$_SESSION['pelamar_id'] = $id;
set_flash('success', 'Akun berhasil dibuat. Silakan pilih lowongan dan kirim lamaran Anda.');
redirect('lamar.php');
