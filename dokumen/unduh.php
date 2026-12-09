<?php
// Unduh / lihat berkas pelamar. Hanya untuk admin yang sudah login.
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/dokumen_helper.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = mysqli_prepare($koneksi,
    "SELECT nama_asli, nama_file, tipe_mime FROM dokumen_pelamar WHERE id_dokumen = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$d = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$path = $d ? dokumen_dir() . '/' . basename($d['nama_file']) : '';
if (!$d || !is_file($path)) {
    http_response_code(404);
    die('Berkas tidak ditemukan.');
}

// PDF dan gambar boleh dibuka langsung di browser (?lihat=1); selain itu selalu diunduh
$bisa_inline = in_array($d['tipe_mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
$mode = (isset($_GET['lihat']) && $bisa_inline) ? 'inline' : 'attachment';
$nama = preg_replace('/[^\w.\- ]+/u', '_', $d['nama_asli']);

header('Content-Type: ' . $d['tipe_mime']);
header('X-Content-Type-Options: nosniff');
header("Content-Disposition: $mode; filename=\"" . addcslashes($nama, '"\\') . "\"; filename*=UTF-8''" . rawurlencode($d['nama_asli']));
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-store');
readfile($path);
