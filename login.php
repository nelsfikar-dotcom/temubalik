<?php
require 'config/database.php';
require 'includes/functions.php';
if (user())
    redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $s = $pdo->prepare("SELECT * FROM users WHERE email=?");
    $s->execute([trim($_POST['email'] ?? '')]);
    $u = $s->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id'], 'nama' => $u['nama'], 'email' => $u['email'], 'role' => $u['role']];
        redirect('dashboard.php');
    } else
        $error = 'Email atau password salah.';
}
$pageTitle = 'Masuk';
require 'includes/header.php';
?>
<div class="auth-split">
    <aside class="auth-aside">
        <a class="auth-brand" href="index.php"><span class="brand-icon" aria-hidden="true">&#8981;</span>TemuBalik</a>
        <img class="auth-illustration" src="assets/auth-campus.jpg" alt="Mahasiswa menggunakan layanan loker barang temuan kampus">
        <div>
            <span class="eyebrow">
                <span class="eyebrow-dot" aria-hidden="true"></span>
                Portal Kampus
            </span>
            <h2>Selamat datang kembali di TemuBalik</h2>
            <p>Pantau laporan barang hilang, kelola temuan, dan ajukan klaim kepemilikan secara resmi melalui satu portal terpusat.</p>
        </div>
        <ul class="auth-highlights">
            <li>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Verifikasi laporan langsung oleh admin kampus</span>
            </li>
            <li>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Proses klaim transparan dengan bukti kepemilikan</span>
            </li>
            <li>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Notifikasi status laporan &amp; klaim real-time di dashboard</span>
            </li>
        </ul>
    </aside>
    <div class="auth-main">
        <div class="form-card-head">
            <h1>Masuk ke Akun</h1>
            <p>Gunakan email yang terdaftar untuk melanjutkan.</p>
        </div>
        <?php if ($error): ?>
            <div class="alert error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <div class="form-group">
                <label for="login-email">Email kampus</label>
                <input id="login-email" class="form-control" type="email" name="email" required placeholder="nama@kampus.ac.id">
            </div>
            <div class="form-group">
                <label for="login-password">Password</label>
                <input id="login-password" class="form-control" type="password" name="password" required placeholder="Masukkan password">
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Masuk</button>
                <a class="muted" href="register.php" style="font-size:13.5px;font-weight:600;">Belum punya akun? Daftar</a>
            </div>
        </form>
        <div class="demo-box">
            <span class="demo-box-title">Akun Demo Pengujian</span>
            <div class="demo-row">
                <span>Admin: <code>admin@temubalik.test</code> / <code>password</code></span>
                <button type="button" class="demo-fill-btn" onclick="document.getElementById('login-email').value='admin@temubalik.test';document.getElementById('login-password').value='password';">Isi</button>
            </div>
            <div class="demo-row">
                <span>Mahasiswa: <code>mahasiswa@temubalik.test</code> / <code>password</code></span>
                <button type="button" class="demo-fill-btn" onclick="document.getElementById('login-email').value='mahasiswa@temubalik.test';document.getElementById('login-password').value='password';">Isi</button>
            </div>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
