<?php
require_once __DIR__ . '/../../config/auth.php';
require_once __DIR__ . '/../../config/lamaran_helper.php';
require_once __DIR__ . '/../../config/dokumen_helper.php';
require_once __DIR__ . '/../../config/wawancara_helper.php';
$judul = 'Detail Lamaran';
$menu_aktif = 'lamaran';

$id = (int) ($_GET['id'] ?? 0);
$lamaran = $id > 0 ? ambil_lamaran_ringkas($koneksi, $id) : null;
if (!$lamaran) {
    set_flash('danger', 'Lamaran tidak ditemukan.');
    redirect('transaksi/lamaran/index.php');
}

$stmt = mysqli_prepare($koneksi, "SELECT * FROM dokumen_pelamar WHERE id_lamaran = ? ORDER BY jenis_dokumen, tanggal_upload");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$dokumen = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$stmt = mysqli_prepare($koneksi, "SELECT * FROM wawancara WHERE id_lamaran = ? ORDER BY tanggal_wawancara, id_wawancara");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$wawancara = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

$rk = rekomendasi_lamaran($koneksi, $id);

$stmt = mysqli_prepare($koneksi, "SELECT * FROM log_email WHERE id_lamaran = ? ORDER BY waktu_kirim DESC, id_log DESC LIMIT 5");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$log = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Status akun portal pelamar
$stmt = mysqli_prepare($koneksi,
    "SELECT dibuat_pada, terakhir_login FROM akun_pelamar a JOIN pelamar p ON a.id_pelamar = p.id_pelamar
     JOIN lamaran l ON l.id_pelamar = p.id_pelamar WHERE l.id_lamaran = ?");
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$halaman_ini = 'transaksi/lamaran/detail.php?id=' . $id;

require_once __DIR__ . '/../../layout/header.php';
require_once __DIR__ . '/../../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1><?= e($lamaran['nama_lengkap']) ?></h1>
            <p class="text-muted mb-0"><?= e($lamaran['kode_pelamar']) ?> &middot; melamar <?= e($lamaran['judul_lowongan']) ?> (<?= e($lamaran['nama_departemen']) ?>)</p>
        </div>
        <a href="index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>

    <?php tampil_flash(); ?>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="panel h-100">
                <div class="panel-title">Data Pelamar</div>
                <dl class="detail-list mb-0">
                    <dt>Email</dt><dd><?= e($lamaran['email']) ?></dd>
                    <dt>No. HP</dt><dd><?= e($lamaran['no_hp']) ?></dd>
                    <dt>Pendidikan</dt><dd><?= e($lamaran['pendidikan_terakhir']) ?></dd>
                    <dt>Alamat</dt><dd><?= e($lamaran['alamat'] ?: '-') ?></dd>
                    <dt>Tanggal Melamar</dt><dd><?= tgl($lamaran['tanggal_lamaran']) ?></dd>
                    <dt>Tahapan</dt><dd><?= e($lamaran['nama_tahapan']) ?></dd>
                    <dt>Status</dt><dd><?= badge_status($lamaran['status_lamaran']) ?></dd>
                    <dt>Akun Portal</dt>
                    <dd>
                        <?php if ($akun): ?>
                            <span class="badge text-bg-success">Aktif</span>
                            <span class="text-muted small">login terakhir <?= $akun['terakhir_login'] ? tgl_jam($akun['terakhir_login']) : 'belum pernah' ?></span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary">Belum ada</span>
                        <?php endif; ?>
                        <form method="post" action="<?= e(url('transaksi/lamaran/reset_akun.php')) ?>" class="mt-2"
                              onsubmit="return confirm('<?= $akun ? 'Reset password akun pelamar ini? Password lama tidak berlaku lagi.' : 'Buat akun portal untuk pelamar ini?' ?>');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_lamaran" value="<?= $id ?>">
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><?= $akun ? 'Reset Password' : 'Buat Akun' ?></button>
                        </form>
                    </dd>
                    <dt>Link Portofolio</dt>
                    <dd>
                        <?php if ($lamaran['link_portofolio']): ?>
                            <a href="<?= e($lamaran['link_portofolio']) ?>" target="_blank" rel="noopener noreferrer nofollow" class="text-break"><?= e($lamaran['link_portofolio']) ?></a>
                        <?php else: ?>-<?php endif; ?>
                    </dd>
                </dl>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="panel h-100" id="keputusan">
                <div class="panel-title">Rekomendasi &amp; Keputusan</div>
                <?php if ($rk['jumlah'] === 0): ?>
                    <p class="text-muted">Belum ada data wawancara, jadi belum ada rekomendasi.</p>
                    <a href="<?= e(url('wawancara/tambah.php?id_lamaran=' . $id)) ?>" class="btn btn-primary btn-sm">Input Wawancara</a>
                <?php else: ?>
                    <div class="rekom-box <?= $rk['rekomendasi'] === REKOM_YA ? 'rekom-ya' : 'rekom-tidak' ?> mb-3">
                        <div class="small text-muted">Dari <?= $rk['jumlah'] ?> wawancara, skor rata-rata</div>
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <span class="fs-3 fw-bold"><?= (int) $rk['rata'] ?> / 100</span>
                            <?= badge_status($rk['rekomendasi']) ?>
                        </div>
                        <div class="small text-muted mt-1">Rekomendasi hanya saran sistem (batas <?= BATAS_REKOMENDASI ?>). Keputusan akhir ada di admin.</div>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= e(url('wawancara/keputusan.php')) ?>" class="d-flex flex-wrap gap-2 align-items-center">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_lamaran" value="<?= $id ?>">
                    <span class="small fw-semibold me-1">Tetapkan keputusan:</span>
                    <button name="keputusan" value="Diterima" class="btn btn-sm btn-success"
                            <?= $lamaran['status_lamaran'] === 'Diterima' ? 'disabled' : '' ?>
                            onclick="return confirm('Tetapkan pelamar ini DITERIMA?');">Diterima</button>
                    <button name="keputusan" value="Ditolak" class="btn btn-sm btn-danger"
                            <?= $lamaran['status_lamaran'] === 'Ditolak' ? 'disabled' : '' ?>
                            onclick="return confirm('Tetapkan pelamar ini DITOLAK?');">Ditolak</button>
                    <?php if (in_array($lamaran['status_lamaran'], ['Diterima', 'Ditolak'], true)): ?>
                        <button name="keputusan" value="Selesai" class="btn btn-sm btn-outline-secondary"
                                onclick="return confirm('Batalkan keputusan dan kembali menunggu keputusan?');">Batalkan keputusan</button>
                    <?php endif; ?>
                </form>

                <?php if ($log): ?>
                    <hr>
                    <div class="small fw-semibold mb-1">Riwayat email</div>
                    <ul class="list-unstyled small mb-0">
                        <?php foreach ($log as $lg): ?>
                            <li><?= tgl_jam($lg['waktu_kirim']) ?> &middot; <?= e($lg['jenis_email']) ?> <?= badge_status($lg['status_kirim']) ?>
                                <span class="text-muted"><?= e($lg['keterangan']) ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="panel mt-3" id="wawancara">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <div class="panel-title mb-0">Riwayat Wawancara</div>
            <a href="<?= e(url('wawancara/tambah.php?id_lamaran=' . $id)) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg"></i> Input Wawancara</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th><th>Jenis</th><th>Pewawancara</th>
                        <?php foreach (KRITERIA_WAWANCARA as $label): ?><th class="text-center"><?= e($label) ?></th><?php endforeach; ?>
                        <th class="text-center">Skor</th><th>Rekomendasi</th><th style="width:130px">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$wawancara): ?>
                    <tr><td colspan="<?= 6 + count(KRITERIA_WAWANCARA) ?>" class="text-center text-muted py-3">Belum ada data wawancara.</td></tr>
                <?php endif; ?>
                <?php foreach ($wawancara as $w): ?>
                    <tr>
                        <td><?= tgl($w['tanggal_wawancara']) ?></td>
                        <td><?= e($w['jenis_wawancara']) ?></td>
                        <td><?= e($w['pewawancara']) ?></td>
                        <?php foreach (KRITERIA_WAWANCARA as $kolom => $label): ?><td class="text-center"><?= (int) $w[$kolom] ?></td><?php endforeach; ?>
                        <td class="text-center fw-semibold"><?= (int) $w['skor_total'] ?></td>
                        <td><?= badge_status($w['rekomendasi']) ?></td>
                        <td>
                            <a href="<?= e(url('wawancara/edit.php?id=' . (int) $w['id_wawancara'])) ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                            <form action="<?= e(url('wawancara/hapus.php')) ?>" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus data wawancara ini?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $w['id_wawancara'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php if (trim((string) $w['catatan']) !== ''): ?>
                        <tr><td></td><td colspan="<?= 5 + count(KRITERIA_WAWANCARA) ?>" class="small text-muted"><strong>Catatan:</strong> <?= nl2br(e($w['catatan'])) ?></td></tr>
                    <?php endif; ?>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="panel mt-3" id="dokumen">
        <div class="panel-title">Dokumen Pelamar</div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-3">
                <thead><tr><th>Jenis</th><th>Nama Berkas</th><th>Ukuran</th><th>Diunggah</th><th style="width:210px">Aksi</th></tr></thead>
                <tbody>
                <?php if (!$dokumen): ?>
                    <tr><td colspan="5" class="text-center text-muted py-3">Belum ada dokumen.</td></tr>
                <?php endif; ?>
                <?php foreach ($dokumen as $dk):
                    $bisa_lihat = in_array($dk['tipe_mime'], ['application/pdf', 'image/jpeg', 'image/png'], true);
                ?>
                    <tr>
                        <td><span class="badge text-bg-light border"><?= e(dokumen_label($dk['jenis_dokumen'])) ?></span></td>
                        <td class="text-break"><?= e($dk['nama_asli']) ?></td>
                        <td><?= e(format_ukuran($dk['ukuran'])) ?></td>
                        <td><?= tgl_jam($dk['tanggal_upload']) ?></td>
                        <td>
                            <?php if ($bisa_lihat): ?>
                                <a href="<?= e(url('dokumen/unduh.php?id=' . (int) $dk['id_dokumen'] . '&lihat=1')) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Lihat</a>
                            <?php endif; ?>
                            <a href="<?= e(url('dokumen/unduh.php?id=' . (int) $dk['id_dokumen'])) ?>" class="btn btn-sm btn-outline-primary">Unduh</a>
                            <form action="<?= e(url('dokumen/hapus.php')) ?>" method="post" class="d-inline"
                                  onsubmit="return confirm('Hapus dokumen ini secara permanen?');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $dk['id_dokumen'] ?>">
                                <input type="hidden" name="kembali" value="<?= e($halaman_ini) ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form method="post" action="<?= e(url('dokumen/proses_upload.php')) ?>" enctype="multipart/form-data" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <input type="hidden" name="id_lamaran" value="<?= $id ?>">
            <div class="col-md-3">
                <label for="jenis_dokumen" class="form-label">Tambah dokumen</label>
                <select class="form-select" id="jenis_dokumen" name="jenis_dokumen">
                    <?php foreach (DOKUMEN_JENIS as $k => $j): ?>
                        <option value="<?= e($k) ?>"><?= e($j[0]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <input type="file" class="form-control" name="berkas[]" multiple required aria-label="Berkas">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary"><i class="bi bi-upload"></i> Unggah</button>
            </div>
            <div class="col-12 form-text">Format: <?= e(daftar_ekstensi_dokumen()) ?>. Maks. <?= e(format_ukuran(DOKUMEN_MAKS_BYTES)) ?> per berkas.</div>
        </form>
    </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
