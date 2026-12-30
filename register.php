<?php
require 'config/database.php';
require 'includes/functions.php';
if (user())
    redirect('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama = trim($_POST['nama'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($nama === '' || $nim === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8)
        $error = 'Lengkapi data. Password minimal 8 karakter.';
    else {
        try {
            $s = $pdo->prepare("INSERT INTO users(nama,nim,email,password) VALUES(?,?,?,?)");
            $s->execute([$nama, $nim, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            flash('success', 'Pendaftaran berhasil. Silakan masuk.');
            redirect('login.php');
        } catch (PDOException $e) {
            $error = 'Email atau NIM sudah terdaftar.';
        }
    }
}
$pageTitle = 'Daftar';
require 'includes/header.php';
?>
<div class="auth-split">
    <aside class="auth-aside">
        <a class="auth-brand" href="index.php"><span class="brand-icon" aria-hidden="true">&#8981;</span>TemuBalik</a>
        <img class="auth-illustration" src="assets/auth-campus.jpg" alt="Mahasiswa menggunakan layanan loker barang temuan kampus">
        <div>
            <span class="eyebrow">
                <span class="eyebrow-dot" aria-hidden="true"></span>
                Registrasi Mahasiswa
            </span>
            <h2>Bergabung dengan komunitas TemuBalik</h2>
            <p>Daftarkan akun mahasiswa Anda untuk melaporkan barang hilang, membantu mengembalikan barang temuan, dan mengajukan klaim.</p>
        </div>
        <ul class="auth-highlights">
            <li>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Buat laporan dengan foto dan lokasi detail</span>
            </li>
            <li>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Identitas terhubung dengan NIM kampus</span>
            </li>
            <li>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <span>Gratis dan aman untuk seluruh civitas akademika</span>
            </li>
        </ul>
    </aside>
    <div class="auth-main">
        <div class="form-card-head">
            <h1>Buat Akun Mahasiswa</h1>
            <p>Gunakan email kampus agar mudah dihubungi saat barang ditemukan.</p>
        </div>
        <?php if ($error): ?>
            <div class="alert error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <div class="form-group">
                <label for="reg-nama">Nama lengkap</label>
                <input id="reg-nama" class="form-control" name="nama" required placeholder="Contoh: Raka Pratama">
            </div>
            <div class="form-group">
                <label for="reg-nim">NIM</label>
                <input id="reg-nim" class="form-control" name="nim" required placeholder="Contoh: 252202001">
            </div>
            <div class="form-group">
                <label for="reg-email">Email</label>
                <input id="reg-email" class="form-control" type="email" name="email" required placeholder="nama@kampus.ac.id">
            </div>
            <div class="form-group">
                <label for="reg-pass">Password</label>
                <input id="reg-pass" class="form-control" type="password" name="password" minlength="8" required placeholder="Minimal 8 karakter">
                <span class="form-hint">Gunakan minimal 8 karakter kombinasi huruf dan angka.</span>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Daftar Sekarang</button>
                <a class="muted" href="login.php" style="font-size:13.5px;font-weight:600;">Sudah punya akun? Masuk</a>
            </div>
        </form>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
