<?php
require_once __DIR__ . '/../config/akun_helper.php';
$pelamar = wajib_login_pelamar($koneksi);
$judul = 'Ganti Password';
$nav_aktif = 'password';
require __DIR__ . '/_atas.php';
?>
<div class="auth-card">
    <h1 class="fs-3 fw-semibold mb-3">Ganti Password</h1>
    <?php tampil_flash(); ?>
    <form method="post" action="proses_ganti_password.php" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-12">
            <label for="lama" class="form-label">Password Saat Ini</label>
            <input type="password" class="form-control" id="lama" name="lama" autocomplete="current-password" required>
        </div>
        <div class="col-12">
            <label for="baru" class="form-label">Password Baru</label>
            <input type="password" class="form-control" id="baru" name="baru" minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password" required>
            <div class="form-text">Minimal <?= PASSWORD_MIN ?> karakter.</div>
        </div>
        <div class="col-12">
            <label for="konfirmasi" class="form-label">Ulangi Password Baru</label>
            <input type="password" class="form-control" id="konfirmasi" name="konfirmasi" autocomplete="new-password" required>
        </div>
        <div class="col-12"><button type="submit" class="btn btn-primary w-100">Simpan Password</button></div>
    </form>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
