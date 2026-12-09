<?php
// Admin menetapkan keputusan akhir untuk sebuah lamaran (setelah melihat rekomendasi).
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/lamaran_helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('wawancara/index.php');
}
csrf_cek();

$id = (int) ($_POST['id_lamaran'] ?? 0);
$keputusan = $_POST['keputusan'] ?? '';
// 'Selesai' dipakai untuk membatalkan keputusan (kembali menunggu keputusan)
if ($id <= 0 || !in_array($keputusan, ['Diterima', 'Ditolak', 'Selesai'], true)) {
    set_flash('danger', 'Permintaan tidak valid.');
    redirect('wawancara/index.php');
}

try {
    $stmt = mysqli_prepare($koneksi, "UPDATE lamaran SET status_lamaran = ? WHERE id_lamaran = ?");
    mysqli_stmt_bind_param($stmt, 'si', $keputusan, $id);
    mysqli_stmt_execute($stmt);
    if (mysqli_stmt_affected_rows($stmt) === 0) {
        // Status sama dengan sebelumnya atau lamaran tidak ada
        $s = mysqli_prepare($koneksi, "SELECT 1 FROM lamaran WHERE id_lamaran = ?");
        mysqli_stmt_bind_param($s, 'i', $id);
        mysqli_stmt_execute($s);
        if (!mysqli_fetch_row(mysqli_stmt_get_result($s))) {
            set_flash('danger', 'Lamaran tidak ditemukan.');
            redirect('wawancara/index.php');
        }
    }
    set_flash('success', $keputusan === 'Selesai'
        ? 'Keputusan dibatalkan. Lamaran kembali menunggu keputusan.'
        : "Keputusan ditetapkan: $keputusan. Kirim email pemberitahuan dari menu Laporan > Hasil Seleksi & Email.");
} catch (mysqli_sql_exception $e) {
    set_flash('danger', 'Keputusan gagal disimpan: ' . $e->getMessage());
}
redirect('transaksi/lamaran/detail.php?id=' . $id);
