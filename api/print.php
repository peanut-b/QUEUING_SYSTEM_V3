<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/printer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'error' => 'Invalid JSON input']);
    exit;
}

$ticketNumber = $input['ticket_number'] ?? '';
$categoryName = $input['category_name'] ?? '';
$header = $input['header'] ?? 'Queue Management System';
$footer = $input['footer'] ?? 'Thank you for your patience!';
$showDate = $input['show_date'] ?? true;
$showTime = $input['show_time'] ?? true;

if (!PRINTER_ENABLED) {
    echo json_encode([
        'success' => true,
        'message' => 'Print skipped - printer not configured'
    ]);
    exit;
}

function textToPrinter($text, $encode = 'cp437') {
    return mb_convert_encoding($text, $encode, 'UTF-8');
}

$ip = PRINTER_IP;
$port = PRINTER_PORT;

$socket = @fsockopen($ip, $port, $errno, $errstr, 3);
if (!$socket) {
    echo json_encode(['success' => false, 'error' => "Cannot connect to printer: $errstr ($errno)"]);
    exit;
}

stream_set_blocking($socket, true);

fwrite($socket, "\x1B\x40");

fwrite($socket, "\x1B\x61\x01");

$headerText = textToPrinter($header);
fwrite($socket, $headerText . "\n\n");

fwrite($socket, "\x1B\x21\x30");

$ticketText = textToPrinter($ticketNumber);
fwrite($socket, $ticketText . "\n");

fwrite($socket, "\x1B\x21\x00");

$catText = textToPrinter($categoryName);
fwrite($socket, $catText . "\n");

if ($showDate || $showTime) {
    $line = '';
    if ($showDate) {
        $line .= date('Y-m-d');
    }
    if ($showDate && $showTime) {
        $line .= '  ';
    }
    if ($showTime) {
        $line .= date('H:i');
    }
    $line .= "\n";
    fwrite($socket, textToPrinter($line));
}

fwrite($socket, "\n\n" . textToPrinter($footer) . "\n\n");

fwrite($socket, "\x1D\x56\x01");

fclose($socket);

echo json_encode([
    'success' => true,
    'message' => 'Printed successfully'
]);