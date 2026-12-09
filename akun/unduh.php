<?php
// Pelamar mengunduh dokumennya sendiri. Dokumen milik pelamar lain tidak bisa dibuka (dianggap tidak ada).
require_once __DIR__ . '/../config/akun_helper.php';
$pelamar = wajib_login_pelamar($koneksi);

$id = (int) ($_GET['id'] ?? 0);
$stmt = mysqli_prepare($koneksi,
    "SELECT dk.nama_asli, dk.nama_file, dk.tipe_mime
     FROM dokumen_pelamar dk JOIN lamaran a ON dk.id_lamaran = a.id_lamaran
     WHERE dk.id_dokumen = ? AND a.id_pelamar = ?");
mysqli_stmt_bind_param($stmt, 'ii', $id, $pelamar['id_pelamar']);
mysqli_stmt_execute($stmt);
$d = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$path = $d ? dokumen_dir() . '/' . basename($d['nama_file']) : '';
if (!$d || !is_file($path)) {
    http_response_code(404);
    die('Berkas tidak ditemukan.');
}
$nama = preg_replace('/[^\w.\- ]+/u', '_', $d['nama_asli']);
header('Content-Type: ' . $d['tipe_mime']);
header('X-Content-Type-Options: nosniff');
header("Content-Disposition: attachment; filename=\"" . addcslashes($nama, '"\\') . "\"; filename*=UTF-8''" . rawurlencode($d['nama_asli']));
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
readfile($path);
