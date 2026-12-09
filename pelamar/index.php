<?php
require_once __DIR__ . '/../config/auth.php';
$judul = 'Master Pelamar';
$menu_aktif = 'pelamar';

// PENCARIAN: keyword dikirim lewat GET, dicari dengan LIKE (prepared statement)
$keyword = trim($_GET['keyword'] ?? '');
$sql = "SELECT t.* FROM pelamar t";
$params = [];
if ($keyword !== '') {
    $sql .= " WHERE (t.kode_pelamar LIKE ? OR t.nama_lengkap LIKE ? OR t.email LIKE ? OR t.no_hp LIKE ?)";
    $like = '%' . $keyword . '%';
    $params = array_fill(0, 4, $like);
}
$sql .= " ORDER BY t.nama_lengkap";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, str_repeat('s', count($params)), ...$params);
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
            <h1>Master Pelamar</h1>
            <p class="text-muted mb-0">Data calon karyawan yang melamar pekerjaan.</p>
        </div>
        <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Pelamar</a>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-6 col-lg-5">
                <input type="text" name="keyword" class="form-control"
                       placeholder="Cari kode, nama, email, atau no. HP..." value="<?= e($keyword) ?>">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th style="width:50px">No</th><th>Kode</th><th>Nama Lengkap</th><th>Email</th><th>No. HP</th><th>Pendidikan</th><th>Status</th><th style="width:150px">Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <?= $keyword !== '' ? 'Data tidak ditemukan untuk kata kunci tersebut.' : 'Belum ada data. Klik tombol Tambah untuk mengisi.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($row['kode_pelamar']) ?></td>
                        <td><?= e($row['nama_lengkap']) ?></td>
                        <td><?= e($row['email']) ?></td>
                        <td><?= e($row['no_hp']) ?></td>
                        <td><?= e($row['pendidikan_terakhir']) ?></td>
                        <td><?= badge_status($row['status']) ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int) $row['id_pelamar'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form action="hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus data ini?');">
                                <input type="hidden" name="id" value="<?= (int) $row['id_pelamar'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <p class="text-muted small mt-3 mb-0">Total: <?= $total ?> data</p>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
