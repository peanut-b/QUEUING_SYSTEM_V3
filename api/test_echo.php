<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';
session_start();

echo json_encode([
    'success' => true,
    'session_user_id' => $_SESSION['user_id'] ?? null,
    'session_role' => $_SESSION['role'] ?? null,
    'session_counter_id' => $_SESSION['counter_id'] ?? null
]);