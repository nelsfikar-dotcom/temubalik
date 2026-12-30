<?php
require 'config/database.php';
require 'includes/functions.php';
require_login();
$pageTitle = 'Dashboard';
$me = user();
if ($me['role'] === 'admin')
    redirect('admin.php');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_report') {
    verify_csrf();
    $delId = (int) ($_POST['id'] ?? 0);
    $s = $pdo->prepare("SELECT id, foto, status FROM reports WHERE id=? AND user_id=?");
    $s->execute([$delId, $me['id']]);
    $target = $s->fetch();
    if ($target && in_array($target['status'], ['menunggu', 'ditolak'], true)) {
        $pdo->prepare("DELETE FROM reports WHERE id=? AND user_id=?")->execute([$delId, $me['id']]);
        delete_uploaded_photo($target['foto']);
        flash('success', 'Laporan berhasil dihapus.');
    } else {
        flash('error', 'Laporan tidak ditemukan atau tidak dapat dihapus.');
    }
    redirect('dashboard.php');
}
$s = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE user_id=?");
$s->execute([$me['id']]);
$myReports = $s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE user_id=? AND status='menunggu'");
$s->execute([$me['id']]);
$myPendingReports = $s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE user_id=? AND status='menunggu'");
$s->execute([$me['id']]);
$myActiveClaims = $s->fetchColumn();
$s = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE user_id=? AND status IN ('diklaim','selesai')");
$s->execute([$me['id']]);
$myReturnedReports = $s->fetchColumn();
$s = $pdo->prepare("SELECT * FROM reports WHERE user_id=? ORDER BY created_at DESC LIMIT 8");
$s->execute([$me['id']]);
$reports = $s->fetchAll();
$s = $pdo->prepare("SELECT cl.*, r.judul,
    (SELECT cu.catatan FROM claim_updates cu WHERE cu.claim_id=cl.id ORDER BY cu.created_at DESC, cu.id DESC LIMIT 1) AS admin_catatan,
    (SELECT cu.created_at FROM claim_updates cu WHERE cu.claim_id=cl.id ORDER BY cu.created_at DESC, cu.id DESC LIMIT 1) AS admin_catatan_at
    FROM claims cl JOIN reports r ON r.id=cl.report_id WHERE cl.user_id=? ORDER BY cl.created_at DESC LIMIT 8");
$s->execute([$me['id']]);
$claims = $s->fetchAll();
require 'includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Halo, <?= e($me['nama']) ?></h1>
        <p>Ringkasan laporan dan pengajuan klaim TemuBalik Anda.</p>
    </div>
    <a class="btn" href="report_create.php">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
        Buat Laporan
    </a>
</div>

<div class="stats student-dashboard-stats">
    <div class="card stat">
        <div>
            <span class="stat-label">Laporan Saya</span>
            <strong><?= (int) $myReports ?></strong>
        </div>
        <span class="stat-icon brand" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
        </span>
    </div>
    <div class="card stat">
        <div><span class="stat-label">Menunggu Verifikasi</span><strong><?= (int) $myPendingReports ?></strong></div>
        <span class="stat-icon amber" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </span>
    </div>
    <div class="card stat">
        <div><span class="stat-label">Klaim Aktif</span><strong><?= (int) $myActiveClaims ?></strong></div>
        <span class="stat-icon blue" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
        </span>
    </div>
    <div class="card stat">
        <div><span class="stat-label">Berhasil Ditemukan</span><strong><?= (int) $myReturnedReports ?></strong></div>
        <span class="stat-icon green" aria-hidden="true">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </span>
    </div>
</div>

<div class="section-head" id="laporan-saya">
    <h2>Laporan Terbaru Saya</h2>
    <span class="count-pill"><?= count($reports) ?> ditampilkan</span>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Barang</th>
                <th>Jenis</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reports as $r): ?>
                <tr>
                    <td>
                        <strong><?= e($r['judul']) ?></strong><br>
                        <small class="muted"><?= e($r['lokasi']) ?> &middot; <?= e(format_tanggal($r['tanggal_kejadian'])) ?></small>
                    </td>
                    <td><span class="tag <?= $r['jenis'] === 'ditemukan' ? 'green' : 'orange' ?>"><?= $r['jenis'] === 'hilang' ? 'Hilang' : 'Ditemukan' ?></span></td>
                    <td><span class="badge <?= status_badge_class($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                    <td>
                        <div class="inline-actions">
                            <a class="btn-secondary" href="report_detail.php?id=<?= (int) $r['id'] ?>">Detail</a>
                            <?php if (in_array($r['status'], ['menunggu', 'ditolak'], true)): ?>
                                <a class="btn-outline btn-sm" href="report_create.php?edit=<?= (int) $r['id'] ?>">Edit</a>
                                <form method="post" onsubmit="return confirm('Yakin ingin menghapus laporan ini?');">
                                    <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                    <input type="hidden" name="action" value="delete_report">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <button class="btn-danger" type="submit">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reports): ?>
                <tr>
                    <td colspan="4" class="muted" style="text-align:center;padding:28px;">
                        Anda belum membuat laporan apa pun.
                        <div style="margin-top:10px;"><a class="btn btn-sm" href="report_create.php">+ Buat Laporan Pertama</a></div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="section-head" id="klaim-saya">
    <h2>Pengajuan Klaim Saya</h2>
    <span class="count-pill"><?= count($claims) ?> ditampilkan</span>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Barang</th>
                <th>Pesan Klaim</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($claims as $cl): ?>
                <tr>
                    <td><strong><?= e($cl['judul']) ?></strong></td>
                    <td>
                        <?= e($cl['pesan']) ?>
                        <?php if (!empty($cl['admin_catatan'])): ?>
                            <div class="claim-admin-note">
                                <strong>Catatan Admin<?= !empty($cl['admin_catatan_at']) ? ' (' . e(format_tanggal($cl['admin_catatan_at'])) . ')' : '' ?>:</strong>
                                <?= e($cl['admin_catatan']) ?>
                            </div>
                        <?php endif; ?>
                    </td>
                    <td class="muted"><?= e(format_tanggal($cl['created_at'])) ?></td>
                    <td><span class="badge <?= status_badge_class($cl['status']) ?>"><?= e(ucfirst($cl['status'])) ?></span></td>
                    <td><a class="btn-secondary" href="report_detail.php?id=<?= (int) $cl['report_id'] ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$claims): ?>
                <tr>
                    <td colspan="5" class="muted" style="text-align:center;padding:28px;">
                        Anda belum mengajukan klaim barang.
                        <div style="margin-top:10px;"><a class="btn-outline btn-sm" href="index.php?jenis=ditemukan#laporan">Jelajahi Barang Temuan</a></div>
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require 'includes/footer.php'; ?>
