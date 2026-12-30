<?php
require 'config/database.php';
require 'includes/functions.php';
require_admin();
$adminSection = in_array($_GET['bagian'] ?? '', ['laporan', 'klaim', 'kategori', 'pengguna'], true) ? $_GET['bagian'] : 'dashboard';
$pageTitles = [
    'dashboard' => 'Dashboard Admin',
    'laporan' => 'Kelola Laporan',
    'klaim' => 'Kelola Klaim',
    'kategori' => 'Kelola Kategori',
    'pengguna' => 'Data Pengguna',
];
$pageTitle = $pageTitles[$adminSection] ?? 'Dashboard Admin';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'report') {
        $id = (int) $_POST['id'];
        $status = $_POST['status'] ?? '';
        if (in_array($status, ['terverifikasi', 'ditolak'], true)) {
            $s = $pdo->prepare("UPDATE reports SET status=? WHERE id=? AND status='menunggu'");
            $s->execute([$status, $id]);
            flash('success', 'Status laporan diperbarui.');
        } elseif ($status === 'selesai') {
            $s = $pdo->prepare("UPDATE reports SET status='selesai' WHERE id=? AND status='diklaim'");
            $s->execute([$id]);
            flash('success', 'Laporan ditandai selesai (barang telah diserahkan).');
        }
    } elseif ($action === 'claim') {
        $id = (int) $_POST['id'];
        $status = $_POST['status'] ?? '';
        $note = trim($_POST['catatan'] ?? '');
        if (in_array($status, ['disetujui', 'ditolak'], true)) {
            $pdo->beginTransaction();
            try {
                $s = $pdo->prepare("SELECT * FROM claims WHERE id=? FOR UPDATE");
                $s->execute([$id]);
                $cl = $s->fetch();
                if ($cl && $cl['status'] === 'menunggu') {
                    $s = $pdo->prepare("UPDATE claims SET status=? WHERE id=?");
                    $s->execute([$status, $id]);
                    $s = $pdo->prepare("INSERT INTO claim_updates(claim_id,admin_id,status,catatan) VALUES(?,?,?,?)");
                    $s->execute([$id, user()['id'], $status, $note]);
                    if ($status === 'disetujui') {
                        $s = $pdo->prepare("UPDATE reports SET status='diklaim' WHERE id=?");
                        $s->execute([$cl['report_id']]);
                    }
                }
                $pdo->commit();
                flash('success', 'Keputusan klaim disimpan.');
            } catch (Throwable $e) {
                $pdo->rollBack();
                flash('error', 'Gagal memproses klaim.');
            }
        }
    } elseif ($action === 'category_add') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        if ($nama === '') {
            flash('error', 'Nama kategori wajib diisi.');
        } else {
            try {
                $pdo->prepare("INSERT INTO categories(nama_kategori) VALUES(?)")->execute([$nama]);
                flash('success', 'Kategori berhasil ditambahkan.');
            } catch (PDOException $e) {
                flash('error', 'Nama kategori sudah ada.');
            }
        }
    } elseif ($action === 'category_edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $nama = trim($_POST['nama_kategori'] ?? '');
        if ($id <= 0 || $nama === '') {
            flash('error', 'Nama kategori wajib diisi.');
        } else {
            try {
                $pdo->prepare("UPDATE categories SET nama_kategori=? WHERE id=?")->execute([$nama, $id]);
                flash('success', 'Kategori berhasil diperbarui.');
            } catch (PDOException $e) {
                flash('error', 'Nama kategori sudah digunakan.');
            }
        }
    } elseif ($action === 'category_delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $used = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE category_id=?");
        $used->execute([$id]);
        if ((int) $used->fetchColumn() > 0) {
            flash('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh laporan.');
        } else {
            $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
            flash('success', 'Kategori berhasil dihapus.');
        }
    }
    redirect('admin.php' . ($adminSection !== 'dashboard' ? '?bagian=' . $adminSection : ''));
}
$counts = ['total' => (int) $pdo->query('SELECT COUNT(*) FROM reports')->fetchColumn()];
foreach (['menunggu', 'terverifikasi', 'ditolak'] as $st) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE status=?");
    $s->execute([$st]);
    $counts[$st] = $s->fetchColumn();
}
$s = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE status='disetujui'");
$s->execute();
$counts['klaim_berhasil'] = $s->fetchColumn();
$dashSummary = [];
$recentActivities = [];
if ($adminSection === 'dashboard') {
    $sumRow = $pdo->query("SELECT
        SUM(status IN ('terverifikasi','diklaim','selesai')) AS aktif,
        SUM(jenis='ditemukan') AS temuan,
        SUM(jenis='hilang') AS hilang
        FROM reports")->fetch();
    $pendingClaimsCount = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE status='menunggu'")->fetchColumn();
    $totR = (int) $counts['total'];
    $dashSummary = [
        'aktif' => (int) ($sumRow['aktif'] ?? 0),
        'ditolak' => (int) $counts['ditolak'],
        'menunggu' => (int) $counts['menunggu'],
        'aktif_pct' => $totR > 0 ? round(((int) ($sumRow['aktif'] ?? 0)) / $totR * 100, 1) : 0,
        'ditolak_pct' => $totR > 0 ? round(((int) $counts['ditolak']) / $totR * 100, 1) : 0,
        'menunggu_pct' => $totR > 0 ? round(((int) $counts['menunggu']) / $totR * 100, 1) : 0,
        'temuan_pct' => $totR > 0 ? round(((int) ($sumRow['temuan'] ?? 0)) / $totR * 100) : 0,
        'hilang_pct' => $totR > 0 ? round(((int) ($sumRow['hilang'] ?? 0)) / $totR * 100) : 0,
        'klaim_menunggu' => $pendingClaimsCount,
        'klaim_disetujui' => (int) $counts['klaim_berhasil'],
    ];
    $recentActivities = $pdo->query("
        (SELECT 'laporan' AS tipe, r.judul AS title, u.nama AS actor, r.status, r.created_at AS waktu, r.id AS ref_id
         FROM reports r JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC LIMIT 3)
        UNION ALL
        (SELECT 'klaim' AS tipe, r.judul AS title, u.nama AS actor, cl.status, cl.created_at AS waktu, r.id AS ref_id
         FROM claims cl JOIN reports r ON r.id=cl.report_id JOIN users u ON u.id=cl.user_id ORDER BY cl.created_at DESC LIMIT 3)
        ORDER BY waktu DESC LIMIT 5
    ")->fetchAll();
}
$statIconMap = [
    'total' => 'brand',
    'menunggu' => 'amber',
    'terverifikasi' => 'green',
    'ditolak' => 'red',
    'klaim_berhasil' => 'blue',
];
$statLabels = [
    'total' => 'Total Laporan',
    'menunggu' => 'Menunggu Verifikasi',
    'terverifikasi' => 'Terverifikasi',
    'ditolak' => 'Ditolak',
    'klaim_berhasil' => 'Klaim Berhasil',
];
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = $adminSection === 'dashboard' ? 8 : 12;
$offset = ($page - 1) * $perPage;
$totalReportsList = (int) $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
$totalClaimsList = (int) $pdo->query("SELECT COUNT(*) FROM claims")->fetchColumn();
$reportPages = max(1, (int) ceil($totalReportsList / $perPage));
$claimPages = max(1, (int) ceil($totalClaimsList / $perPage));
$repOffset = $adminSection === 'laporan' ? min($offset, ($reportPages - 1) * $perPage) : 0;
$clOffset = $adminSection === 'klaim' ? min($offset, ($claimPages - 1) * $perPage) : 0;
$reports = $pdo->query("SELECT r.*,u.nama AS pelapor,c.nama_kategori FROM reports r JOIN users u ON u.id=r.user_id JOIN categories c ON c.id=r.category_id ORDER BY r.created_at DESC LIMIT " . (int) $perPage . " OFFSET " . (int) $repOffset)->fetchAll();
$claims = $pdo->query("SELECT cl.*,r.judul,u.nama AS pemohon FROM claims cl JOIN reports r ON r.id=cl.report_id JOIN users u ON u.id=cl.user_id ORDER BY cl.created_at DESC LIMIT " . (int) $perPage . " OFFSET " . (int) $clOffset)->fetchAll();
$categoriesList = $adminSection === 'kategori'
    ? $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM reports r WHERE r.category_id=c.id) AS total_laporan FROM categories c ORDER BY c.nama_kategori")->fetchAll()
    : [];
$usersList = [];
$totalUsersList = 0;
$userPages = 1;
$userQuery = trim($_GET['q'] ?? '');
if ($adminSection === 'pengguna') {
    $uWhere = '';
    $uParams = [];
    if ($userQuery !== '') {
        $uWhere = 'WHERE (u.nama LIKE ? OR u.nim LIKE ? OR u.email LIKE ?)';
        $uq = '%' . $userQuery . '%';
        $uParams = [$uq, $uq, $uq];
    }
    $uCountStmt = $pdo->prepare("SELECT COUNT(*) FROM users u {$uWhere}");
    $uCountStmt->execute($uParams);
    $totalUsersList = (int) $uCountStmt->fetchColumn();
    $userPages = max(1, (int) ceil($totalUsersList / $perPage));
    $uOffset = min($offset, ($userPages - 1) * $perPage);
    $uStmt = $pdo->prepare("SELECT u.id, u.nama, u.nim, u.email, u.role, u.created_at,
        (SELECT COUNT(*) FROM reports r WHERE r.user_id=u.id) AS total_laporan,
        (SELECT COUNT(*) FROM claims cl WHERE cl.user_id=u.id) AS total_klaim
        FROM users u {$uWhere} ORDER BY u.created_at DESC LIMIT " . (int) $perPage . " OFFSET " . (int) $uOffset);
    $uStmt->execute($uParams);
    $usersList = $uStmt->fetchAll();
}
require 'includes/header.php';
?>
<?php if ($adminSection === 'dashboard'): ?>
<div class="mb-6 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-navy m-0">Panel Admin</h1>
        <p class="text-sm text-muted mt-1 mb-0">Verifikasi laporan masuk dan tinjau pengajuan klaim barang.</p>
    </div>
    <div class="mt-3 sm:mt-0 flex items-center gap-2">
        <a href="admin.php?bagian=laporan" class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-ink hover:bg-slate-50 transition-colors">Kelola Laporan</a>
        <a href="admin.php?bagian=klaim" class="inline-flex items-center justify-center rounded-lg bg-navy px-3.5 py-2 text-xs font-semibold text-white hover:bg-slate-800 transition-colors">Tinjau Klaim</a>
    </div>
</div>

<?php
$statSubtitles = [
    'total' => 'Semua laporan masuk',
    'menunggu' => 'Perlu verifikasi admin',
    'terverifikasi' => 'Tayang di halaman publik',
    'ditolak' => 'Tidak memenuhi syarat',
    'klaim_berhasil' => 'Barang telah disetujui',
];
$statIconBg = [
    'total' => 'bg-slate-100 text-navy',
    'menunggu' => 'bg-amber-50 text-amber-600',
    'terverifikasi' => 'bg-emerald-50 text-emerald-600',
    'ditolak' => 'bg-rose-50 text-rose-600',
    'klaim_berhasil' => 'bg-blue-50 text-royal',
];
?>
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5 mb-6">
    <?php foreach ($counts as $k => $v): ?>
        <div class="rounded-xl border border-slate-200/90 bg-white p-5 flex flex-col justify-between gap-3">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-muted"><?= e($statLabels[$k] ?? $k) ?></span>
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg <?= $statIconBg[$k] ?? 'bg-slate-100 text-navy' ?>" aria-hidden="true">
                    <?php if ($k === 'total'): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M8 2v4M16 2v4M3 10h18"/></svg>
                    <?php elseif ($k === 'menunggu'): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <?php elseif ($k === 'terverifikasi'): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <?php elseif ($k === 'ditolak'): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <?php else: ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                    <?php endif; ?>
                </span>
            </div>
            <div>
                <div class="text-2xl font-bold tracking-tight text-navy tabular-nums"><?= (int) $v ?></div>
                <p class="text-xs text-muted mt-1 mb-0"><?= e($statSubtitles[$k] ?? '') ?></p>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-2 mb-8">
    <section class="rounded-xl border border-slate-200/90 bg-white p-5">
        <div class="flex items-center justify-between gap-2 mb-4">
            <h2 class="text-base font-semibold text-navy m-0">Distribusi Status Laporan</h2>
            <a href="admin.php?bagian=laporan" class="text-xs font-semibold text-royal hover:underline">Kelola Laporan</a>
        </div>
        <div class="space-y-4">
            <div>
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="text-muted font-medium">Terverifikasi (Selesai &amp; Aktif)</span>
                    <strong class="text-ink tabular-nums"><?= $dashSummary['aktif_pct'] ?>% (<?= $dashSummary['aktif'] ?>)</strong>
                </div>
                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-emerald-600" style="width:<?= $dashSummary['aktif_pct'] ?>%"></div></div>
            </div>
            <div>
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="text-muted font-medium">Ditolak / Duplikat</span>
                    <strong class="text-ink tabular-nums"><?= $dashSummary['ditolak_pct'] ?>% (<?= $dashSummary['ditolak'] ?>)</strong>
                </div>
                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-rose-600" style="width:<?= $dashSummary['ditolak_pct'] ?>%"></div></div>
            </div>
            <div>
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="text-muted font-medium">Menunggu Verifikasi</span>
                    <strong class="text-ink tabular-nums"><?= $dashSummary['menunggu_pct'] ?>% (<?= $dashSummary['menunggu'] ?>)</strong>
                </div>
                <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-amber-500" style="width:<?= $dashSummary['menunggu_pct'] ?>%"></div></div>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-5 pt-4 border-t border-slate-100">
            <div class="rounded-lg bg-slate-50 px-3.5 py-2.5">
                <span class="block text-[11px] font-medium text-muted">Ringkasan Laporan</span>
                <strong class="text-xs font-semibold text-ink tabular-nums"><?= $dashSummary['temuan_pct'] ?>% Temuan &bull; <?= $dashSummary['hilang_pct'] ?>% Hilang</strong>
            </div>
            <div class="rounded-lg bg-slate-50 px-3.5 py-2.5">
                <span class="block text-[11px] font-medium text-muted">Ringkasan Klaim</span>
                <strong class="text-xs font-semibold text-ink tabular-nums"><?= $dashSummary['klaim_menunggu'] ?> Menunggu &bull; <?= $dashSummary['klaim_disetujui'] ?> Disetujui</strong>
            </div>
        </div>
    </section>

    <section class="rounded-xl border border-slate-200/90 bg-white p-5">
        <div class="flex items-center justify-between gap-2 mb-4">
            <h2 class="text-base font-semibold text-navy m-0">Aktivitas Terbaru</h2>
            <a href="admin.php?bagian=klaim" class="text-xs font-semibold text-royal hover:underline">Lihat Klaim</a>
        </div>
        <ul class="divide-y divide-slate-100 list-none p-0 m-0">
            <?php foreach ($recentActivities as $act): ?>
                <?php
                $dotBg = $act['status'] === 'menunggu' ? 'bg-amber-500' : ($act['status'] === 'ditolak' ? 'bg-rose-600' : ($act['status'] === 'diklaim' ? 'bg-royal' : 'bg-emerald-600'));
                $prefix = $act['tipe'] === 'klaim' ? 'Pengajuan klaim:' : 'Laporan:';
                ?>
                <li class="py-3 first:pt-0 last:pb-0 flex items-start gap-3">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full <?= $dotBg ?>" aria-hidden="true"></span>
                    <div class="min-w-0 flex-1">
                        <a href="report_detail.php?id=<?= (int) $act['ref_id'] ?>" class="block text-sm font-medium text-ink hover:text-royal truncate"><?= $prefix ?> <?= e($act['title']) ?></a>
                        <small class="block text-xs text-muted mt-0.5">Oleh <?= e($act['actor']) ?> &bull; <?= e(ucfirst($act['status'])) ?> &bull; <?= e(format_tanggal($act['waktu'])) ?></small>
                    </div>
                </li>
            <?php endforeach; ?>
            <?php if (!$recentActivities): ?>
                <li class="py-6 text-center text-sm text-muted">Belum ada aktivitas terbaru.</li>
            <?php endif; ?>
        </ul>
    </section>
</div>
<?php endif; ?>

<?php if ($adminSection === 'dashboard' || $adminSection === 'laporan'): ?>
<div class="mb-8" id="laporan">
    <div class="flex items-center justify-between gap-3 mb-3">
        <h2 class="text-base font-semibold text-navy m-0"><?= $adminSection === 'laporan' ? 'Kelola Laporan Barang' : 'Verifikasi Laporan' ?></h2>
        <span class="inline-flex items-center rounded-md bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700 tabular-nums"><?= $totalReportsList ?> total</span>
    </div>
    <div class="rounded-xl border border-slate-200/90 bg-white overflow-x-auto">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b border-slate-200/80 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <th class="px-4 py-3">Barang</th>
                    <th class="px-4 py-3">Pelapor</th>
                    <th class="px-4 py-3">Jenis</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($reports as $r): ?>
                    <tr class="hover:bg-slate-50/60 transition-colors">
                        <td class="px-4 py-3.5">
                            <a href="report_detail.php?id=<?= (int) $r['id'] ?>" class="font-semibold text-ink hover:text-royal"><?= e($r['judul']) ?></a>
                            <div class="text-xs text-muted mt-0.5"><?= e($r['nama_kategori']) ?> &middot; <?= e($r['lokasi']) ?></div>
                        </td>
                        <td class="px-4 py-3.5 text-ink"><?= e($r['pelapor']) ?></td>
                        <td class="px-4 py-3.5"><span class="tag <?= $r['jenis'] === 'ditemukan' ? 'green' : 'orange' ?>"><?= $r['jenis'] === 'hilang' ? 'Hilang' : 'Ditemukan' ?></span></td>
                        <td class="px-4 py-3.5"><span class="badge <?= status_badge_class($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
                        <td class="px-4 py-3.5">
                            <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                <a class="btn-secondary" href="report_detail.php?id=<?= (int) $r['id'] ?>">Detail</a>
                                <?php if ($r['status'] === 'menunggu'): ?>
                                    <form method="post" class="inline-flex items-center gap-1.5">
                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="report">
                                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                        <button class="btn btn-sm" name="status" value="terverifikasi">Verifikasi</button>
                                        <button class="btn-danger" name="status" value="ditolak">Tolak</button>
                                    </form>
                                <?php elseif ($r['status'] === 'diklaim'): ?>
                                    <form method="post" class="inline-flex items-center gap-1.5">
                                        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                        <input type="hidden" name="action" value="report">
                                        <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                        <button class="btn btn-sm" name="status" value="selesai">Tandai Selesai</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$reports): ?>
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-sm text-muted">Belum ada laporan masuk.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if ($adminSection === 'laporan' && $reportPages > 1): ?>
    <nav class="pagination" aria-label="Navigasi halaman laporan">
        <?php for ($p = 1; $p <= $reportPages; $p++): ?>
            <a class="page-link <?= $p === min($page, $reportPages) ? 'active' : '' ?>" href="admin.php?bagian=laporan&page=<?= $p ?>"><?= $p ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>

<?php if ($adminSection === 'dashboard' || $adminSection === 'klaim'): ?>
<div class="section-head" id="klaim">
    <h2><?= $adminSection === 'klaim' ? 'Kelola Pengajuan Klaim' : 'Pengajuan Klaim' ?></h2>
    <span class="count-pill"><?= $totalClaimsList ?> total</span>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Barang</th>
                <th>Pemohon</th>
                <th>Pesan &amp; Bukti</th>
                <th>Status</th>
                <th>Keputusan</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($claims as $cl): ?>
                <tr>
                    <td><strong><?= e($cl['judul']) ?></strong></td>
                    <td><?= e($cl['pemohon']) ?></td>
                    <td>
                        <?= e($cl['pesan']) ?>
                        <?php if ($cl['bukti_kepemilikan']): ?>
                            <br><small class="muted">Bukti: <?= e($cl['bukti_kepemilikan']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge <?= status_badge_class($cl['status']) ?>"><?= e(ucfirst($cl['status'])) ?></span></td>
                    <td>
                        <?php if ($cl['status'] === 'menunggu'): ?>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="claim">
                                <input type="hidden" name="id" value="<?= (int) $cl['id'] ?>">
                                <input class="form-control" name="catatan" placeholder="Catatan admin" style="margin-bottom:6px;min-height:36px;">
                                <div class="inline-actions">
                                    <button class="btn btn-sm" name="status" value="disetujui">Setujui</button>
                                    <button class="btn-danger" name="status" value="ditolak">Tolak</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <span class="muted">&mdash;</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$claims): ?>
                <tr>
                    <td colspan="5" class="muted" style="text-align:center;padding:24px;">Belum ada pengajuan klaim.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if ($adminSection === 'klaim' && $claimPages > 1): ?>
    <nav class="pagination" aria-label="Navigasi halaman klaim">
        <?php for ($p = 1; $p <= $claimPages; $p++): ?>
            <a class="page-link <?= $p === min($page, $claimPages) ? 'active' : '' ?>" href="admin.php?bagian=klaim&page=<?= $p ?>"><?= $p ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>

<?php if ($adminSection === 'kategori'): ?>
<div class="section-head" id="kategori">
    <div>
        <h2>Kelola Kategori Barang</h2>
        <p class="section-subtitle">Tambah, ubah, atau hapus kategori yang tersedia pada formulir laporan.</p>
    </div>
    <span class="count-pill"><?= count($categoriesList) ?> kategori</span>
</div>
<div class="card" style="padding:20px;margin-bottom:20px;">
    <form method="post" class="inline-actions" style="flex-wrap:wrap;gap:10px;">
        <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
        <input type="hidden" name="action" value="category_add">
        <input class="form-control" name="nama_kategori" maxlength="80" required placeholder="Nama kategori baru (mis. Alat Tulis)" style="flex:1;min-width:220px;">
        <button class="btn" type="submit">+ Tambah Kategori</button>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nama Kategori</th>
                <th>Jumlah Laporan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categoriesList as $cat): ?>
                <tr>
                    <td>
                        <form method="post" class="inline-actions">
                            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                            <input type="hidden" name="action" value="category_edit">
                            <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                            <input class="form-control" name="nama_kategori" maxlength="80" required value="<?= e($cat['nama_kategori']) ?>" style="min-height:36px;max-width:280px;">
                            <button class="btn-secondary" type="submit">Simpan</button>
                        </form>
                    </td>
                    <td><?= (int) $cat['total_laporan'] ?> laporan</td>
                    <td>
                        <?php if ((int) $cat['total_laporan'] === 0): ?>
                            <form method="post" onsubmit="return confirm('Hapus kategori ini?');">
                                <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
                                <input type="hidden" name="action" value="category_delete">
                                <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                <button class="btn-danger" type="submit">Hapus</button>
                            </form>
                        <?php else: ?>
                            <span class="muted">Sedang dipakai</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<?php if ($adminSection === 'pengguna'): ?>
