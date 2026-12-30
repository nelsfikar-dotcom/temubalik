<?php
require 'config/database.php';
require 'includes/functions.php';
require_login();

$me = user();
$s = $pdo->prepare("SELECT id, nama, nim, email, role, created_at FROM users WHERE id=?");
$s->execute([$me['id']]);
$account = $s->fetch();
if (!$account) {
    redirect('logout.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $nama = trim($_POST['nama'] ?? '');
        if ($nama === '') {
            $error = 'Nama lengkap tidak boleh kosong.';
        } else {
            $pdo->prepare("UPDATE users SET nama=? WHERE id=?")->execute([$nama, $me['id']]);
            $_SESSION['user']['nama'] = $nama;
            flash('success', 'Profil berhasil diperbarui.');
            redirect('profile.php');
        }
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $next = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $sp = $pdo->prepare("SELECT password FROM users WHERE id=?");
        $sp->execute([$me['id']]);
        $hash = $sp->fetchColumn();

        if (!$hash || !password_verify($current, $hash)) {
            $error = 'Password saat ini tidak sesuai.';
        } elseif (strlen($next) < 8) {
            $error = 'Password baru minimal 8 karakter.';
        } elseif ($next !== $confirm) {
            $error = 'Konfirmasi password baru tidak cocok.';
        } else {
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($next, PASSWORD_DEFAULT), $me['id']]);
            flash('success', 'Password berhasil diubah.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'Profil Saya';
require 'includes/header.php';
?>
<div class="page-header">
    <div>
        <h1>Profil Akun</h1>
        <p>Kelola informasi akun dan keamanan password Anda.</p>
    </div>
</div>

<?php if ($error): ?>
    <div class="alert error" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<div class="profile-grid">
    <section class="form-card" style="margin:0;width:100%;">
        <div class="form-card-head">
            <h2>Informasi Pribadi</h2>
            <p>Data identitas yang terhubung dengan laporan dan klaim Anda.</p>
        </div>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group">
                <label for="prof-nama">Nama lengkap</label>
                <input id="prof-nama" class="form-control" name="nama" maxlength="100" required value="<?= e($_POST['nama'] ?? $account['nama']) ?>">
            </div>
            <?php if (!empty($account['nim'])): ?>
                <div class="form-group">
                    <label>NIM</label>
                    <input class="form-control" value="<?= e($account['nim']) ?>" disabled>
                </div>
            <?php endif; ?>
            <div class="form-group">
                <label>Email</label>
                <input class="form-control" value="<?= e($account['email']) ?>" disabled>
                <span class="form-hint">Peran akun: <?= e(ucfirst($account['role'])) ?> &middot; Terdaftar sejak <?= e(format_tanggal($account['created_at'])) ?></span>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Simpan Profil</button>
            </div>
        </form>
    </section>

    <section class="form-card" style="margin:0;width:100%;">
        <div class="form-card-head">
            <h2>Ubah Password</h2>
            <p>Gunakan password yang kuat dan tidak dibagikan kepada pihak lain.</p>
        </div>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label for="prof-cur">Password saat ini</label>
                <input id="prof-cur" class="form-control" type="password" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="prof-new">Password baru</label>
                <input id="prof-new" class="form-control" type="password" name="new_password" minlength="8" required placeholder="Minimal 8 karakter">
            </div>
            <div class="form-group">
                <label for="prof-conf">Konfirmasi password baru</label>
                <input id="prof-conf" class="form-control" type="password" name="confirm_password" minlength="8" required>
            </div>
            <div class="form-actions">
                <button class="btn" type="submit">Perbarui Password</button>
            </div>
        </form>
    </section>
</div>
<?php require 'includes/footer.php'; ?>
