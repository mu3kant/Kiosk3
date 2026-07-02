<?php
// php/cart-favorite-handler.php

session_start();

header('Content-Type: application/json; charset=utf-8');

// Инициализация сессий
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['favorites'])) $_SESSION['favorites'] = [];

$action = $_POST['action'] ?? ($_GET['action'] ?? '');
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : (isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0);
$source = $_POST['source'] ?? ($_GET['source'] ?? 'products');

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

/**
 * Возвращает читаемое название источника для группировки
 */
function getSourceLabel(string $source): string {
    $labels = [
        'products' => '📦 Товары под заказ',
        'products_instock' => '📦 Товары в наличии',
        'products_digital' => '💻 Цифровые товары',
    ];
    return $labels[$source] ?? '📦 Товары';
}

/**
 * Загружает товары из указанной таблицы по ID
 */
function loadProductsFromSource(PDO $pdo, string $source, array $ids): array {
    if (empty($ids)) return [];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    
    switch ($source) {
        case 'products':
            $table = 'products';
            $imgField = 'img_1';
            break;
        case 'products_instock':
            $table = 'products_instock';
            $imgField = 'img_1';
            break;
        case 'products_digital':
            $table = 'products_digital';
            $imgField = 'img';
            break;
        default:
            return [];
    }
    
    $stmt = $pdo->prepare("SELECT id, title, article, art, price, $imgField as img FROM $table WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// =========================================
// КОРЗИНА: ПОЛУЧИТЬ ВСЕ ID С КОЛИЧЕСТВАМИ (для синхронизации UI)
// =========================================
if ($action === 'get_cart_map') {
    $map = [];
    foreach ($_SESSION['cart'] as $cartKey => $data) {
        $qty = (int)($data['qty'] ?? 0);
        if ($qty > 0) {
            $map[$cartKey] = $qty;
        }
    }
    echo json_encode([
        'success' => true,
        'map' => $map,
    ]);
    exit;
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
        $stmt = $pdo->prepare("SELECT id, title, article, art, price, img_1, brand_name, country_name FROM products WHERE id IN ($placeholders) ORDER BY title ASC");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products as $p) {
            $items[] = [
                'id' => (int)$p['id'],
                'title' => $p['title'],
                'article' => $p['article'] ?? '',
                'art' => $p['art'] ?? '',
                'price' => (float)$p['price'],
                'image' => $p['img_1'] ?? '',
                'brand' => $p['brand_name'] ?? '',
                'country' => $p['country_name'] ?? '',
                'source' => 'products',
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
    // Составляем составной ключ: source_id
    $cartKey = $source . '_' . $productId;
    
    if (!isset($_SESSION['cart'][$cartKey])) {
        $_SESSION['cart'][$cartKey] = ['qty' => 1, 'source' => $source, 'id' => $productId];
    } else {
        $_SESSION['cart'][$cartKey]['qty']++;
    }
    
    $totalItems = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalItems += $item['qty'] ?? 0;
    }
    
    // Логируем добавление в корзину
    log_cart_action('add_to_cart', $productId, [
        'source' => $source,
        'total_items' => $totalItems,
        'cart' => $_SESSION['cart']
    ]);
    
    $result = [
        'success' => true,
        'totalItems' => $totalItems,
        'qty' => $_SESSION['cart'][$cartKey]['qty'] ?? 1,
        'cartKey' => $cartKey,
    ];
    echo json_encode($result);
    exit;
}

// =========================================
// КОРЗИНА: ПОЛУЧИТЬ ВСЕ ТОВАРЫ С ДАННЫМИ
// =========================================
if ($action === 'get_cart') {
    $groupedItems = [];
    $totalSum = 0;
    $totalCount = 0;

    if (!empty($_SESSION['cart'])) {
        require_once __DIR__ . '/../config/config.php';

        // Группируем ID по источникам
        $sourceIds = [];
        foreach ($_SESSION['cart'] as $cartKey => $data) {
            $s = $data['source'] ?? 'products';
            $pid = $data['id'] ?? 0;
            if ($pid > 0) {
                $sourceIds[$s][] = $pid;
            }
        }

        // Загружаем товары из каждой таблицы
        $allProducts = [];
        foreach ($sourceIds as $s => $ids) {
            $loaded = loadProductsFromSource($pdo, $s, $ids);
            foreach ($loaded as $p) {
                $allProducts[$s . '_' . $p['id']] = $p;
            }
        }

        // Собираем итоговый массив с группировкой
        $groups = [];
        foreach ($_SESSION['cart'] as $cartKey => $data) {
            $qty = (int)($data['qty'] ?? 0);
            if ($qty <= 0) continue;

            $product = $allProducts[$cartKey] ?? null;
            if (!$product) continue;

            $s = $data['source'] ?? 'products';
            $price = (float)$product['price'];
            $sum = $price * $qty;
            $totalSum += $sum;
            $totalCount += $qty;

            if (!isset($groups[$s])) {
                $groups[$s] = [
                    'source' => $s,
                    'label' => getSourceLabel($s),
                    'items' => [],
                ];
            }

            $groups[$s]['items'][] = [
                'cartKey' => $cartKey,
                'id' => (int)$product['id'],
                'title' => $product['title'],
                'article' => $product['article'] ?? '',
                'art' => $product['art'] ?? '',
                'price' => $price,
                'qty' => $qty,
                'sum' => $sum,
                'image' => $product['img'] ?? '',
                'source' => $s,
            ];
        }

        // Преобразуем в плоский массив для обратной совместимости + группы
        $flatItems = [];
        foreach ($groups as $g) {
            foreach ($g['items'] as $item) {
                $flatItems[] = $item;
            }
        }

        $groupedItems = array_values($groups);
    }

    echo json_encode([
        'success' => true,
        'items' => $flatItems,
        'groups' => $groupedItems,
        'totalCount' => $totalCount,
        'totalSum' => $totalSum,
    ]);
    exit;
}

// =========================================
// КОРЗИНА: ИЗМЕНИТЬ КОЛИЧЕСТВО
// =========================================
if ($action === 'update_cart_qty' && $productId > 0) {
    $source = $_POST['source'] ?? 'products';
    $cartKey = $source . '_' . $productId;
    $qty = isset($_POST['qty']) ? max(0, (int)$_POST['qty']) : 0;

    if ($qty <= 0) {
        unset($_SESSION['cart'][$cartKey]);
        log_cart_action('remove_from_cart', $productId, ['source' => $source, 'qty' => 0]);
    } else {
        if (isset($_SESSION['cart'][$cartKey])) {
            $_SESSION['cart'][$cartKey]['qty'] = $qty;
        }
        log_cart_action('update_cart_qty', $productId, ['source' => $source, 'qty' => $qty]);
    }

    $totalCount = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalCount += $item['qty'] ?? 0;
    }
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
    $source = $_POST['source'] ?? 'products';
    $cartKey = $source . '_' . $productId;
    
    unset($_SESSION['cart'][$cartKey]);
    
    log_cart_action('remove_from_cart', $productId, ['source' => $source, 'cart' => $_SESSION['cart']]);
    
    $totalCount = 0;
    foreach ($_SESSION['cart'] as $item) {
        $totalCount += $item['qty'] ?? 0;
    }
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

// =========================================
// ОФОРМИТЬ ЗАКАЗ (place_order)
// =========================================
if ($action === 'place_order') {
    $phone = $_POST['phone'] ?? '';
    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (strlen($phone) < 10) {
        echo json_encode(['success' => false, 'message' => 'Введите корректный номер телефона']);
        exit;
    }

    if (empty($_SESSION['cart'])) {
        echo json_encode(['success' => false, 'message' => 'Корзина пуста']);
        exit;
    }

    try {
        require_once __DIR__ . '/../config/config.php';

        // Собираем данные корзины
        $items = [];
        $totalSum = 0;
        $totalCount = 0;
        $sourceIds = [];

        foreach ($_SESSION['cart'] as $cartKey => $data) {
            $s = $data['source'] ?? 'products';
            $pid = $data['id'] ?? 0;
            $qty = (int)($data['qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $sourceIds[$s][] = ['id' => $pid, 'qty' => $qty];
            }
        }

        foreach ($sourceIds as $s => $entries) {
            $ids = array_column($entries, 'id');
            $idToQty = [];
            foreach ($entries as $e) {
                $idToQty[$e['id']] = $e['qty'];
            }

            $tableName = $s;
            $imgF = ($s === 'products_digital') ? 'img' : 'img_1';
            if (!in_array($tableName, ['products', 'products_instock', 'products_digital'])) continue;

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $pdo->prepare("SELECT id, title, article, art, price, $imgF as img FROM `$tableName` WHERE id IN ($placeholders)");
            $stmt->execute($ids);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($products as $p) {
                $pid = (int)$p['id'];
                $qty = $idToQty[$pid] ?? 1;
                $price = (float)$p['price'];
                $sum = $price * $qty;
                $totalSum += $sum;
                $totalCount += $qty;
                $items[] = [
                    'id' => $pid,
                    'title' => $p['title'],
                    'article' => $p['article'] ?? '',
                    'art' => $p['art'] ?? '',
                    'price' => $price,
                    'qty' => $qty,
                    'sum' => $sum,
                    'image' => $p['img'] ?? '',
                    'source' => $s,
                ];
            }
        }

        // Генерируем номер заказа
        $datePart = date('Ymd');
        $randomPart = str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $orderNumber = 'GD-' . $datePart . '-' . $randomPart;

        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM admin_orders WHERE order_number = ?");
        $checkStmt->execute([$orderNumber]);
        $attempts = 0;
        while ($checkStmt->fetchColumn() > 0 && $attempts < 10) {
            $randomPart = str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $orderNumber = 'GD-' . $datePart . '-' . $randomPart;
            $checkStmt->execute([$orderNumber]);
            $attempts++;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $stmt = $pdo->prepare("
            INSERT INTO admin_orders (order_number, status, total_sum, total_items, items_json, customer_ip, customer_agent, notes, phone)
            VALUES (?, 'new', ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $orderNumber,
            $totalSum,
            $totalCount,
            json_encode(['items' => $items], JSON_UNESCAPED_UNICODE),
            $ip,
            $ua,
            'Заказ с сайта',
            '+' . $phone,
        ]);

        // Очищаем корзину
        $_SESSION['cart'] = [];

        echo json_encode([
            'success' => true,
            'orderNumber' => $orderNumber,
            'pdfUrl' => '/php/generate-pdf.php?type=cart&order=' . urlencode($orderNumber),
        ]);
    } catch (Exception $e) {
        error_log('Ошибка оформления заказа с сайта: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Ошибка при оформлении заказа']);
    }
    exit;
}

// По умолчанию
echo json_encode(['success' => false, 'message' => 'Неизвестное действие']);
exit;