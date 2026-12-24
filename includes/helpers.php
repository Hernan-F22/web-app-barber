<?php

declare(strict_types=1);

/**
 * Helper umum untuk formatting, keamanan dasar, CSRF, dan session.
 */

require_once __DIR__ . '/session_handler.php';

function ikiw_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Gunakan session berbasis database (optimal untuk Vercel + TiDB Cloud)
    if (function_exists('get_db')) {
        try {
            $handler = new IkiwDbSessionHandler(get_db(), 86400);
            session_set_save_handler($handler, true);
        } catch (Throwable) {
            // Fallback ke default PHP file session jika DB belum tersedia
        }
    }

    $sessionName = getenv('SESSION_NAME') ?: 'ikiw_session';
    $isHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    session_name($sessionName);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function ikiw_e(?string $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ikiw_rupiah(int|float|string $amount): string
{
    $num = (int)round((float)$amount);
    return 'Rp ' . number_format($num, 0, ',', '.');
}

function ikiw_normalize_wa(string $phone): string
{
    $digits = preg_replace('/\D+/', '', $phone) ?? '';
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    } elseif (str_starts_with($digits, '8')) {
        $digits = '62' . $digits;
    }
    return $digits;
}

function ikiw_mask_phone(?string $phone): string
{
    $raw = trim((string)($phone ?? ''));
    $len = strlen($raw);
    if ($len <= 6) {
        return str_repeat('*', max(0, $len - 2)) . substr($raw, -2);
    }
    return substr($raw, 0, 4) . str_repeat('*', max(3, $len - 7)) . substr($raw, -3);
}

function ikiw_mask_target(?string $target): string
{
    $raw = trim((string)($target ?? ''));
    $len = strlen($raw);
    if ($len <= 5) {
        return substr($raw, 0, 1) . str_repeat('*', max(1, $len - 2)) . substr($raw, -1);
    }
    return substr($raw, 0, 3) . str_repeat('*', max(3, $len - 6)) . substr($raw, -3);
}

function ikiw_generate_code(string $prefix): string
{
    $rand = strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
    return sprintf('%s-%s-%s', $prefix, date('md'), $rand);
}

function ikiw_csrf_token(): string
{
    ikiw_start_session();
    if (empty($_SESSION['ikiw_csrf'])) {
        $_SESSION['ikiw_csrf'] = bin2hex(random_bytes(24));
    }
    return (string)$_SESSION['ikiw_csrf'];
}

function ikiw_verify_csrf(?string $token): bool
{
    ikiw_start_session();
    if (empty($_SESSION['ikiw_csrf']) || empty($token)) {
        return false;
    }
    return hash_equals((string)$_SESSION['ikiw_csrf'], $token);
}

function ikiw_is_admin(): bool
{
    ikiw_start_session();
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

function ikiw_status_meta(string $status): array
{
    return match ($status) {
        'menunggu'     => ['label' => 'Menunggu',     'class' => 'badge-wait'],
        'dikonfirmasi' => ['label' => 'Dikonfirmasi', 'class' => 'badge-confirm'],
        'proses', 'diproses' => ['label' => 'Diproses', 'class' => 'badge-process'],
        'selesai', 'sukses'  => ['label' => ucfirst($status), 'class' => 'badge-done'],
        'batal', 'gagal'     => ['label' => ucfirst($status), 'class' => 'badge-cancel'],
        default              => ['label' => ucfirst($status), 'class' => 'badge-wait'],
    };
}

function ikiw_base_path(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    // Jika dipanggil dari /admin/ atau /api/, naik 1 tingkat
    $dir = dirname($script);
    if (str_ends_with($dir, '/admin') || str_ends_with($dir, '/api')) {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    return $dir === '' || $dir === '.' ? '' : $dir;
}

function ikiw_url(string $path = ''): string
{
    $base = ikiw_base_path();
    $clean = ltrim($path, '/');
    if ($clean === '') {
        return $base !== '' ? $base . '/' : '/';
    }
    return ($base !== '' ? $base : '') . '/' . $clean;
}

function ikiw_get_settings(PDO $pdo): array
{
    $defaults = [
        'store_open'    => '1',
        'closed_note'   => 'Maaf, saat ini toko sedang tutup sementara atau jadwal penuh. Silakan chat WhatsApp untuk info buka kembali.',
        'open_time'     => '09:00',
        'close_time'    => '21:00',
        'slot_interval' => '30',
    ];
    try {
        $rows = $pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[(string)$row['setting_key']] = (string)$row['setting_value'];
        }
    } catch (Throwable) {
        // Return defaults if table not migrated yet
    }
    return $defaults;
}

function ikiw_set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value)
         VALUES (:k, :v)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([':k' => $key, ':v' => $value]);
}

function ikiw_log_activity(PDO $pdo, string $action, string $detail = ''): void
{
    try {
        $adminId = isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null;
        $adminUser = (string)($_SESSION['admin_username'] ?? 'system');
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (admin_id, admin_username, action, detail)
             VALUES (:aid, :auser, :act, :det)'
        );
        $stmt->execute([
            ':aid'   => $adminId,
            ':auser' => mb_substr($adminUser, 0, 60),
            ':act'   => mb_substr($action, 0, 80),
            ':det'   => $detail !== '' ? mb_substr($detail, 0, 255) : null,
        ]);
    } catch (Throwable) {
        // Jangan gagalkan aksi utama hanya karena log gagal
    }
}

function ikiw_shipping_meta(string $tier): array
{
    return match ($tier) {
        '2_to_5' => ['label' => '2 – 5 km', 'fee' => 5000],
        'over_5' => ['label' => '> 5 km',   'fee' => 10000],
        default  => ['label' => '< 2 km (Gratis Ongkir)', 'fee' => 0],
    };
}

function ikiw_build_slots(string $openTime, string $closeTime, int $intervalMinutes): array
{
    $interval = in_array($intervalMinutes, [30, 45, 60], true) ? $intervalMinutes : 30;
    $start = strtotime('1970-01-01 ' . $openTime);
    $end = strtotime('1970-01-01 ' . $closeTime);
    if ($start === false || $end === false || $end <= $start) {
        $start = strtotime('1970-01-01 09:00');
        $end = strtotime('1970-01-01 21:00');
    }
    $slots = [];
    for ($t = $start; $t < $end; $t += $interval * 60) {
        $slots[] = date('H:i', $t);
    }
    return $slots;
}
