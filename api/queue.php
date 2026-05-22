<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

try {
    $where = [];
    $params = [];

    $tellerId = intval($_GET['teller_id'] ?? 0);
    if ($tellerId > 0) {
        $where[] = "teller_id = ?";
        $params[] = $tellerId;
    }

    $categoryIds = $_GET['category_ids'] ?? '';
    if (!empty($categoryIds)) {
        $ids = array_filter(array_map('intval', explode(',', $categoryIds)), fn($v) => $v > 0);
        if (!empty($ids)) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $where[] = "category_id IN ($placeholders)";
            $params = array_merge($params, $ids);
        }
    }

    $status = $_GET['status'] ?? '';
    if (!empty($status) && in_array($status, ['waiting', 'calling', 'serving', 'held', 'completed', 'missed'])) {
        $where[] = "status = ?";
        $params[] = $status;
    }

    $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

    $stmt = $pdo->prepare(
        "SELECT ql.id, ql.ticket_number, c.name as category_name, c.prefix, ql.status, ql.created_at,
                UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(ql.created_at) as wait_seconds,
                (SELECT COUNT(*) + 1 FROM queue_log ql2
                 WHERE ql2.status = 'waiting' AND ql2.category_id = ql.category_id
                 AND ql2.created_at < ql.created_at) as position
         FROM queue_log ql
         JOIN categories c ON ql.category_id = c.id
         $whereClause
         ORDER BY ql.created_at ASC"
    );
    $stmt->execute($params);
    $tickets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $result = [
        'waiting' => [],
        'calling' => [],
        'serving' => [],
        'held' => [],
        'completed' => [],
        'missed' => [],
    ];

    foreach ($tickets as $ticket) {
        $statusKey = $ticket['status'];
        $result[$statusKey][] = $ticket;
    }

    echo json_encode(['success' => true, 'queue' => $result]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}