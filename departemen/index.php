<?php
require_once __DIR__ . '/../config/auth.php';
$judul = 'Master Departemen';
$menu_aktif = 'departemen';

// PENCARIAN: keyword dikirim lewat GET, dicari dengan LIKE (prepared statement)
$keyword = trim($_GET['keyword'] ?? '');
$sql = "SELECT t.* FROM departemen t";
$params = [];
if ($keyword !== '') {
    $sql .= " WHERE (t.kode_departemen LIKE ? OR t.nama_departemen LIKE ?)";
    $like = '%' . $keyword . '%';
    $params = array_fill(0, 2, $like);
}
$sql .= " ORDER BY t.nama_departemen";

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
            <h1>Master Departemen</h1>
            <p class="text-muted mb-0">Daftar departemen perusahaan yang membuka lowongan.</p>
        </div>
        <a href="tambah.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Departemen</a>
    </div>

    <?php tampil_flash(); ?>

    <div class="panel">
        <form method="get" class="row g-2 mb-3">
            <div class="col-md-6 col-lg-5">
                <input type="text" name="keyword" class="form-control"
                       placeholder="Cari kode atau nama departemen..." value="<?= e($keyword) ?>">
            </div>
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> Cari</button>
                <a href="index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr><th style="width:50px">No</th><th>Kode</th><th>Nama Departemen</th><th>Status</th><th style="width:150px">Aksi</th></tr>
                </thead>
                <tbody>
                <?php if ($total === 0): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <?= $keyword !== '' ? 'Data tidak ditemukan untuk kata kunci tersebut.' : 'Belum ada data. Klik tombol Tambah untuk mengisi.' ?>
                        </td>
                    </tr>
                <?php endif; ?>
                <?php $no = 1; while ($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= e($row['kode_departemen']) ?></td>
                        <td><?= e($row['nama_departemen']) ?></td>
                        <td><?= badge_status($row['status']) ?></td>
                        <td>
                            <a href="edit.php?id=<?= (int) $row['id_departemen'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                            <form action="hapus.php" method="post" class="d-inline"
                                  onsubmit="return confirm('Yakin ingin menghapus data ini?');">
                                <input type="hidden" name="id" value="<?= (int) $row['id_departemen'] ?>">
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
