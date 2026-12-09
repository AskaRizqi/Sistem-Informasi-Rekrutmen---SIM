<?php
// HALAMAN PELAMAR (publik): tidak memakai auth.php, bisa dibuka tanpa login.
require_once __DIR__ . '/config/akun_helper.php';
$pelamar = pelamar_login($koneksi);
$judul = 'Lowongan Kerja';
$nav_aktif = 'lowongan';

// Pesan dari proses_lamar.php (sekali tampil)
$error  = $_SESSION['lamar_error'] ?? '';
$old    = $_SESSION['lamar_old'] ?? [];
unset($_SESSION['lamar_error'], $_SESSION['lamar_old']);

// Hanya lowongan yang statusnya Buka dan masih dalam periode pendaftaran
$daftar = [];
$q = mysqli_query($koneksi,
    "SELECT l.id_lowongan, l.judul_lowongan, l.jumlah_dibutuhkan, l.tanggal_tutup, l.deskripsi,
            j.nama_jabatan, d.nama_departemen
     FROM lowongan l
     JOIN jabatan j ON l.id_jabatan = j.id_jabatan
     JOIN departemen d ON j.id_departemen = d.id_departemen
     WHERE l.status = 'Buka' AND CURDATE() BETWEEN l.tanggal_buka AND l.tanggal_tutup
       AND j.status = 'Aktif' AND d.status = 'Aktif'
     ORDER BY l.tanggal_tutup, l.judul_lowongan");
while ($r = mysqli_fetch_assoc($q)) {
    $daftar[] = $r;
}

$pilih = (int) ($old['id_lowongan'] ?? ($_GET['lowongan'] ?? 0));
require __DIR__ . '/akun/_atas.php';
?>
<div class="portal-wrap">
    <div class="mb-4">
        <h1 class="fs-3 fw-bold mb-1">Lowongan yang sedang dibuka</h1>
        <p class="text-muted mb-0">Pilih posisi yang sesuai, lalu isi formulir lamaran di samping. Tim HR akan menghubungi Anda melalui email atau nomor HP.</p>
    </div>

    <?php tampil_flash(); ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!$daftar): ?>
        <div class="panel text-center text-muted py-5">Saat ini belum ada lowongan yang dibuka. Silakan kunjungi halaman ini lagi nanti.</div>
    <?php else: ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <?php foreach ($daftar as $l): ?>
                <div class="panel mb-3" <?= (int) $l['id_lowongan'] === $pilih ? 'style="border: 2px solid var(--teal);"' : '' ?>>
                    <div class="d-flex justify-content-between gap-3 flex-wrap">
                        <div>
                            <h2 class="fs-5 fw-bold mb-1"><?= e($l['judul_lowongan']) ?></h2>
                            <div class="text-muted small">Departemen <?= e($l['nama_departemen']) ?>, jabatan <?= e($l['nama_jabatan']) ?></div>
                        </div>
                        <a href="lamar.php?lowongan=<?= (int) $l['id_lowongan'] ?>#form"
                           class="btn btn-sm btn-outline-primary align-self-start">Lamar posisi ini</a>
                    </div>
                    <?php if (trim((string) $l['deskripsi']) !== ''): ?>
                        <p class="mt-2 mb-2"><?= e($l['deskripsi']) ?></p>
                    <?php endif; ?>
                    <div class="d-flex flex-wrap gap-3 small text-muted mt-2">
                        <span><i class="bi bi-person-plus"></i> Dibutuhkan <?= (int) $l['jumlah_dibutuhkan'] ?> orang</span>
                        <span><i class="bi bi-calendar-event"></i> Ditutup <?= tgl($l['tanggal_tutup']) ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="col-lg-5">
            <div class="panel sticky-lg-top" id="form" style="top: 1rem;">
                <div class="panel-title">Formulir Lamaran</div>
                <?php if (!$pelamar): ?>
                    <p class="text-muted">Untuk melamar, masuk dengan akun pelamar Anda. Dengan akun, Anda juga bisa memantau status lamaran kapan saja.</p>
                    <div class="d-flex gap-2">
                        <a href="<?= url('akun/masuk.php') ?>" class="btn btn-primary flex-fill">Masuk</a>
                        <a href="<?= url('akun/daftar.php') ?>" class="btn btn-outline-secondary flex-fill">Daftar Akun</a>
                    </div>
                <?php else: ?>
                <form method="post" action="proses_lamar.php" enctype="multipart/form-data" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-12">
                        <div class="kotak-info">
                            <div class="small text-muted">Melamar sebagai</div>
                            <div class="fw-semibold"><?= e($pelamar['nama_lengkap']) ?> <span class="text-muted fw-normal">(<?= e($pelamar['kode_pelamar']) ?>)</span></div>
                            <div class="small text-muted"><?= e($pelamar['email']) ?> &middot; <?= e($pelamar['no_hp']) ?></div>
                        </div>
                    </div>
                    <div class="col-12">
                        <label for="id_lowongan" class="form-label">Posisi yang Dilamar</label>
                        <select class="form-select" id="id_lowongan" name="id_lowongan" required>
                            <option value="">-- Pilih posisi --</option>
                            <?php foreach ($daftar as $l): ?>
                                <option value="<?= (int) $l['id_lowongan'] ?>" <?= (int) $l['id_lowongan'] === $pilih ? 'selected' : '' ?>>
                                    <?= e($l['judul_lowongan']) ?> (<?= e($l['nama_departemen']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <hr class="my-1">
                        <div class="fw-semibold mb-1">Berkas Lamaran</div>
                        <div class="form-text mt-0">Format: <?= e(daftar_ekstensi_dokumen()) ?>. Maksimal <?= e(format_ukuran(DOKUMEN_MAKS_BYTES)) ?> per berkas.</div>
                    </div>
                    <div class="col-12">
                        <label for="dok_cv" class="form-label">CV / Resume <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" id="dok_cv" name="dok_cv" accept=".pdf,.doc,.docx" required>
                    </div>
                    <div class="col-12">
                        <label for="dok_portofolio" class="form-label">Portofolio <span class="text-muted small">(opsional)</span></label>
                        <input type="file" class="form-control" id="dok_portofolio" name="dok_portofolio">
                        <input type="url" class="form-control mt-2" name="link_portofolio" maxlength="255"
                               placeholder="atau tempel link portofolio (https://...)"
                               value="<?= e($old['link_portofolio'] ?? '') ?>" aria-label="Link portofolio">
                    </div>
                    <div class="col-12">
                        <label for="dok_ijazah" class="form-label">Ijazah / Transkrip Nilai <span class="text-muted small">(opsional)</span></label>
                        <input type="file" class="form-control" id="dok_ijazah" name="dok_ijazah">
                    </div>
                    <div class="col-12">
                        <label for="dok_ktp" class="form-label">KTP <span class="text-muted small">(opsional)</span></label>
                        <input type="file" class="form-control" id="dok_ktp" name="dok_ktp">
                    </div>
                    <div class="col-12">
                        <label for="dok_sertifikat" class="form-label">Sertifikat <span class="text-muted small">(opsional, boleh banyak)</span></label>
                        <input type="file" class="form-control" id="dok_sertifikat" name="dok_sertifikat[]" multiple>
                    </div>
                    <div class="col-12">
                        <label for="dok_lainnya" class="form-label">Dokumen Pendukung Lainnya <span class="text-muted small">(opsional, boleh banyak)</span></label>
                        <input type="file" class="form-control" id="dok_lainnya" name="dok_lainnya[]" multiple>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary w-100">Kirim Lamaran</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/akun/_bawah.php'; ?>
