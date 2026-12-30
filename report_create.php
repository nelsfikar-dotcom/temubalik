<?php
require 'config/database.php';
require 'includes/functions.php';
require_login();
$cats = $pdo->query("SELECT * FROM categories ORDER BY nama_kategori")->fetchAll();
$editId = (int) ($_GET['edit'] ?? $_POST['edit_id'] ?? 0);
$editReport = null;
if ($editId > 0) {
    $s = $pdo->prepare("SELECT * FROM reports WHERE id=? AND user_id=?");
    $s->execute([$editId, user()['id']]);
    $editReport = $s->fetch();
    if (!$editReport) {
        flash('error', 'Laporan tidak ditemukan.');
        redirect('dashboard.php');
    }
    if (!in_array($editReport['status'], ['menunggu', 'ditolak'], true)) {
        flash('error', 'Laporan yang sudah diverifikasi atau diklaim tidak dapat diubah.');
        redirect('dashboard.php');
    }
}
$isEdit = $editReport !== null;
$pageTitle = $isEdit ? 'Edit Laporan' : 'Buat Laporan';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    try {
        $jenis = $_POST['jenis'] ?? '';
        $judul = trim($_POST['judul'] ?? '');
        $desc = trim($_POST['deskripsi'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');
        $tanggal = $_POST['tanggal_kejadian'] ?? '';
        $cat = (int) ($_POST['category_id'] ?? 0);
        if (!in_array($jenis, ['hilang', 'ditemukan'], true) || $judul === '' || $desc === '' || $lokasi === '' || !$tanggal || !$cat)
            throw new RuntimeException('Semua kolom wajib diisi.');
        $newFoto = upload_photo();
        if ($isEdit) {
            $removePhoto = !empty($_POST['hapus_foto']);
            $foto = $editReport['foto'];
            if ($newFoto !== null) {
                delete_uploaded_photo($editReport['foto']);
                $foto = $newFoto;
            } elseif ($removePhoto) {
                delete_uploaded_photo($editReport['foto']);
                $foto = null;
            }
            $s = $pdo->prepare("UPDATE reports SET category_id=?,jenis=?,judul=?,deskripsi=?,lokasi=?,tanggal_kejadian=?,foto=?,status='menunggu' WHERE id=? AND user_id=?");
            $s->execute([$cat, $jenis, $judul, $desc, $lokasi, $tanggal, $foto, $editReport['id'], user()['id']]);
            flash('success', 'Laporan berhasil diperbarui dan menunggu verifikasi ulang admin.');
            redirect('dashboard.php');
        }
        $s = $pdo->prepare("INSERT INTO reports(user_id,category_id,jenis,judul,deskripsi,lokasi,tanggal_kejadian,foto) VALUES(?,?,?,?,?,?,?,?)");
        $s->execute([user()['id'], $cat, $jenis, $judul, $desc, $lokasi, $tanggal, $newFoto]);
        flash('success', 'Laporan berhasil dikirim dan menunggu verifikasi admin.');
        redirect('dashboard.php');
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
$formJenis = $_POST['jenis'] ?? ($editReport['jenis'] ?? 'hilang');
$formCat = (int) ($_POST['category_id'] ?? ($editReport['category_id'] ?? 0));
$formJudul = $_POST['judul'] ?? ($editReport['judul'] ?? '');
$formDesc = $_POST['deskripsi'] ?? ($editReport['deskripsi'] ?? '');
$formLokasi = $_POST['lokasi'] ?? ($editReport['lokasi'] ?? '');
$formTanggal = $_POST['tanggal_kejadian'] ?? ($editReport['tanggal_kejadian'] ?? '');
require 'includes/header.php';
?>
<a class="breadcrumb" href="dashboard.php">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    Kembali ke dashboard
</a>
<div class="form-card">
    <div class="form-card-head">
        <h1><?= $isEdit ? 'Edit Laporan Barang' : 'Buat Laporan Barang' ?></h1>
        <p><?= $isEdit ? 'Perbarui informasi laporan Anda. Setelah disimpan, laporan akan ditinjau ulang oleh admin.' : 'Berikan informasi yang jelas dan spesifik agar barang lebih mudah dikenali.' ?></p>
    </div>
    <?php if ($error): ?>
        <div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="edit_id" value="<?= (int) $editReport['id'] ?>">
        <?php endif; ?>
        <fieldset class="report-type-fieldset">
            <legend>Jenis Laporan</legend>
            <div class="report-type-options">
                <label class="report-type-option">
                    <input type="radio" name="jenis" value="hilang" required <?= $formJenis === 'hilang' ? 'checked' : '' ?>>
                    <span class="report-type-copy"><strong>Barang Hilang</strong><small>Saya kehilangan barang di area kampus</small></span>
                </label>
                <label class="report-type-option">
                    <input type="radio" name="jenis" value="ditemukan" required <?= $formJenis === 'ditemukan' ? 'checked' : '' ?>>
                    <span class="report-type-copy"><strong>Barang Ditemukan</strong><small>Saya menemukan barang milik orang lain</small></span>
                </label>
            </div>
        </fieldset>
        <div class="form-row">
            <div class="form-group">
                <label for="rep-cat">Kategori</label>
                <select id="rep-cat" class="form-control" name="category_id" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= $formCat === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group">
            <label for="rep-judul">Judul / nama barang</label>
            <input id="rep-judul" class="form-control" name="judul" maxlength="150" required value="<?= e($formJudul) ?>" placeholder="Contoh: Tumbler warna hitam">
        </div>
        <div class="form-group">
            <label for="rep-desc">Deskripsi &amp; ciri-ciri barang</label>
            <textarea id="rep-desc" class="form-control" name="deskripsi" required placeholder="Tuliskan warna, merek, ciri khusus, dan informasi pendukung."><?= e($formDesc) ?></textarea>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label for="rep-lokasi">Lokasi kejadian</label>
                <input id="rep-lokasi" class="form-control" name="lokasi" required value="<?= e($formLokasi) ?>" placeholder="Contoh: Perpustakaan lantai 2">
            </div>
            <div class="form-group">
                <label for="rep-tgl">Tanggal kejadian</label>
                <input id="rep-tgl" class="form-control" type="date" name="tanggal_kejadian" max="<?= date('Y-m-d') ?>" required value="<?= e($formTanggal) ?>">
            </div>
        </div>
        <div class="form-group">
            <span class="upload-heading">Foto Barang <small>(Opsional)</small></span>
            <?php $editPhotoUrl = $isEdit ? uploaded_photo_url($editReport['foto'] ?? null) : null; ?>
            <?php if ($editPhotoUrl): ?>
                <div class="current-photo-row">
                    <img src="<?= e($editPhotoUrl) ?>" alt="Foto saat ini">
                    <div>
                        <strong>Foto saat ini terlampir</strong>
                        <label class="checkbox-inline"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto saat ini</label>
                    </div>
                </div>
            <?php endif; ?>
            <label class="upload-zone" for="rep-foto">
                <img id="rep-foto-preview" class="upload-preview" alt="Pratinjau foto barang" hidden>
                <span class="upload-icon" aria-hidden="true">&#8682;</span>
                <strong><?= $isEdit ? 'Ganti foto barang' : 'Pilih foto barang' ?></strong>
                <span>JPG, PNG, atau WEBP (maks. 3 MB)</span>
                <span class="upload-filename" id="rep-foto-name">Belum ada foto baru dipilih</span>
                <input id="rep-foto" class="upload-input" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp">
            </label>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Kirim Laporan' ?></button>
            <a class="btn-outline" href="dashboard.php">Batal</a>
        </div>
    </form>
</div>
<script>
document.getElementById('rep-foto')?.addEventListener('change', function () {
    var file = this.files?.[0];
    document.getElementById('rep-foto-name').textContent = file ? file.name : 'Belum ada foto baru dipilih';
    var preview = document.getElementById('rep-foto-preview');
    if (preview) {
        if (file && file.type.startsWith('image/')) {
            preview.src = URL.createObjectURL(file);
            preview.hidden = false;
        } else {
            preview.hidden = true;
            preview.removeAttribute('src');
        }
    }
});
</script>
<?php require 'includes/footer.php'; ?>
