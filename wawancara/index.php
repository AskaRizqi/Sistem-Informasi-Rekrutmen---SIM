<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/lamaran_helper.php';
require_once __DIR__ . '/../config/wawancara_helper.php';
$judul = 'Wawancara & Rekomendasi';
$menu_aktif = 'wawancara';

$keyword = trim($_GET['keyword'] ?? '');
$filter = $_GET['filter'] ?? '';
if (!in_array($filter, ['belum', 'sudah'], true)) {
    $filter = '';
}

$sql = "SELECT a.id_lamaran, a.status_lamaran,
               p.kode_pelamar, p.nama_lengkap,
               l.judul_lowongan, t.nama_tahapan,
               COALESCE(w.jumlah_wawancara, 0) AS jumlah_wawancara, w.rata_skor
        FROM lamaran a
        JOIN pelamar p ON a.id_pelamar = p.id_pelamar
        JOIN lowongan l ON a.id_lowongan = l.id_lowongan
        JOIN tahapan_seleksi t ON a.id_tahapan = t.id_tahapan
        LEFT JOIN (" . SQL_RINGKASAN_WAWANCARA . ") w ON w.id_lamaran = a.id_lamaran";
$where = [];
$params = [];
$tipe = '';
if ($keyword !== '') {
    $where[] = "(p.nama_lengkap LIKE ? OR p.kode_pelamar LIKE ? OR l.judul_lowongan LIKE ?)";
    $like = '%' . $keyword . '%';
    for ($i = 0; $i < 3; $i++) {
        $params[] = $like;
        $tipe .= 's';
    }
}
if ($filter === 'belum') {
    $where[] = "w.id_lamaran IS NULL";
} elseif ($filter === 'sudah') {
    $where[] = "w.id_lamaran IS NOT NULL";
}
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY (w.id_lamaran IS NULL) DESC, a.tanggal_lamaran DESC, a.id_lamaran DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($result);

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Wawancara &amp; Rekomendasi</h1>
            <p class="text-muted mb-0">Catat hasil wawancara tiap pelamar. Sistem menghitung skor dan memberi rekomendasi diterima atau tidak (batas skor <?= BATAS_REKOMENDASI ?>/100).</p>
        </div>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-5 col-lg-4">
                <input type="text" name="keyword" class="form-control"
                       placeholder="Cari nama, kode pelamar, atau posisi..." value="<?= e($keyword) ?>">
            </div>
            <div class="col-md-4 col-lg-3">
                <select name="filter" class="form-select" aria-label="Filter wawancara">
                    <option value="">Semua lamaran</option>
                    <option value="belum" <?= $filter === 'belum' ? 'selected' : '' ?>>Belum diwawancara</option>
                    <option value="sudah" <?= $filter === 'sudah' ? 'selected' : '' ?>>Sudah diwawancara</option>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Pelamar</th>
                        <th>Posisi Dilamar</th>
                        <th>Tahapan</th>
                        <th class="text-center">Wawancara</th>
                        <th class="text-center">Skor Rata-rata</th>
                        <th>Rekomendasi</th>
                        <th>Status</th>
                        <th style="width:200px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($total === 0): ?>
                    <tr><td colspan="9" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                <?php endif; ?>
                <?php $no = 1; while ($r = mysqli_fetch_assoc($result)):
                    $rekom = rekomendasi_dari_rata($r['rata_skor']);
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($r['nama_lengkap']) ?></div>
                            <div class="text-muted small"><?= e($r['kode_pelamar']) ?></div>
                        </td>
                        <td><?= e($r['judul_lowongan']) ?></td>
                        <td><?= e($r['nama_tahapan']) ?></td>
                        <td class="text-center"><?= (int) $r['jumlah_wawancara'] ?>x</td>
                        <td class="text-center"><?= $r['rata_skor'] === null ? '-' : (int) $r['rata_skor'] . '/100' ?></td>
                        <td><?= badge_rekomendasi($rekom) ?></td>
                        <td><?= badge_status($r['status_lamaran']) ?></td>
                        <td>
                            <a href="tambah.php?id_lamaran=<?= (int) $r['id_lamaran'] ?>" class="btn btn-sm btn-primary">Input Wawancara</a>
                            <a href="<?= e(url('transaksi/lamaran/detail.php?id=' . (int) $r['id_lamaran'])) ?>" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
