<?php
require_once __DIR__ . '/../config/auth.php';
$judul = 'Laporan Lamaran per Lowongan';
$menu_aktif = 'lap_lowongan';

$result = mysqli_query($koneksi,
    "SELECT l.kode_lowongan, l.judul_lowongan, l.jumlah_dibutuhkan, l.status,
            COUNT(a.id_lamaran) AS total,
            COALESCE(SUM(a.status_lamaran = 'Proses'), 0)   AS proses,
            COALESCE(SUM(a.status_lamaran = 'Selesai'), 0)  AS selesai,
            COALESCE(SUM(a.status_lamaran = 'Diterima'), 0) AS diterima,
            COALESCE(SUM(a.status_lamaran = 'Ditolak'), 0)  AS ditolak
     FROM lowongan l
     LEFT JOIN lamaran a ON a.id_lowongan = l.id_lowongan
     GROUP BY l.id_lowongan, l.kode_lowongan, l.judul_lowongan, l.jumlah_dibutuhkan, l.status
     ORDER BY l.kode_lowongan");

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Lamaran per Lowongan</h1>
            <p class="text-muted mb-0">Rekap jumlah lamaran dan hasil seleksi untuk setiap lowongan.</p>
        </div>
        <button class="btn btn-outline-secondary no-print" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
    </div>
    <div class="panel">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Kode</th><th>Lowongan</th><th class="text-center">Kuota</th><th class="text-center">Total Lamaran</th><th class="text-center">Proses</th><th class="text-center">Selesai</th><th class="text-center">Diterima</th><th class="text-center">Ditolak</th><th>Status</th></tr></thead>
                <tbody>
                <?php while ($r = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= e($r['kode_lowongan']) ?></td>
                        <td><?= e($r['judul_lowongan']) ?></td>
                        <td class="text-center"><?= (int) $r['jumlah_dibutuhkan'] ?></td>
                        <td class="text-center"><?= (int) $r['total'] ?></td>
                        <td class="text-center"><?= (int) $r['proses'] ?></td>
                        <td class="text-center"><?= (int) $r['selesai'] ?></td>
                        <td class="text-center"><?= (int) $r['diterima'] ?></td>
                        <td class="text-center"><?= (int) $r['ditolak'] ?></td>
                        <td><?= badge_status($r['status']) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
