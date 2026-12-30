<?php
require 'config/database.php';
require 'includes/functions.php';
$id = (int) ($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT r.*,c.nama_kategori,u.nama AS pelapor FROM reports r JOIN categories c ON c.id=r.category_id JOIN users u ON u.id=r.user_id WHERE r.id=?");
$s->execute([$id]);
$r = $s->fetch();
if (!$r) {
    render_error_page(404, 'Laporan Tidak Ditemukan', 'Laporan yang Anda cari tidak tersedia atau telah dihapus.');
}
$visible = $r['status'] !== 'menunggu' && $r['status'] !== 'ditolak';
if (!$visible && (!user() || (user()['role'] !== 'admin' && user()['id'] != $r['user_id']))) {
    render_error_page(404, 'Laporan Tidak Ditemukan', 'Laporan ini belum dipublikasikan atau tidak dapat diakses.');
}
$myClaim = null;
if (user() && user()['id'] != $r['user_id']) {
    $sc = $pdo->prepare("SELECT cl.*,
        (SELECT cu.catatan FROM claim_updates cu WHERE cu.claim_id=cl.id ORDER BY cu.created_at DESC, cu.id DESC LIMIT 1) AS admin_catatan
        FROM claims cl WHERE cl.report_id=? AND cl.user_id=? ORDER BY cl.created_at DESC LIMIT 1");
    $sc->execute([$r['id'], user()['id']]);
    $myClaim = $sc->fetch() ?: null;
}
$pageTitle = $r['judul'];
require 'includes/header.php';
?>
<a class="breadcrumb" href="index.php">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    Kembali ke daftar laporan
</a>

<div class="detail-layout">
    <section class="card detail-main">
        <?php $photoUrl = uploaded_photo_url($r['foto']); ?>
        <?php if ($photoUrl): ?>
            <div class="detail-image-stage">
                <img class="detail-image" src="<?= e($photoUrl) ?>" alt="Foto <?= e($r['judul']) ?>">
            </div>
        <?php else: ?>
            <div class="detail-no-image">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
                <span>Pelapor tidak melampirkan foto barang</span>
            </div>
        <?php endif; ?>
        <h2>Deskripsi &amp; Ciri Barang</h2>
        <p class="detail-desc"><?= nl2br(e($r['deskripsi'])) ?></p>
    </section>

    <aside class="card detail-sidebar">
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <span class="tag <?= $r['jenis'] === 'ditemukan' ? 'green' : 'orange' ?>"><?= $r['jenis'] === 'hilang' ? 'Barang Hilang' : 'Barang Ditemukan' ?></span>
            <span class="badge <?= status_badge_class($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
        </div>
        <h1><?= e($r['judul']) ?></h1>

        <div class="detail-info-list">
            <div class="detail-info-item">
                <span>Kategori</span>
                <strong><?= e($r['nama_kategori']) ?></strong>
            </div>
            <div class="detail-info-item">
                <span>Lokasi kejadian</span>
                <strong><?= e($r['lokasi']) ?></strong>
            </div>
            <div class="detail-info-item">
                <span>Tanggal kejadian</span>
                <strong><?= e(format_tanggal($r['tanggal_kejadian'])) ?></strong>
            </div>
            <div class="detail-info-item">
                <span>Pelapor</span>
                <strong><?= e($r['pelapor']) ?></strong>
            </div>
        </div>

        <div class="detail-actions">
            <?php if (user() && user()['role'] === 'mahasiswa' && user()['id'] != $r['user_id'] && $r['status'] === 'terverifikasi'): ?>
                <a class="btn" href="claim_create.php?report_id=<?= (int) $r['id'] ?>">
                    <?= $r['jenis'] === 'hilang' ? 'Saya Menemukan Barang Ini' : 'Ajukan Klaim Barang' ?>
                </a>
            <?php elseif (!user() && $r['status'] === 'terverifikasi'): ?>
                <a class="btn" href="login.php">
                    <?= $r['jenis'] === 'hilang' ? 'Masuk untuk Melaporkan Penemuan' : 'Masuk untuk Mengajukan Klaim' ?>
                </a>
            <?php endif; ?>
            <?php if (user() && user()['id'] == $r['user_id']): ?>
                <div class="detail-note">Ini adalah laporan yang Anda buat.</div>
                <?php if (in_array($r['status'], ['menunggu', 'ditolak'], true)): ?>
                    <a class="btn-outline" href="report_create.php?edit=<?= (int) $r['id'] ?>">Edit Laporan</a>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($myClaim): ?>
                <div class="detail-note">
                    <strong>Status Klaim Anda: <?= e(ucfirst($myClaim['status'])) ?></strong>
                    <?php if (!empty($myClaim['admin_catatan'])): ?>
                        <div style="margin-top:4px;">Catatan Admin: <?= e($myClaim['admin_catatan']) ?></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </aside>
</div>
<?php require 'includes/footer.php'; ?>
