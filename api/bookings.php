<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = api_require_method(['GET', 'POST']);

try {
    $pdo = get_db();

    if ($method === 'GET') {
        $date = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));

        $sql = 'SELECT id, booking_code, service_name, estimated_price, shipping_fee, customer_name, service_type,
                       booking_date, booking_time, distance_note, notes, status, created_at
                FROM bookings';
        $params = [];
        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $sql .= ' WHERE booking_date = :date';
            $params[':date'] = $date;
        }
        $sql .= ' ORDER BY FIELD(status, "proses", "dikonfirmasi", "menunggu", "selesai", "batal"), booking_date DESC, booking_time ASC, id DESC LIMIT ' . $limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $data = array_map(static function (array $row): array {
            $nameParts = preg_split('/\s+/', trim((string)$row['customer_name'])) ?: [];
            $displayName = $nameParts[0] ?? 'Pelanggan';
            if (count($nameParts) > 1) {
                $displayName .= ' ' . strtoupper(substr($nameParts[1], 0, 1)) . '.';
            }
            $row['customer_label'] = ikiw_is_admin() ? $row['customer_name'] : $displayName;
            return $row;
        }, $rows);

        api_json(['ok' => true, 'data' => $data]);
    }

    // POST: cek status buka/tutup toko
    $settings = ikiw_get_settings($pdo);
    if (($settings['store_open'] ?? '1') !== '1') {
        api_json([
            'ok'      => false,
            'message' => $settings['closed_note'] ?? 'Toko sedang tutup sementara. Silakan hubungi WhatsApp.',
        ], 403);
    }

    $in = api_input();
    $customerName = trim((string)($in['customer_name'] ?? ''));
    $customerWa   = ikiw_normalize_wa((string)($in['customer_wa'] ?? ''));
    $serviceType  = trim((string)($in['service_type'] ?? 'studio'));
    $serviceId    = isset($in['service_id']) && $in['service_id'] !== '' ? (int)$in['service_id'] : null;
    $address      = trim((string)($in['address'] ?? ''));
    $distanceTier = trim((string)($in['distance_tier'] ?? 'under_2'));
    $distanceNote = trim((string)($in['distance_note'] ?? ''));
    $bookingDate  = trim((string)($in['booking_date'] ?? ''));
    $bookingTime  = trim((string)($in['booking_time'] ?? ''));
    $notes        = trim((string)($in['notes'] ?? ''));

    if ($customerName === '' || strlen($customerName) < 2) {
        api_json(['ok' => false, 'message' => 'Nama lengkap wajib diisi (minimal 2 karakter).'], 422);
    }
    if (strlen($customerWa) < 10 || strlen($customerWa) > 16) {
        api_json(['ok' => false, 'message' => 'Nomor WhatsApp tidak valid. Contoh: 082148761927.'], 422);
    }
    if (!in_array($serviceType, ['studio', 'home_service'], true)) {
        api_json(['ok' => false, 'message' => 'Tipe layanan tidak valid.'], 422);
    }
    if ($serviceType === 'home_service' && $address === '') {
        api_json(['ok' => false, 'message' => 'Alamat lengkap wajib diisi untuk layanan Siap Panggilan.'], 422);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate)) {
        api_json(['ok' => false, 'message' => 'Tanggal booking tidak valid.'], 422);
    }
    if (!preg_match('/^\d{2}:\d{2}$/', $bookingTime)) {
        api_json(['ok' => false, 'message' => 'Silakan pilih slot jam booking yang valid.'], 422);
    }

    // Cek bentrok slot jam
    $conflictStmt = $pdo->prepare(
        "SELECT COUNT(*) FROM bookings
         WHERE booking_date = :d AND booking_time = :t AND status IN ('menunggu', 'dikonfirmasi', 'proses')"
    );
    $conflictStmt->execute([':d' => $bookingDate, ':t' => $bookingTime]);
    if ((int)$conflictStmt->fetchColumn() > 0) {
        api_json(['ok' => false, 'message' => "Slot jam {$bookingTime} WIB pada tanggal {$bookingDate} sudah terisi. Silakan pilih slot jam lain."], 409);
    }

    $serviceName = $serviceType === 'home_service' ? 'Siap Panggilan Reguler' : 'Pangkas Reguler';
    $basePrice = $serviceType === 'home_service' ? 35000 : 20000;

    if ($serviceId !== null && $serviceId > 0) {
        $svcStmt = $pdo->prepare('SELECT id, name, price FROM services WHERE id = :id AND group_type = "barber" AND is_active = 1 LIMIT 1');
        $svcStmt->execute([':id' => $serviceId]);
        $svc = $svcStmt->fetch();
        if ($svc) {
            $serviceName = (string)$svc['name'];
            $basePrice = (int)$svc['price'];
        } else {
            $serviceId = null;
        }
    }

    $shippingFee = 0;
    $shippingLabel = null;
    if ($serviceType === 'home_service') {
        if (!in_array($distanceTier, ['under_2', '2_to_5', 'over_5'], true)) {
            $distanceTier = 'under_2';
        }
        $meta = ikiw_shipping_meta($distanceTier);
        $shippingFee = $meta['fee'];
        $shippingLabel = $meta['label'];
    } else {
        $distanceTier = null;
    }

    $totalEstimated = $basePrice + $shippingFee;
    $bookingCode = ikiw_generate_code('BK');

    $ins = $pdo->prepare(
        'INSERT INTO bookings
         (booking_code, service_id, service_name, estimated_price, shipping_fee, distance_tier, customer_name, customer_wa, service_type, address, distance_note, booking_date, booking_time, notes, status)
         VALUES
         (:code, :sid, :sname, :price, :ship, :dtier, :cname, :cwa, :stype, :addr, :dist, :bdate, :btime, :notes, "menunggu")'
    );
    $ins->execute([
        ':code'  => $bookingCode,
        ':sid'   => $serviceId,
        ':sname' => $serviceName,
        ':price' => $totalEstimated,
        ':ship'  => $shippingFee,
        ':dtier' => $distanceTier,
        ':cname' => mb_substr($customerName, 0, 100),
        ':cwa'   => $customerWa,
        ':stype' => $serviceType,
        ':addr'  => $serviceType === 'home_service' ? $address : null,
        ':dist'  => $serviceType === 'home_service' && $distanceNote !== '' ? mb_substr($distanceNote, 0, 160) : null,
        ':bdate' => $bookingDate,
        ':btime' => $bookingTime,
        ':notes' => $notes !== '' ? $notes : null,
    ]);

    $modeLabel = $serviceType === 'home_service' ? 'Siap Panggilan (Home Service)' : 'Pangkas di Studio';
    $waLines = [
        "Halo " . APP_NAME . ", saya ingin konfirmasi booking:",
        "",
        "Kode Booking: {$bookingCode}",
        "Nama: {$customerName}",
        "No. WA: {$customerWa}",
        "Layanan: {$serviceName} ({$modeLabel})",
    ];
    if ($serviceType === 'home_service') {
        $waLines[] = "Alamat: {$address}";
        $waLines[] = "Jarak/Ongkir: {$shippingLabel} (" . ikiw_rupiah($shippingFee) . ")";
        if ($distanceNote !== '') {
            $waLines[] = "Patokan: {$distanceNote}";
        }
    }
    $waLines[] = "Estimasi Total: " . ikiw_rupiah($totalEstimated);
    $waLines[] = "Jadwal: {$bookingDate} pukul {$bookingTime} WIB";
    if ($notes !== '') {
        $waLines[] = "Catatan: {$notes}";
    }
    $waUrl = 'https://wa.me/' . preg_replace('/\D+/', '', APP_WA) . '?text=' . rawurlencode(implode("\n", $waLines));

    api_json([
        'ok'      => true,
        'message' => 'Booking berhasil disimpan! Silakan lanjutkan konfirmasi via WhatsApp bila perlu.',
        'data'    => [
            'id'              => (int)$pdo->lastInsertId(),
            'booking_code'    => $bookingCode,
            'service_name'    => $serviceName,
            'shipping_fee'    => $shippingFee,
            'estimated_price' => $totalEstimated,
            'service_type'    => $serviceType,
            'booking_date'    => $bookingDate,
            'booking_time'    => $bookingTime,
            'status'          => 'menunggu',
            'wa_url'          => $waUrl,
        ],
    ], 201);
} catch (Throwable $e) {
    api_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
