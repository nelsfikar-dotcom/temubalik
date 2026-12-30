<?php
$pageTitle = $pageTitle ?? 'TemuBalik';
$me = user();
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$currentJenis = $_GET['jenis'] ?? '';
$initial = $me ? strtoupper(substr(trim($me['nama']), 0, 1)) : '';
$workspacePage = $me && in_array($currentPage, ['dashboard.php', 'admin.php', 'report_create.php', 'profile.php'], true);
$authPage = in_array($currentPage, ['login.php', 'register.php'], true);
$isAdmin = $me && $me['role'] === 'admin';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | TemuBalik</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Instrument+Sans:wght@400;500;600&family=Geist+Mono:wght@500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=<?= (int) filemtime(__DIR__ . '/../assets/style.css') ?>">
<?php if ($currentPage === 'admin.php'): ?>
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  corePlugins: { preflight: false },
  theme: {
    extend: {
      colors: {
        navy: '#14213D',
        royal: '#2563EB',
        canvas: '#F7F9FC',
        ink: '#172033',
        muted: '#687386'
      }
    }
  }
}
</script>
<?php endif; ?>
</head>
<body class="<?= $workspacePage ? 'workspace-page' : ($authPage ? 'auth-page ' . ($currentPage === 'register.php' ? 'auth-register' : 'auth-login') : 'public-page') ?>">
<?php if ($workspacePage): ?>
<div class="workspace-shell">
  <div class="workspace-backdrop" id="workspace-backdrop" onclick="document.body.classList.remove('sidebar-open');"></div>
  <aside class="workspace-sidebar" id="workspace-sidebar" aria-label="Navigasi dashboard">
    <a class="workspace-brand" href="<?= $isAdmin ? 'admin.php' : 'dashboard.php' ?>">
      <span class="brand-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M11 8v6M8 11h6"/></svg>
      </span>
      <span>TemuBalik<small><?= $isAdmin ? 'Panel Admin' : 'Portal Mahasiswa' ?></small></span>
    </a>
    <nav class="workspace-nav">
      <?php if ($isAdmin): ?>
        <a class="<?= $currentPage === 'admin.php' && ($adminSection ?? 'dashboard') === 'dashboard' ? 'active' : '' ?>" href="admin.php">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span>
          <span>Dashboard</span>
        </a>
        <a class="<?= $currentPage === 'admin.php' && ($adminSection ?? '') === 'laporan' ? 'active' : '' ?>" href="admin.php?bagian=laporan">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
          <span>Kelola Laporan</span>
        </a>
        <a class="<?= $currentPage === 'admin.php' && ($adminSection ?? '') === 'kategori' ? 'active' : '' ?>" href="admin.php?bagian=kategori">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg></span>
          <span>Kelola Kategori</span>
        </a>
        <a class="<?= $currentPage === 'admin.php' && ($adminSection ?? '') === 'klaim' ? 'active' : '' ?>" href="admin.php?bagian=klaim">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="m9 15 2 2 4-4"/></svg></span>
          <span>Kelola Klaim</span>
        </a>
        <a class="<?= $currentPage === 'admin.php' && ($adminSection ?? '') === 'pengguna' ? 'active' : '' ?>" href="admin.php?bagian=pengguna">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></span>
          <span>Data Pengguna</span>
        </a>
      <?php else: ?>
        <a class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span>
          <span>Overview</span>
        </a>
        <a class="<?= $currentPage === 'report_create.php' ? 'active' : '' ?>" href="report_create.php">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg></span>
          <span>Buat Laporan</span>
        </a>
        <a href="dashboard.php#laporan-saya">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></span>
          <span>Laporan Saya</span>
        </a>
        <a href="dashboard.php#klaim-saya">
          <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span>
          <span>Klaim Saya</span>
        </a>
      <?php endif; ?>
      <a class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>" href="profile.php">
        <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>
        <span>Profil</span>
      </a>
      <a href="index.php">
        <span class="workspace-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg></span>
        <span>Jelajahi Barang</span>
      </a>
    </nav>
    <div class="workspace-user">
      <span class="avatar-dot"><?= e($initial ?: 'U') ?></span>
      <span class="workspace-user-name"><?= e($me['nama']) ?><small><?= $isAdmin ? 'Administrator' : e($me['email']) ?></small></span>
      <a href="logout.php">Keluar</a>
    </div>
  </aside>
  <div class="workspace-content">
    <header class="workspace-topbar">
      <div class="workspace-topbar-left">
        <button type="button" class="workspace-menu-toggle" aria-label="Buka menu sidebar" onclick="document.body.classList.toggle('sidebar-open');">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
        </button>
        <div><span class="workspace-kicker"><?= $isAdmin ? 'Panel Administrasi' : 'Portal Mahasiswa' ?></span><strong><?= e($pageTitle) ?></strong></div>
      </div>
      <a class="btn" href="<?= $isAdmin ? (($adminSection ?? 'dashboard') === 'klaim' ? 'admin.php?bagian=laporan' : 'admin.php?bagian=klaim') : 'report_create.php' ?>"><?= $isAdmin ? (($adminSection ?? 'dashboard') === 'klaim' ? 'Kelola Laporan' : 'Kelola Klaim') : '+ Buat Laporan Baru' ?></a>
    </header>
    <main class="container workspace-main">
