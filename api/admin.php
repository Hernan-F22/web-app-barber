<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

ikiw_start_session();
if (!ikiw_is_admin()) {
    api_json(['ok' => false, 'message' => 'Akses ditolak. Silakan login admin terlebih dahulu.'], 401);
}

$method = api_require_method(['GET', 'POST', 'PATCH', 'DELETE']);
$action = trim((string)($_GET['action'] ?? ($_POST['action'] ?? '')));

try {
    $pdo = get_db();

    if ($method === 'GET' && ($action === '' || $action === 'summary')) {
        $today = date('Y-m-d');
        $weekStart = date('Y-m-d', strtotime('-6 days'));
        $monthStart = date('Y-m-01');

        $bkToday = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE booking_date = '{$today}'")->fetchColumn();
        $bkPending = (int)$pdo->query("SELECT COUNT(*) FROM bookings WHERE status IN ('menunggu','dikonfirmasi','proses')")->fetchColumn();

        $studioRevToday = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date = '{$today}' AND status = 'selesai' AND service_type = 'studio'")->fetchColumn();
        $homeRevToday = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date = '{$today}' AND status = 'selesai' AND service_type = 'home_service'")->fetchColumn();

        $ppToday = (int)$pdo->query("SELECT COUNT(*) FROM ppob_orders WHERE DATE(created_at) = '{$today}'")->fetchColumn();
        $ppPending = (int)$pdo->query("SELECT COUNT(*) FROM ppob_orders WHERE status IN ('menunggu','diproses')")->fetchColumn();
        $ppRevToday = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM ppob_orders WHERE DATE(created_at) = '{$today}' AND status = 'sukses'")->fetchColumn();
        $ppFeeToday = (int)$pdo->query("SELECT COALESCE(SUM(admin_fee),0) FROM ppob_orders WHERE DATE(created_at) = '{$today}' AND status = 'sukses'")->fetchColumn();

        // Minggu ini (7 hari terakhir)
        $bkRevWeek = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date >= '{$weekStart}' AND status = 'selesai'")->fetchColumn();
        $ppRevWeek = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM ppob_orders WHERE DATE(created_at) >= '{$weekStart}' AND status = 'sukses'")->fetchColumn();

        // Bulan ini
        $bkRevMonth = (int)$pdo->query("SELECT COALESCE(SUM(estimated_price),0) FROM bookings WHERE booking_date >= '{$monthStart}' AND status = 'selesai'")->fetchColumn();
        $ppRevMonth = (int)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM ppob_orders WHERE DATE(created_at) >= '{$monthStart}' AND status = 'sukses'")->fetchColumn();
        $ppFeeMonth = (int)$pdo->query("SELECT COALESCE(SUM(admin_fee),0) FROM ppob_orders WHERE DATE(created_at) >= '{$monthStart}' AND status = 'sukses'")->fetchColumn();

        api_json([
            'ok' => true,
            'data' => [
                'date'               => $today,
                'bookings_today'     => $bkToday,
                'bookings_pending'   => $bkPending,
                'studio_rev_today'   => $studioRevToday,
                'home_rev_today'     => $homeRevToday,
                'bookings_rev_today' => $studioRevToday + $homeRevToday,
                'ppob_today'         => $ppToday,
                'ppob_pending'       => $ppPending,
                'ppob_rev_today'     => $ppRevToday,
                'ppob_fee_today'     => $ppFeeToday,
                'total_rev_today'    => $studioRevToday + $homeRevToday + $ppRevToday,
                'total_rev_week'     => $bkRevWeek + $ppRevWeek,
                'total_rev_month'    => $bkRevMonth + $ppRevMonth,
                'ppob_fee_month'     => $ppFeeMonth,
            ],
        ]);
    }

    $in = api_input();
    if ($action === '') {
        $action = trim((string)($in['action'] ?? ''));
    }

    $csrf = (string)($in['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!ikiw_verify_csrf($csrf)) {
        api_json(['ok' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
    }

    // 1. Update status booking
    if ($action === 'booking_status') {
        $id = (int)($in['id'] ?? 0);
        $status = trim((string)($in['status'] ?? ''));
        $allowed = ['menunggu', 'dikonfirmasi', 'proses', 'selesai', 'batal'];
        if ($id <= 0 || !in_array($status, $allowed, true)) {
            api_json(['ok' => false, 'message' => 'Data status booking tidak valid.'], 422);
        }
        $stmt = $pdo->prepare('UPDATE bookings SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $id]);
        ikiw_log_activity($pdo, 'booking_status', "Booking #{$id} -> {$status}");
        api_json(['ok' => true, 'message' => 'Status booking berhasil diperbarui.']);
    }

    // 2. Delete booking
    if ($action === 'booking_delete') {
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) {
            api_json(['ok' => false, 'message' => 'ID booking tidak valid.'], 422);
        }
        $stmt = $pdo->prepare('DELETE FROM bookings WHERE id = :id');
        $stmt->execute([':id' => $id]);
        ikiw_log_activity($pdo, 'booking_delete', "Hapus booking #{$id}");
        api_json(['ok' => true, 'message' => 'Data booking berhasil dihapus.']);
    }

    // 3. Update status PPOB
    if ($action === 'ppob_status') {
        $id = (int)($in['id'] ?? 0);
        $status = trim((string)($in['status'] ?? ''));
        $allowed = ['menunggu', 'diproses', 'sukses', 'gagal'];
        if ($id <= 0 || !in_array($status, $allowed, true)) {
            api_json(['ok' => false, 'message' => 'Data status PPOB tidak valid.'], 422);
        }
        $stmt = $pdo->prepare('UPDATE ppob_orders SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $id]);
        ikiw_log_activity($pdo, 'ppob_status', "PPOB #{$id} -> {$status}");
        api_json(['ok' => true, 'message' => 'Status pesanan PPOB berhasil diperbarui.']);
    }

    // 4. Delete PPOB
    if ($action === 'ppob_delete') {
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) {
            api_json(['ok' => false, 'message' => 'ID pesanan PPOB tidak valid.'], 422);
        }
        $stmt = $pdo->prepare('DELETE FROM ppob_orders WHERE id = :id');
        $stmt->execute([':id' => $id]);
        ikiw_log_activity($pdo, 'ppob_delete', "Hapus PPOB #{$id}");
        api_json(['ok' => true, 'message' => 'Data pesanan PPOB berhasil dihapus.']);
    }

    // 5. Save (Create / Update) Service or PPOB Product
    if ($action === 'service_save') {
        $id          = (int)($in['id'] ?? 0);
        $groupType   = trim((string)($in['group_type'] ?? 'barber'));
        $category    = trim((string)($in['category'] ?? ''));
        $serviceMode = trim((string)($in['service_mode'] ?? 'both'));
        $name        = trim((string)($in['name'] ?? ''));
        $description = trim((string)($in['description'] ?? ''));
        $price       = max(0, (int)($in['price'] ?? 0));
        $duration    = isset($in['duration_minutes']) && $in['duration_minutes'] !== '' ? max(0, (int)$in['duration_minutes']) : null;
        $badge       = trim((string)($in['badge'] ?? ''));
        $sortOrder   = (int)($in['sort_order'] ?? 0);
        $isActive    = isset($in['is_active']) ? (int)((bool)$in['is_active']) : 1;

        if (!in_array($groupType, ['barber', 'ppob'], true)) {
            api_json(['ok' => false, 'message' => 'Grup layanan tidak valid.'], 422);
        }
        if ($groupType === 'ppob') {
            $serviceMode = 'digital';
            $duration = null;
        } elseif (!in_array($serviceMode, ['studio', 'home_service', 'both'], true)) {
            $serviceMode = 'both';
        }
        if ($category === '' || $name === '') {
            api_json(['ok' => false, 'message' => 'Kategori dan nama layanan wajib diisi.'], 422);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE services
                 SET group_type = :gt, category = :cat, service_mode = :mode, name = :name,
                     description = :desc, price = :price, duration_minutes = :dur,
                     badge = :badge, is_active = :active, sort_order = :sort
                 WHERE id = :id'
            );
            $stmt->execute([
                ':gt'     => $groupType,
                ':cat'    => mb_substr($category, 0, 60),
                ':mode'   => $serviceMode,
                ':name'   => mb_substr($name, 0, 120),
                ':desc'   => $description !== '' ? mb_substr($description, 0, 255) : null,
                ':price'  => $price,
                ':dur'    => $duration,
                ':badge'  => $badge !== '' ? mb_substr($badge, 0, 40) : null,
                ':active' => $isActive,
                ':sort'   => $sortOrder,
                ':id'     => $id,
            ]);
            ikiw_log_activity($pdo, 'service_update', "Update layanan: {$name}");
            api_json(['ok' => true, 'message' => 'Layanan / produk berhasil diperbarui.']);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO services
                 (group_type, category, service_mode, name, description, price, duration_minutes, badge, is_active, sort_order)
                 VALUES
                 (:gt, :cat, :mode, :name, :desc, :price, :dur, :badge, :active, :sort)'
            );
            $stmt->execute([
                ':gt'     => $groupType,
                ':cat'    => mb_substr($category, 0, 60),
                ':mode'   => $serviceMode,
                ':name'   => mb_substr($name, 0, 120),
                ':desc'   => $description !== '' ? mb_substr($description, 0, 255) : null,
                ':price'  => $price,
                ':dur'    => $duration,
                ':badge'  => $badge !== '' ? mb_substr($badge, 0, 40) : null,
                ':active' => $isActive,
                ':sort'   => $sortOrder,
            ]);
            ikiw_log_activity($pdo, 'service_create', "Tambah layanan: {$name}");
            api_json(['ok' => true, 'message' => 'Layanan / produk baru berhasil ditambahkan.'], 201);
        }
    }

    // 6. Delete service
    if ($action === 'service_delete') {
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) {
            api_json(['ok' => false, 'message' => 'ID layanan tidak valid.'], 422);
        }
        $stmt = $pdo->prepare('DELETE FROM services WHERE id = :id');
        $stmt->execute([':id' => $id]);
        ikiw_log_activity($pdo, 'service_delete', "Hapus layanan #{$id}");
        api_json(['ok' => true, 'message' => 'Layanan / produk berhasil dihapus.']);
    }

    // 7. Change admin password
    if ($action === 'change_password') {
        $currentPassword = (string)($in['current_password'] ?? '');
        $newPassword     = (string)($in['new_password'] ?? '');
        $confirmPassword = (string)($in['confirm_password'] ?? '');
        $adminId         = (int)($_SESSION['admin_id'] ?? 0);

        if ($adminId <= 0) {
            api_json(['ok' => false, 'message' => 'Sesi admin tidak valid.'], 401);
        }
        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            api_json(['ok' => false, 'message' => 'Semua kolom password wajib diisi.'], 422);
        }
        if (strlen($newPassword) < 8) {
            api_json(['ok' => false, 'message' => 'Password baru minimal 8 karakter.'], 422);
        }
        if ($newPassword !== $confirmPassword) {
            api_json(['ok' => false, 'message' => 'Konfirmasi password baru tidak cocok.'], 422);
        }

        $stmt = $pdo->prepare('SELECT password_hash FROM admins WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $adminId]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($currentPassword, (string)$row['password_hash'])) {
            api_json(['ok' => false, 'message' => 'Password lama salah.'], 422);
        }

        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE admins SET password_hash = :hash WHERE id = :id');
        $upd->execute([':hash' => $newHash, ':id' => $adminId]);
        session_regenerate_id(true);
        ikiw_log_activity($pdo, 'change_password', 'Admin mengganti password');

        api_json(['ok' => true, 'message' => 'Password admin berhasil diperbarui! Gunakan password baru untuk login berikutnya.']);
    }

    // 8. Update admin profile (display_name & username)
    if ($action === 'profile_save') {
        $adminId = (int)($_SESSION['admin_id'] ?? 0);
        $username = trim((string)($in['username'] ?? ''));
        $displayName = trim((string)($in['display_name'] ?? ''));

        if ($username === '' || strlen($username) < 3 || !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)) {
            api_json(['ok' => false, 'message' => 'Username minimal 3 karakter (huruf, angka, titik, underscore, atau strip).'], 422);
        }
        if ($displayName === '' || strlen($displayName) < 2) {
            api_json(['ok' => false, 'message' => 'Nama tampilan wajib diisi.'], 422);
        }

        $chk = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE username = :u AND id <> :id');
        $chk->execute([':u' => $username, ':id' => $adminId]);
        if ((int)$chk->fetchColumn() > 0) {
            api_json(['ok' => false, 'message' => 'Username sudah dipakai admin lain.'], 422);
        }

        $upd = $pdo->prepare('UPDATE admins SET username = :u, display_name = :d WHERE id = :id');
        $upd->execute([':u' => $username, ':d' => $displayName, ':id' => $adminId]);
        $_SESSION['admin_username'] = $username;
        $_SESSION['admin_name'] = $displayName;
        ikiw_log_activity($pdo, 'profile_save', "Profil diperbarui: {$displayName} ({$username})");

        api_json(['ok' => true, 'message' => 'Profil admin berhasil diperbarui!']);
    }

    // 9. Store settings (buka/tutup toko, jam operasional, interval slot)
    if ($action === 'store_settings_save') {
        $storeOpen = ($in['store_open'] ?? '1') === '1' ? '1' : '0';
        $closedNote = trim((string)($in['closed_note'] ?? ''));
        $openTime = trim((string)($in['open_time'] ?? '09:00'));
        $closeTime = trim((string)($in['close_time'] ?? '21:00'));
        $slotInterval = (int)($in['slot_interval'] ?? 30);

        if (!preg_match('/^\d{2}:\d{2}$/', $openTime) || !preg_match('/^\d{2}:\d{2}$/', $closeTime)) {
            api_json(['ok' => false, 'message' => 'Format jam buka/tutup tidak valid (HH:MM).'], 422);
        }
        if (!in_array($slotInterval, [30, 45, 60], true)) {
            $slotInterval = 30;
        }

        ikiw_set_setting($pdo, 'store_open', $storeOpen);
        ikiw_set_setting($pdo, 'closed_note', $closedNote !== '' ? $closedNote : 'Toko sedang tutup sementara.');
        ikiw_set_setting($pdo, 'open_time', $openTime);
        ikiw_set_setting($pdo, 'close_time', $closeTime);
        ikiw_set_setting($pdo, 'slot_interval', (string)$slotInterval);
        ikiw_log_activity($pdo, 'store_settings', $storeOpen === '1' ? "Toko DIBUKA ({$openTime}-{$closeTime}, slot {$slotInterval}m)" : 'Toko DITUTUP sementara');

        api_json(['ok' => true, 'message' => 'Pengaturan toko berhasil disimpan!']);
    }

    // 10. Gallery CRUD
    if ($action === 'gallery_save') {
        $id = (int)($in['id'] ?? 0);
        $title = trim((string)($in['title'] ?? ''));
        $category = trim((string)($in['category'] ?? 'Fade'));
        $description = trim((string)($in['description'] ?? ''));
        $imageUrl = trim((string)($in['image_url'] ?? ''));
        $sortOrder = (int)($in['sort_order'] ?? 0);

        if ($title === '') {
            api_json(['ok' => false, 'message' => 'Judul model rambut wajib diisi.'], 422);
        }
        if ($imageUrl !== '' && !preg_match('#^(https?://|assets/)#i', $imageUrl)) {
            api_json(['ok' => false, 'message' => 'URL gambar harus diawali http://, https://, atau assets/.'], 422);
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE gallery SET title = :t, category = :c, description = :d, image_url = :img, sort_order = :s WHERE id = :id'
            );
            $stmt->execute([
                ':t' => mb_substr($title, 0, 100),
                ':c' => mb_substr($category, 0, 50),
                ':d' => $description !== '' ? mb_substr($description, 0, 220) : null,
                ':img' => $imageUrl !== '' ? mb_substr($imageUrl, 0, 255) : null,
                ':s' => $sortOrder,
                ':id' => $id,
            ]);
            ikiw_log_activity($pdo, 'gallery_update', "Update galeri: {$title}");
            api_json(['ok' => true, 'message' => 'Item galeri berhasil diperbarui.']);
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO gallery (title, category, description, image_url, is_active, sort_order)
                 VALUES (:t, :c, :d, :img, 1, :s)'
            );
            $stmt->execute([
                ':t' => mb_substr($title, 0, 100),
                ':c' => mb_substr($category, 0, 50),
                ':d' => $description !== '' ? mb_substr($description, 0, 220) : null,
                ':img' => $imageUrl !== '' ? mb_substr($imageUrl, 0, 255) : null,
                ':s' => $sortOrder,
            ]);
            ikiw_log_activity($pdo, 'gallery_create', "Tambah galeri: {$title}");
            api_json(['ok' => true, 'message' => 'Item galeri berhasil ditambahkan.'], 201);
        }
    }

    if ($action === 'gallery_delete') {
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) {
            api_json(['ok' => false, 'message' => 'ID galeri tidak valid.'], 422);
        }
        $pdo->prepare('DELETE FROM gallery WHERE id = :id')->execute([':id' => $id]);
        ikiw_log_activity($pdo, 'gallery_delete', "Hapus galeri #{$id}");
        api_json(['ok' => true, 'message' => 'Item galeri berhasil dihapus.']);
    }

    // 11. Testimonial toggle / delete
    if ($action === 'testimonial_toggle') {
        $id = (int)($in['id'] ?? 0);
        $approved = (int)((bool)($in['is_approved'] ?? 1));
        if ($id <= 0) {
            api_json(['ok' => false, 'message' => 'ID testimoni tidak valid.'], 422);
        }
        $pdo->prepare('UPDATE testimonials SET is_approved = :a WHERE id = :id')->execute([':a' => $approved, ':id' => $id]);
        ikiw_log_activity($pdo, 'testimonial_toggle', "Testimoni #{$id} approved={$approved}");
        api_json(['ok' => true, 'message' => $approved ? 'Testimoni ditampilkan.' : 'Testimoni disembunyikan.']);
    }

    if ($action === 'testimonial_delete') {
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0) {
            api_json(['ok' => false, 'message' => 'ID testimoni tidak valid.'], 422);
        }
        $pdo->prepare('DELETE FROM testimonials WHERE id = :id')->execute([':id' => $id]);
        ikiw_log_activity($pdo, 'testimonial_delete', "Hapus testimoni #{$id}");
        api_json(['ok' => true, 'message' => 'Testimoni berhasil dihapus.']);
    }

    api_json(['ok' => false, 'message' => 'Aksi admin tidak dikenal.'], 400);
} catch (Throwable $e) {
    api_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
