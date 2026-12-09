<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/wawancara_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('wawancara/index.php');
}
csrf_cek();

$id_lamaran = (int) ($_POST['id_lamaran'] ?? 0);
if ($id_lamaran <= 0 || !ambil_lamaran_ringkas($koneksi, $id_lamaran)) {
    set_flash('danger', 'Lamaran tidak ditemukan.');
    redirect('wawancara/index.php');
}

$d = ambil_input_wawancara($_POST);
$error = validasi_wawancara($d);
if ($error) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', implode(' ', $error));
    redirect('wawancara/tambah.php?id_lamaran=' . $id_lamaran);
}

$skor = hitung_skor_total($d);
$rekom = rekomendasi_dari_skor($skor);

try {
    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO wawancara (id_lamaran, tanggal_wawancara, pewawancara, jenis_wawancara,
                skor_komunikasi, skor_kompetensi, skor_pengalaman, skor_sikap, skor_total, rekomendasi, catatan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, 'isssiiiiiss', $id_lamaran, $d['tanggal_wawancara'], $d['pewawancara'],
        $d['jenis_wawancara'], $d['skor_komunikasi'], $d['skor_kompetensi'], $d['skor_pengalaman'],
        $d['skor_sikap'], $skor, $rekom, $d['catatan']);
    mysqli_stmt_execute($stmt);
    set_flash('success', "Data wawancara tersimpan. Skor total $skor/100: $rekom.");
    redirect('transaksi/lamaran/detail.php?id=' . $id_lamaran . '#wawancara');
} catch (mysqli_sql_exception $e) {
    $_SESSION['old'] = $_POST;
    set_flash('danger', 'Data wawancara gagal disimpan: ' . $e->getMessage());
    redirect('wawancara/tambah.php?id_lamaran=' . $id_lamaran);
}