<?php else: ?>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="index.php">
      <span class="brand-icon" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M11 8v6M8 11h6"/></svg>
      </span>
      <span>TemuBalik</span>
    </a>
    <button class="nav-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" onclick="var n=document.getElementById('main-nav');var open=n.classList.toggle('open');this.setAttribute('aria-expanded',open);">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
    </button>
    <nav id="main-nav" class="main-nav" aria-label="Navigasi utama">
      <a class="<?= $currentPage === 'index.php' && $currentJenis === '' ? 'active' : '' ?>" href="index.php" title="Beranda" aria-label="Beranda">
        <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9.5L12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V9.5z"/></svg></span>
        <span class="nav-label">Beranda</span>
      </a>
      <a class="<?= $currentPage === 'index.php' && $currentJenis === 'hilang' ? 'active' : '' ?>" href="index.php?jenis=hilang" title="Barang Hilang" aria-label="Barang Hilang">
        <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/><path d="M11 8v3"/><path d="M11 14h.01"/></svg></span>
        <span class="nav-label">Barang Hilang</span>
      </a>
      <a class="<?= $currentPage === 'index.php' && $currentJenis === 'ditemukan' ? 'active' : '' ?>" href="index.php?jenis=ditemukan" title="Barang Temuan" aria-label="Barang Temuan">
        <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m9 12 2 2 4-4"/></svg></span>
        <span class="nav-label">Barang Temuan</span>
      </a>
      <?php if ($me): ?>
        <a class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>" href="dashboard.php" title="Dashboard" aria-label="Dashboard">
          <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span>
          <span class="nav-label">Dashboard</span>
        </a>
        <?php if ($me['role'] === 'admin'): ?>
          <a class="<?= $currentPage === 'admin.php' ? 'active' : '' ?>" href="admin.php" title="Panel Admin" aria-label="Panel Admin">
            <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span>
            <span class="nav-label">Panel Admin</span>
          </a>
        <?php endif; ?>
        <a class="nav-user-pill" href="profile.php" title="<?= e($me['email']) ?>" aria-label="Akun">
          <span class="avatar-dot"><?= e($initial ?: 'U') ?></span>
          <span class="nav-label"><?= e(explode(' ', trim($me['nama']))[0]) ?></span>
        </a>
        <a class="nav-cta" href="report_create.php" title="Buat Laporan" aria-label="Buat Laporan">
          <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg></span>
          <span class="nav-label">+ Buat Laporan</span>
        </a>
        <a class="nav-muted" href="logout.php" title="Keluar" aria-label="Keluar">
          <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span>
          <span class="nav-label">Keluar</span>
        </a>
      <?php else: ?>
        <a class="<?= $currentPage === 'login.php' ? 'active' : '' ?>" href="login.php" title="Masuk" aria-label="Masuk">
          <span class="nav-icon" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg></span>
          <span class="nav-label">Masuk</span>
        </a>
        <a class="nav-cta" href="register.php">Daftar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
<?php endif; ?>
<?php if ($msg = flash('success')): ?>
  <div class="alert success" role="status">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
    <span><?= e($msg) ?></span>
  </div>
<?php endif; ?>
<?php if ($msg = flash('error')): ?>
  <div class="alert error" role="alert">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
    <span><?= e($msg) ?></span>
  </div>
<?php endif; ?>
