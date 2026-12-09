<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/dokumen_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/lamaran/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('transaksi/lamaran/index.php');
}

$tipe = 'success';
$pesan = 'Lamaran berhasil dihapus.';
$file_dihapus = [];
try {
    mysqli_begin_transaction($koneksi);

    $stmt = mysqli_prepare($koneksi, "SELECT id_pelamar FROM lamaran WHERE id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $lam = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$lam) {
        $tipe = 'warning';
        $pesan = 'Data lamaran tidak ditemukan.';
        mysqli_rollback($koneksi);
    } else {
        // Catat nama file dulu; barisnya ikut terhapus otomatis (ON DELETE CASCADE)
        $file_dihapus = nama_file_dokumen_lamaran($koneksi, $id);
        $stmt = mysqli_prepare($koneksi, "DELETE FROM lamaran WHERE id_lamaran = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        // Pelamar yang tidak punya lamaran lagi ikut dihapus agar tidak jadi data yatim
        $stmt = mysqli_prepare($koneksi,
            "DELETE FROM pelamar WHERE id_pelamar = ?
             AND NOT EXISTS (SELECT 1 FROM lamaran WHERE id_pelamar = ?)");
        mysqli_stmt_bind_param($stmt, 'ii', $lam['id_pelamar'], $lam['id_pelamar']);
        mysqli_stmt_execute($stmt);

        mysqli_commit($koneksi);
        foreach ($file_dihapus as $nf) {
            hapus_file_dokumen($nf);
        }
    }
} catch (mysqli_sql_exception $e) {
    mysqli_rollback($koneksi);
    $tipe = 'danger';
    $pesan = 'Lamaran gagal dihapus: ' . $e->getMessage();
}

set_flash($tipe, $pesan);
redirect('transaksi/lamaran/index.php');
