<?php
require_once __DIR__ . '/../config/akun_helper.php';
if (pelamar_login($koneksi)) {
    redirect('akun/index.php');
}
$judul = 'Daftar Pelamar';
$error = $_SESSION['akun_error'] ?? '';
$old = $_SESSION['akun_old'] ?? [];
unset($_SESSION['akun_error'], $_SESSION['akun_old']);
require __DIR__ . '/_atas.php';
?>
<div class="auth-card auth-lebar">
    <h1 class="fs-3 fw-semibold mb-1">Daftar sebagai pelamar</h1>
    <p class="text-muted">Satu akun untuk melamar ke berbagai posisi dan memantau statusnya.</p>

    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="proses_daftar.php" class="row g-3">
        <?= csrf_field() ?>
        <div style="position:absolute; left:-9999px;" aria-hidden="true">
            <input type="text" name="website" tabindex="-1" autocomplete="off">
        </div>
        <div class="col-12">
            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" maxlength="150" value="<?= e($old['nama_lengkap'] ?? '') ?>" required>
        </div>
        <div class="col-md-7">
            <label for="email" class="form-label">Email <span class="text-muted small">(dipakai untuk masuk)</span></label>
            <input type="email" class="form-control" id="email" name="email" maxlength="100" value="<?= e($old['email'] ?? '') ?>" required>
        </div>
        <div class="col-md-5">
            <label for="no_hp" class="form-label">No. HP</label>
            <input type="text" class="form-control" id="no_hp" name="no_hp" maxlength="20" value="<?= e($old['no_hp'] ?? '') ?>" required>
        </div>
        <div class="col-md-5">
            <label for="pendidikan_terakhir" class="form-label">Pendidikan Terakhir</label>
            <select class="form-select" id="pendidikan_terakhir" name="pendidikan_terakhir" required>
                <?php foreach (PENDIDIKAN as $opsi): ?>
                    <option value="<?= e($opsi) ?>" <?= ($old['pendidikan_terakhir'] ?? 'S1') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-7">
            <label for="alamat" class="form-label">Alamat</label>
            <input type="text" class="form-control" id="alamat" name="alamat" maxlength="500" value="<?= e($old['alamat'] ?? '') ?>">
        </div>
        <div class="col-md-6">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password" required>
            <div class="form-text">Minimal <?= PASSWORD_MIN ?> karakter.</div>
        </div>
        <div class="col-md-6">
            <label for="konfirmasi" class="form-label">Ulangi Password</label>
            <input type="password" class="form-control" id="konfirmasi" name="konfirmasi" minlength="<?= PASSWORD_MIN ?>" autocomplete="new-password" required>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary w-100">Buat Akun</button>
        </div>
    </form>
    <p class="text-muted small mt-3 mb-0">Sudah punya akun? <a href="masuk.php">Masuk</a>.</p>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
