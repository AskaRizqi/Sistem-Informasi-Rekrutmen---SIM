<?php
// Form bersama untuk tambah.php dan edit.php.
// Variabel dari halaman pemanggil: $data (isian), $action (tujuan form), $lamaran (ringkasan lamaran)
?>
<form method="post" action="<?= e($action) ?>" class="row g-3" id="form-wawancara">
    <?= csrf_field() ?>
    <input type="hidden" name="id_lamaran" value="<?= (int) $lamaran['id_lamaran'] ?>">
    <?php if (!empty($data['id_wawancara'])): ?>
        <input type="hidden" name="id_wawancara" value="<?= (int) $data['id_wawancara'] ?>">
    <?php endif; ?>

    <div class="col-md-4">
        <label for="tanggal_wawancara" class="form-label">Tanggal Wawancara</label>
        <input type="date" class="form-control" id="tanggal_wawancara" name="tanggal_wawancara"
               value="<?= e($data['tanggal_wawancara'] ?? '') ?>" required>
    </div>
    <div class="col-md-5">
        <label for="pewawancara" class="form-label">Pewawancara</label>
        <input type="text" class="form-control" id="pewawancara" name="pewawancara" maxlength="100"
               value="<?= e($data['pewawancara'] ?? '') ?>" required>
    </div>
    <div class="col-md-3">
        <label for="jenis_wawancara" class="form-label">Jenis Wawancara</label>
        <select class="form-select" id="jenis_wawancara" name="jenis_wawancara" required>
            <?php foreach (JENIS_WAWANCARA as $j): ?>
                <option value="<?= e($j) ?>" <?= ($data['jenis_wawancara'] ?? 'HR') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="col-12">
        <div class="fw-semibold mb-2">Penilaian <span class="text-muted fw-normal small">(1 = sangat kurang, 5 = sangat baik)</span></div>
        <?php foreach (KRITERIA_WAWANCARA as $kolom => $label): ?>
            <div class="row align-items-center mb-2">
                <div class="col-md-4"><span id="lbl_<?= e($kolom) ?>"><?= e($label) ?></span></div>
                <div class="col-md-8">
                    <div class="btn-group" role="radiogroup" aria-labelledby="lbl_<?= e($kolom) ?>">
                        <?php for ($n = 1; $n <= 5; $n++): ?>
                            <input type="radio" class="btn-check skor-input" name="<?= e($kolom) ?>"
                                   id="<?= e($kolom) ?>_<?= $n ?>" value="<?= $n ?>" required
                                   <?= (int) ($data[$kolom] ?? 0) === $n ? 'checked' : '' ?>>
                            <label class="btn btn-outline-primary" for="<?= e($kolom) ?>_<?= $n ?>"
                                   title="<?= e(SKOR_LABEL[$n]) ?>"><?= $n ?></label>
                        <?php endfor; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="col-12">
        <div class="rekom-box" id="rekom-box" aria-live="polite">
            <div class="small text-muted">Pratinjau hasil (dihitung otomatis)</div>
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="fs-3 fw-bold" id="rekom-skor">-</span>
                <span id="rekom-label" class="text-muted">Isi semua penilaian untuk melihat rekomendasi.</span>
            </div>
            <div class="small text-muted mt-1">Direkomendasikan diterima jika skor total minimal <?= BATAS_REKOMENDASI ?> dari 100. Keputusan akhir tetap ditetapkan admin.</div>
        </div>
    </div>

    <div class="col-12">
        <label for="catatan" class="form-label">Catatan Wawancara</label>
        <textarea class="form-control" id="catatan" name="catatan" rows="4" maxlength="2000"
                  placeholder="Kekuatan, kekurangan, hal yang perlu ditindaklanjuti..."><?= e($data['catatan'] ?? '') ?></textarea>
    </div>

    <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <a href="<?= e(url('transaksi/lamaran/detail.php?id=' . (int) $lamaran['id_lamaran'] . '#wawancara')) ?>" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
<script>
(function () {
    var kolom = <?= json_encode(array_keys(KRITERIA_WAWANCARA)) ?>;
    var batas = <?= (int) BATAS_REKOMENDASI ?>;
    var ya = <?= json_encode(REKOM_YA) ?>, tidak = <?= json_encode(REKOM_TIDAK) ?>;
    var box = document.getElementById('rekom-box');
    function hitung() {
        var jumlah = 0, terisi = 0;
        kolom.forEach(function (k) {
            var r = document.querySelector('input[name="' + k + '"]:checked');
            if (r) { jumlah += parseInt(r.value, 10); terisi++; }
        });
        var skor = document.getElementById('rekom-skor'), label = document.getElementById('rekom-label');
        if (terisi < kolom.length) {
            skor.textContent = '-'; label.textContent = 'Isi semua penilaian untuk melihat rekomendasi.';
            label.className = 'text-muted'; box.className = 'rekom-box'; return;
        }
        var total = Math.round(jumlah / kolom.length * 20);
        skor.textContent = total + ' / 100';
        var lolos = total >= batas;
        label.textContent = lolos ? ya : tidak;
        label.className = 'badge fs-6 text-bg-' + (lolos ? 'success' : 'danger');
        box.className = 'rekom-box ' + (lolos ? 'rekom-ya' : 'rekom-tidak');
    }
    document.querySelectorAll('.skor-input').forEach(function (el) { el.addEventListener('change', hitung); });
    hitung();
})();
</script>
