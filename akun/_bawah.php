</main>
<?php $anggota = require __DIR__ . '/../config/anggota.php'; ?>
<footer class="app-footer portal-foot">
    <div class="footer-inner">
        <div class="footer-info">
            <strong>&copy; 2026 <?= e(APP_NAME) ?></strong>
            <span><?= e(MATA_KULIAH) ?></span>
            <span><?= e(PRODI) ?></span>
        </div>
        <div class="footer-team">
            <div class="footer-team-title">Tim Pengembang &mdash; <?= e(NAMA_KELOMPOK) ?></div>
            <ul class="team-list">
                <?php foreach ($anggota as $a): ?>
                    <li>
                        <span class="team-nama"><?= e($a['nama']) ?></span>
                        <span class="team-nim"><?= e($a['nim']) ?></span>
                        <span class="team-peran"><?= e($a['peran']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
