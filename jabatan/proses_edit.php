<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('jabatan/index.php');
}

$id = (int) ($_POST['id_jabatan'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('jabatan/index.php');
}

// 1) Ambil input
$kode_jabatan = trim($_POST['kode_jabatan'] ?? '');
$nama_jabatan = trim($_POST['nama_jabatan'] ?? '');
$id_departemen = (int) ($_POST['id_departemen'] ?? 0);
$status = $_POST['status'] ?? '';

// 2) Validasi
$error = [];
if ($kode_jabatan === '') { $error[] = 'Kode Jabatan wajib diisi.'; }
if (mb_strlen($kode_jabatan) > 20) { $error[] = 'Kode Jabatan maksimal 20 karakter.'; }
if ($nama_jabatan === '') { $error[] = 'Nama Jabatan wajib diisi.'; }
if (mb_strlen($nama_jabatan) > 100) { $error[] = 'Nama Jabatan maksimal 100 karakter.'; }
if ($id_departemen <= 0) { $error[] = 'Pilih Departemen.'; }
if (!in_array($status, ['Aktif', 'Nonaktif'], true)) { $error[] = 'Status tidak valid.'; }

if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('jabatan/edit.php?id=' . $id);
}

// 3) UPDATE dengan WHERE primary key (jangan pernah UPDATE tanpa WHERE)
$pesan = '';
$tipe = 'success';
try {
    $stmt = mysqli_prepare($koneksi, "UPDATE jabatan SET kode_jabatan = ?, nama_jabatan = ?, id_departemen = ?, status = ? WHERE id_jabatan = ?");
    mysqli_stmt_bind_param($stmt, 'ssisi', $kode_jabatan, $nama_jabatan, $id_departemen, $status, $id);
    mysqli_stmt_execute($stmt);
    $pesan = 'Jabatan berhasil diperbarui.';
} catch (mysqli_sql_exception $e) {
    $tipe = 'danger';
    $_SESSION['old'] = $_POST;
    if ((int) $e->getCode() === 1062) {
        $pesan = 'Kode jabatan sudah digunakan.';
    } elseif ((int) $e->getCode() === 1452) {
        $pesan = 'Data referensi (dropdown) tidak valid.';
    } else {
        $pesan = 'Data gagal diperbarui: ' . $e->getMessage();
    }
}

set_flash($tipe, $pesan);
redirect($tipe === 'success' ? 'jabatan/index.php' : 'jabatan/edit.php?id=' . $id);
