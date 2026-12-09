<?php
// Form bersama untuk tambah.php dan edit.php.
// Variabel dari halaman pemanggil: $data (nilai isian), $action (tujuan form)

?>
<form method="post" action="<?= e($action) ?>" class="row g-3">
    <?php if (!empty($data['id_tahapan'])): ?>
        <input type="hidden" name="id_tahapan" value="<?= (int) $data['id_tahapan'] ?>">
    <?php endif; ?>
    <div class="col-md-6">
        <label for="nama_tahapan" class="form-label">Nama Tahapan</label>
        <input type="text" class="form-control" id="nama_tahapan" name="nama_tahapan" value="<?= e($data['nama_tahapan'] ?? '') ?>" maxlength="100" required>
    </div>
    <div class="col-md-6">
        <label for="urutan" class="form-label">Urutan</label>
        <input type="number" class="form-control" id="urutan" name="urutan" value="<?= e($data['urutan'] ?? '1') ?>" min="1" required>
    </div>
    <div class="col-md-6">
        <label for="status" class="form-label">Status</label>
        <select class="form-select" id="status" name="status" required>
            <?php foreach (['Aktif', 'Nonaktif'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= ($data['status'] ?? 'Aktif') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
