<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);

$date = trim((string)($_GET['date'] ?? date('Y-m-d')));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    api_json(['ok' => false, 'message' => 'Format tanggal tidak valid.'], 422);
}

try {
    $pdo = get_db();
    $settings = ikiw_get_settings($pdo);
    $allSlots = ikiw_build_slots(
        $settings['open_time'] ?? '09:00',
        $settings['close_time'] ?? '21:00',
        (int)($settings['slot_interval'] ?? 30)
    );

    $stmt = $pdo->prepare(
        "SELECT booking_time FROM bookings
         WHERE booking_date = :d AND status IN ('menunggu', 'dikonfirmasi', 'proses')"
    );
    $stmt->execute([':d' => $date]);
    $booked = array_column($stmt->fetchAll(), 'booking_time');
    $bookedSet = array_flip(array_map('strval', $booked));

    $result = array_map(static function (string $time) use ($bookedSet): array {
        return [
            'time'      => $time,
            'available' => !isset($bookedSet[$time]),
        ];
    }, $allSlots);

    api_json([
        'ok'         => true,
        'date'       => $date,
        'store_open' => ($settings['store_open'] ?? '1') === '1',
        'interval'   => (int)($settings['slot_interval'] ?? 30),
        'slots'      => $result,
    ]);
} catch (Throwable $e) {
    api_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
