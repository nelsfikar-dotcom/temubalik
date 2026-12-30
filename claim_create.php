<?php
require 'config/database.php';
require 'includes/functions.php';
require_login();
if (user()['role'] !== 'mahasiswa')
    render_error_page(403, 'Akses Dibatasi', 'Hanya akun mahasiswa yang dapat mengajukan klaim atau melaporkan penemuan.', 'admin.php', 'Kembali ke Panel Admin');
$rid = (int) ($_GET['report_id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM reports WHERE id=? AND status='terverifikasi'");
$s->execute([$rid]);
$report = $s->fetch();
if (!$report)
    render_error_page(404, 'Laporan Tidak Tersedia', 'Laporan ini tidak tersedia atau belum berstatus terverifikasi.');
if ($report['user_id'] == user()['id'])
    render_error_page(400, 'Tindakan Tidak Diizinkan', 'Anda tidak dapat mengklaim atau menindaklanjuti laporan yang Anda buat sendiri.', 'report_detail.php?id=' . (int) $report['id'], 'Kembali ke Detail');
$isLostReport = $report['jenis'] === 'hilang';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pesan = trim($_POST['pesan'] ?? '');
    $bukti = trim($_POST['bukti'] ?? '');
    if ($pesan === '')
        $error = $isLostReport ? 'Jelaskan lokasi dan kondisi saat Anda menemukan barang.' : 'Jelaskan alasan Anda mengklaim barang.';
    else {
        $s = $pdo->prepare("SELECT id FROM claims WHERE report_id=? AND user_id=? AND status='menunggu'");
        $s->execute([$rid, user()['id']]);
        if ($s->fetch())
            $error = $isLostReport ? 'Anda sudah mengirim laporan penemuan yang menunggu pemeriksaan untuk barang ini.' : 'Anda sudah memiliki klaim yang menunggu untuk laporan ini.';
        else {
            $s = $pdo->prepare("INSERT INTO claims(report_id,user_id,pesan,bukti_kepemilikan) VALUES(?,?,?,?)");
            $s->execute([$rid, user()['id'], $pesan, $bukti]);
            flash('success', $isLostReport ? 'Laporan penemuan berhasil dikirim dan menunggu pemeriksaan admin.' : 'Klaim berhasil diajukan dan menunggu pemeriksaan admin.');
            redirect('dashboard.php');
        }
    }
}
$pageTitle = $isLostReport ? 'Laporkan Penemuan' : 'Ajukan Klaim';
require 'includes/header.php';
?>
<a class="breadcrumb" href="report_detail.php?id=<?= (int) $report['id'] ?>">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
    Kembali ke detail barang
</a>
<article class="claim-item-card">
    <?php $photoUrl = uploaded_photo_url($report['foto'] ?? null); ?>
    <?php if ($photoUrl): ?>
        <img src="<?= e($photoUrl) ?>" alt="Foto <?= e($report['judul']) ?>">
    <?php else: ?>
        <span class="claim-item-placeholder" aria-hidden="true">&#9633;</span>
    <?php endif; ?>
    <div class="claim-item-details">
        <div><span class="tag <?= $isLostReport ? 'orange' : 'green' ?>"><?= $isLostReport ? 'Barang Hilang' : 'Barang Temuan' ?></span><span class="claim-item-id">Laporan #<?= (int) $report['id'] ?></span></div>
        <h2><?= e($report['judul']) ?></h2>
        <p><?= e($report['lokasi']) ?> &middot; <?= e(format_tanggal($report['tanggal_kejadian'])) ?></p>
    </div>
</article>
<div class="claim-review-note"><strong>Proses Peninjauan Administrator</strong><span><?= $isLostReport ? 'Informasi penemuan Anda akan diperiksa admin untuk mencocokkan dengan pelapor.' : 'Pengajuan klaim akan diperiksa admin. Sertakan kronologi dan ciri kepemilikan yang membantu proses verifikasi.' ?></span></div>
<div class="form-card">
    <div class="form-card-head">
        <h1><?= $isLostReport ? 'Saya Menemukan Barang Ini' : 'Ajukan Klaim Barang' ?></h1>
        <p><?= $isLostReport ? 'Barang hilang yang ditemukan:' : 'Barang yang diklaim:' ?> <strong><?= e($report['judul']) ?></strong></p>
    </div>
    <?php if ($error): ?>
        <div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <div class="form-group">
            <label for="claim-pesan"><?= $isLostReport ? 'Lokasi &amp; kronologi penemuan' : 'Kronologi &amp; pesan untuk admin' ?></label>
            <textarea id="claim-pesan" class="form-control" name="pesan" required placeholder="<?= $isLostReport ? 'Ceritakan kapan dan di mana Anda menemukan barang ini.' : 'Ceritakan kapan dan di mana barang tersebut hilang.' ?>"></textarea>
        </div>
        <div class="form-group">
            <label for="claim-bukti"><?= $isLostReport ? 'Ciri barang &amp; lokasi penyerahan' : 'Bukti kepemilikan / ciri khusus' ?></label>
            <textarea id="claim-bukti" class="form-control" name="bukti" placeholder="<?= $isLostReport ? 'Contoh: kondisi barang saat ditemukan, warna, atau apakah sudah dititipkan ke pos keamanan kampus.' : 'Contoh: isi dompet, nomor seri, stiker khusus, atau ciri yang tidak dicantumkan di laporan.' ?>"></textarea>
            <span class="form-hint"><?= $isLostReport ? 'Detail yang jelas membantu admin menghubungkan Anda dengan pemilik barang.' : 'Semakin detail bukti yang Anda berikan, semakin cepat admin memverifikasi klaim.' ?></span>
        </div>
        <div class="form-actions">
            <button class="btn" type="submit"><?= $isLostReport ? 'Kirim Informasi Penemuan' : 'Kirim Pengajuan Klaim' ?></button>
            <a class="btn-outline" href="report_detail.php?id=<?= (int) $report['id'] ?>">Batal</a>
        </div>
    </form>
</div>
<?php require 'includes/footer.php'; ?>
