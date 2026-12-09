<?php
require_once __DIR__ . '/config/auth.php';
$judul = 'Dashboard';
$menu_aktif = 'dashboard';

// Menghitung jumlah baris dari sebuah query COUNT(*) AS total
function hitung($koneksi, $sql)
{
    $q = mysqli_query($koneksi, $sql);
    $row = mysqli_fetch_assoc($q);
    return (int) $row['total'];
}

$kartu = [
    ['Lowongan Dibuka',      hitung($koneksi, "SELECT COUNT(*) AS total FROM lowongan WHERE status = 'Buka'"),          'utama', 'bi-briefcase'],
    ['Lamaran Dalam Proses', hitung($koneksi, "SELECT COUNT(*) AS total FROM lamaran WHERE status_lamaran = 'Proses'"), 'sorot', 'bi-hourglass-split'],
    ['Total Lamaran',        hitung($koneksi, "SELECT COUNT(*) AS total FROM lamaran"),                                  '',      'bi-file-earmark-person'],
    ['Pelamar Aktif',        hitung($koneksi, "SELECT COUNT(*) AS total FROM pelamar WHERE status = 'Aktif'"),          '',      'bi-people'],
    ['Jabatan Aktif',        hitung($koneksi, "SELECT COUNT(*) AS total FROM jabatan WHERE status = 'Aktif'"),          '',      'bi-diagram-3'],
    ['Departemen Aktif',     hitung($koneksi, "SELECT COUNT(*) AS total FROM departemen WHERE status = 'Aktif'"),       '',      'bi-building'],
];

