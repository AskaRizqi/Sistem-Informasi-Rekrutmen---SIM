<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('lowongan/index.php');
}

$id = (int) ($_POST['id_lowongan'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('lowongan/index.php');
}

// 1) Ambil input
$kode_lowongan = trim($_POST['kode_lowongan'] ?? '');
$judul_lowongan = trim($_POST['judul_lowongan'] ?? '');
$id_jabatan = (int) ($_POST['id_jabatan'] ?? 0);
$jumlah_dibutuhkan = (int) ($_POST['jumlah_dibutuhkan'] ?? 0);
$tanggal_buka = trim($_POST['tanggal_buka'] ?? '');
$tanggal_tutup = trim($_POST['tanggal_tutup'] ?? '');
$status = $_POST['status'] ?? '';
$deskripsi = trim($_POST['deskripsi'] ?? '');

// 2) Validasi
$error = [];
if ($kode_lowongan === '') { $error[] = 'Kode Lowongan wajib diisi.'; }
if (mb_strlen($kode_lowongan) > 20) { $error[] = 'Kode Lowongan maksimal 20 karakter.'; }
if ($judul_lowongan === '') { $error[] = 'Judul Lowongan wajib diisi.'; }
if (mb_strlen($judul_lowongan) > 150) { $error[] = 'Judul Lowongan maksimal 150 karakter.'; }
if ($id_jabatan <= 0) { $error[] = 'Pilih Jabatan.'; }
if ($jumlah_dibutuhkan < 1) { $error[] = 'Jumlah Dibutuhkan minimal 1.'; }
if (!DateTime::createFromFormat('Y-m-d', $tanggal_buka)) { $error[] = 'Tanggal Buka tidak valid.'; }
if (!DateTime::createFromFormat('Y-m-d', $tanggal_tutup)) { $error[] = 'Tanggal Tutup tidak valid.'; }
if (!in_array($status, ['Buka', 'Tutup'], true)) { $error[] = 'Status tidak valid.'; }
if ($tanggal_buka !== '' && $tanggal_tutup !== '' && $tanggal_tutup < $tanggal_buka) {
    $error[] = 'Tanggal tutup tidak boleh sebelum tanggal buka.';
}

if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('lowongan/edit.php?id=' . $id);
}

// 3) UPDATE dengan WHERE primary key (jangan pernah UPDATE tanpa WHERE)
$pesan = '';
$tipe = 'success';
try {
    $stmt = mysqli_prepare($koneksi, "UPDATE lowongan SET kode_lowongan = ?, judul_lowongan = ?, id_jabatan = ?, jumlah_dibutuhkan = ?, tanggal_buka = ?, tanggal_tutup = ?, status = ?, deskripsi = ? WHERE id_lowongan = ?");
    mysqli_stmt_bind_param($stmt, 'ssiissssi', $kode_lowongan, $judul_lowongan, $id_jabatan, $jumlah_dibutuhkan, $tanggal_buka, $tanggal_tutup, $status, $deskripsi, $id);
    mysqli_stmt_execute($stmt);
    $pesan = 'Lowongan berhasil diperbarui.';
} catch (mysqli_sql_exception $e) {
    $tipe = 'danger';
    $_SESSION['old'] = $_POST;
    if ((int) $e->getCode() === 1062) {
        $pesan = 'Kode lowongan sudah digunakan.';
    } elseif ((int) $e->getCode() === 1452) {
        $pesan = 'Data referensi (dropdown) tidak valid.';
    } else {
        $pesan = 'Data gagal diperbarui: ' . $e->getMessage();
    }
}

set_flash($tipe, $pesan);
redirect($tipe === 'success' ? 'lowongan/index.php' : 'lowongan/edit.php?id=' . $id);
