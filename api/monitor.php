<?php
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
require_once __DIR__ . '/../config/db.php';

date_default_timezone_set('Asia/Manila');

try {
    $stmt = $pdo->query(
        "SELECT ql.counter_id, ql.ticket_number, c.name as category_name, c.id as category_id,
                co.name as counter_name, co.label as counter_label, ql.called_at, ql.status
         FROM queue_log ql
         JOIN categories c ON ql.category_id = c.id
         LEFT JOIN counters co ON ql.counter_id = co.id
         WHERE ql.status IN ('calling', 'serving')
         AND ql.id = (
             SELECT ql2.id FROM queue_log ql2
             WHERE ql2.counter_id = ql.counter_id AND ql2.status IN ('calling', 'serving')
             ORDER BY ql2.called_at DESC LIMIT 1
         )
         ORDER BY c.sort_order ASC, c.name ASC, ql.called_at ASC"
    );
    $nowServing = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query(
        "SELECT ql.ticket_number, c.name as category_name, c.prefix, c.id as category_id,
                ql.created_at,
                UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(ql.created_at) as wait_seconds,
                (SELECT COUNT(*) + 1 FROM queue_log ql2
                 WHERE ql2.status = 'waiting'
                 AND ql2.created_at < ql.created_at) as position
         FROM queue_log ql
         JOIN categories c ON ql.category_id = c.id
         WHERE ql.status = 'waiting'
         ORDER BY ql.created_at ASC
         LIMIT 30"
    );
    $waiting = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query(
        "SELECT ql.ticket_number, c.name as category_name, c.id as category_id
         FROM queue_log ql
         JOIN categories c ON ql.category_id = c.id
         WHERE ql.status = 'held'
         ORDER BY ql.created_at ASC"
    );
    $held = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->query(
        "SELECT DISTINCT u.assigned_counter as counter_id, co.name as counter_name,
                GROUP_CONCAT(DISTINCT cat.name ORDER BY cat.sort_order ASC) as categories,
                GROUP_CONCAT(DISTINCT cat.id ORDER BY cat.sort_order ASC) as category_ids
         FROM users u
         LEFT JOIN counters co ON u.assigned_counter = co.id
         LEFT JOIN teller_categories tc ON u.id = tc.user_id
         LEFT JOIN categories cat ON tc.category_id = cat.id AND cat.is_active = 1
         WHERE u.role = 'teller' AND u.is_active = 1 AND u.assigned_counter IS NOT NULL
         GROUP BY u.id, u.assigned_counter, co.name
         HAVING u.assigned_counter IS NOT NULL"
    );
    $activeTellers = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $tellersWithTickets = [];
    foreach ($nowServing as $s) {
        $cid = intval($s['counter_id']);
        $tellersWithTickets[$cid] = [
            'ticket_number' => $s['ticket_number'],
            'category_name' => $s['category_name']
        ];
    }

    $activeTellerList = [];
    foreach ($activeTellers as $t) {
        $cid = intval($t['counter_id']);
        $hasActiveTicket = isset($tellersWithTickets[$cid]);
        $entry = [
            'counter_id' => $cid,
            'counter_name' => $t['counter_name'] ?: ('Counter ' . $cid),
            'categories' => $t['categories'] ? explode(',', $t['categories']) : [],
            'category_ids' => $t['category_ids'] ? array_filter(array_map('intval', explode(',', $t['category_ids']))) : [],
            'ticket_number' => $hasActiveTicket ? $tellersWithTickets[$cid]['ticket_number'] : '-',
            'category_name' => $hasActiveTicket ? $tellersWithTickets[$cid]['category_name'] : '',
            'has_ticket' => $hasActiveTicket
        ];
        $activeTellerList[] = $entry;
    }

    echo json_encode([
        'success' => true,
        'now_serving' => $nowServing,
        'waiting' => $waiting,
        'held' => $held,
        'active_tellers' => $activeTellerList
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}