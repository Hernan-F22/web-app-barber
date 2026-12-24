<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';

ikiw_start_session();
if (!ikiw_is_admin()) {
    http_response_code(401);
    exit('Akses ditolak. Silakan login admin.');
}

$type = trim((string)($_GET['type'] ?? 'bookings'));
$from = trim((string)($_GET['from'] ?? ''));
$to = trim((string)($_GET['to'] ?? ''));
$status = trim((string)($_GET['status'] ?? ''));

$pdo = get_db();
$filename = 'laporan-' . $type . '-' . date('Ymd-His') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');
if ($out === false) {
    exit;
}
// UTF-8 BOM agar rapi saat dibuka di Microsoft Excel
fwrite($out, "\xEF\xBB\xBF");

if ($type === 'ppob') {
    fputcsv($out, ['Kode Order', 'Tanggal', 'Kategori', 'Produk', 'No Tujuan/ID', 'Pemesan', 'No WA', 'Nominal', 'Biaya Admin', 'Total', 'Status', 'Catatan']);
    $where = [];
    $params = [];
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'DATE(created_at) >= :from';
        $params[':from'] = $from;
    }
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'DATE(created_at) <= :to';
        $params[':to'] = $to;
    }
    if ($status !== '' && $status !== 'all') {
        $where[] = 'status = :status';
        $params[':status'] = $status;
    }
    $sql = 'SELECT * FROM ppob_orders' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $r) {
        fputcsv($out, [
            $r['order_code'],
            $r['created_at'],
            $r['category'],
            $r['product_name'],
            $r['target_number'],
            $r['customer_name'],
            $r['customer_wa'],
            $r['amount'],
            $r['admin_fee'],
            $r['total_amount'],
            $r['status'],
            $r['notes']
        ]);
    }
} else {
    fputcsv($out, ['Kode Booking', 'Tanggal Booking', 'Jam', 'Nama', 'No WA', 'Tipe', 'Layanan', 'Alamat', 'Ongkir', 'Total Estimasi', 'Status', 'Catatan']);
    $where = [];
    $params = [];
    if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'booking_date >= :from';
        $params[':from'] = $from;
    }
    if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'booking_date <= :to';
        $params[':to'] = $to;
    }
    if ($status !== '' && $status !== 'all') {
        $where[] = 'status = :status';
        $params[':status'] = $status;
    }
    $sql = 'SELECT * FROM bookings' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY booking_date DESC, booking_time ASC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll() as $r) {
        fputcsv($out, [
            $r['booking_code'],
            $r['booking_date'],
            $r['booking_time'],
            $r['customer_name'],
            $r['customer_wa'],
            $r['service_type'],
            $r['service_name'],
            $r['address'],
            $r['shipping_fee'],
            $r['estimated_price'],
            $r['status'],
            $r['notes']
        ]);
    }
}

ikiw_log_activity($pdo, 'export_csv', "Export CSV {$type}");
fclose($out);
exit;
