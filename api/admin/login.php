<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

ikiw_start_session();

if (ikiw_is_admin()) {
    header('Location: ' . ikiw_url('admin/dashboard.php'));
    exit;
}

$error = null;
$username = '';

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $csrf = (string)($_POST['csrf_token'] ?? '');
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!ikiw_verify_csrf($csrf)) {
        $error = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        try {
            $pdo = get_db();
            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');

            // Rate limit: maksimal 5 percobaan gagal dalam 10 menit terakhir
            $attempts = 0;
            try {
                $rl = $pdo->prepare(
                    'SELECT COUNT(*) FROM login_attempts WHERE ip_address = :ip AND attempted_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)'
                );
                $rl->execute([':ip' => $ip]);
                $attempts = (int)$rl->fetchColumn();
            } catch (Throwable) {}

            if ($attempts >= 5) {
                $error = 'Terlalu banyak percobaan login gagal. Silakan tunggu 10 menit lalu coba lagi.';
            } else {
                $stmt = $pdo->prepare('SELECT id, username, password_hash, display_name FROM admins WHERE username = :u LIMIT 1');
                $stmt->execute([':u' => $username]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($password, (string)$admin['password_hash'])) {
                    try {
                        $pdo->prepare('DELETE FROM login_attempts WHERE ip_address = :ip')->execute([':ip' => $ip]);
                    } catch (Throwable) {}
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int)$admin['id'];
                    $_SESSION['admin_username'] = (string)$admin['username'];
                    $_SESSION['admin_name'] = (string)$admin['display_name'];
                    $_SESSION['flash_welcome'] = 'Selamat datang kembali, ' . (string)$admin['display_name'] . '! Login berhasil.';
                    ikiw_log_activity($pdo, 'login_success', 'Admin login berhasil');
                    header('Location: ' . ikiw_url('admin/dashboard.php'));
                    exit;
                }

                try {
                    $pdo->prepare('INSERT INTO login_attempts (ip_address, username) VALUES (:ip, :u)')
                        ->execute([':ip' => $ip, ':u' => mb_substr($username, 0, 60)]);
                } catch (Throwable) {}
                $remaining = max(0, 4 - $attempts);
                $error = 'Username atau password salah.' . ($remaining > 0 ? " (Sisa percobaan: {$remaining})" : '');
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$pageTitle = 'Login Admin — ' . APP_NAME;
$activeNav = 'home';
$csrfToken = ikiw_csrf_token();

require dirname(__DIR__) . '/includes/header.php';
?>

<main class="auth-wrap">
  <div class="auth-card">
    <img src="<?= ikiw_e(ikiw_url('assets/logo-ikiw.png')) ?>?v=2" alt="Logo <?= ikiw_e(APP_NAME) ?>" class="auth-logo" width="78" height="78">
    <h1 class="section-title" style="text-align:center; font-size:1.45rem; margin-bottom:6px;">Panel Admin IKIW</h1>
    <p class="section-desc" style="text-align:center; margin-bottom:20px; font-size:0.86rem;">
      Masuk untuk kelola layanan, booking pangkas, pesanan PPOB &amp; rekap harian.
    </p>

    <?php if ($error !== null): ?>
      <div class="db-alert" style="margin:0 0 16px;"><?= ikiw_e($error) ?></div>
    <?php elseif (($_GET['logged_out'] ?? '') === '1'): ?>
      <div class="db-alert" style="margin:0 0 16px; background:rgba(34,197,94,0.14); border-color:rgba(34,197,94,0.5); color:#BBF7D0;">
        ✓ Anda telah berhasil logout dari panel admin.
      </div>
    <?php endif; ?>

    <form method="POST" class="form-grid" autocomplete="off">
      <input type="hidden" name="csrf_token" value="<?= ikiw_e($csrfToken) ?>">

      <div class="form-group">
        <label for="username">Username</label>
        <input type="text" id="username" name="username" class="form-control" value="<?= ikiw_e($username) ?>" placeholder="admin" required autofocus>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
      </div>

      <button type="submit" class="btn btn-gold btn-block" style="margin-top:6px;">Masuk Dashboard</button>
    </form>

    <p class="form-hint" style="text-align:center; margin-top:16px;">
      Default lokal: <code>admin</code> / <code>ikiwadmin123</code><br>
      <a href="<?= ikiw_e(ikiw_url('index.php')) ?>" style="color:var(--gold-300);">← Kembali ke Beranda</a>
    </p>
  </div>
</main>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
