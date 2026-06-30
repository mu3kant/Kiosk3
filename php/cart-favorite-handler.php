<?php
// php/cart-favorite-handler.php

session_start();

header('Content-Type: application/json; charset=utf-8');

// Инициализация сессий
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['favorites'])) $_SESSION['favorites'] = [];

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : (isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0);

// Функция логирования действий с корзиной
function log_cart_action($action_type, $product_id = 0, $details = []) {
    try {
        require_once __DIR__ . '/../config/config.php';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
        $action_type = mb_substr($action_type, 0, 100);
        $details_json = json_encode($details, JSON_UNESCAPED_UNICODE);
        $stmt = $pdo->prepare("INSERT INTO admin_cart_log (action_type, product_id, ip_address, user_agent, details) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$action_type, $product_id, $ip, $ua, $details_json]);
    } catch (Exception $e) {
        // Молча пропускаем
    }
}

// =========================================
// ИЗБРАННОЕ: ПЕРЕКЛЮЧИТЬ
// =========================================
if ($action === 'toggle_favorite' && $productId > 0) {
    $key = array_search($productId, $_SESSION['favorites']);
    if ($key !== false) {
        unset($_SESSION['favorites'][$key]);
        $_SESSION['favorites'] = array_values($_SESSION['favorites']);
        $result = ['success' => true, 'is_favorite' => false];
    } else {
        $_SESSION['favorites'][] = $productId;
        $result = ['success' => true, 'is_favorite' => true];
    }
    echo json_encode($result);
    exit;
}

// =========================================
// ИЗБРАННОЕ: ПОЛУЧИТЬ ВСЕ ТОВАРЫ С ДАННЫМИ
// =========================================
if ($action === 'get_favorites') {
    $items = [];

    if (!empty($_SESSION['favorites'])) {
        require_once __DIR__ . '/../config/config.php';

        $ids = $_SESSION['favorites'];
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, title, article, price, img_1, brand_name, country_name FROM products WHERE id IN ($placeholders) ORDER BY title ASC");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products as $p) {
            $items[] = [
                'id' => (int)$p['id'],
                'title' => $p['title'],
                'article' => $p['article'] ?? '',
                'price' => (float)$p['price'],
                'image' => $p['img_1'] ?? '',
                'brand' => $p['brand_name'] ?? '',
                'country' => $p['country_name'] ?? '',
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'items' => $items,
        'totalCount' => count($items),
    ]);
    exit;
}

// =========================================
// КОРЗИНА: ДОБАВИТЬ
// =========================================
if ($action === 'add_to_cart' && $productId > 0) {
    if (!isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] = ['qty' => 1];
    } else {
        $_SESSION['cart'][$productId]['qty']++;
    }
    
    $totalItems = array_sum(array_column($_SESSION['cart'], 'qty'));
    
    // Логируем добавление в корзину
    log_cart_action('add_to_cart', $productId, [
        'total_items' => $totalItems,
        'cart' => $_SESSION['cart']
    ]);
    
    $result = [
        'success' => true,
        'totalItems' => $totalItems,
    ];
    echo json_encode($result);
    exit;
}

// =========================================
// КОРЗИНА: ПОЛУЧИТЬ ВСЕ ТОВАРЫ С ДАННЫМИ
// =========================================
if ($action === 'get_cart') {
    $items = [];
    $totalSum = 0;
    $totalCount = 0;

    if (!empty($_SESSION['cart'])) {
        require_once __DIR__ . '/../config/config.php';

        $ids = array_keys($_SESSION['cart']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, title, article, price, img_1 FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $productMap = [];
        foreach ($products as $p) {
            $productMap[$p['id']] = $p;
        }

        foreach ($_SESSION['cart'] as $pid => $data) {
            $qty = (int)($data['qty'] ?? 0);
            if ($qty <= 0) continue;

            $product = $productMap[$pid] ?? null;
            if (!$product) continue;

            $price = (float)$product['price'];
            $sum = $price * $qty;
            $totalSum += $sum;
            $totalCount += $qty;

            $items[] = [
                'id' => (int)$pid,
                'title' => $product['title'],
                'article' => $product['article'] ?? '',
                'price' => $price,
                'qty' => $qty,
                'sum' => $sum,
                'image' => $product['img_1'] ?? '',
            ];
        }
    }

    echo json_encode([
        'success' => true,
        'items' => $items,
        'totalCount' => $totalCount,
        'totalSum' => $totalSum,
    ]);
    exit;
}

// =========================================
// КОРЗИНА: ИЗМЕНИТЬ КОЛИЧЕСТВО
// =========================================
if ($action === 'update_cart_qty' && $productId > 0) {
    $qty = isset($_POST['qty']) ? max(0, (int)$_POST['qty']) : 0;

    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
        log_cart_action('remove_from_cart', $productId, ['qty' => 0]);
    } else {
        $_SESSION['cart'][$productId]['qty'] = $qty;
        log_cart_action('update_cart_qty', $productId, ['qty' => $qty]);
    }

    $totalCount = array_sum(array_column($_SESSION['cart'], 'qty'));
    echo json_encode([
        'success' => true,
        'totalItems' => $totalCount,
    ]);
    exit;
}

// =========================================
// КОРЗИНА: УДАЛИТЬ
// =========================================
if ($action === 'remove_from_cart' && $productId > 0) {
    unset($_SESSION['cart'][$productId]);
    
    log_cart_action('remove_from_cart', $productId, ['cart' => $_SESSION['cart']]);
    
    $totalCount = array_sum(array_column($_SESSION['cart'], 'qty'));
    echo json_encode([
        'success' => true,
        'totalItems' => $totalCount,
    ]);
    exit;
}

// =========================================
// КОРЗИНА: ПОЛУЧИТЬ КОЛИЧЕСТВО
// =========================================
if ($action === 'get_cart_count') {
    $count = 0;
    foreach ($_SESSION['cart'] as $item) {
        $count += $item['qty'] ?? 0;
    }
    echo json_encode(['count' => $count]);
    exit;
}

// =========================================
// ПОЛУЧИТЬ КОЛИЧЕСТВО В ИЗБРАННОМ
// =========================================
if ($action === 'get_favorites_count') {
    echo json_encode(['count' => count($_SESSION['favorites'] ?? [])]);
    exit;
}

// По умолчанию
echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
exit;