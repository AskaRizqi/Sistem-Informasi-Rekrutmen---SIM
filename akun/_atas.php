<?php
// Kerangka atas portal pelamar. Variabel dari halaman: $judul, $nav_aktif, $pelamar (opsional, jika sudah login).
$judul = $judul ?? 'Akun Pelamar';
$nav_aktif = $nav_aktif ?? '';
$pelamar = $pelamar ?? null;
?>
<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark">
    <title><?= e($judul) ?> - <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body class="portal-body">
<header class="portal-nav">
    <a class="app-brand" href="<?= url('lamar.php') ?>">
        <i class="bi bi-people-fill"></i>
        <span><strong>Karier</strong><small><?= e(APP_NAME) ?></small></span>
    </a>
    <nav class="portal-links">
        <a href="<?= url('lamar.php') ?>" class="<?= $nav_aktif === 'lowongan' ? 'active' : '' ?>">Lowongan</a>
        <?php if ($pelamar): ?>
            <a href="<?= url('akun/index.php') ?>" class="<?= $nav_aktif === 'lamaran' ? 'active' : '' ?>">Lamaran Saya</a>
            <a href="<?= url('akun/ganti_password.php') ?>" class="<?= $nav_aktif === 'password' ? 'active' : '' ?>">Password</a>
        <?php endif; ?>
    </nav>
    <div class="portal-user">
        <?php if ($pelamar): ?>
            <span class="user-pill d-none d-sm-flex">
                <span class="user-avatar"><?= e(strtoupper(mb_substr($pelamar['nama_lengkap'], 0, 1))) ?></span>
                <span><strong><?= e($pelamar['nama_lengkap']) ?></strong><small><?= e($pelamar['kode_pelamar']) ?></small></span>
            </span>
            <a class="round-btn" href="<?= url('akun/keluar.php') ?>" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></a>
        <?php else: ?>
            <a class="btn btn-outline-secondary btn-sm" href="<?= url('akun/masuk.php') ?>">Masuk</a>
            <a class="btn btn-primary btn-sm" href="<?= url('akun/daftar.php') ?>">Daftar</a>
        <?php endif; ?>
    </div>
</header>
<main class="portal-main">
