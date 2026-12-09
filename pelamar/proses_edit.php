<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pelamar/index.php');
}

$id = (int) ($_POST['id_pelamar'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('pelamar/index.php');
}

// 1) Ambil input
$kode_pelamar = trim($_POST['kode_pelamar'] ?? '');
$nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
$email = trim($_POST['email'] ?? '');
$no_hp = trim($_POST['no_hp'] ?? '');
$pendidikan_terakhir = $_POST['pendidikan_terakhir'] ?? '';
$status = $_POST['status'] ?? '';
$alamat = trim($_POST['alamat'] ?? '');

// 2) Validasi
$error = [];
if ($kode_pelamar === '') { $error[] = 'Kode Pelamar wajib diisi.'; }
if (mb_strlen($kode_pelamar) > 20) { $error[] = 'Kode Pelamar maksimal 20 karakter.'; }
if ($nama_lengkap === '') { $error[] = 'Nama Lengkap wajib diisi.'; }
if (mb_strlen($nama_lengkap) > 150) { $error[] = 'Nama Lengkap maksimal 150 karakter.'; }
if ($email === '') { $error[] = 'Email wajib diisi.'; }
if (mb_strlen($email) > 100) { $error[] = 'Email maksimal 100 karakter.'; }
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $error[] = 'Format email tidak valid.'; }
if ($no_hp === '') { $error[] = 'No. HP wajib diisi.'; }
if (mb_strlen($no_hp) > 20) { $error[] = 'No. HP maksimal 20 karakter.'; }
if (!in_array($pendidikan_terakhir, ['SMA/SMK', 'D3', 'S1', 'S2'], true)) { $error[] = 'Pendidikan Terakhir tidak valid.'; }
if (!in_array($status, ['Aktif', 'Nonaktif'], true)) { $error[] = 'Status tidak valid.'; }

if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('pelamar/edit.php?id=' . $id);
}

// 3) UPDATE dengan WHERE primary key (jangan pernah UPDATE tanpa WHERE)
$pesan = '';
$tipe = 'success';
try {
    $stmt = mysqli_prepare($koneksi, "UPDATE pelamar SET kode_pelamar = ?, nama_lengkap = ?, email = ?, no_hp = ?, pendidikan_terakhir = ?, status = ?, alamat = ? WHERE id_pelamar = ?");
    mysqli_stmt_bind_param($stmt, 'sssssssi', $kode_pelamar, $nama_lengkap, $email, $no_hp, $pendidikan_terakhir, $status, $alamat, $id);
    mysqli_stmt_execute($stmt);
    $pesan = 'Pelamar berhasil diperbarui.';
} catch (mysqli_sql_exception $e) {
    $tipe = 'danger';
    $_SESSION['old'] = $_POST;
    if ((int) $e->getCode() === 1062) {
        $pesan = 'Kode pelamar sudah digunakan.';
    } elseif ((int) $e->getCode() === 1452) {
        $pesan = 'Data referensi (dropdown) tidak valid.';
    } else {
        $pesan = 'Data gagal diperbarui: ' . $e->getMessage();
    }
}

set_flash($tipe, $pesan);
redirect($tipe === 'success' ? 'pelamar/index.php' : 'pelamar/edit.php?id=' . $id);
