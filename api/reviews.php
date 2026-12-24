<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = api_require_method(['GET', 'POST']);

try {
    $pdo = get_db();

    if ($method === 'GET') {
        $rows = $pdo->query(
            'SELECT id, customer_name, rating, service_type, comment, created_at
             FROM testimonials
             WHERE is_approved = 1
             ORDER BY id DESC
             LIMIT 12'
        )->fetchAll();
        api_json(['ok' => true, 'data' => $rows]);
    }

    $in = api_input();
    $name = trim((string)($in['customer_name'] ?? ''));
    $rating = max(1, min(5, (int)($in['rating'] ?? 5)));
    $serviceType = trim((string)($in['service_type'] ?? 'Pangkas Studio'));
    $comment = trim((string)($in['comment'] ?? ''));

    if ($name === '' || strlen($name) < 2) {
        api_json(['ok' => false, 'message' => 'Nama wajib diisi (minimal 2 karakter).'], 422);
    }
    if ($comment === '' || strlen($comment) < 5) {
        api_json(['ok' => false, 'message' => 'Ulasan singkat wajib diisi (minimal 5 karakter).'], 422);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO testimonials (customer_name, rating, service_type, comment, is_approved)
         VALUES (:name, :rating, :stype, :comment, 1)'
    );
    $stmt->execute([
        ':name'    => mb_substr($name, 0, 80),
        ':rating'  => $rating,
        ':stype'   => mb_substr($serviceType, 0, 40),
        ':comment' => mb_substr($comment, 0, 280),
    ]);

    api_json([
        'ok'      => true,
        'message' => 'Terima kasih! Ulasan Anda sudah ditampilkan.',
        'data'    => [
            'id'            => (int)$pdo->lastInsertId(),
            'customer_name' => $name,
            'rating'        => $rating,
            'service_type'  => $serviceType,
            'comment'       => $comment,
        ],
    ], 201);
} catch (Throwable $e) {
    api_json(['ok' => false, 'message' => $e->getMessage()], 500);
}
