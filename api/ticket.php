<?php
date_default_timezone_set('Asia/Manila');
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/printer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$categoryId = intval($_POST['category_id'] ?? 0);
if ($categoryId <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT id, name, prefix FROM categories WHERE id = ? AND is_active = 1");
    $stmt->execute([$categoryId]);
    $category = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$category) {
        throw new Exception('Category not found or inactive');
    }

    $today = date('Y-m-d');
    $prefix = $category['prefix'];

    $stmt = $pdo->prepare(
        "INSERT INTO daily_counter (prefix, count_date, last_number) VALUES (?, ?, 0)
         ON DUPLICATE KEY UPDATE last_number = last_number + 1"
    );
    $stmt->execute([$prefix, $today]);

    $stmt = $pdo->prepare("SELECT last_number FROM daily_counter WHERE prefix = ? AND count_date = ?");
    $stmt->execute([$prefix, $today]);
    $counter_row = $stmt->fetch(PDO::FETCH_ASSOC);
    $ticketNum = $counter_row['last_number'];

    $ticketNumber = strtoupper($prefix) . '-' . str_pad($ticketNum, 3, '0', STR_PAD_LEFT);

    $stmt = $pdo->prepare(
        "INSERT INTO queue_log (ticket_number, category_id, status, created_at) VALUES (?, ?, 'waiting', NOW())"
    );
    $stmt->execute([$ticketNumber, $categoryId]);
    $ticketId = $pdo->lastInsertId();

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) + 1 as position FROM queue_log WHERE category_id = ? AND status = 'waiting' AND created_at < (SELECT created_at FROM queue_log WHERE id = ?)"
    );
    $stmt->execute([$categoryId, $ticketId]);
    $position = $stmt->fetchColumn();

    $stmt = $pdo->query(
        "SELECT AVG(TIMESTAMPDIFF(SECOND, ql.created_at, ql.completed_at)) as avg_wait
         FROM queue_log ql
         WHERE ql.status = 'completed' AND ql.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
    );
    $avgRow = $stmt->fetch(PDO::FETCH_ASSOC);
    $avgServeSeconds = $avgRow['avg_wait'] ? (float)$avgRow['avg_wait'] : 300;
    $avgServeMinutes = round($avgServeSeconds / 60, 1);

    $estimatedWait = $position * $avgServeMinutes;

    $stmt = $pdo->prepare("SELECT created_at FROM queue_log WHERE id = ?");
    $stmt->execute([$ticketId]);
    $createdAt = $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT ticket_header, ticket_footer, show_date, show_time, printer_ip, printer_port FROM system_settings WHERE id = 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);
    $printerIp = $settings['printer_ip'] ?: '192.168.1.25';
    $printerPort = intval($settings['printer_port']) ?: 9100;

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'ticket_number' => $ticketNumber,
        'category_name' => $category['name'],
        'prefix' => $prefix,
        'position' => (int)$position,
        'estimated_wait_minutes' => max(1, round($estimatedWait)),
        'avg_wait_per_ticket_min' => $avgServeMinutes,
        'created_at' => $createdAt,
        'ticket_id' => (int)$ticketId
    ]);

    $printData = buildTicketEsc(
        $ticketNumber,
        $category['name'],
        $settings['ticket_header'] ?: '',
        $settings['ticket_footer'] ?: '',
        $settings['show_date'] ?? 1,
        $settings['show_time'] ?? 1,
        $createdAt
    );

    $socket = @fsockopen($printerIp, $printerPort, $errno, $errstr, 1);
    if ($socket) {
        fwrite($socket, $printData);
        usleep(200000);
        fclose($socket);
    }

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}