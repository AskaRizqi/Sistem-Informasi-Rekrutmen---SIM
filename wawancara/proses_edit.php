<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/wawancara_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('wawancara/index.php');
}
csrf_cek();

$id = (int) ($_POST['id_wawancara'] ?? 0);
if ($id <= 0) {
    set_flash('danger', 'ID tidak valid.');
    redirect('wawancara/index.php');
}

// id_lamaran diambil dari database, bukan dari input form
$stmt = mysqli_prepare($koneksi, "SELECT id_lamaran FROM wawancara WHERE id_wawancara = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$lama) {
    set_flash('danger', 'Data wawancara tidak ditemukan.');
    redirect('wawancara/index.php');
}
$id_lamaran = (int) $lama['id_lamaran'];

$d = ambil_input_wawancara($_POST);
$error = validasi_wawancara($d);
if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('wawancara/edit.php?id=' . $id);
}

$skor = hitung_skor_total($d);
$rekom = rekomendasi_dari_skor($skor);

try {
    $stmt = mysqli_prepare($koneksi,
        "UPDATE wawancara SET tanggal_wawancara = ?, pewawancara = ?, jenis_wawancara = ?,
                skor_komunikasi = ?, skor_kompetensi = ?, skor_pengalaman = ?, skor_sikap = ?,
                skor_total = ?, rekomendasi = ?, catatan = ?
         WHERE id_wawancara = ?");
    mysqli_stmt_bind_param($stmt, 'sssiiiiissi', $d['tanggal_wawancara'], $d['pewawancara'], $d['jenis_wawancara'],
        $d['skor_komunikasi'], $d['skor_kompetensi'], $d['skor_pengalaman'], $d['skor_sikap'],
        $skor, $rekom, $d['catatan'], $id);
    mysqli_stmt_execute($stmt);
    set_flash('success', "Data wawancara diperbarui. Skor total $skor/100: $rekom.");
    redirect('transaksi/lamaran/detail.php?id=' . $id_lamaran . '#wawancara');
} catch (mysqli_sql_exception $e) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', 'Data wawancara gagal diperbarui: ' . $e->getMessage());
    redirect('wawancara/edit.php?id=' . $id);
}
