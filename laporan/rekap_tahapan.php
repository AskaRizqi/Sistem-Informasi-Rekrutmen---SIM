<?php
require_once __DIR__ . '/../config/auth.php';
$judul = 'Rekap Tahapan Seleksi';
$menu_aktif = 'lap_tahapan';

$result = mysqli_query($koneksi,
    "SELECT t.urutan, t.nama_tahapan,
            COUNT(a.id_lamaran) AS total,
            COALESCE(SUM(a.status_lamaran = 'Proses'), 0)   AS proses,
            COALESCE(SUM(a.status_lamaran = 'Selesai'), 0)  AS selesai,
            COALESCE(SUM(a.status_lamaran = 'Diterima'), 0) AS diterima,
            COALESCE(SUM(a.status_lamaran = 'Ditolak'), 0)  AS ditolak
     FROM tahapan_seleksi t
     LEFT JOIN lamaran a ON a.id_tahapan = t.id_tahapan
     GROUP BY t.id_tahapan, t.urutan, t.nama_tahapan
     ORDER BY t.urutan");

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Rekap Tahapan Seleksi</h1>
            <p class="text-muted mb-0">Jumlah lamaran pada posisi tahapan seleksi terakhir.</p>
        </div>
        <button class="btn btn-outline-secondary no-print" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
    </div>
    <div class="panel">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Urutan</th><th>Tahapan</th><th class="text-center">Total</th><th class="text-center">Proses</th><th class="text-center">Selesai</th><th class="text-center">Diterima</th><th class="text-center">Ditolak</th></tr></thead>
                <tbody>
                <?php while ($r = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= (int) $r['urutan'] ?></td>
                        <td><?= e($r['nama_tahapan']) ?></td>
                        <td class="text-center"><?= (int) $r['total'] ?></td>
                        <td class="text-center"><?= (int) $r['proses'] ?></td>
                        <td class="text-center"><?= (int) $r['selesai'] ?></td>
                        <td class="text-center"><?= (int) $r['diterima'] ?></td>
                        <td class="text-center"><?= (int) $r['ditolak'] ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
