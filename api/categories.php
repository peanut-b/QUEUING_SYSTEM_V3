<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT id, name, prefix, sort_order, is_active FROM categories ORDER BY sort_order ASC, name ASC");
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'categories' => $categories]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $json = json_decode($raw, true) ?: [];
    $action = $_POST['action'] ?? ($json['action'] ?? '');

    if ($action === 'toggle') {
        $id = intval($_POST['id'] ?? ($json['id'] ?? 0));
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid category ID']);
            exit;
        }
        try {
            $stmt = $pdo->prepare("UPDATE categories SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Category toggled']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'reorder') {
        $orderData = isset($json['order']) && is_array($json['order']) ? $json['order'] : null;
        if (!$orderData || empty($orderData)) {
            echo json_encode(['success' => false, 'error' => 'Invalid order data']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("UPDATE categories SET sort_order = ? WHERE id = ?");
            foreach ($orderData as $item) {
                $itemId = intval($item['id'] ?? 0);
                $itemSort = intval($item['sort_order'] ?? 0);
                if ($itemId > 0) {
                    $stmt->execute([$itemSort, $itemId]);
                }
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Categories reordered']);
        } catch (Exception $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    if ($action === 'add_category') {
        $name = trim($_POST['name'] ?? ($json['name'] ?? ''));
        $prefix = trim(strtoupper($_POST['prefix'] ?? ($json['prefix'] ?? '')));
        if (empty($name) || empty($prefix)) {
            echo json_encode(['success' => false, 'error' => 'Name and prefix are required']);
            exit;
        }
        $stmt = $pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 FROM categories");
        $nextSort = $stmt->fetchColumn();
        $stmt = $pdo->prepare("INSERT INTO categories (name, prefix, sort_order, is_active) VALUES (?, ?, ?, 1)");
        $stmt->execute([$name, $prefix, $nextSort]);
        echo json_encode(['success' => true, 'message' => 'Category added']);
        exit;
    }

    if ($action === 'edit_category') {
        $id = intval($_POST['id'] ?? ($json['id'] ?? 0));
        $name = trim($_POST['name'] ?? ($json['name'] ?? ''));
        $prefix = trim(strtoupper($_POST['prefix'] ?? ($json['prefix'] ?? '')));
        $sortOrder = intval($_POST['sort_order'] ?? ($json['sort_order'] ?? 0));
        $isActive = isset($_POST['is_active']) ? 1 : (isset($json['is_active']) ? 1 : 0);
        if ($id <= 0 || empty($name)) {
            echo json_encode(['success' => false, 'error' => 'Invalid data']);
            exit;
        }
        $stmt = $pdo->prepare("UPDATE categories SET name=?, prefix=?, sort_order=?, is_active=? WHERE id=?");
        $stmt->execute([$name, $prefix, $sortOrder, $isActive, $id]);
        echo json_encode(['success' => true, 'message' => 'Category updated']);
        exit;
    }

    if ($action === 'delete_category') {
        $id = intval($_POST['id'] ?? ($json['id'] ?? 0));
        if ($id <= 0) {
            echo json_encode(['success' => false, 'error' => 'Invalid ID']);
            exit;
        }
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Category deleted']);
        exit;
    }
}

echo json_encode(['success' => false, 'error' => 'Invalid request method']);