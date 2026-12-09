<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/lamaran_helper.php';
require_once __DIR__ . '/../config/wawancara_helper.php';
require_once __DIR__ . '/../config/email_helper.php';
$judul = 'Laporan Hasil Seleksi & Email';
$menu_aktif = 'lap_hasil';

$keyword = trim($_GET['keyword'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, STATUS_LAMARAN, true)) {
    $status = '';
}

// Email terakhir per lamaran (jenis + status) lewat subquery
$sql = "SELECT a.id_lamaran, a.status_lamaran,
               p.kode_pelamar, p.nama_lengkap, p.email,
               l.judul_lowongan, d.nama_departemen,
               COALESCE(w.jumlah_wawancara, 0) AS jumlah_wawancara, w.rata_skor,
               le.jenis_email, le.status_kirim, le.waktu_kirim
        FROM lamaran a
        JOIN pelamar p ON a.id_pelamar = p.id_pelamar
        JOIN lowongan l ON a.id_lowongan = l.id_lowongan
        JOIN jabatan j ON l.id_jabatan = j.id_jabatan
        JOIN departemen d ON j.id_departemen = d.id_departemen
        LEFT JOIN (" . SQL_RINGKASAN_WAWANCARA . ") w ON w.id_lamaran = a.id_lamaran
        LEFT JOIN log_email le ON le.id_log = (SELECT MAX(id_log) FROM log_email WHERE id_lamaran = a.id_lamaran)";
$where = [];
$params = [];
$tipe = '';
if ($keyword !== '') {
    $where[] = "(p.nama_lengkap LIKE ? OR p.kode_pelamar LIKE ? OR p.email LIKE ? OR l.judul_lowongan LIKE ?)";
    $like = '%' . $keyword . '%';
    for ($i = 0; $i < 4; $i++) {
        $params[] = $like;
        $tipe .= 's';
    }
}
if ($status !== '') {
    $where[] = "a.status_lamaran = ?";
    $params[] = $status;
    $tipe .= 's';
}
if ($where) {
    $sql .= " WHERE " . implode(' AND ', $where);
}
$sql .= " ORDER BY l.judul_lowongan, w.rata_skor DESC, p.nama_lengkap";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($result);

$simulasi = (mail_config()['driver'] ?? 'log') === 'log';
$balik = 'laporan/hasil_seleksi.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '');

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Hasil Seleksi &amp; Email Pemberitahuan</h1>
            <p class="text-muted mb-0">Rekomendasi wawancara, keputusan, dan tombol kirim email hasil ke setiap pelamar.</p>
        </div>
        <div class="d-flex gap-2 no-print">
            <a href="<?= e(url('email/tes.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-gear"></i> Tes Email</a>
            <button class="btn btn-outline-secondary" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
        </div>
    </div>

    <?php tampil_flash(); ?>

    <?php if ($simulasi): ?>
        <div class="alert alert-info no-print">
            <strong>Mode simulasi.</strong> Email belum benar-benar terkirim; hanya disimpan sebagai file di
            <code>storage/email_log/</code>. Untuk mengirim sungguhan, ubah <code>driver</code> menjadi <code>smtp</code>
            dan isi akun SMTP di <code>config/mail.php</code>, lalu coba di
            <a href="<?= e(url('email/tes.php')) ?>">halaman Tes Email</a>.
        </div>
    <?php endif; ?>

    <div class="panel">
        <form method="get" class="row g-2 mb-3 no-print">
            <div class="col-md-5 col-lg-4">
                <input type="text" name="keyword" class="form-control"
                       placeholder="Cari nama, email, atau posisi..." value="<?= e($keyword) ?>">
            </div>
            <div class="col-md-3 col-lg-2">
                <select name="status" class="form-select" aria-label="Status">
                    <option value="">Semua status</option>
                    <?php foreach (STATUS_LAMARAN as $s): ?>
                        <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                <a href="hasil_seleksi.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:50px">No</th>
                        <th>Pelamar</th>
                        <th>Posisi</th>
                        <th class="text-center">Skor</th>
                        <th>Rekomendasi</th>
                        <th>Keputusan</th>
                        <th>Email Terakhir</th>
                        <th class="no-print" style="width:150px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($total === 0): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
                <?php endif; ?>
                <?php $no = 1; while ($r = mysqli_fetch_assoc($result)):
                    $rekom = rekomendasi_dari_rata($r['rata_skor']);
                    $putus = in_array($r['status_lamaran'], ['Diterima', 'Ditolak'], true);
                    $sudah = $r['status_kirim'] === 'Terkirim' && $r['jenis_email'] === $r['status_lamaran'];
                    $label_btn = $sudah ? 'Kirim Ulang' : 'Kirim Email';
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <a href="<?= e(url('transaksi/lamaran/detail.php?id=' . (int) $r['id_lamaran'])) ?>" class="fw-semibold text-decoration-none"><?= e($r['nama_lengkap']) ?></a>
                            <div class="text-muted small"><?= e($r['kode_pelamar']) ?> &middot; <?= e($r['email']) ?></div>
                        </td>
                        <td>
                            <div><?= e($r['judul_lowongan']) ?></div>
                            <div class="text-muted small"><?= e($r['nama_departemen']) ?></div>
                        </td>
                        <td class="text-center"><?= $r['rata_skor'] === null ? '-' : (int) $r['rata_skor'] ?></td>
                        <td><?= badge_rekomendasi($rekom) ?></td>
                        <td><?= badge_status($r['status_lamaran']) ?></td>
                        <td class="small">
                            <?php if ($r['waktu_kirim']): ?>
                                <?= e($r['jenis_email']) ?> <?= badge_status($r['status_kirim']) ?>
                                <div class="text-muted"><?= tgl_jam($r['waktu_kirim']) ?></div>
                            <?php else: ?>
                                <span class="text-muted">Belum pernah dikirim</span>
                            <?php endif; ?>
                        </td>
                        <td class="no-print">
                            <?php if ($putus): ?>
                                <form action="kirim_email.php" method="post"
                                      onsubmit="return confirm('<?= $sudah ? 'Email hasil sudah pernah terkirim. Kirim ulang' : 'Kirim email' ?> <?= e($r['status_lamaran']) ?> ke <?= e(addslashes($r['email'])) ?>?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_lamaran" value="<?= (int) $r['id_lamaran'] ?>">
                                    <input type="hidden" name="kembali" value="<?= e($balik) ?>">
                                    <button type="submit" class="btn btn-sm <?= $sudah ? 'btn-outline-secondary' : ($r['status_lamaran'] === 'Diterima' ? 'btn-success' : 'btn-danger') ?>">
                                        <i class="bi bi-envelope"></i> <?= $label_btn ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <button type="button" class="btn btn-sm btn-outline-secondary" disabled
                                        title="Tetapkan keputusan Diterima/Ditolak dulu di halaman detail"><i class="bi bi-envelope"></i> Kirim Email</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <div class="text-muted small mt-2">Tombol email aktif setelah keputusan Diterima/Ditolak ditetapkan di halaman detail lamaran.</div>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
