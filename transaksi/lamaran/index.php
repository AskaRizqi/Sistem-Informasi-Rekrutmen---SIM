<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/lamaran_helper.php';
$judul = 'Lamaran Masuk';
$menu_aktif = 'lamaran';

// Filter: keyword (LIKE) + status lamaran
$keyword = trim($_GET['keyword'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, STATUS_LAMARAN, true)) {
    $status = '';
}

$sql = "SELECT a.id_lamaran, a.tanggal_lamaran, a.status_lamaran,
               p.kode_pelamar, p.nama_lengkap, p.email, p.no_hp,
               l.judul_lowongan, j.nama_jabatan, d.nama_departemen,
               t.nama_tahapan, t.urutan,
               (SELECT MAX(urutan) FROM tahapan_seleksi WHERE status = 'Aktif') AS maks_urutan
        FROM lamaran a
        JOIN pelamar p ON a.id_pelamar = p.id_pelamar
        JOIN lowongan l ON a.id_lowongan = l.id_lowongan
        JOIN jabatan j ON l.id_jabatan = j.id_jabatan
        JOIN departemen d ON j.id_departemen = d.id_departemen
        JOIN tahapan_seleksi t ON a.id_tahapan = t.id_tahapan";
$where = [];
$params = [];
$tipe = '';
if ($keyword !== '') {
    $where[] = "(p.nama_lengkap LIKE ? OR p.kode_pelamar LIKE ? OR p.email LIKE ? OR p.no_hp LIKE ?
                 OR l.judul_lowongan LIKE ? OR j.nama_jabatan LIKE ? OR d.nama_departemen LIKE ?)";
    $like = '%' . $keyword . '%';
    for ($i = 0; $i < 7; $i++) {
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
$sql .= " ORDER BY a.tanggal_lamaran DESC, a.id_lamaran DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $tipe, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($result);

// Jumlah lamaran per status (untuk tombol filter)
$jumlah = array_fill_keys(STATUS_LAMARAN, 0);
$semua = 0;
$q = mysqli_query($koneksi, "SELECT status_lamaran, COUNT(*) AS jumlah FROM lamaran GROUP BY status_lamaran");
while ($r = mysqli_fetch_assoc($q)) {
    if (isset($jumlah[$r['status_lamaran']])) {
        $jumlah[$r['status_lamaran']] = (int) $r['jumlah'];
    }
    $semua += (int) $r['jumlah'];
}

// Link tombol filter status (keyword ikut dibawa)
function link_status($keyword, $s)
{
    $qs = [];
    if ($keyword !== '') {
        $qs['keyword'] = $keyword;
    }
    if ($s !== '') {
        $qs['status'] = $s;
    }
    return 'index.php' . ($qs ? '?' . http_build_query($qs) : '');
}

$warna_bar = ['Proses' => 'bg-warning', 'Selesai' => 'bg-info', 'Diterima' => 'bg-success', 'Ditolak' => 'bg-danger'];

require_once __DIR__ . '/../../layout/header.php';
require_once __DIR__ . '/../../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Lamaran Masuk</h1>
            <p class="text-muted mb-0">Data pelamar beserta posisi yang dilamar dan proses seleksinya.</p>
        </div>
        <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Lamaran</a>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="<?= e(link_status($keyword, '')) ?>"
               class="btn btn-sm <?= $status === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">
                Semua <span class="badge text-bg-light"><?= $semua ?></span>
            </a>
            <?php foreach (STATUS_LAMARAN as $s): ?>
                <a href="<?= e(link_status($keyword, $s)) ?>"
                   class="btn btn-sm <?= $status === $s ? 'btn-primary' : 'btn-outline-secondary' ?>">
                    <?= e($s) ?> <span class="badge text-bg-light"><?= $jumlah[$s] ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" class="row g-2 mb-3">
            <?php if ($status !== ''): ?>
                <input type="hidden" name="status" value="<?= e($status) ?>">
            <?php endif; ?>
            <div class="col-md-6 col-lg-5">
                <input type="text" name="keyword" class="form-control"
                       placeholder="Cari nama, email, posisi, atau departemen..." value="<?= e($keyword) ?>">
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
                        <th>Tanggal</th>
                        <th>Pelamar</th>
                        <th>Posisi Dilamar</th>
                        <th>Departemen</th>
                        <th>Tahapan</th>
                        <th>Status</th>
                        <th style="width:260px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <?= ($keyword !== '' || $status !== '') ? 'Data tidak ditemukan untuk filter tersebut.' : 'Belum ada lamaran. Klik Tambah Lamaran atau tunggu pelamar mengisi form online.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)):
                    $maks = (int) $row['maks_urutan'];
                    $persen = $maks > 0 ? min(100, round(((int) $row['urutan'] / $maks) * 100)) : 0;
                    $bar = $warna_bar[$row['status_lamaran']] ?? 'bg-secondary';
                ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= tgl($row['tanggal_lamaran']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($row['nama_lengkap']) ?></div>
                            <div class="text-muted small"><?= e($row['kode_pelamar']) ?> &middot; <?= e($row['no_hp']) ?></div>
                        </td>
                        <td>
                            <div><?= e($row['judul_lowongan']) ?></div>
                            <div class="text-muted small"><?= e($row['nama_jabatan']) ?></div>
                        </td>
                        <td><?= e($row['nama_departemen']) ?></td>
                        <td style="min-width:160px">
                            <div class="small fw-semibold mb-1"><?= e($row['nama_tahapan']) ?></div>
                            <div class="progress" style="height:6px" role="progressbar"
                                 aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100">
                                <div class="progress-bar <?= $bar ?>" style="width: <?= $persen ?>%"></div>
                            </div>
                        </td>
                        <td><?= badge_status($row['status_lamaran']) ?></td>
                        <td>
                            <a href="detail.php?id=<?= (int) $row['id_lamaran'] ?>" class="btn btn-sm btn-primary">Detail</a>
                            <a href="edit.php?id=<?= (int) $row['id_lamaran'] ?>" class="btn btn-sm btn-outline-primary">Ubah Proses</a>
                            <form action="hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus lamaran ini? Data pelamar ikut terhapus jika tidak punya lamaran lain.');">
                                <input type="hidden" name="id" value="<?= (int) $row['id_lamaran'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <p class="text-muted small mt-3 mb-0">Total: <?= $total ?> lamaran</p>
    </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
