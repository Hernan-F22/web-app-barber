<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = api_require_method(['GET', 'POST']);

try {
    $pdo = get_db();

    if ($method === 'GET') {
        $limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));
        $category = isset($_GET['category']) ? trim((string)$_GET['category']) : '';

        $sql = 'SELECT id, order_code, category, product_name, customer_name, target_number,
                       amount, admin_fee, total_amount, notes, status, created_at
                FROM ppob_orders';
        $params = [];
        if ($category !== '' && strtolower($category) !== 'semua') {
            $sql .= ' WHERE category = :category';
            $params[':category'] = $category;
        }
        $sql .= ' ORDER BY id DESC LIMIT ' . $limit;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $isAdmin = ikiw_is_admin();
        $data = array_map(static function (array $row) use ($isAdmin): array {
            $row['target_display'] = $isAdmin ? $row['target_number'] : ikiw_mask_target((string)$row['target_number']);
            return $row;
        }, $rows);

        api_json(['ok' => true, 'data' => $data]);
    }

    // POST: buat pesanan PPOB baru
    $in = api_input();
    $category     = trim((string)($in['category'] ?? ''));
    $productName  = trim((string)($in['product_name'] ?? ''));
    $serviceId    = isset($in['service_id']) && $in['service_id'] !== '' ? (int)$in['service_id'] : null;
    $targetNumber = trim((string)($in['target_number'] ?? ''));
    $customerName = trim((string)($in['customer_name'] ?? ''));
    $customerWa   = ikiw_normalize_wa((string)($in['customer_wa'] ?? ''));
    $amountInput  = (int)preg_replace('/\D+/', '', (string)($in['amount'] ?? '0'));
    $notes        = trim((string)($in['notes'] ?? ''));

    if ($category === '') {
        api_json(['ok' => false, 'message' => 'Kategori PPOB wajib dipilih.'], 422);
    }
    if ($productName === '') {
        api_json(['ok' => false, 'message' => 'Nama produk PPOB wajib diisi atau dipilih.'], 422);
    }
    if ($targetNumber === '' || strlen($targetNumber) < 5) {
        api_json(['ok' => false, 'message' => 'Nomor tujuan / ID pelanggan wajib diisi dengan benar.'], 422);
    }

    $adminFee = 2500;
    $totalAmount = $amountInput;

    if ($serviceId !== null && $serviceId > 0) {
        $svcStmt = $pdo->prepare('SELECT id, category, name, price FROM services WHERE id = :id AND group_type = "ppob" AND is_active = 1 LIMIT 1');
        $svcStmt->execute([':id' => $serviceId]);
        $svc = $svcStmt->fetch();
        if ($svc) {
            $category = (string)$svc['category'];
            $productName = (string)$svc['name'];
            $svcPrice = (int)$svc['price'];
            if ($amountInput <= 0) {
                $totalAmount = $svcPrice;
                $amountInput = max(0, $svcPrice - $adminFee);
            } else {
                $totalAmount = $amountInput + $adminFee;
            }
        } else {
            $serviceId = null;
        }
    } else {
        if ($amountInput <= 0) {
            $amountInput = 0;
            $totalAmount = $adminFee;
        } else {
            $totalAmount = $amountInput + $adminFee;
        }
    }

    $orderCode = ikiw_generate_code('PP');

    $ins = $pdo->prepare(
        'INSERT INTO ppob_orders
         (order_code, service_id, category, product_name, customer_name, customer_wa, target_number, amount, admin_fee, total_amount, notes, status)
         VALUES
         (:code, :sid, :cat, :pname, :cname, :cwa, :target, :amount, :fee, :total, :notes, "menunggu")'
    );
    $ins->execute([
        ':code'   => $orderCode,
        ':sid'    => $serviceId,
        ':cat'    => mb_substr($category, 0, 60),
        ':pname'  => mb_substr($productName, 0, 120),
        ':cname'  => $customerName !== '' ? mb_substr($customerName, 0, 100) : null,
        ':cwa'    => $customerWa !== '' ? $customerWa : null,
        ':target' => mb_substr($targetNumber, 0, 80),
        ':amount' => max(0, $amountInput),
        ':fee'    => max(0, $adminFee),
        ':total'  => max(0, $totalAmount),
        ':notes'  => $notes !== '' ? mb_substr($notes, 0, 255) : null,
    ]);

    $waLines = [
        "Halo " . APP_NAME . ", saya ingin order PPOB:",
        "",
        "Kode Order: {$orderCode}",
        "Kategori: {$category}",
        "Produk: {$productName}",
        "No. Tujuan / ID Pelanggan: {$targetNumber}",
        "Estimasi Total: " . ikiw_rupiah($totalAmount),
    ];
    if ($customerName !== '') {
        $waLines[] = "Nama: {$customerName}";
    }
    if ($notes !== '') {
        $waLines[] = "Catatan: {$notes}";
    }
    $waUrl = 'https://wa.me/' . preg_replace('/\D+/', '', APP_WA) . '?text=' . rawurlencode(implode("\n", $waLines));

    api_json([
        'ok'      => true,
        'message' => 'Pesanan PPOB berhasil dicatat! Mohon tunggu konfirmasi atau kirim pesan WA.',
        'data'    => [
            'id'            => (int)$pdo->lastInsertId(),
            'order_code'    => $orderCode,
            'category'      => $category,
            'product_name'  => $productName,
            'target_number' => $targetNumber,
            'total_amount'  => $totalAmount,
            'status'        => 'menunggu',
            'wa_url'        => $waUrl,
        ],
    ], 201);
} catch (Throwable $e) {
    api_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