// Pelamar yang sedang diproses di setiap tahapan seleksi
$pipeline = [];
$q = mysqli_query($koneksi,
    "SELECT t.nama_tahapan, COUNT(a.id_lamaran) AS jumlah
     FROM tahapan_seleksi t
     LEFT JOIN lamaran a ON a.id_tahapan = t.id_tahapan AND a.status_lamaran = 'Proses'
     WHERE t.status = 'Aktif'
     GROUP BY t.id_tahapan, t.nama_tahapan, t.urutan
     ORDER BY t.urutan");
while ($r = mysqli_fetch_assoc($q)) {
    $pipeline[] = $r;
}
$maks = 1;
foreach ($pipeline as $p) {
    $maks = max($maks, (int) $p['jumlah']);
}

// Lamaran per bulan (6 bulan, berakhir di bulan lamaran terbaru; jika belum ada data = bulan ini)
$nama_bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$r = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT MAX(tanggal_lamaran) AS terakhir FROM lamaran"));
$akhir = new DateTime(($r['terakhir'] ?: date('Y-m-d')));
$akhir->modify('first day of this month');
$bulan = [];
for ($i = 5; $i >= 0; $i--) {
    $d = (clone $akhir)->modify("-$i month");
    $bulan[$d->format('Y-m')] = ['label' => $nama_bulan[(int) $d->format('n') - 1], 'masuk' => 0, 'diterima' => 0];
}
$dari = array_key_first($bulan) . '-01';
$stmt = mysqli_prepare($koneksi,
    "SELECT DATE_FORMAT(tanggal_lamaran, '%Y-%m') AS ym, COUNT(*) AS masuk, SUM(status_lamaran = 'Diterima') AS diterima
     FROM lamaran WHERE tanggal_lamaran >= ? GROUP BY ym");
mysqli_stmt_bind_param($stmt, 's', $dari);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
while ($r = mysqli_fetch_assoc($res)) {
    if (isset($bulan[$r['ym']])) {
        $bulan[$r['ym']]['masuk'] = (int) $r['masuk'];
        $bulan[$r['ym']]['diterima'] = (int) $r['diterima'];
    }
}
$total_enam_bulan = array_sum(array_column($bulan, 'masuk'));

// Titik kurva halus (Catmull-Rom -> Bezier) untuk SVG 400x140
function jalur_garis($nilai, $maks)
{
    $n = count($nilai);
    $pts = [];
    foreach ($nilai as $i => $v) {
        $pts[] = [round($i * 400 / ($n - 1), 1), round(130 - ($v / $maks) * 110, 1)];
    }
    $d = 'M' . $pts[0][0] . ' ' . $pts[0][1];
    for ($i = 0; $i < $n - 1; $i++) {
        $p0 = $pts[max($i - 1, 0)]; $p1 = $pts[$i]; $p2 = $pts[$i + 1]; $p3 = $pts[min($i + 2, $n - 1)];
        $c1x = $p1[0] + ($p2[0] - $p0[0]) / 6; $c1y = $p1[1] + ($p2[1] - $p0[1]) / 6;
        $c2x = $p2[0] - ($p3[0] - $p1[0]) / 6; $c2y = $p2[1] - ($p3[1] - $p1[1]) / 6;
        $d .= sprintf(' C%.1f %.1f %.1f %.1f %.1f %.1f', $c1x, $c1y, $c2x, $c2y, $p2[0], $p2[1]);
    }
    return $d;
}
$maks_bulan = max(1, ...array_column($bulan, 'masuk'));
$jalur_masuk = jalur_garis(array_column($bulan, 'masuk'), $maks_bulan);
$jalur_terima = jalur_garis(array_column($bulan, 'diterima'), $maks_bulan);

// Lowongan yang masih dibuka beserta jumlah pelamarnya
$lowongan = mysqli_query($koneksi,
    "SELECT l.kode_lowongan, l.judul_lowongan, d.nama_departemen, l.jumlah_dibutuhkan,
            l.tanggal_tutup, COUNT(a.id_lamaran) AS jumlah_pelamar
     FROM lowongan l
     JOIN jabatan j ON l.id_jabatan = j.id_jabatan
     JOIN departemen d ON j.id_departemen = d.id_departemen
     LEFT JOIN lamaran a ON a.id_lowongan = l.id_lowongan
     WHERE l.status = 'Buka'
     GROUP BY l.id_lowongan, l.kode_lowongan, l.judul_lowongan, d.nama_departemen,
              l.jumlah_dibutuhkan, l.tanggal_tutup
     ORDER BY l.tanggal_tutup
     LIMIT 5");

// Lamaran terbaru
$terbaru = mysqli_query($koneksi,
    "SELECT p.nama_lengkap, l.judul_lowongan, t.nama_tahapan, a.status_lamaran, a.tanggal_lamaran
     FROM lamaran a
     JOIN pelamar p ON a.id_pelamar = p.id_pelamar
     JOIN lowongan l ON a.id_lowongan = l.id_lowongan
     JOIN tahapan_seleksi t ON a.id_tahapan = t.id_tahapan
     ORDER BY a.tanggal_lamaran DESC, a.id_lamaran DESC
     LIMIT 6");

require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Dashboard</h1>
            <p class="text-muted mb-0">Ringkasan proses rekrutmen saat ini.</p>
        </div>
        <a href="<?= url('transaksi/lamaran/index.php') ?>" class="btn btn-primary"><i class="bi bi-inbox"></i> Lamaran Masuk</a>
    </div>

    <?php tampil_flash(); ?>

    <div class="stat-grid">
        <?php foreach ($kartu as $k): ?>
            <div class="stat <?= e($k[2]) ?>">
                <div class="ikon"><i class="bi <?= e($k[3]) ?>"></i></div>
                <div class="label"><?= e($k[0]) ?></div>
                <div class="angka"><?= $k[1] ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="chart-head">
                    <div>
                        <div class="label">Pelamar di setiap tahapan</div>
                        <div class="angka"><?= array_sum(array_column($pipeline, 'jumlah')) ?></div>
                    </div>
                    <span class="text-muted small">Status Proses</span>
                </div>
                <?php if ($pipeline): ?>
                    <div class="vbars">
                        <?php foreach ($pipeline as $p): $j = (int) $p['jumlah']; ?>
                            <div class="vbar" title="<?= e($p['nama_tahapan']) ?>: <?= $j ?> pelamar">
                                <span class="nilai"><?= $j ?></span>
                                <span class="batang <?= $j === 0 ? 'kosong' : '' ?>" style="--h: <?= round($j / $maks, 3) ?>"></span>
                                <span class="nama"><?= e($p['nama_tahapan']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">Belum ada tahapan seleksi aktif.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="panel h-100">
                <div class="chart-head">
                    <div>
                        <div class="label">Lamaran masuk, 6 bulan</div>
                        <div class="angka"><?= $total_enam_bulan ?></div>
                    </div>
                    <div class="chart-legend">
                        <span><i></i>Masuk</span>
                        <span><i class="putus"></i>Diterima</span>
                    </div>
                </div>
                <div class="linechart">
                    <svg viewBox="0 0 400 140" preserveAspectRatio="none" role="img"
                         aria-label="Grafik lamaran masuk dan diterima per bulan">
                        <defs>
                            <linearGradient id="isi" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#fff" stop-opacity="0.16"/>
                                <stop offset="1" stop-color="#fff" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="<?= e($jalur_masuk) ?> L400 140 L0 140 Z" fill="url(#isi)"/>
                        <path d="<?= e($jalur_masuk) ?>" fill="none" stroke="#fff" stroke-width="2" vector-effect="non-scaling-stroke"/>
                        <path d="<?= e($jalur_terima) ?>" fill="none" stroke="#fff" stroke-width="2" stroke-dasharray="5 5" vector-effect="non-scaling-stroke"/>
                    </svg>
                    <div class="bulan">
                        <?php foreach ($bulan as $b): ?><span><?= e($b['label']) ?></span><?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-6">
            <div class="panel h-100">
                <div class="panel-title">Lowongan yang Sedang Dibuka</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Lowongan</th><th>Departemen</th><th class="text-center">Kuota</th><th class="text-center">Pelamar</th><th>Tutup</th></tr></thead>
                        <tbody>
                        <?php if (mysqli_num_rows($lowongan) === 0): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada lowongan yang dibuka.</td></tr>
                        <?php endif; ?>
                        <?php while ($r = mysqli_fetch_assoc($lowongan)): ?>
                            <tr>
                                <td><?= e($r['judul_lowongan']) ?></td>
                                <td><?= e($r['nama_departemen']) ?></td>
                                <td class="text-center"><?= (int) $r['jumlah_dibutuhkan'] ?></td>
                                <td class="text-center"><?= (int) $r['jumlah_pelamar'] ?></td>
                                <td><?= tgl($r['tanggal_tutup']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-xl-6">
            <div class="panel h-100">
                <div class="panel-title">Lamaran Terbaru</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Tanggal</th><th>Pelamar</th><th>Lowongan</th><th>Tahapan</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (mysqli_num_rows($terbaru) === 0): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada lamaran.</td></tr>
                        <?php endif; ?>
                        <?php while ($r = mysqli_fetch_assoc($terbaru)): ?>
                            <tr>
                                <td><?= tgl($r['tanggal_lamaran']) ?></td>
                                <td><?= e($r['nama_lengkap']) ?></td>
                                <td><?= e($r['judul_lowongan']) ?></td>
                                <td><?= e($r['nama_tahapan']) ?></td>
                                <td><?= badge_status($r['status_lamaran']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/layout/footer.php'; ?>
