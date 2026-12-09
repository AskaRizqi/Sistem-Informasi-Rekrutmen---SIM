<?php
require_once __DIR__ . '/../config/akun_helper.php';
if (pelamar_login($koneksi)) {
    redirect('akun/index.php');
}
$judul = 'Masuk Pelamar';
$error = $_SESSION['akun_error'] ?? '';
$email_lama = $_SESSION['akun_email'] ?? '';
$info = $_SESSION['akun_info'] ?? '';
unset($_SESSION['akun_error'], $_SESSION['akun_email'], $_SESSION['akun_info']);
require __DIR__ . '/_atas.php';
?>
<div class="auth-card">
    <h1 class="fs-3 fw-semibold mb-1">Masuk</h1>
    <p class="text-muted">Pantau status lamaran Anda dengan akun pelamar.</p>

    <?php if ($info !== ''): ?><div class="alert alert-success"><?= e($info) ?></div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

    <form method="post" action="proses_masuk.php" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-12">
            <label for="email" class="form-label">Email</label>
            <input type="email" class="form-control" id="email" name="email" value="<?= e($email_lama) ?>" maxlength="100" autofocus required>
        </div>
        <div class="col-12">
            <label for="password" class="form-label">Password</label>
            <input type="password" class="form-control" id="password" name="password" required>
        </div>
        <div class="col-12">
            <button type="submit" class="btn btn-primary w-100">Masuk</button>
        </div>
    </form>
    <p class="text-muted small mt-3 mb-0">Belum punya akun? <a href="daftar.php">Daftar sebagai pelamar</a>.
        Lupa password atau sudah pernah melamar sebelum ada akun? Hubungi tim HR untuk mendapat password baru.</p>
</div>
<?php require __DIR__ . '/_bawah.php'; ?>
