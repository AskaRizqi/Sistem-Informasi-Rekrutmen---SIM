<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('departemen/index.php');
}

// 1) Ambil input
$kode_departemen = trim($_POST['kode_departemen'] ?? '');
$nama_departemen = trim($_POST['nama_departemen'] ?? '');
$status = $_POST['status'] ?? '';

// 2) Validasi
$error = [];
if ($kode_departemen === '') { $error[] = 'Kode Departemen wajib diisi.'; }
if (mb_strlen($kode_departemen) > 20) { $error[] = 'Kode Departemen maksimal 20 karakter.'; }
if ($nama_departemen === '') { $error[] = 'Nama Departemen wajib diisi.'; }
if (mb_strlen($nama_departemen) > 100) { $error[] = 'Nama Departemen maksimal 100 karakter.'; }
if (!in_array($status, ['Aktif', 'Nonaktif'], true)) { $error[] = 'Status tidak valid.'; }

if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('departemen/tambah.php');
}

// 3) Simpan dengan prepared statement
$pesan = '';
$tipe = 'success';
try {
    $stmt = mysqli_prepare($koneksi, "INSERT INTO departemen (kode_departemen, nama_departemen, status) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sss', $kode_departemen, $nama_departemen, $status);
    mysqli_stmt_execute($stmt);
    $pesan = 'Departemen berhasil ditambahkan.';
} catch (mysqli_sql_exception $e) {
    $tipe = 'danger';
    $_SESSION['old'] = $_POST;
    if ((int) $e->getCode() === 1062) {
        $pesan = 'Kode departemen sudah digunakan.';
    } elseif ((int) $e->getCode() === 1452) {
        $pesan = 'Data referensi (dropdown) tidak valid.';
    } else {
        $pesan = 'Data gagal disimpan: ' . $e->getMessage();
    }
}

set_flash($tipe, $pesan);
redirect($tipe === 'success' ? 'departemen/index.php' : 'departemen/tambah.php');
