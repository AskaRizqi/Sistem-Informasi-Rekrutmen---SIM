<?php
// RAIL KIRI: deretan ikon. Grup menu muncul sebagai panel kecil saat ikon disorot/diklik.
// Tidak ada query database di sini. Menu aktif ditentukan oleh variabel $menu_aktif.
$menu_aktif = $menu_aktif ?? '';

$grup = [
    'Master Data' => ['icon' => 'bi-database', 'items' => [
        'departemen' => ['Departemen', 'departemen/index.php'],
        'jabatan'    => ['Jabatan', 'jabatan/index.php'],
        'lowongan'   => ['Lowongan', 'lowongan/index.php'],
        'tahapan'    => ['Tahapan Seleksi', 'tahapan/index.php'],
    ]],
    'Transaksi' => ['icon' => 'bi-arrow-left-right', 'items' => [
        'lamaran'    => ['Lamaran Masuk', 'transaksi/lamaran/index.php'],
        'dokumen'    => ['Dokumen Pelamar', 'dokumen/index.php'],
        'wawancara'  => ['Wawancara & Rekomendasi', 'wawancara/index.php'],
    ]],
    'Laporan' => ['icon' => 'bi-file-earmark-bar-graph', 'items' => [
        'lap_lowongan' => ['Lamaran per Lowongan', 'laporan/lamaran_per_lowongan.php'],
        'lap_tahapan'  => ['Rekap Tahapan Seleksi', 'laporan/rekap_tahapan.php'],
        'lap_hasil'    => ['Hasil Seleksi & Email', 'laporan/hasil_seleksi.php'],
    ]],
];
$nama_user = $_SESSION['nama_user'] ?? '';
$bulan_id = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$hari_id = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$tanggal_ini = $hari_id[(int) date('w')] . ', ' . date('j') . ' ' . $bulan_id[(int) date('n')] . ' ' . date('Y');
?>
<nav class="rail" id="rail" aria-label="Menu utama">
    <a class="rail-logo" href="<?= url('dashboard.php') ?>" title="<?= e(APP_NAME) ?>"><i class="bi bi-people-fill"></i></a>

    <div class="rail-nav">
        <div class="rail-item">
            <a class="rail-btn <?= $menu_aktif === 'dashboard' ? 'active' : '' ?>" href="<?= url('dashboard.php') ?>" aria-label="Dashboard"><i class="bi bi-house-door"></i></a>
            <div class="rail-fly"><div class="rail-fly-card"><a href="<?= url('dashboard.php') ?>" class="<?= $menu_aktif === 'dashboard' ? 'active' : '' ?>">Dashboard</a></div></div>
        </div>

        <?php foreach ($grup as $nama => $g): $aktif = array_key_exists($menu_aktif, $g['items']); ?>
            <div class="rail-item">
                <button type="button" class="rail-btn <?= $aktif ? 'active' : '' ?>" aria-label="<?= e($nama) ?>" aria-haspopup="true"><i class="bi <?= $g['icon'] ?>"></i></button>
                <div class="rail-fly">
                    <div class="rail-fly-card">
                        <div class="rail-fly-title"><?= e($nama) ?></div>
                        <?php foreach ($g['items'] as $kunci => $m): ?>
                            <a href="<?= url($m[1]) ?>" class="<?= $menu_aktif === $kunci ? 'active' : '' ?>"><?= e($m[0]) ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="rail-spacer"></div>

    <div class="rail-item">
        <a class="rail-btn" href="<?= url('lamar.php') ?>" target="_blank" rel="noopener" aria-label="Halaman Pelamar"><i class="bi bi-box-arrow-up-right"></i></a>
        <div class="rail-fly"><div class="rail-fly-card"><a href="<?= url('lamar.php') ?>" target="_blank" rel="noopener">Halaman Pelamar</a></div></div>
    </div>
    <div class="rail-item">
        <a class="rail-btn" href="<?= url('logout.php') ?>" aria-label="Keluar"><i class="bi bi-box-arrow-left"></i></a>
        <div class="rail-fly"><div class="rail-fly-card"><a href="<?= url('logout.php') ?>">Keluar</a></div></div>
    </div>
</nav>

<div class="app-main">
<header class="topbar">
    <button class="round-btn d-lg-none" type="button" id="rail-toggle" aria-label="Buka menu"><i class="bi bi-list"></i></button>
    <span class="topbar-date"><?= e($tanggal_ini) ?></span>
    <div class="topbar-right">
        <a class="round-btn d-none d-sm-grid" href="<?= url('lamar.php') ?>" target="_blank" rel="noopener" title="Halaman Pelamar"><i class="bi bi-person-lines-fill"></i></a>
        <div class="user-pill">
            <span class="user-avatar"><?= e(strtoupper(mb_substr($nama_user, 0, 1))) ?></span>
            <span class="d-none d-sm-block">
                <strong><?= e($nama_user) ?></strong>
                <small><?= e($_SESSION['role'] ?? '') ?></small>
            </span>
        </div>
        <a class="round-btn" href="<?= url('logout.php') ?>" title="Keluar" aria-label="Keluar"><i class="bi bi-box-arrow-right"></i></a>
    </div>
</header>
