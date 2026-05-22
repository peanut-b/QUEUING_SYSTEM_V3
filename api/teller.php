<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
session_start();

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teller', 'admin'])) {
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Invalid session - user not found']);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'call':
            $tellerId = $_SESSION['user_id'];
            $counterId = $_SESSION['counter_id'] ?? null;
            $categoryIds = $_SESSION['category_ids'] ?? [];

            if (empty($categoryIds)) {
                echo json_encode(['success' => false, 'error' => 'No categories assigned to this teller']);
                exit;
            }

            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT ql.id, ql.ticket_number, ql.category_id, c.name as category_name
                 FROM queue_log ql
                 JOIN categories c ON ql.category_id = c.id
                 WHERE ql.status = 'waiting' AND ql.category_id IN ($placeholders)
                 ORDER BY ql.created_at ASC
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute($categoryIds);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'No waiting tickets in your categories']);
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE queue_log SET status = 'calling', called_at = NOW(), teller_id = ?, counter_id = ?
                 WHERE id = ? AND status = 'waiting'"
            );
            $stmt->execute([$tellerId, $counterId, $ticket['id']]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Ticket already taken']);
                exit;
            }

            $ticket['counter_id'] = $counterId;
            $ticket['teller_id'] = $tellerId;
            $ticket['called_at'] = date('Y-m-d H:i:s');

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'ticket' => $ticket,
                'counter_id' => $counterId,
                'counter_name' => $_SESSION['counter_name'] ?? '',
                'teller_name' => $_SESSION['username'] ?? ''
            ]);
            exit;

        case 'recall':
            $tellerId = $_SESSION['user_id'];

            $stmt = $pdo->prepare(
                "SELECT ql.id, ql.ticket_number, c.name as category_name,
                        co.name as counter_name, ql.called_at, ql.category_id, ql.counter_id
                 FROM queue_log ql
                 JOIN categories c ON ql.category_id = c.id
                 LEFT JOIN counters co ON ql.counter_id = co.id
                 WHERE ql.teller_id = ? AND ql.status = 'serving'
                 LIMIT 1"
            );
            $stmt->execute([$tellerId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                $stmt = $pdo->prepare(
                    "SELECT ql.id, ql.ticket_number, c.name as category_name,
                            co.name as counter_name, ql.called_at, ql.category_id, ql.counter_id
                     FROM queue_log ql
                     JOIN categories c ON ql.category_id = c.id
                     LEFT JOIN counters co ON ql.counter_id = co.id
                     WHERE ql.teller_id = ? AND ql.status = 'calling'
                     ORDER BY ql.called_at DESC LIMIT 1"
                );
                $stmt->execute([$tellerId]);
                $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
            }

            if (!$ticket) {
                echo json_encode(['success' => false, 'error' => 'No active ticket to recall']);
                exit;
            }

            echo json_encode([
                'success' => true,
                'ticket' => $ticket,
                'counter_id' => $ticket['counter_id'] ?? null,
                'counter_name' => $ticket['counter_name'] ?? ''
            ]);
            exit;

        case 'hold':
            $tellerId = $_SESSION['user_id'];

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT ql.id, ql.ticket_number FROM queue_log ql
                 WHERE ql.teller_id = ? AND ql.status = 'calling'
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute([$tellerId]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$current) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'No active ticket to hold']);
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE queue_log SET status = 'held' WHERE id = ? AND teller_id = ? AND status = 'calling'"
            );
            $stmt->execute([$current['id'], $tellerId]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Ticket already modified']);
                exit;
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'held_ticket_id' => $current['id'], 'ticket_number' => $current['ticket_number']]);
            exit;

        case 'serve':
            $tellerId = $_SESSION['user_id'];

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT ql.id, ql.ticket_number, ql.status, ql.counter_id
                 FROM queue_log ql
                 WHERE ql.teller_id = ? AND ql.status IN ('calling', 'serving')
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute([$tellerId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'No active ticket']);
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE queue_log SET status = 'completed', completed_at = NOW(), served_at = NOW()
                 WHERE id = ? AND teller_id = ? AND status IN ('calling', 'serving')"
            );
            $stmt->execute([$ticket['id'], $tellerId]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Ticket already modified']);
                exit;
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'completed_ticket' => $ticket]);
            exit;

        case 'skip':
            $tellerId = $_SESSION['user_id'];

            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT ql.id FROM queue_log ql
                 WHERE ql.teller_id = ? AND ql.status IN ('calling', 'serving')
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute([$tellerId]);
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'No active ticket']);
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE queue_log SET status = 'missed', completed_at = NOW()
                 WHERE id = ? AND teller_id = ? AND status IN ('calling', 'serving')"
            );
            $stmt->execute([$ticket['id'], $tellerId]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Ticket already modified']);
                exit;
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'ticket_id' => $ticket['id']]);
            exit;

        case 'recall_held':
            $tellerId = $_SESSION['user_id'];
            $counterId = $_SESSION['counter_id'] ?? null;
            $categoryIds = $_SESSION['category_ids'] ?? [];

            if (empty($categoryIds)) {
                echo json_encode(['success' => false, 'error' => 'No categories assigned to this teller']);
                exit;
            }

            $placeholders = implode(',', array_fill(0, count($categoryIds), '?'));
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "SELECT ql.id, ql.ticket_number, ql.category_id, c.name as category_name
                 FROM queue_log ql
                 JOIN categories c ON ql.category_id = c.id
                 WHERE ql.status = 'held' AND ql.teller_id = ? AND ql.category_id IN ($placeholders)
                 ORDER BY ql.created_at ASC
                 LIMIT 1
                 FOR UPDATE"
            );
            $stmt->execute(array_merge([$tellerId], $categoryIds));
            $ticket = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$ticket) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'No held tickets']);
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE queue_log SET status = 'calling', called_at = NOW(), counter_id = ?
                 WHERE id = ? AND status = 'held' AND teller_id = ?"
            );
            $stmt->execute([$counterId, $ticket['id'], $tellerId]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                echo json_encode(['success' => false, 'error' => 'Ticket already modified']);
                exit;
            }

            $pdo->commit();
            $ticket['called_at'] = date('Y-m-d H:i:s');
            $ticket['counter_id'] = $counterId;
            echo json_encode([
                'success' => true,
                'ticket' => $ticket,
                'counter_id' => $counterId,
                'counter_name' => $_SESSION['counter_name'] ?? ''
            ]);
            exit;

        case 'get_held':
            $tellerId = $_SESSION['user_id'];
            $stmt = $pdo->prepare(
                "SELECT ql.id, ql.ticket_number, c.name as category_name,
                        ql.created_at, UNIX_TIMESTAMP(NOW()) - UNIX_TIMESTAMP(ql.created_at) as wait_seconds
                 FROM queue_log ql
                 JOIN categories c ON ql.category_id = c.id
                 WHERE ql.status = 'held' AND ql.teller_id = ?
                 ORDER BY ql.created_at ASC"
            );
            $stmt->execute([$tellerId]);
            $held = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'held' => $held]);
            exit;

        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
            exit;
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}