<?php
require 'config/database.php';
require 'includes/functions.php';
$pageTitle = 'Temukan Barang';
$where = ["r.status IN ('terverifikasi','diklaim','selesai')"];
$params = [];
$activeJenis = in_array($_GET['jenis'] ?? '', ['hilang', 'ditemukan'], true) ? $_GET['jenis'] : '';
$activeQuery = trim($_GET['q'] ?? '');
$activeCategory = (int) ($_GET['kategori'] ?? 0);
$activeDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['tanggal'] ?? '') ? $_GET['tanggal'] : '';
if ($activeJenis !== '') {
    $where[] = 'r.jenis=?';
    $params[] = $activeJenis;
}
if ($activeCategory > 0) {
    $where[] = 'r.category_id=?';
    $params[] = $activeCategory;
}
if ($activeDate !== '') {
    $where[] = 'r.tanggal_kejadian=?';
    $params[] = $activeDate;
}
if ($activeQuery !== '') {
    $where[] = '(r.judul LIKE ? OR r.deskripsi LIKE ? OR r.lokasi LIKE ?)';
    $q = '%' . $activeQuery . '%';
    array_push($params, $q, $q, $q);
}
$whereSql = implode(' AND ', $where);
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM reports r WHERE {$whereSql}");
$countStmt->execute($params);
$totalReports = (int) $countStmt->fetchColumn();
$perPage = 9;
$totalPages = max(1, (int) ceil($totalReports / $perPage));
$page = min($totalPages, max(1, (int) ($_GET['page'] ?? 1)));
$offset = ($page - 1) * $perPage;
$sql = "SELECT r.*,c.nama_kategori,u.nama AS pelapor FROM reports r JOIN categories c ON c.id=r.category_id JOIN users u ON u.id=r.user_id WHERE {$whereSql} ORDER BY r.created_at DESC LIMIT " . (int) $perPage . " OFFSET " . (int) $offset;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$categories = $pdo->query("SELECT id, nama_kategori FROM categories ORDER BY nama_kategori")->fetchAll();
$hasFilters = $activeJenis !== '' || $activeQuery !== '' || $activeCategory > 0 || $activeDate !== '';
$buildFilterUrl = function (array $overrides = []) use ($activeJenis, $activeQuery, $activeCategory, $activeDate) {
    $q = array_filter([
        'jenis' => $overrides['jenis'] ?? $activeJenis,
        'kategori' => $overrides['kategori'] ?? ($activeCategory ?: ''),
        'tanggal' => $overrides['tanggal'] ?? $activeDate,
        'q' => $overrides['q'] ?? $activeQuery,
        'page' => $overrides['page'] ?? '',
    ], fn($v) => $v !== '' && $v !== 0 && $v !== null);
    return 'index.php' . ($q ? '?' . http_build_query($q) : '') . '#laporan';
};

