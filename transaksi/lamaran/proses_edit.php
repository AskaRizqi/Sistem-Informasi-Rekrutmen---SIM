<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/lamaran_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/lamaran/index.php');
}

$id = (int) ($_POST['id_lamaran'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('transaksi/lamaran/index.php');
}

// 1) Ambil input
$p = ambil_input_pelamar($_POST);
$id_tahapan = (int) ($_POST['id_tahapan'] ?? 0);
$status = $_POST['status_lamaran'] ?? '';

// 2) Validasi
$error = validasi_pelamar($p);
if ($id_tahapan <= 0) {
    $error[] = 'Pilih tahapan.';
}
if (!in_array($status, STATUS_LAMARAN, true)) {
    $error[] = 'Status lamaran tidak valid.';
}
if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('transaksi/lamaran/edit.php?id=' . $id);
}

// 3) UPDATE pelamar + lamaran (satu transaksi, selalu dengan WHERE)
$tipe = 'success';
$pesan = 'Proses lamaran berhasil diperbarui.';
try {
    mysqli_begin_transaction($koneksi);

    // id_pelamar diambil dari database, bukan dari input form
    $stmt = mysqli_prepare($koneksi, "SELECT id_pelamar FROM lamaran WHERE id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    if (!$lam) {
        throw new RuntimeException('Data lamaran tidak ditemukan.');
    }

    $stmt = mysqli_prepare($koneksi,
        "UPDATE pelamar SET nama_lengkap = ?, email = ?, no_hp = ?, pendidikan_terakhir = ?, alamat = ?
         WHERE id_pelamar = ?");
    mysqli_stmt_bind_param($stmt, 'sssssi', $p['nama_lengkap'], $p['email'], $p['no_hp'],
        $p['pendidikan_terakhir'], $p['alamat'], $lam['id_pelamar']);
    mysqli_stmt_execute($stmt);

    $stmt = mysqli_prepare($koneksi,
        "UPDATE lamaran SET id_tahapan = ?, status_lamaran = ? WHERE id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'isi', $id_tahapan, $status, $id);
    mysqli_stmt_execute($stmt);

    mysqli_commit($koneksi);
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);
    $tipe = 'danger';
    $_SESSION['old'] = $_POST;
    $pesan = ((int) $e->getCode() === 1452)
        ? 'Tahapan yang dipilih tidak valid.'
        : 'Data gagal diperbarui: ' . $e->getMessage();
} catch (RuntimeException $e) {
    mysqli_rollback($koneksi);
    $tipe = 'danger';
    $pesan = $e->getMessage();
}

set_flash($tipe, $pesan);
redirect($tipe === 'success' ? 'transaksi/lamaran/index.php' : 'transaksi/lamaran/edit.php?id=' . $id);
