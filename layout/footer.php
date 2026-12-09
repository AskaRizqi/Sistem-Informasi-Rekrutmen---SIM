<?php
// FOOTER: menutup area isi + menampilkan identitas aplikasi dan anggota kelompok.
// Daftar anggota diatur di config/anggota.php
$anggota = require __DIR__ . '/../config/anggota.php';
?>
<footer class="app-footer">
    <div class="footer-inner">
        <div class="footer-info">
            <strong>&copy; 2026 <?= e(APP_NAME) ?></strong>
            <span><?= e(MATA_KULIAH) ?></span>
            <span><?= e(PRODI) ?></span>
        </div>
        <div class="footer-team">
            <div class="footer-team-title">Anggota kelompok &mdash;</div>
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

</div><!-- /.app-main -->
</div><!-- /.app-shell -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Rail: klik ikon grup membuka/menutup panel (untuk layar sentuh); klik di luar menutup. Tombol menu = buka rail di HP.
(function () {
    var items = document.querySelectorAll('.rail-item');
    items.forEach(function (it) {
        var btn = it.querySelector('button.rail-btn');
        if (btn) btn.addEventListener('click', function (ev) {
            ev.stopPropagation();
            var buka = !it.classList.contains('open');
            items.forEach(function (x) { x.classList.remove('open'); });
            if (buka) it.classList.add('open');
        });
    });
    document.addEventListener('click', function (ev) {
        if (!ev.target.closest('.rail-item')) items.forEach(function (x) { x.classList.remove('open'); });
        if (document.body.classList.contains('rail-open') && !ev.target.closest('#rail') && !ev.target.closest('#rail-toggle')) {
            document.body.classList.remove('rail-open');
        }
    });
    var t = document.getElementById('rail-toggle');
    if (t) t.addEventListener('click', function (ev) { ev.stopPropagation(); document.body.classList.toggle('rail-open'); });
})();
</script>
</body>
</html>
