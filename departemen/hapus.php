<?php
require_once __DIR__ . '/../config/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('departemen/index.php');
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('departemen/index.php');
}

$tipe = 'success';
$pesan = 'Departemen berhasil dihapus.';
try {
    $stmt = mysqli_prepare($koneksi, "DELETE FROM departemen WHERE id_departemen = ?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_affected_rows($stmt) === 0) {
        $tipe = 'warning';
        $pesan = 'Data tidak ditemukan.';
    }
} catch (mysqli_sql_exception $e) {
    $tipe = 'danger';
    if ((int) $e->getCode() === 1451) {
        // Foreign key: data masih dipakai tabel lain (integritas referensial)
        $pesan = 'Departemen tidak dapat dihapus karena masih digunakan oleh data lain. '
               . 'Ubah statusnya menjadi Nonaktif jika sudah tidak dipakai.';
    } else {
        $pesan = 'Data gagal dihapus: ' . $e->getMessage();
    }
}

set_flash($tipe, $pesan);
redirect('departemen/index.php');
