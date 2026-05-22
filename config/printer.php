<?php
function sendToPrinter($ip, $port, $data) {
    $socket = @fsockopen($ip, $port, $errno, $errstr, 5);
    if (!$socket) return false;
    fwrite($socket, $data);
    usleep(200000);
    fclose($socket);
    return true;
}

function buildTicketEsc($ticketNumber, $categoryName, $header, $footer, $showDate, $showTime, $createdAt = null) {
    $ESC = "\x1B";
    $GS = "\x1D";
    $LF = "\x0A";

    date_default_timezone_set('Asia/Manila');

    $output = "";

    $output .= $ESC . "@";
    $output .= $ESC . "a" . "\x01";
    $output .= $ESC . "!" . "\x08";
    $centerText = $header ?: "Queue Management System";
    $lines = explode("\n", $centerText);
    foreach ($lines as $line) {
        $output .= $ESC . "a" . "\x01";
        $output .= $ESC . "!" . "\x08";
        $output .= $line . $LF;
    }

    $output .= $ESC . "a" . "\x01";
    $output .= "--------------------------------" . $LF;

    $output .= $ESC . "a" . "\x01";
    $output .= $ESC . "!" . "\x38";
    $output .= $ticketNumber . $LF;

    $output .= $ESC . "!" . "\x00";
    $output .= "--------------------------------" . $LF;

    $output .= $ESC . "a" . "\x01";
    $output .= $ESC . "!" . "\x08";
    $output .= $categoryName . $LF;

    $output .= $LF;
    $output .= $ESC . "a" . "\x01";
    $output .= $ESC . "!" . "\x00";
    $ticketDt = $createdAt ? date("Y-m-d H:i", strtotime($createdAt)) : date("Y-m-d H:i");
    $output .= "Date & Time: " . $ticketDt . $LF;

    $output .= $LF;
    $output .= "--------------------------------" . $LF;
    if ($footer) {
        $ftLines = explode("\n", $footer);
        foreach ($ftLines as $ftLine) {
            $output .= $ESC . "a" . "\x01";
            $output .= $ESC . "!" . "\x00";
            $output .= $ftLine . $LF;
        }
    } else {
        $output .= $ESC . "a" . "\x01";
        $output .= "Thank you for your patience!" . $LF;
    }

    $output .= $LF . $LF . $LF;
    $output .= $GS . "V" . "\x42" . "\x03";
    return $output;
}

function buildTestEsc($header = null, $footer = null) {
    $ESC = "\x1B";
    $GS = "\x1D";
    $LF = "\x0A";
    date_default_timezone_set('Asia/Manila');
    $headerText = $header ?: "Queue Management System";
    $footerText = $footer ?: "Thank you for your patience!";
    $output = $ESC . "@";
    $output .= $ESC . "a" . "\x01";
    $output .= $ESC . "!" . "\x08";
    $output .= $headerText . $LF;
    $output .= $ESC . "a" . "\x01";
    $output .= "--------------------------------" . $LF;
    $output .= $ESC . "a" . "\x01";
    $output .= $ESC . "!" . "\x38";
    $output .= "ABC-001" . $LF;
    $output .= $ESC . "!" . "\x00";
    $output .= "--------------------------------" . $LF;
    $output .= $ESC . "a" . "\x01";
    $output .= $ESC . "!" . "\x08";
    $output .= "Test Print" . $LF;
    $output .= $ESC . "!" . "\x00";
    $output .= "Date & Time: " . date("Y-m-d H:i") . $LF;
    $output .= "--------------------------------" . $LF;
    $output .= $ESC . "a" . "\x01";
    $output .= $footerText . $LF;
    $output .= $LF . $LF . $LF;
    $output .= $GS . "V" . "\x42" . "\x03";
    return $output;
}
?>