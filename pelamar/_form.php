<?php
// Form bersama untuk tambah.php dan edit.php.
// Variabel dari halaman pemanggil: $data (nilai isian), $action (tujuan form)

?>
<form method="post" action="<?= e($action) ?>" class="row g-3">
    <?php if (!empty($data['id_pelamar'])): ?>
        <input type="hidden" name="id_pelamar" value="<?= (int) $data['id_pelamar'] ?>">
    <?php endif; ?>
    <div class="col-md-6">
        <label for="kode_pelamar" class="form-label">Kode Pelamar</label>
        <input type="text" class="form-control" id="kode_pelamar" name="kode_pelamar" value="<?= e($data['kode_pelamar'] ?? '') ?>" maxlength="20" placeholder="Contoh: P011" required>
    </div>
    <div class="col-md-6">
        <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" value="<?= e($data['nama_lengkap'] ?? '') ?>" maxlength="150" required>
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e($data['email'] ?? '') ?>" maxlength="100" required>
    </div>
    <div class="col-md-6">
        <label for="no_hp" class="form-label">No. HP</label>
        <input type="text" class="form-control" id="no_hp" name="no_hp" value="<?= e($data['no_hp'] ?? '') ?>" maxlength="20" required>
    </div>
    <div class="col-md-6">
        <label for="pendidikan_terakhir" class="form-label">Pendidikan Terakhir</label>
        <select class="form-select" id="pendidikan_terakhir" name="pendidikan_terakhir" required>
            <?php foreach (['SMA/SMK', 'D3', 'S1', 'S2'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= ($data['pendidikan_terakhir'] ?? 'S1') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-6">
        <label for="status" class="form-label">Status</label>
        <select class="form-select" id="status" name="status" required>
            <?php foreach (['Aktif', 'Nonaktif'] as $opsi): ?>
                <option value="<?= e($opsi) ?>" <?= ($data['status'] ?? 'Aktif') === $opsi ? 'selected' : '' ?>><?= e($opsi) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-12">
        <label for="alamat" class="form-label">Alamat</label>
        <textarea class="form-control" id="alamat" name="alamat" rows="3"><?= e($data['alamat'] ?? '') ?></textarea>
    </div>
    <div class="col-12 d-flex gap-2">
        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Simpan</button>
        <a href="index.php" class="btn btn-outline-secondary">Batal</a>
    </div>
</form>
