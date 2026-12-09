<?php
// Halaman tes pengiriman email: memastikan pengaturan config/mail.php benar sebelum dipakai ke pelamar.
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/email_helper.php';
$judul = 'Tes Email';
$menu_aktif = 'lap_hasil';

$cfg = mail_config();
$hasil = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_cek();
    $tujuan = trim($_POST['tujuan'] ?? '');
    if (!filter_var($tujuan, FILTER_VALIDATE_EMAIL)) {
        $hasil = [false, 'Alamat email tujuan tidak valid.'];
    } else {
        $teks = "Ini email uji dari " . APP_NAME . ".\nJika Anda menerima pesan ini, pengaturan email sudah benar.\n\nDikirim: " . date('d/m/Y H:i') . ' WIB';
        $hasil = kirim_email($tujuan, 'Penerima Uji', 'Tes email ' . APP_NAME, $teks,
            '<p>' . nl2br(htmlspecialchars($teks, ENT_QUOTES, 'UTF-8')) . '</p>');
    }
}

require_once __DIR__ . '/../layout/header.php';
require_once __DIR__ . '/../layout/sidebar.php';
?>
<main class="content p-4">
    <div class="page-head">
        <div>
            <h1>Tes Pengiriman Email</h1>
            <p class="text-muted mb-0">Kirim satu email uji untuk memastikan pengaturan di <code>config/mail.php</code> berfungsi.</p>
        </div>
        <a href="<?= e(url('laporan/hasil_seleksi.php')) ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
    </div>

    <?php if ($hasil): ?>
        <div class="alert alert-<?= $hasil[0] ? 'success' : 'danger' ?>">
            <strong><?= $hasil[0] ? 'Berhasil.' : 'Gagal.' ?></strong> <?= e($hasil[1]) ?>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="panel">
                <div class="panel-title">Pengaturan saat ini</div>
                <dl class="detail-list mb-0">
                    <dt>Driver</dt><dd><?= e($cfg['driver']) ?><?= $cfg['driver'] === 'log' ? ' <span class="badge text-bg-warning">simulasi</span>' : '' ?></dd>
                    <dt>Server SMTP</dt><dd><?= e($cfg['host']) ?>:<?= (int) $cfg['port'] ?> (<?= e($cfg['enkripsi'] ?: 'tanpa enkripsi') ?>)</dd>
                    <dt>Username</dt><dd><?= e($cfg['username'] ?: '-') ?></dd>
                    <dt>Password</dt><dd><?= $cfg['password'] !== '' ? 'sudah diisi' : '<span class="text-danger">belum diisi</span>' ?></dd>
                    <dt>OpenSSL</dt><dd><?= extension_loaded('openssl') ? 'aktif' : '<span class="text-danger">tidak aktif</span>' ?></dd>
                </dl>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="panel">
                <div class="panel-title">Kirim email uji</div>
                <form method="post" class="row g-2">
                    <?= csrf_field() ?>
                    <div class="col-md-8">
                        <label for="tujuan" class="form-label">Email tujuan</label>
                        <input type="email" class="form-control" id="tujuan" name="tujuan" required
                               value="<?= e($_POST['tujuan'] ?? '') ?>" placeholder="alamat email Anda sendiri">
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send"></i> Kirim Tes</button>
                    </div>
                </form>
                <?php if ($cfg['driver'] === 'log'): ?>
                    <div class="form-text mt-2">Driver masih <code>log</code>, jadi email hanya disimpan sebagai file, tidak dikirim. Ubah ke <code>smtp</code> di <code>config/mail.php</code>.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../layout/footer.php'; ?>
