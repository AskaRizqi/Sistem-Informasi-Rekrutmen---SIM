<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/dokumen_helper.php';

$kembali = $_POST['kembali'] ?? '';
// Hanya boleh kembali ke halaman di dalam aplikasi (cegah open redirect)
$tujuan = preg_match('#^[A-Za-z0-9_/\-]+\.php(\?[A-Za-z0-9_=&%+.\-]*)?$#', $kembali) ? $kembali : 'dokumen/index.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($tujuan);
}
csrf_cek();

$id = (int) ($_POST['id'] ?? 0);
$stmt = mysqli_prepare($koneksi, "SELECT nama_file, nama_asli FROM dokumen_pelamar WHERE id_dokumen = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$d = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$d) {
    set_flash('warning', 'Dokumen tidak ditemukan.');
} else {
    try {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM dokumen_pelamar WHERE id_dokumen = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        hapus_file_dokumen($d['nama_file']);
        set_flash('success', 'Dokumen "' . $d['nama_asli'] . '" berhasil dihapus.');
    } catch (mysqli_sql_exception $e) {
        set_flash('danger', 'Dokumen gagal dihapus: ' . $e->getMessage());
    }
}
redirect($tujuan);
