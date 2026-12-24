<?php

declare(strict_types=1);

/**
 * Dual-mode PDO MySQL Connection
 * - Mode Lokal (XAMPP): koneksi standar tanpa memaksa CA file.
 * - Mode TiDB Cloud: aktifkan SSL (CA cert / verify) dan timeout aman.
 */

if (!function_exists('ikiw_load_env')) {
    function ikiw_load_env(string $path): void
    {
        if (!is_file($path) || !is_readable($path)) {
            return;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            return;
        }
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $val = trim(substr($trimmed, $pos + 1));
            if (
                strlen($val) >= 2 &&
                (($val[0] === '"' && $val[strlen($val) - 1] === '"') ||
                    ($val[0] === "'" && $val[strlen($val) - 1] === "'"))
            ) {
                $val = substr($val, 1, -1);
            }
            if ($key !== '' && getenv($key) === false && !array_key_exists($key, $_ENV)) {
                putenv("{$key}={$val}");
                $_ENV[$key] = $val;
            }
        }
    }
}

ikiw_load_env(dirname(__DIR__) . '/.env');

if (!function_exists('ikiw_env')) {
    function ikiw_env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false) {
            return $val;
        }
        if (isset($_ENV[$key])) {
            return (string)$_ENV[$key];
        }
        return $default;
    }
}

// Konstanta utama aplikasi (dapat di-override lewat .env atau environment Vercel)
defined('APP_NAME') || define('APP_NAME', ikiw_env('STORE_NAME', 'PANGKAS RAMBUT IKIW & PPOB'));
defined('APP_WA') || define('APP_WA', ikiw_env('STORE_WA', '6282148761927'));
defined('APP_ADDRESS') || define('APP_ADDRESS', ikiw_env('STORE_ADDRESS', 'Jl. Utama No. 12 (Silakan sesuaikan di .env)'));
defined('APP_HOURS') || define('APP_HOURS', ikiw_env('STORE_HOURS', '09:00 - 21:00 WIB'));
defined('DB_MODE') || define('DB_MODE', strtolower(ikiw_env('DB_MODE', 'local')));

/**
 * Resolve path CA bundle umum saat mode TiDB Cloud aktif namun DB_SSL_CA kosong.
 */
function ikiw_detect_ca_bundle(): ?string
{
    $configured = ikiw_env('DB_SSL_CA', '');
    if ($configured !== '' && is_file($configured)) {
        return $configured;
    }

    $candidates = [
        '/etc/ssl/certs/ca-certificates.crt', // Debian/Ubuntu/Vercel Linux
        '/etc/pki/tls/certs/ca-bundle.crt',   // CentOS/RHEL/Amazon Linux
        '/etc/ssl/cert.pem',                  // Alpine/macOS
        'D:/xampp/apache/bin/curl-ca-bundle.crt',
        'C:/xampp/apache/bin/curl-ca-bundle.crt',
    ];

    foreach ($candidates as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}

/**
 * Mengembalikan singleton koneksi PDO MySQL.
 */
function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $mode = DB_MODE; // 'local' atau 'tidb'
    $host = ikiw_env('DB_HOST', '127.0.0.1');
    $port = (int)ikiw_env('DB_PORT', $mode === 'tidb' ? '4000' : '3306');
    $name = ikiw_env('DB_NAME', 'pangkas_ikiw');
    $user = ikiw_env('DB_USER', 'root');
    $pass = ikiw_env('DB_PASS', '');
    $timeout = max(3, min(30, (int)ikiw_env('DB_TIMEOUT', '10')));

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $host,
        $port,
        $name
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => $timeout,
    ];

    // Kompatibel PHP 8.x termasuk PHP 8.5 (menggunakan Pdo\Mysql jika tersedia)
    $attrSslCa = class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_SSL_CA')
        ? \Pdo\Mysql::ATTR_SSL_CA
        : (defined('PDO::MYSQL_ATTR_SSL_CA') ? PDO::MYSQL_ATTR_SSL_CA : null);

    $attrSslVerify = class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_SSL_VERIFY_SERVER_CERT')
        ? \Pdo\Mysql::ATTR_SSL_VERIFY_SERVER_CERT
        : (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT') ? PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT : null);

    $attrInitCmd = class_exists('Pdo\\Mysql') && defined('Pdo\\Mysql::ATTR_INIT_COMMAND')
        ? \Pdo\Mysql::ATTR_INIT_COMMAND
        : (defined('PDO::MYSQL_ATTR_INIT_COMMAND') ? PDO::MYSQL_ATTR_INIT_COMMAND : null);

    if ($attrInitCmd !== null) {
        $options[$attrInitCmd] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
    }

    if ($mode === 'tidb') {
        $verifySsl = filter_var(ikiw_env('DB_SSL_VERIFY', 'true'), FILTER_VALIDATE_BOOLEAN);
        $caFile = ikiw_detect_ca_bundle();

        if ($caFile !== null && $attrSslCa !== null) {
            $options[$attrSslCa] = $caFile;
        }
        if ($attrSslVerify !== null) {
            $options[$attrSslVerify] = $verifySsl;
        }
    }

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Jangan bocorkan kredensial ke response publik
        error_log('[IKIW DB ERROR] mode=' . $mode . ' msg=' . $e->getMessage());
        throw new RuntimeException('Koneksi database gagal. Pastikan MySQL/TiDB aktif dan konfigurasi .env benar.');
    }

    return $pdo;
}
