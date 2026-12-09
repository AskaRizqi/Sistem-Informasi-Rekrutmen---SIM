<?php
require_once __DIR__ . '/../config/akun_helper.php';
$pelamar = wajib_login_pelamar($koneksi);
$judul = 'Lamaran Saya';
$nav_aktif = 'lamaran';

$stmt = mysqli_prepare($koneksi,
    "SELECT a.id_lamaran, a.id_tahapan, a.status_lamaran, a.tanggal_lamaran,
            l.judul_lowongan, d.nama_departemen,
            (SELECT COUNT(*) FROM dokumen_pelamar dk WHERE dk.id_lamaran = a.id_lamaran) AS jumlah_dokumen
     FROM lamaran a
     JOIN lowongan l ON a.id_lowongan = l.id_lowongan
     JOIN jabatan j ON l.id_jabatan = j.id_jabatan
     JOIN departemen d ON j.id_departemen = d.id_departemen
     WHERE a.id_pelamar = ?
     ORDER BY a.tanggal_lamaran DESC, a.id_lamaran DESC");
mysqli_stmt_bind_param($stmt, 'i', $pelamar['id_pelamar']);
mysqli_stmt_execute($stmt);
$daftar = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
$tahapan = daftar_tahapan($koneksi);

require __DIR__ . '/_atas.php';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="fs-2 fw-semibold mb-1">Halo, <?= e(strtok($pelamar['nama_lengkap'], ' ')) ?></h1>
        <p class="text-muted mb-0">Kode pelamar <strong><?= e($pelamar['kode_pelamar']) ?></strong> &middot; <?= e($pelamar['email']) ?></p>
    </div>
    <a href="<?= url('lamar.php') ?>" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Lamar Posisi Lain</a>
</div>

<?php tampil_flash(); ?>

<?php if (!$daftar): ?>
    <div class="panel text-center py-5">
        <p class="text-muted mb-3">Anda belum mengirim lamaran.</p>
        <a href="<?= url('lamar.php') ?>" class="btn btn-primary">Lihat Lowongan</a>
    </div>
<?php endif; ?>

<?php foreach ($daftar as $l):
    $st = status_untuk_pelamar($koneksi, $l, $tahapan);
?>
    <div class="panel mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div>
                <h2 class="fs-5 fw-semibold mb-1"><?= e($l['judul_lowongan']) ?></h2>
                <div class="text-muted small">Departemen <?= e($l['nama_departemen']) ?> &middot; dilamar <?= tgl($l['tanggal_lamaran']) ?></div>
            </div>
            <div><?= badge_status($st['badge']) ?></div>
        </div>

        <ol class="stepper" aria-label="Tahapan seleksi">
            <?php foreach ($st['langkah'] as [$nama, $kelas]): ?>
                <li class="<?= e($kelas) ?>"><span><?= e($nama) ?></span></li>
            <?php endforeach; ?>
        </ol>

        <div class="status-box status-<?= e(strtolower($st['badge'])) ?>">
            <div class="fw-semibold"><?= e($st['judul']) ?></div>
            <div class="small text-muted"><?= e($st['pesan']) ?></div>
        </div>

        <div class="mt-3 d-flex gap-2 align-items-center flex-wrap">
            <a href="lamaran.php?id=<?= (int) $l['id_lamaran'] ?>" class="btn btn-sm btn-outline-secondary">Lihat Detail</a>
            <span class="text-muted small"><i class="bi bi-paperclip"></i> <?= (int) $l['jumlah_dokumen'] ?> dokumen terunggah</span>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/_bawah.php'; ?>
