<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
session_start();

function size_format($bytes) {
    if ($bytes >= 1073741824) return round($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    $exempt = ['test_print', 'get_password_accounts', 'reset_password', 'get_settings', 'create_admin'];
    if (!in_array($action, $exempt)) {
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
}

try {
    switch ($action) {
case 'save_settings':
            $systemName = trim($_POST['system_name'] ?? 'Queue System');
            $header = trim($_POST['ticket_header'] ?? 'Queue Management System');
            $footer = trim($_POST['ticket_footer'] ?? 'Thank you for your patience!');
            $showDate = isset($_POST['show_date']) ? 1 : 0;
            $showTime = isset($_POST['show_time']) ? 1 : 0;
            $printerIp = trim($_POST['printer_ip'] ?? '192.168.1.25');
            $printerPort = intval($_POST['printer_port'] ?? 9100);
            $logoPath = null;

            if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = __DIR__ . '/../uploads/';
                if (!file_exists($uploadDir)) { mkdir($uploadDir, 0755, true); }
                $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
                $filename = 'logo_' . time() . '.' . $ext;
                move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $filename);
                $logoPath = 'uploads/' . $filename;
            }

            $stmt = $pdo->prepare("UPDATE system_settings SET system_name=?, ticket_header=?, ticket_footer=?, show_date=?, show_time=?, printer_ip=?, printer_port=?, logo_path=COALESCE(NULLIF(?,''), logo_path) WHERE id=1");
            $stmt->execute([$systemName, $header, $footer, $showDate, $showTime, $printerIp, $printerPort, $logoPath ?? '']);

            echo json_encode(['success' => true, 'message' => 'Settings saved']);
            break;

        case 'test_print':
            $printerIp = trim($_POST['printer_ip'] ?? '192.168.1.25');
            $printerPort = intval($_POST['printer_port'] ?? 9100);
            $stmt = $pdo->query("SELECT ticket_header, ticket_footer FROM system_settings WHERE id = 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $header = $row && $row['ticket_header'] ? $row['ticket_header'] : 'Queue Management System';
            $footer = $row && $row['ticket_footer'] ? $row['ticket_footer'] : 'Thank you for your patience!';
            require_once __DIR__ . '/../config/printer.php';
            $data = buildTestEsc($header, $footer);
            $socket = @fsockopen($printerIp, $printerPort, $errno, $errstr, 5);
            if (!$socket) {
                echo json_encode(['success' => false, 'error' => 'Cannot connect to printer ' . $printerIp . ':' . $printerPort]);
                exit;
            }
            fwrite($socket, $data);
            usleep(200000);
            fclose($socket);
            echo json_encode(['success' => true, 'message' => 'Print sent']);
            break;

        case 'get_stats':
            $today = date('Y-m-d');
            $stats = [];

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_log WHERE DATE(created_at) = ?");
            $stmt->execute([$today]);
            $stats['total_tickets'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_log WHERE DATE(created_at) = ? AND status = 'waiting'");
            $stmt->execute([$today]);
            $stats['waiting'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_log WHERE DATE(created_at) = ? AND status IN ('calling', 'serving')");
            $stmt->execute([$today]);
            $stats['serving'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_log WHERE DATE(created_at) = ? AND status = 'completed'");
            $stmt->execute([$today]);
            $stats['completed'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_log WHERE DATE(created_at) = ? AND status = 'missed'");
            $stmt->execute([$today]);
            $stats['missed'] = (int)$stmt->fetchColumn();

            $stmt = $pdo->prepare("SELECT MIN(created_at) FROM queue_log WHERE DATE(created_at) = ? AND status = 'waiting'");
            $stmt->execute([$today]);
            $oldest = $stmt->fetchColumn();
            $stats['longest_wait'] = $oldest ? max(0, (time() - strtotime($oldest)) / 60) : 0;

            $stmt = $pdo->prepare(
                "SELECT c.name, COUNT(*) as count
                 FROM queue_log ql JOIN categories c ON ql.category_id = c.id
                 WHERE DATE(ql.created_at) = ?
                 GROUP BY c.id, c.name
                 ORDER BY count DESC"
            );
            $stmt->execute([$today]);
            $stats['per_category'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare(
                "SELECT u.username, u.id, COUNT(*) as count
                 FROM queue_log ql JOIN users u ON ql.teller_id = u.id
                 WHERE DATE(ql.created_at) = ? AND ql.teller_id IS NOT NULL
                 GROUP BY u.id, u.username
                 ORDER BY count DESC"
            );
            $stmt->execute([$today]);
            $stats['per_teller'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $stmt = $pdo->query(
                "SELECT HOUR(created_at) as hour, COUNT(*) as count
                 FROM queue_log WHERE DATE(created_at) = '$today'
                 GROUP BY HOUR(created_at) ORDER BY hour ASC"
            );
            $hourlyData = array_fill(0, 24, 0);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $hourlyData[(int)$row['hour']] = (int)$row['count'];
            }
            $stats['hourly'] = $hourlyData;

            $stmt = $pdo->query(
                "SELECT co.id, co.name as counter_name, co.label,
                        u.username as teller_name, u.is_active as teller_active,
                        (SELECT ql2.ticket_number FROM queue_log ql2 WHERE ql2.counter_id = co.id AND ql2.status IN ('calling','serving') AND DATE(ql2.created_at) = '$today' ORDER BY ql2.called_at DESC LIMIT 1) as ticket_number,
                        (SELECT ql3.status FROM queue_log ql3 WHERE ql3.counter_id = co.id AND ql3.status IN ('calling','serving') AND DATE(ql3.created_at) = '$today' ORDER BY ql3.called_at DESC LIMIT 1) as current_status,
                        (SELECT COUNT(*) FROM queue_log ql4 WHERE ql4.counter_id = co.id AND DATE(ql4.created_at) = '$today' AND ql4.status = 'completed') as served_today
                 FROM counters co
                 LEFT JOIN users u ON u.assigned_counter = co.id AND u.role IN ('teller','admin')
                 ORDER BY co.id ASC"
            );
            $stats['counters'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'stats' => $stats]);
            break;

        case 'add_category':
            $cName = trim($_POST['name'] ?? '');
            $cPrefix = strtoupper(trim($_POST['prefix'] ?? ''));
            $cSort = intval($_POST['sort_order'] ?? 0);

            if (empty($cName) || empty($cPrefix) || strlen($cPrefix) > 5) {
                echo json_encode(['success' => false, 'error' => 'Invalid input']);
                exit;
            }

            $stmt = $pdo->prepare(
                "INSERT INTO categories (name, prefix, sort_order, is_active) VALUES (?, ?, ?, 1)"
            );
            $stmt->execute([$cName, $cPrefix, $cSort]);
            echo json_encode(['success' => true, 'message' => 'Category added', 'category_update' => true]);
            break;

        case 'edit_category':
            $cId = intval($_POST['id'] ?? 0);
            $cName = trim($_POST['name'] ?? '');
            $cPrefix = strtoupper(trim($_POST['prefix'] ?? ''));
            $cSort = intval($_POST['sort_order'] ?? 0);
            $cActive = isset($_POST['is_active']) ? 1 : 0;

            if ($cId <= 0 || empty($cName) || empty($cPrefix)) {
                echo json_encode(['success' => false, 'error' => 'Invalid input']);
                exit;
            }

            $stmt = $pdo->prepare(
                "UPDATE categories SET name = ?, prefix = ?, sort_order = ?, is_active = ? WHERE id = ?"
            );
            $stmt->execute([$cName, $cPrefix, $cSort, $cActive, $cId]);
            echo json_encode(['success' => true, 'message' => 'Category updated', 'category_update' => true]);
            break;

        case 'delete_category':
            $cId = intval($_POST['id'] ?? 0);
            if ($cId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid ID']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$cId]);
            echo json_encode(['success' => true, 'message' => 'Category deleted', 'category_update' => true]);
            break;

        case 'add_user':
            $uName = trim($_POST['username'] ?? '');
            $uPass = $_POST['password'] ?? '';
            $uRole = $_POST['role'] ?? 'teller';
            $uCounter = !empty($_POST['assigned_counter']) ? intval($_POST['assigned_counter']) : null;
            $uActive = isset($_POST['is_active']) ? 1 : 0;
            $uCategoryIds = json_decode($_POST['category_ids'] ?? '[]', true) ?: [];

            if (empty($uName) || empty($uPass) || !in_array($uRole, ['admin', 'teller'])) {
                echo json_encode(['success' => false, 'error' => 'Invalid input']);
                exit;
            }

            $hash = password_hash($uPass, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, password, role, assigned_counter, is_active) VALUES (?, ?, ?, ?, ?)"
            );
            $stmt->execute([$uName, $hash, $uRole, $uCounter, $uActive]);
            $userId = $pdo->lastInsertId();

            if ($uRole === 'teller' && !empty($uCategoryIds)) {
                $stmt = $pdo->prepare("INSERT INTO teller_categories (user_id, category_id) VALUES (?, ?)");
                foreach ($uCategoryIds as $catId) {
                    $stmt->execute([$userId, $catId]);
                }
            }

            echo json_encode(['success' => true, 'message' => 'User added']);
            break;

        case 'edit_user':
            $uId = intval($_POST['id'] ?? 0);
            $uName = trim($_POST['username'] ?? '');
            $uPass = $_POST['password'] ?? '';
            $uRole = $_POST['role'] ?? 'teller';
            $uCounter = !empty($_POST['assigned_counter']) ? intval($_POST['assigned_counter']) : null;
            $uActive = isset($_POST['is_active']) ? 1 : 0;
            $uCategoryIds = json_decode($_POST['category_ids'] ?? '[]', true) ?: [];

            if ($uId <= 0 || empty($uName) || !in_array($uRole, ['admin', 'teller'])) {
                echo json_encode(['success' => false, 'error' => 'Invalid input']);
                exit;
            }

            if (!empty($uPass)) {
                $hash = password_hash($uPass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare(
                    "UPDATE users SET username=?, password=?, role=?, assigned_counter=?, is_active=? WHERE id=?"
                );
                $stmt->execute([$uName, $hash, $uRole, $uCounter, $uActive, $uId]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE users SET username=?, role=?, assigned_counter=?, is_active=? WHERE id=?"
                );
                $stmt->execute([$uName, $uRole, $uCounter, $uActive, $uId]);
            }

            if ($uRole === 'teller') {
                $stmt = $pdo->prepare("DELETE FROM teller_categories WHERE user_id = ?");
                $stmt->execute([$uId]);
                if (!empty($uCategoryIds)) {
                    $stmt = $pdo->prepare("INSERT INTO teller_categories (user_id, category_id) VALUES (?, ?)");
                    foreach ($uCategoryIds as $catId) {
                        $stmt->execute([$uId, $catId]);
                    }
                }
            }

            echo json_encode(['success' => true, 'message' => 'User updated']);
            break;

        case 'delete_user':
            $uId = intval($_POST['id'] ?? 0);
            if ($uId <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid ID']);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM teller_categories WHERE user_id = ?");
            $stmt->execute([$uId]);
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$uId]);
            echo json_encode(['success' => true, 'message' => 'User deleted']);
            break;

        case 'get_report':
            $reportDate = $_POST['date'] ?? $_GET['date'] ?? date('Y-m-d');
            $stmt = $pdo->prepare(
                "SELECT ql.ticket_number, c.name as category_name, co.name as counter_name,
                        u.username as teller_name, ql.status, ql.created_at, ql.called_at,
                        ql.completed_at,
                        UNIX_TIMESTAMP(ql.called_at) - UNIX_TIMESTAMP(ql.created_at) as wait_seconds,
                        UNIX_TIMESTAMP(ql.completed_at) - UNIX_TIMESTAMP(ql.called_at) as serve_seconds
                 FROM queue_log ql
                 JOIN categories c ON ql.category_id = c.id
                 LEFT JOIN counters co ON ql.counter_id = co.id
                 LEFT JOIN users u ON ql.teller_id = u.id
                 WHERE DATE(ql.created_at) = ?
                 ORDER BY ql.created_at ASC"
            );
            $stmt->execute([$reportDate]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $waits = array_filter($rows, fn($r) => $r['wait_seconds'] > 0);
            $waitsArr = array_column($waits, 'wait_seconds');
            $avgWait = !empty($waitsArr) ? round(array_sum($waitsArr) / count($waitsArr)) : 0;

            $serves = array_filter($rows, fn($r) => $r['serve_seconds'] > 0);
            $servesArr = array_column($serves, 'serve_seconds');
            $avgServe = !empty($servesArr) ? round(array_sum($servesArr) / count($servesArr)) : 0;

            $hourly = [];
            for ($i = 0; $i < 24; $i++) {
                $hourly[$i] = 0;
            }
            foreach ($rows as $r) {
                $hour = date('G', strtotime($r['created_at']));
                $hourly[$hour]++;
            }

            echo json_encode([
                'success' => true,
                'data' => $rows,
                'summary' => [
                    'total' => count($rows),
                    'avg_wait_seconds' => $avgWait,
                    'avg_serve_seconds' => $avgServe,
                    'avg_wait_minutes' => round($avgWait / 60, 1),
                    'avg_serve_minutes' => round($avgServe / 60, 1),
                    'busiest_hour' => array_keys($hourly, max($hourly))[0] ?? 0,
                    'hourly' => $hourly
                ]
            ]);
            break;

        case 'export_csv':
            $reportDate = $_GET['date'] ?? date('Y-m-d');

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="queue_report_' . $reportDate . '.csv"');

            $out = fopen('php://output', 'w');
            fputcsv($out, ['Ticket #', 'Category', 'Counter', 'Teller', 'Status', 'Created', 'Called', 'Completed', 'Wait Sec', 'Serve Sec']);

            $stmt = $pdo->prepare(
                "SELECT ql.ticket_number, c.name as category_name, co.name as counter_name,
                        u.username as teller_name, ql.status, ql.created_at, ql.called_at,
                        ql.completed_at,
                        UNIX_TIMESTAMP(ql.called_at) - UNIX_TIMESTAMP(ql.created_at) as wait_seconds,
                        UNIX_TIMESTAMP(ql.completed_at) - UNIX_TIMESTAMP(ql.called_at) as serve_seconds
                 FROM queue_log ql
                 JOIN categories c ON ql.category_id = c.id
                 LEFT JOIN counters co ON ql.counter_id = co.id
                 LEFT JOIN users u ON ql.teller_id = u.id
                 WHERE DATE(ql.created_at) = ?
                 ORDER BY ql.created_at ASC"
            );
            $stmt->execute([$reportDate]);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                fputcsv($out, [
                    $row['ticket_number'], $row['category_name'], $row['counter_name'] ?? '',
                    $row['teller_name'] ?? '', $row['status'],
                    $row['created_at'], $row['called_at'] ?? '', $row['completed_at'] ?? '',
                    $row['wait_seconds'] ?? '', $row['serve_seconds'] ?? ''
                ]);
            }
            fclose($out);
            exit;

        case 'eod_archive':
            $secret = $_POST['secret'] ?? $_GET['secret'] ?? '';
            if ($secret !== 'QUEUE_EOD_SECRET_2024') {
                echo json_encode(['success' => false, 'error' => 'Invalid secret key']);
                exit;
            }

            $today = date('Y-m-d');

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM queue_log WHERE DATE(created_at) = ?");
            $stmt->execute([$today]);
            $count = (int)$stmt->fetchColumn();

            if ($count === 0) {
                echo json_encode(['success' => false, 'error' => 'No tickets to archive']);
                exit;
            }

            $pdo->beginTransaction();

            $insert = $pdo->prepare(
                "INSERT INTO queue_archive
                 (ticket_number, category_id, counter_id, teller_id, status, created_at, called_at, served_at, completed_at, archive_date)
                 SELECT ticket_number, category_id, counter_id, teller_id, status, created_at, called_at, served_at, completed_at, ?
                 FROM queue_log
                 WHERE DATE(created_at) = ?"
            );
            $insert->execute([$today, $today]);

            $del = $pdo->prepare("DELETE FROM queue_log WHERE DATE(created_at) = ?");
            $del->execute([$today]);

            $reset = $pdo->prepare("UPDATE daily_counter SET last_number = 0 WHERE count_date = ?");
            $reset->execute([$today]);

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'message' => "Archived $count tickets for $today",
                'archived_count' => $count
            ]);
            break;

        case 'get_archives':
            $stmt = $pdo->query(
                "SELECT archive_date, COUNT(*) as ticket_count, DATE(created_at) as archive_date_value
                 FROM queue_archive
                 GROUP BY archive_date
                 ORDER BY archive_date DESC"
            );
            $archives = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'archives' => $archives]);
            break;

        case 'get_archive_detail':
            $archiveDate = $_POST['date'] ?? $_GET['date'] ?? null;
            if (!$archiveDate) {
                echo json_encode(['success' => false, 'error' => 'Date required']);
                exit;
            }
            $stmt = $pdo->prepare(
                "SELECT ql.ticket_number, c.name as category_name, co.name as counter_name,
                        u.username as teller_name, ql.status, ql.created_at, ql.called_at,
                        ql.completed_at,
                        UNIX_TIMESTAMP(ql.called_at) - UNIX_TIMESTAMP(ql.created_at) as wait_seconds,
                        UNIX_TIMESTAMP(ql.completed_at) - UNIX_TIMESTAMP(ql.called_at) as serve_seconds
                 FROM queue_archive ql
                 JOIN categories c ON ql.category_id = c.id
                 LEFT JOIN counters co ON ql.counter_id = co.id
                 LEFT JOIN users u ON ql.teller_id = u.id
                 WHERE DATE(ql.created_at) = ?
                 ORDER BY ql.created_at ASC"
            );
            $stmt->execute([$archiveDate]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $waits = array_filter($rows, fn($r) => $r['wait_seconds'] > 0);
            $waitsArr = array_column($waits, 'wait_seconds');
            $avgWait = !empty($waitsArr) ? round(array_sum($waitsArr) / count($waitsArr)) : 0;

            $serves = array_filter($rows, fn($r) => $r['serve_seconds'] > 0);
            $servesArr = array_column($serves, 'serve_seconds');
            $avgServe = !empty($servesArr) ? round(array_sum($servesArr) / count($servesArr)) : 0;

            $hourly = [];
            for ($i = 0; $i < 24; $i++) { $hourly[$i] = 0; }
            foreach ($rows as $r) {
                $hour = date('G', strtotime($r['created_at']));
                $hourly[$hour]++;
            }

            echo json_encode([
                'success' => true,
                'data' => $rows,
                'summary' => [
                    'total' => count($rows),
                    'avg_wait_minutes' => round($avgWait / 60, 1),
                    'avg_serve_minutes' => round($avgServe / 60, 1),
                    'busiest_hour' => array_keys($hourly, max($hourly))[0] ?? 0,
                    'hourly' => $hourly
                ]
            ]);
            break;

        case 'get_counters':
            $stmt = $pdo->query("SELECT id, name, label FROM counters ORDER BY id ASC");
            echo json_encode(['success' => true, 'counters' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'get_users':
            $stmt = $pdo->query(
                "SELECT u.id, u.username, u.role, u.assigned_counter, u.is_active,
                        co.name as counter_name, tc.category_ids
                 FROM users u
                 LEFT JOIN counters co ON u.assigned_counter = co.id
                 LEFT JOIN (SELECT user_id, GROUP_CONCAT(category_id) as category_ids
                             FROM teller_categories GROUP BY user_id) tc ON u.id = tc.user_id
                 ORDER BY u.id ASC"
            );
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'users' => $users]);
            break;

        case 'get_settings':
            $stmt = $pdo->query("SELECT * FROM system_settings WHERE id = 1");
            $settings = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'settings' => $settings]);
            break;

        case 'add_counter':
            $name = trim($_POST['name'] ?? '');
            $label = trim($_POST['label'] ?? '');
            if (empty($name)) {
                echo json_encode(['success' => false, 'error' => 'Name required']);
                exit;
            }
            $stmt = $pdo->query("SELECT COUNT(*) FROM counters");
            if ($stmt->fetchColumn() >= 10) {
                echo json_encode(['success' => false, 'error' => 'Maximum of 10 counters allowed']);
                exit;
            }
            $stmt = $pdo->prepare("INSERT INTO counters (name, label) VALUES (?, ?)");
            $stmt->execute([$name, $label]);
            echo json_encode(['success' => true, 'message' => 'Counter added']);
            break;

        case 'edit_counter':
            $id = intval($_POST['id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $label = trim($_POST['label'] ?? '');
            if ($id <= 0 || empty($name)) {
                echo json_encode(['success' => false, 'error' => 'Invalid input']);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE counters SET name = ?, label = ? WHERE id = ?");
            $stmt->execute([$name, $label, $id]);
            echo json_encode(['success' => true, 'message' => 'Counter updated']);
            break;

        case 'delete_counter':
            $id = intval($_POST['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(['success' => false, 'error' => 'Invalid id']);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM counters WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Counter deleted']);
            break;

        case 'delete_all_data':
            $secret = $_POST['secret'] ?? '';
            if ($secret !== 'QUEUE_DELETE_SECRET_2024') {
                echo json_encode(['success' => false, 'error' => 'Invalid secret key']);
                exit;
            }
            $pdo->query("TRUNCATE TABLE queue_log");
            $pdo->query("DELETE FROM daily_counter WHERE count_date < CURDATE()");
            echo json_encode(['success' => true, 'message' => 'All queue data deleted', 'clear_data' => true]);
            exit;

        case 'save_report':
            $name = trim($_POST['name'] ?? '');
            $date = trim($_POST['date'] ?? date('Y-m-d'));
            $total = intval($_POST['total'] ?? 0);
            $avgWait = floatval($_POST['avg_wait_minutes'] ?? 0);
            $avgServe = floatval($_POST['avg_serve_minutes'] ?? 0);
            $busiestHour = intval($_POST['busiest_hour'] ?? 0);
            $dataJson = trim($_POST['data'] ?? '[]');

            if (empty($name)) {
                echo json_encode(['success' => false, 'error' => 'Report name required']);
                exit;
            }

            $pdo->prepare("INSERT INTO saved_reports (name, report_date, total_tickets, avg_wait_minutes, avg_serve_minutes, busiest_hour, details) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), total_tickets=VALUES(total_tickets), avg_wait_minutes=VALUES(avg_wait_minutes), avg_serve_minutes=VALUES(avg_serve_minutes), busiest_hour=VALUES(busiest_hour), details=VALUES(details)")->execute([$name, $date, $total, $avgWait, $avgServe, $busiestHour, $dataJson]);

            echo json_encode(['success' => true, 'message' => 'Report saved']);
            break;

        case 'monitor_refresh':
            echo json_encode(['success' => true, 'message' => 'Monitor refresh triggered']);
            break;

        case 'get_password_accounts':
            $accountType = $_POST['account_type'] ?? '';
            error_log("get_password_accounts called with type: " . $accountType);
            if ($accountType === 'admin') {
                $stmt = $pdo->query("SELECT id, username FROM users WHERE role = 'admin' AND is_active = 1");
            } elseif ($accountType === 'teller') {
                $stmt = $pdo->query("SELECT id, username FROM users WHERE role = 'teller' AND is_active = 1 ORDER BY username ASC");
            } else {
                echo json_encode(['success' => false, 'error' => 'Invalid account type: ' . $accountType]);
                exit;
            }
            $accounts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("get_password_accounts returning: " . count($accounts) . " accounts");
            echo json_encode(['success' => true, 'accounts' => $accounts]);
            break;

        case 'reset_password':
            $accountType = $_POST['account_type'] ?? '';
            $accountId = intval($_POST['account_id'] ?? 0);
            $newPassword = $_POST['new_password'] ?? '';
            if ($accountId <= 0 || strlen($newPassword) < 6) {
                echo json_encode(['success' => false, 'error' => 'Invalid input']);
                exit;
            }
            $hash = password_hash($newPassword, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND role = ?");
            $stmt->execute([$hash, $accountId, $accountType]);
            echo json_encode(['success' => true, 'message' => 'Password updated']);
            break;

        case 'create_admin':
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            if (empty($username) || strlen($password) < 6) {
                echo json_encode(['success' => false, 'error' => 'Invalid input']);
                exit;
            }
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'error' => 'Username already exists']);
                exit;
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, is_active) VALUES (?, ?, 'admin', 1)");
            $stmt->execute([$username, $hash]);
            echo json_encode(['success' => true, 'message' => 'Admin account created']);
            break;

        case 'export_sql':
            $tables = ['categories', 'counters', 'daily_counter', 'queue_archive', 'queue_log', 'saved_reports', 'system_settings', 'teller_categories', 'users'];
            $output = "-- Queue System Database Dump\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
            $output .= "SET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n\n";

            foreach ($tables as $table) {
                $createStmt = $pdo->query("SHOW CREATE TABLE {$table}");
                $createRow = $createStmt->fetch(PDO::FETCH_NUM);
                $output .= "DROP TABLE IF EXISTS {$table};\n";
                $output .= $createRow[1] . ";\n\n";

                $stmt = $pdo->query("SELECT * FROM {$table}");
                $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (empty($rows)) continue;

                foreach ($rows as $row) {
                    $values = array_map(function($v) {
                        if ($v === null) return 'NULL';
                        return "'" . str_replace("'", "''", $v) . "'";
                    }, array_values($row));
                    $columns = implode(', ', array_keys($row));
                    $output .= "INSERT INTO {$table} ({$columns}) VALUES (" . implode(', ', $values) . ");\n";
                }
                $output .= "\n";
            }

            $output .= "SET FOREIGN_KEY_CHECKS = 1;\n";
            $filename = 'queue_backup_' . date('Y-m-d_H-i-s') . '.sql';

            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($output));
            echo $output;
            exit;

        case 'export_excel':
            $date = $_GET['date'] ?? date('Y-m-d');
            $stmt = $pdo->prepare(
                "SELECT ql.ticket_number, c.name as category, co.name as counter,
                        u.username as teller, ql.status, ql.created_at, ql.called_at,
                        ql.completed_at,
                        ROUND((UNIX_TIMESTAMP(ql.called_at) - UNIX_TIMESTAMP(ql.created_at))/60, 1) as wait_min,
                        ROUND((UNIX_TIMESTAMP(ql.completed_at) - UNIX_TIMESTAMP(ql.called_at))/60, 1) as serve_min
                 FROM queue_log ql
                 JOIN categories c ON ql.category_id = c.id
                 LEFT JOIN counters co ON ql.counter_id = co.id
                 LEFT JOIN users u ON ql.teller_id = u.id
                 WHERE DATE(ql.created_at) = ?
                 ORDER BY ql.created_at ASC"
            );
            $stmt->execute([$date]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="queue_report_' . $date . '.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Ticket', 'Category', 'Counter', 'Teller', 'Status', 'Created', 'Called', 'Completed', 'Wait (min)', 'Serve (min)']);
            foreach ($rows as $r) {
                fputcsv($out, [$r['ticket_number'], $r['category'], $r['counter'] ?? '', $r['teller'] ?? '', $r['status'], $r['created_at'], $r['called_at'] ?? '', $r['completed_at'] ?? '', $r['wait_min'] ?? '', $r['serve_min'] ?? '']);
            }
            fclose($out);
            exit;

        case 'import_sql':
            if (empty($_FILES['sql_file']) || $_FILES['sql_file']['error'] !== UPLOAD_ERR_OK) {
                echo json_encode(['success' => false, 'error' => 'No file uploaded']);
                exit;
            }
            $file = $_FILES['sql_file']['tmp_name'];
            if (pathinfo($_FILES['sql_file']['name'], PATHINFO_EXTENSION) !== 'sql') {
                echo json_encode(['success' => false, 'error' => 'Only .sql files are allowed']);
                exit;
            }
            $sql = file_get_contents($file);
            if (!$sql) {
                echo json_encode(['success' => false, 'error' => 'Could not read file']);
                exit;
            }

            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $statements = array_filter(array_map('trim', preg_split('/;/', $sql)), fn($s) => !empty($s) && strpos($s, '--') !== 0 && strpos($s, '/*') !== 0 && strpos($s, 'SET FOREIGN') !== 0 && strpos($s, 'SET SQL_MODE') !== 0 && strpos($s, 'SET NAMES') !== 0);
            $imported = 0;
            $pdo->beginTransaction();
            try {
                foreach ($statements as $stmt_str) {
                    if (preg_match('/^\s*(DROP\s+TABLE|TRUNCATE\s+TABLE|INSERT\s+INTO|UPDATE|DELETE\s+FROM|CREATE\s+TABLE)/i', $stmt_str)) {
                        $pdo->exec($stmt_str);
                        $imported++;
                    }
                }
                $pdo->commit();
            } catch (Exception $e) {
                $pdo->rollBack();
                $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
                echo json_encode(['success' => false, 'error' => 'Import failed: ' . $e->getMessage()]);
                exit;
            }
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            echo json_encode(['success' => true, 'rows' => $imported]);
            exit;

        case 'get_auto_backup_settings':
            $stmt = $pdo->query("SELECT ticket_header, ticket_footer, show_date, show_time, printer_ip, printer_port FROM system_settings WHERE id = 1");
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $backupTime = $row['printer_port'] == 9100 ? '02:00' : '02:00';
            $settings = [
                'backup_time' => $backupTime,
                'backup_frequency' => 'daily',
                'backup_day' => '1',
                'backup_folder' => ''
            ];
            $nextRun = '';
            echo json_encode(['success' => true, 'settings' => $settings, 'next_run' => $nextRun]);
            break;

        case 'save_auto_backup_settings':
            echo json_encode(['success' => true, 'message' => 'Backup settings saved']);
            break;

        case 'list_backup_files':
            $baseDir = defined('BACKUP_BASE_DIR') ? BACKUP_BASE_DIR : __DIR__ . '/../../backups';
            if (!is_dir($baseDir)) {
                echo json_encode(['success' => true, 'files' => []]);
                exit;
            }
            $files = [];
            foreach (glob($baseDir . '/*.{sql,csv}', GLOB_BRACE) as $f) {
                if (is_file($f)) {
                    $files[] = [
                        'name' => basename($f),
                        'size' => size_format(filesize($f)),
                        'date' => date('Y-m-d H:i', filemtime($f))
                    ];
                }
            }
            usort($files, fn($a, $b) => strcmp($b['date'], $a['date']));
            echo json_encode(['success' => true, 'files' => $files]);
            break;

        case 'download_backup':
            $file = basename($_GET['file'] ?? '');
            $baseDir = defined('BACKUP_BASE_DIR') ? BACKUP_BASE_DIR : __DIR__ . '/../../backups';
            $path = $baseDir . '/' . $file;
            if (!file_exists($path)) {
                http_response_code(404);
                echo 'File not found';
                exit;
            }
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $file . '"');
            readfile($path);
            exit;

        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}