$statsRow = $pdo->query("SELECT
    SUM(status IN ('terverifikasi','diklaim','selesai')) AS total_publik,
    SUM(jenis='ditemukan' AND status='terverifikasi') AS siap_klaim,
    SUM(status IN ('diklaim','selesai')) AS sudah_kembali
    FROM reports")->fetch();

require 'includes/header.php';
?>
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">
            <span class="eyebrow-dot" aria-hidden="true"></span>
            Layanan Informasi Kampus
        </span>
        <h1>Barang Hilang? Mari <span>Temukan Kembali.</span></h1>
        <p>Telusuri laporan terbaru di lingkungan kampus atau buat laporan terverifikasi agar pemiliknya bisa segera menghubungi Anda.</p>
        <div class="hero-actions">
            <a class="btn-light" href="<?= user() ? 'report_create.php' : 'login.php' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Laporkan Barang
            </a>
            <a class="btn-ghost-light" href="#laporan">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                Cari Barang
            </a>
        </div>
        <ul class="hero-trust" aria-label="Keunggulan layanan">
            <li>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Verifikasi Admin Kampus</span>
            </li>
            <li>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Klaim Berbasis Bukti</span>
            </li>
            <li>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                <span>Gratis Civitas Akademika</span>
            </li>
        </ul>
    </div>
    <div class="hero-visual">
        <img src="assets/hero-campus.jpg" alt="Ilustrasi layanan TemuBalik dengan laptop, tumbler, kunci, dan kartu mahasiswa">
        <div class="hero-visual-bar">
            <span class="hero-status-pill">
                <span class="hero-status-dot" aria-hidden="true"></span>
                <?= (int) ($statsRow['siap_klaim'] ?? 0) ?> barang temuan siap diklaim
            </span>
            <a href="#laporan">Jelajahi &rarr;</a>
        </div>
    </div>
</section>

<section class="public-stats" aria-label="Ringkasan laporan TemuBalik">
    <article class="public-stat"><span>Total Laporan</span><strong><?= (int) ($statsRow['total_publik'] ?? 0) ?></strong><small>Terdata di TemuBalik</small></article>
    <article class="public-stat"><span>Barang Ditemukan</span><strong><?= (int) ($statsRow['siap_klaim'] ?? 0) ?></strong><small>Siap diajukan klaim</small></article>
    <article class="public-stat"><span>Berhasil Dikembalikan</span><strong><?= (int) ($statsRow['sudah_kembali'] ?? 0) ?></strong><small>Klaim disetujui</small></article>
</section>

<div class="section-head" id="laporan">
    <div><h2><?= $hasFilters ? 'Daftar Barang Hilang &amp; Temuan' : 'Laporan Terbaru' ?></h2><p class="section-subtitle">Telusuri barang yang baru dilaporkan di lingkungan kampus.</p></div>
    <span class="count-pill"><?= $totalReports ?> laporan</span>
</div>

<div class="filter-toolbar">
    <div class="filter-tabs" role="navigation" aria-label="Filter jenis laporan">
        <a class="filter-tab <?= $activeJenis === '' ? 'active' : '' ?>" href="<?= e($buildFilterUrl(['jenis' => '', 'page' => ''])) ?>">Semua Laporan</a>
        <a class="filter-tab <?= $activeJenis === 'hilang' ? 'active' : '' ?>" href="<?= e($buildFilterUrl(['jenis' => 'hilang', 'page' => ''])) ?>">Barang Hilang</a>
        <a class="filter-tab <?= $activeJenis === 'ditemukan' ? 'active' : '' ?>" href="<?= e($buildFilterUrl(['jenis' => 'ditemukan', 'page' => ''])) ?>">Barang Ditemukan</a>
        <?php if ($hasFilters): ?>
            <a class="filter-tab" href="index.php#laporan" style="color:var(--red-fg);border-color:var(--red-bd);background:var(--red-bg);">Reset Filter</a>
        <?php endif; ?>
    </div>
    <form class="searchbar searchbar-extended" method="get" action="index.php#laporan">
        <label class="search-input">
            <span class="sr-only">Cari barang atau lokasi</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input class="form-control" name="q" placeholder="Cari nama barang, ciri, atau lokasi..." value="<?= e($activeQuery) ?>">
        </label>
        <select class="form-control" name="kategori" aria-label="Kategori barang">
            <option value="">Semua kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= (int) $cat['id'] ?>" <?= $activeCategory === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="form-control" name="jenis" aria-label="Jenis laporan">
            <option value="">Semua jenis</option>
            <option value="hilang" <?= $activeJenis === 'hilang' ? 'selected' : '' ?>>Barang hilang</option>
            <option value="ditemukan" <?= $activeJenis === 'ditemukan' ? 'selected' : '' ?>>Barang ditemukan</option>
        </select>
        <input class="form-control" type="date" name="tanggal" value="<?= e($activeDate) ?>" aria-label="Tanggal kejadian">
        <button class="btn" type="submit">Cari</button>
    </form>
</div>

<div class="grid">
    <?php foreach ($reports as $r): ?>
        <?php $repInitial = strtoupper(substr(trim($r['pelapor']), 0, 1)) ?: 'U'; ?>
        <?php $photoUrl = uploaded_photo_url($r['foto']); ?>
        <article class="card report-card">
            <div class="report-media">
                <?php if ($photoUrl): ?>
                    <img src="<?= e($photoUrl) ?>" alt="Foto <?= e($r['judul']) ?>">
                <?php else: ?>
                    <div class="report-placeholder">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg>
                        <span>Tanpa foto</span>
                    </div>
                <?php endif; ?>
                <div class="media-badges">
                    <span class="tag <?= $r['jenis'] === 'ditemukan' ? 'green' : 'orange' ?>"><?= $r['jenis'] === 'hilang' ? 'Hilang' : 'Ditemukan' ?></span>
                    <?php if ($r['status'] !== 'terverifikasi'): ?>
                        <span class="badge <?= status_badge_class($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="report-body">
                <span class="report-cat"><?= e($r['nama_kategori']) ?></span>
                <h3><?= e($r['judul']) ?></h3>
                <p class="report-excerpt"><?= e($r['deskripsi']) ?></p>
                <div class="report-meta">
                    <span class="meta-row">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <?= e($r['lokasi']) ?>
                    </span>
                    <span class="meta-row">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        <?= e(format_tanggal($r['tanggal_kejadian'])) ?>
                    </span>
                </div>
                <div class="report-footer">
                    <span class="reporter-chip" title="Pelapor: <?= e($r['pelapor']) ?>">
                        <span class="avatar-dot"><?= e($repInitial) ?></span>
                        <span><?= e($r['pelapor']) ?></span>
                    </span>
                    <a class="btn-secondary" href="report_detail.php?id=<?= (int) $r['id'] ?>">Detail &rarr;</a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$reports): ?>
        <div class="empty-state">
            <div class="empty-icon">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            </div>
            <strong>Belum ada laporan yang cocok</strong>
            <p>Coba ubah kata kunci pencarian, pilih semua jenis laporan, atau buat laporan baru.</p>
            <?php if ($hasFilters): ?>
                <a class="btn-outline btn-sm" href="index.php#laporan">Reset Filter</a>
            <?php else: ?>
                <a class="btn btn-sm" href="<?= user() ? 'report_create.php' : 'login.php' ?>">+ Buat Laporan</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php if ($totalPages > 1): ?>
    <nav class="pagination" aria-label="Navigasi halaman laporan">
        <?php if ($page > 1): ?>
            <a class="page-link" href="<?= e($buildFilterUrl(['page' => $page - 1])) ?>">&larr; Sebelumnya</a>
        <?php endif; ?>
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
            <a class="page-link <?= $p === $page ? 'active' : '' ?>" href="<?= e($buildFilterUrl(['page' => $p])) ?>"><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
            <a class="page-link" href="<?= e($buildFilterUrl(['page' => $page + 1])) ?>">Berikutnya &rarr;</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<section class="how-it-works" aria-labelledby="how-title">
    <div class="section-head"><div><h2 id="how-title">Cara Kerja TemuBalik</h2><p class="section-subtitle">Langkah terstruktur untuk membantu barang kembali ke pemiliknya.</p></div></div>
    <div class="how-grid">
        <article><span>01</span><h3>Buat Laporan</h3><p>Tambahkan informasi barang, ciri-ciri, dan lokasi kejadian.</p></article>
        <article><span>02</span><h3>Cari Barang</h3><p>Telusuri laporan berdasarkan kata kunci atau jenis barang.</p></article>
        <article><span>03</span><h3>Ajukan Klaim</h3><p>Sertakan kronologi dan bukti kepemilikan untuk ditinjau admin.</p></article>
        <article><span>04</span><h3>Barang Kembali</h3><p>Ikuti keputusan admin untuk proses pengambilan barang.</p></article>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
