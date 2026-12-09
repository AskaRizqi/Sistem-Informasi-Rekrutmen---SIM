<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/dokumen_helper.php';
$judul = 'Dokumen Pelamar';
$menu_aktif = 'dokumen';

$keyword = trim($_GET['keyword'] ?? '');
$jenis = $_GET['jenis'] ?? '';
if (!isset(DOKUMEN_JENIS[$jenis])) {
    $jenis = '';
}

$sql = "SELECT dk.id_dokumen, dk.id_lamaran, dk.jenis_dokumen, dk.nama_asli, dk.tipe_mime, dk.ukuran, dk.tanggal_upload,
               p.kode_pelamar, p.nama_lengkap, l.judul_lowongan
        FROM dokumen_pelamar dk
        JOIN lamaran a ON dk.id_lamaran = a.id_lamaran
        JOIN pelamar p ON a.id_pelamar = p.id_pelamar
        JOIN lowongan l ON a.id_lowongan = l.id_lowongan";
$where = [];
$params = [];
$tipe = '';
if ($keyword !== '') {
    $where[] = "(p.nama_lengkap LIKE ? OR p.kode_pelamar LIKE ? OR dk.nama_asli LIKE ? OR l.judul_lowongan LIKE ?)";
    $like = '%' . $keyword . '%';
    for ($i = 0; $i < 4; $i++) {
        $params[] = $like;
        $tipe .= 's';
    }
}
if ($jenis !== '') {
    $where[] = "dk.jenis_dokumen = ?";
    $params[] = $jenis;
    $tipe .= 's';
}
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY dk.tanggal_upload DESC, dk.id_dokumen DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($result);

$balik = 'dokumen/index.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Dokumen Pelamar</h1>
            <p class="text-muted mb-0">CV, portofolio, dan berkas lain yang diunggah pelamar lewat halaman lowongan.</p>
        </div>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-5 col-lg-4">
                <input type="text" name="keyword" class="form-control"
                       placeholder="Cari pelamar, nama berkas, atau posisi..." value="<?= e($keyword) ?>">
            </div>
            <div class="col-md-4 col-lg-3">
                <select name="jenis" class="form-select" aria-label="Jenis dokumen">
                    <option value="">Semua jenis dokumen</option>
                    <?php foreach (DOKUMEN_JENIS as $k => $j): ?>
                        <option value="<?= e($k) ?>" <?= $jenis === $k ? 'selected' : '' ?>><?= e($j[0]) ?></option>
                    <?php endforeach; ?>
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
                        <th>Jenis</th>
                        <th>Nama Berkas</th>
                        <th>Ukuran</th>
                        <th>Diunggah</th>
                        <th style="width:210px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($total === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">
                        <?= ($keyword !== '' || $jenis !== '') ? 'Dokumen tidak ditemukan untuk filter tersebut.' : 'Belum ada dokumen yang diunggah.' ?>
                    </td></tr>
                <?php endif; ?>
                <?php $no = 1; while ($r = mysqli_fetch_assoc($result)):
                    $bisa_lihat = in_array($r['tipe_mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <a href="<?= url('transaksi/lamaran/detail.php?id=' . (int) $r['id_lamaran']) ?>" class="fw-semibold text-decoration-none"><?= e($r['nama_lengkap']) ?></a>
                            <div class="text-muted small"><?= e($r['kode_pelamar']) ?></div>
                        </td>
                        <td><?= e($r['judul_lowongan']) ?></td>
                        <td><span class="badge text-bg-light border"><?= e(dokumen_label($r['jenis_dokumen'])) ?></span></td>
                        <td class="text-break"><?= e($r['nama_asli']) ?></td>
                        <td><?= e(format_ukuran($r['ukuran'])) ?></td>
                        <td><?= tgl_jam($r['tanggal_upload']) ?></td>
                        <td>
                            <?php if ($bisa_lihat): ?>
                                <a href="unduh.php?id=<?= (int) $r['id_dokumen'] ?>&lihat=1" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Lihat</a>
                            <?php endif; ?>
                            <a href="unduh.php?id=<?= (int) $r['id_dokumen'] ?>" class="btn btn-sm btn-outline-primary">Unduh</a>
                            <form action="hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus dokumen ini secara permanen?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $r['id_dokumen'] ?>">
                                <input type="hidden" name="kembali" value="<?= e($balik) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <div class="text-muted small mt-2">Total <?= $total ?> dokumen.</div>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
