<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

api_require_method(['GET']);

try {
    $pdo = get_db();
    $group = isset($_GET['group']) ? trim((string)$_GET['group']) : '';
    $category = isset($_GET['category']) ? trim((string)$_GET['category']) : '';
    $mode = isset($_GET['mode']) ? trim((string)$_GET['mode']) : '';
    $search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
    $includeInactive = isset($_GET['all']) && $_GET['all'] === '1' && ikiw_is_admin();

    $where = [];
    $params = [];

    if (!$includeInactive) {
        $where[] = 'is_active = 1';
    }
    if (in_array($group, ['barber', 'ppob'], true)) {
        $where[] = 'group_type = :group';
        $params[':group'] = $group;
    }
    if ($category !== '' && strtolower($category) !== 'semua') {
        $where[] = 'category = :category';
        $params[':category'] = $category;
    }
    if (in_array($mode, ['studio', 'home_service'], true)) {
        $where[] = '(service_mode = :mode OR service_mode = "both")';
        $params[':mode'] = $mode;
    }
    if ($search !== '') {
        $where[] = '(name LIKE :q OR description LIKE :q OR category LIKE :q)';
        $params[':q'] = '%' . $search . '%';
    }

    $sql = 'SELECT id, group_type, category, service_mode, name, description, price, duration_minutes, badge, is_active, sort_order
            FROM services';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY sort_order ASC, id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    api_json([
        'ok'   => true,
        'data' => $rows,
    ]);
} catch (Throwable $e) {
    api_json([
        'ok'      => false,
        'message' => $e->getMessage(),
    ], 500);
}
