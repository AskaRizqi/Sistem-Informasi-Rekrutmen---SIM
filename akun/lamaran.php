<?php
require_once __DIR__ . '/../config/akun_helper.php';
$pelamar = wajib_login_pelamar($koneksi);
$judul = 'Detail Lamaran';
$nav_aktif = 'lamaran';

// Hanya lamaran milik pelamar yang sedang login (a.id_pelamar = ?) — id lain dianggap tidak ada
$id = (int) ($_GET['id'] ?? 0);
$stmt = mysqli_prepare($koneksi,
    "SELECT a.id_lamaran, a.id_tahapan, a.status_lamaran, a.tanggal_lamaran, a.link_portofolio,
            l.judul_lowongan, j.nama_jabatan, d.nama_departemen
     FROM lamaran a
     JOIN lowongan l ON a.id_lowongan = l.id_lowongan
     JOIN jabatan j ON l.id_jabatan = j.id_jabatan
     JOIN departemen d ON j.id_departemen = d.id_departemen
     WHERE a.id_lamaran = ? AND a.id_pelamar = ?");
mysqli_stmt_bind_param($stmt, 'ii', $id, $pelamar['id_pelamar']);
mysqli_stmt_execute($stmt);
$l = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$l) {
    set_flash('danger', 'Lamaran tidak ditemukan.');
    redirect('akun/index.php');
}

$st = status_untuk_pelamar($koneksi, $l, daftar_tahapan($koneksi));

$stmt = mysqli_prepare($koneksi,
    "SELECT id_dokumen, jenis_dokumen, nama_asli, ukuran, tanggal_upload FROM dokumen_pelamar
     WHERE id_lamaran = ? ORDER BY jenis_dokumen, tanggal_upload");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$dokumen = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

require __DIR__ . '/_atas.php';
?>
<a href="index.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Lamaran Saya</a>
<div class="d-flex flex-wrap justify-content-between gap-2 mt-2 mb-3">
    <div>
        <h1 class="fs-2 fw-semibold mb-1"><?= e($l['judul_lowongan']) ?></h1>
        <p class="text-muted mb-0">Departemen <?= e($l['nama_departemen']) ?> &middot; jabatan <?= e($l['nama_jabatan']) ?> &middot; dilamar <?= tgl($l['tanggal_lamaran']) ?></p>
    </div>
    <div class="align-self-start"><?= badge_status($st['badge']) ?></div>
</div>

<?php tampil_flash(); ?>

<div class="panel mb-3">
    <div class="panel-title">Status Lamaran</div>
    <ol class="stepper" aria-label="Tahapan seleksi">
        <?php foreach ($st['langkah'] as [$nama, $kelas]): ?>
            <li class="<?= e($kelas) ?>"><span><?= e($nama) ?></span></li>
        <?php endforeach; ?>
    </ol>
    <div class="status-box status-<?= e(strtolower($st['badge'])) ?>">
        <div class="fw-semibold"><?= e($st['judul']) ?></div>
        <div class="small text-muted"><?= e($st['pesan']) ?></div>
    </div>
</div>

<div class="panel">
    <div class="panel-title">Dokumen yang Anda Unggah</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Jenis</th><th>Nama Berkas</th><th>Ukuran</th><th>Diunggah</th><th></th></tr></thead>
            <tbody>
            <?php if (!$dokumen): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada dokumen.</td></tr>
            <?php endif; ?>
            <?php foreach ($dokumen as $d): ?>
                <tr>
                    <td><span class="badge text-bg-light"><?= e(dokumen_label($d['jenis_dokumen'])) ?></span></td>
                    <td class="text-break"><?= e($d['nama_asli']) ?></td>
                    <td><?= e(format_ukuran($d['ukuran'])) ?></td>
                    <td><?= tgl_jam($d['tanggal_upload']) ?></td>
                    <td class="text-end"><a href="unduh.php?id=<?= (int) $d['id_dokumen'] ?>" class="btn btn-sm btn-outline-primary">Unduh</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($l['link_portofolio']): ?>
        <div class="mt-3 small text-muted">Link portofolio:
            <a href="<?= e($l['link_portofolio']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="text-break"><?= e($l['link_portofolio']) ?></a>
        </div>
    <?php endif; ?>
    <div class="mt-3 small text-muted">Perlu menambah atau mengganti dokumen? Hubungi tim HR.</div>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
