<?php
// Kirim email hasil seleksi untuk satu lamaran (dipanggil dari tombol di laporan hasil seleksi).
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/email_helper.php';

$kembali = $_POST['kembali'] ?? '';
$tujuan = preg_match('#^[A-Za-z0-9_/\-]+\.php(\?[A-Za-z0-9_=&%+.\-]*)?$#', $kembali) ? $kembali : 'laporan/hasil_seleksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($tujuan);
}
csrf_cek();

$id = (int) ($_POST['id_lamaran'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'Lamaran tidak valid.');
    redirect($tujuan);
}

try {
    $hasil = kirim_email_hasil($koneksi, $id);
    set_flash($hasil['ok'] ? 'success' : 'danger', $hasil['pesan']);
} catch (mysqli_sql_exception $e) {
    set_flash('danger', 'Gagal memproses email: ' . $e->getMessage());
}
redirect($tujuan);
