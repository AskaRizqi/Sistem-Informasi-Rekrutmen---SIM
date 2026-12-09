<?php
require_once __DIR__ . '/../config/akun_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('akun/masuk.php');
}
csrf_cek();

$email = trim($_POST['email'] ?? '');
$password = (string) ($_POST['password'] ?? '');
$gagal = function ($pesan) use ($email) {
    $_SESSION['akun_error'] = $pesan;
    $_SESSION['akun_email'] = $email;
    redirect('akun/masuk.php');
};

if ($email === '' || $password === '') {
    $gagal('Email dan password wajib diisi.');
}

$stmt = mysqli_prepare($koneksi,
    "SELECT p.id_pelamar, a.password_hash, a.gagal_login, a.terkunci_sampai
     FROM pelamar p JOIN akun_pelamar a ON a.id_pelamar = p.id_pelamar
     WHERE p.email = ? AND p.status = 'Aktif' LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

// Selalu jalankan password_verify agar waktu respons tidak membocorkan apakah email terdaftar
$hash = $akun['password_hash'] ?? '$2y$10$hXuRkYZoCkUsaGZ3Y.9ubuIXTa2Gfugc59C9jinGBvYS75G.rcx2a';

if ($akun && $akun['terkunci_sampai'] && strtotime($akun['terkunci_sampai']) > time()) {
    $gagal('Terlalu banyak percobaan salah. Akun dikunci sementara, coba lagi pukul '
        . date('H:i', strtotime($akun['terkunci_sampai'])) . ' WIB.');
}

$cocok = password_verify($password, $hash);
if ($akun && $cocok) {
    $stmt = mysqli_prepare($koneksi,
        "UPDATE akun_pelamar SET gagal_login = 0, terkunci_sampai = NULL, terakhir_login = NOW() WHERE id_pelamar = ?");
    mysqli_stmt_bind_param($stmt, 'i', $akun['id_pelamar']);
    mysqli_stmt_execute($stmt);
    session_regenerate_id(true);
    $_SESSION['pelamar_id'] = (int) $akun['id_pelamar'];
    redirect('akun/index.php');
}

if ($akun) {
    $n = (int) $akun['gagal_login'] + 1;
    if ($n >= AKUN_MAKS_GAGAL) {
        $stmt = mysqli_prepare($koneksi,
            "UPDATE akun_pelamar SET gagal_login = 0, terkunci_sampai = DATE_ADD(NOW(), INTERVAL " . (int) AKUN_KUNCI_MENIT . " MINUTE)
             WHERE id_pelamar = ?");
    } else {
        $stmt = mysqli_prepare($koneksi, "UPDATE akun_pelamar SET gagal_login = gagal_login + 1 WHERE id_pelamar = ?");
    }
    mysqli_stmt_bind_param($stmt, 'i', $akun['id_pelamar']);
    mysqli_stmt_execute($stmt);
}
$gagal('Email atau password salah.');
