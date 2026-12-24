<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);

$code = strtoupper(trim((string)($_GET['code'] ?? '')));
if ($code === '' || strlen($code) < 5) {
    api_json(['ok' => false, 'message' => 'Masukkan kode booking atau kode order PPOB yang valid (contoh: BK-IKIW-103 atau PP-IKIW-201).'], 422);
}

try {
    $pdo = get_db();

    // Cek di bookings
    $bk = $pdo->prepare(
        'SELECT booking_code, service_name, estimated_price, shipping_fee, customer_name,
                service_type, booking_date, booking_time, status, created_at
         FROM bookings WHERE UPPER(booking_code) = :code LIMIT 1'
    );
    $bk->execute([':code' => $code]);
    $booking = $bk->fetch();
    if ($booking) {
        $parts = preg_split('/\s+/', trim((string)$booking['customer_name'])) ?: [];
        $masked = ($parts[0] ?? 'Pelanggan') . (count($parts) > 1 ? ' ' . strtoupper(substr($parts[1], 0, 1)) . '.' : '');
        $st = ikiw_status_meta((string)$booking['status']);
        api_json([
            'ok' => true,
            'type' => 'booking',
            'data' => [
                'code'           => $booking['booking_code'],
                'title'          => $booking['service_name'],
                'customer'       => $masked,
                'mode'           => $booking['service_type'] === 'home_service' ? 'Siap Panggilan (Home Service)' : 'Di Studio',
                'schedule'       => $booking['booking_date'] . ' • ' . $booking['booking_time'] . ' WIB',
                'shipping_fee'   => (int)$booking['shipping_fee'],
                'total'          => (int)$booking['estimated_price'],
                'status'         => $booking['status'],
                'status_label'   => $st['label'],
                'status_class'   => $st['class'],
            ],
        ]);
    }

    // Cek di ppob_orders
    $pp = $pdo->prepare(
        'SELECT order_code, category, product_name, target_number, total_amount, status, created_at
         FROM ppob_orders WHERE UPPER(order_code) = :code LIMIT 1'
    );
    $pp->execute([':code' => $code]);
    $order = $pp->fetch();
    if ($order) {
        $st = ikiw_status_meta((string)$order['status']);
        api_json([
            'ok' => true,
            'type' => 'ppob',
            'data' => [
                'code'         => $order['order_code'],
                'title'        => $order['product_name'],
                'category'     => $order['category'],
                'target'       => ikiw_mask_target((string)$order['target_number']),
                'total'        => (int)$order['total_amount'],
                'created_at'   => $order['created_at'],
                'status'       => $order['status'],
                'status_label' => $st['label'],
                'status_class' => $st['class'],
            ],
        ]);
    }

    api_json(['ok' => false, 'message' => "Kode \"{$code}\" tidak ditemukan. Pastikan penulisan kode sudah benar."], 404);
} catch (Throwable $e) {
    api_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
