<?php
if (session_status() === PHP_SESSION_NONE)
    session_start();

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function redirect($path)
{
    header('Location: ' . $path);
    exit;
}
function flash($key, $message = null)
{
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    $value = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $value;
}
function user()
{
    return $_SESSION['user'] ?? null;
}
function require_login()
{
    if (!user())
        redirect('login.php');
}
function require_admin()
{
    require_login();
    if (user()['role'] !== 'admin') {
        http_response_code(403);
        exit('Akses ditolak. Halaman ini khusus admin.');
    }
}
function csrf_token()
{
    if (empty($_SESSION['csrf']))
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf()
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Permintaan tidak valid. Muat ulang halaman dan coba lagi.');
    }
}
function upload_photo($field = 'foto')
{
    if (empty($_FILES[$field]['name']))
        return null;
    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK)
        throw new RuntimeException('Upload foto gagal.');
    if ($_FILES[$field]['size'] > 3 * 1024 * 1024)
        throw new RuntimeException('Ukuran foto maksimal 3 MB.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($_FILES[$field]['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]))
        throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir))
        mkdir($dir, 0755, true);
    if (!move_uploaded_file($_FILES[$field]['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Foto tidak dapat disimpan.');
    }
    return $name;
}
function delete_uploaded_photo($filename)
{
    if (!$filename)
        return;
    $safe = basename((string) $filename);
    if ($safe === '' || $safe === '.' || $safe === '..')
        return;
    $path = __DIR__ . '/../uploads/' . $safe;
    if (is_file($path))
        @unlink($path);
}
function uploaded_photo_url($filename)
{
    if (!$filename)
        return null;
    $safe = basename((string) $filename);
    if ($safe === '' || $safe === '.' || $safe === '..')
        return null;
    if (!is_file(__DIR__ . '/../uploads/' . $safe))
        return null;
    return 'uploads/' . rawurlencode($safe);
}
function status_badge_class($status)
{
    $map = [
        'menunggu' => 'badge-amber',
        'terverifikasi' => 'badge-green',
        'disetujui' => 'badge-green',
        'selesai' => 'badge-green',
        'diklaim' => 'badge-blue',
        'ditolak' => 'badge-red',
    ];
    return $map[$status] ?? 'badge-neutral';
}
function format_tanggal($dateStr)
{
    if (!$dateStr)
        return '-';
    $ts = strtotime($dateStr);
    if (!$ts)
        return $dateStr;
    $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}
function render_error_page($statusCode, $title, $message, $backUrl = 'index.php', $backLabel = 'Kembali ke Beranda')
{
    http_response_code((int) $statusCode);
    $pageTitle = $title;
    require __DIR__ . '/header.php';
    echo '<div class="empty-state" style="margin:48px auto;max-width:560px;">';
    echo '<div class="empty-icon" aria-hidden="true"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg></div>';
    echo '<strong>' . e($title) . '</strong>';
    echo '<p>' . e($message) . '</p>';
    echo '<a class="btn btn-sm" href="' . e($backUrl) . '">' . e($backLabel) . '</a>';
    echo '</div>';
    require __DIR__ . '/footer.php';
    exit;
}
