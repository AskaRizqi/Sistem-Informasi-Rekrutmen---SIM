<?php
// Admin menambah dokumen untuk sebuah lamaran (mis. pelamar mengirim berkas lewat email/WhatsApp).
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/dokumen_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi/lamaran/index.php');
}
if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
    set_flash('danger', 'Total ukuran berkas terlalu besar (batas server ' . ini_get('post_max_size') . ').');
    redirect('transaksi/lamaran/index.php');
}
csrf_cek();

$id = (int) ($_POST['id_lamaran'] ?? 0);
$jenis = $_POST['jenis_dokumen'] ?? '';
$balik = 'transaksi/lamaran/detail.php?id=' . $id . '#dokumen';

$stmt = mysqli_prepare($koneksi, "SELECT 1 FROM lamaran WHERE id_lamaran = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
if (!mysqli_fetch_row(mysqli_stmt_get_result($stmt))) {
    set_flash('danger', 'Lamaran tidak ditemukan.');
    redirect('transaksi/lamaran/index.php');
}
if (!isset(DOKUMEN_JENIS[$jenis])) {
    set_flash('danger', 'Jenis dokumen tidak valid.');
    redirect($balik);
}

$daftar = berkas_dari_input('berkas');
if (!$daftar) {
    set_flash('danger', 'Pilih berkas yang akan diunggah.');
    redirect($balik);
}
if (count($daftar) > DOKUMEN_MAKS_JUMLAH) {
    set_flash('danger', 'Maksimal ' . DOKUMEN_MAKS_JUMLAH . ' berkas sekali unggah.');
    redirect($balik);
}

$berhasil = 0;
$gagal = [];
foreach ($daftar as $b) {
    $info = null;
    $err = validasi_berkas($b, $b['name'], $info);
    if ($err !== '') {
        $gagal[] = $err;
    } elseif (simpan_dokumen($koneksi, $id, $jenis, $b, $info)) {
        $berhasil++;
    } else {
        $gagal[] = $b['name'] . ': gagal disimpan.';
    }
}

if ($berhasil > 0) {
    set_flash($gagal ? 'warning' : 'success', "$berhasil dokumen berhasil diunggah." . ($gagal ? ' Gagal: ' . implode(' ', $gagal) : ''));
} else {
    set_flash('danger', implode(' ', $gagal));
}
redirect($balik);
