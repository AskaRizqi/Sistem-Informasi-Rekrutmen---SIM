<?php
// Kotak ringkas identitas pelamar di atas form wawancara. Butuh $lamaran.
?>
<div class="panel mb-3">
    <div class="row g-2">
        <div class="col-md-4">
            <div class="text-muted small">Pelamar</div>
            <div class="fw-semibold"><?= e($lamaran['nama_lengkap']) ?> <span class="text-muted fw-normal">(<?= e($lamaran['kode_pelamar']) ?>)</span></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Posisi Dilamar</div>
            <div class="fw-semibold"><?= e($lamaran['judul_lowongan']) ?> <span class="text-muted fw-normal">&middot; <?= e($lamaran['nama_departemen']) ?></span></div>
        </div>
        <div class="col-md-4">
            <div class="text-muted small">Tahapan / Status</div>
            <div><?= e($lamaran['nama_tahapan']) ?> &middot; <?= badge_status($lamaran['status_lamaran']) ?></div>
        </div>
    </div>
</div>
