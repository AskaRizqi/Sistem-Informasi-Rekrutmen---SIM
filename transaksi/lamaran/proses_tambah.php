<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/lamaran_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/lamaran/index.php');
}

// 1) Ambil input
$p = ambil_input_pelamar($_POST);
$id_lowongan = (int) ($_POST['id_lowongan'] ?? 0);
$id_tahapan = (int) ($_POST['id_tahapan'] ?? 0);
$status = $_POST['status_lamaran'] ?? '';
$tanggal = trim($_POST['tanggal_lamaran'] ?? '');

// 2) Validasi
$error = validasi_pelamar($p);
if ($id_lowongan <= 0) {
    $error[] = 'Pilih posisi yang dilamar.';
}
if ($id_tahapan <= 0) {
    $error[] = 'Pilih tahapan.';
}
if (!in_array($status, STATUS_LAMARAN, true)) {
    $error[] = 'Status lamaran tidak valid.';
}
if (!DateTime::createFromFormat('Y-m-d', $tanggal)) {
    $error[] = 'Tanggal lamaran tidak valid.';
}

if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('transaksi/lamaran/tambah.php');
}

// 3) Simpan pelamar + lamaran (satu transaksi)
$tipe = 'success';
try {
    $hasil = simpan_lamaran($koneksi, $p, $id_lowongan, $id_tahapan, $status, $tanggal);
    $pesan = 'Lamaran ' . $p['nama_lengkap'] . ' berhasil ditambahkan (kode pelamar ' . $hasil['kode'] . ').';
    if (!$hasil['pelamar_baru']) {
        $pesan .= ' Email sudah terdaftar, data pelamar yang lama dipakai.';
    }
} catch (mysqli_sql_exception $e) {
    $tipe = 'danger';
    $_SESSION['old'] = $_POST;
    if ((int) $e->getCode() === 1062) {
        $pesan = 'Pelamar ini sudah melamar ke lowongan tersebut.';
    } elseif ((int) $e->getCode() === 1452) {
        $pesan = 'Lowongan atau tahapan yang dipilih tidak valid.';
    } else {
        $pesan = 'Lamaran gagal disimpan: ' . $e->getMessage();
    }
}

set_flash($tipe, $pesan);
redirect($tipe === 'success' ? 'transaksi/lamaran/index.php' : 'transaksi/lamaran/tambah.php');