<div class="section-head" id="pengguna">
    <div>
        <h2>Data Pengguna Terdaftar</h2>
        <p class="section-subtitle">Daftar akun mahasiswa dan administrator TemuBalik.</p>
    </div>
    <span class="count-pill"><?= $totalUsersList ?> pengguna</span>
</div>
<div class="filter-toolbar" style="margin-bottom:18px;">
    <form class="searchbar" method="get" action="admin.php" style="display:flex;gap:10px;width:100%;">
        <input type="hidden" name="bagian" value="pengguna">
        <input class="form-control" name="q" placeholder="Cari nama, NIM, atau email..." value="<?= e($userQuery) ?>" style="flex:1;">
        <button class="btn" type="submit">Cari</button>
        <?php if ($userQuery !== ''): ?>
            <a class="btn-outline" href="admin.php?bagian=pengguna">Reset</a>
        <?php endif; ?>
    </form>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Nama &amp; Email</th>
                <th>NIM</th>
                <th>Peran</th>
                <th>Aktivitas</th>
                <th>Terdaftar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usersList as $u): ?>
                <tr>
                    <td>
                        <strong><?= e($u['nama']) ?></strong><br>
                        <small class="muted"><?= e($u['email']) ?></small>
                    </td>
                    <td><?= $u['nim'] ? e($u['nim']) : '<span class="muted">&mdash;</span>' ?></td>
                    <td><span class="badge <?= $u['role'] === 'admin' ? 'badge-blue' : 'badge-green' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                    <td><?= (int) $u['total_laporan'] ?> laporan &middot; <?= (int) $u['total_klaim'] ?> klaim</td>
                    <td class="muted"><?= e(format_tanggal($u['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$usersList): ?>
                <tr>
                    <td colspan="5" class="muted" style="text-align:center;padding:24px;">Tidak ada pengguna yang cocok.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php if ($userPages > 1): ?>
    <nav class="pagination" aria-label="Navigasi halaman pengguna">
        <?php for ($p = 1; $p <= $userPages; $p++): ?>
            <a class="page-link <?= $p === min($page, $userPages) ? 'active' : '' ?>" href="admin.php?bagian=pengguna&page=<?= $p ?><?= $userQuery !== '' ? '&q=' . urlencode($userQuery) : '' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
