<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('tahapan/index.php');
}

// 1) Ambil input
$nama_tahapan = trim($_POST['nama_tahapan'] ?? '');
$urutan = (int) ($_POST['urutan'] ?? 0);
$status = $_POST['status'] ?? '';

// 2) Validasi
$error = [];
if ($nama_tahapan === '') { $error[] = 'Nama Tahapan wajib diisi.'; }
if (mb_strlen($nama_tahapan) > 100) { $error[] = 'Nama Tahapan maksimal 100 karakter.'; }
if ($urutan < 1) { $error[] = 'Urutan minimal 1.'; }
if (!in_array($status, ['Aktif', 'Nonaktif'], true)) { $error[] = 'Status tidak valid.'; }

if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('tahapan/tambah.php');
}

// 3) Simpan dengan prepared statement
$pesan = '';
$tipe = 'success';
try {
    $stmt = mysqli_prepare($koneksi, "INSERT INTO tahapan_seleksi (nama_tahapan, urutan, status) VALUES (?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'sis', $nama_tahapan, $urutan, $status);
    mysqli_stmt_execute($stmt);
    $pesan = 'Tahapan Seleksi berhasil ditambahkan.';
} catch (mysqli_sql_exception $e) {
    $tipe = 'danger';
    $_SESSION['old'] = $_POST;
    if ((int) $e->getCode() === 1062) {
        $pesan = 'Nama tahapan sudah digunakan.';
    } elseif ((int) $e->getCode() === 1452) {
        $pesan = 'Data referensi (dropdown) tidak valid.';
    } else {
        $pesan = 'Data gagal disimpan: ' . $e->getMessage();
    }
}

set_flash($tipe, $pesan);
redirect($tipe === 'success' ? 'tahapan/index.php' : 'tahapan/tambah.php');
