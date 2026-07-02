<?php
// php/generate-pdf.php — генерация PDF заказа с номером и сохранением в БД
session_start();

$type = $_GET['type'] ?? '';
$orderParam = $_GET['order'] ?? '';

if (!in_array($type, ['cart', 'favorites'])) {
    die('Неверный тип');
}

require_once __DIR__ . '/../config/config.php';

$title = $type === 'cart' ? 'Заказ' : 'Избранное';
$items = [];
$totalSum = 0;
$totalCount = 0;
$orderNumber = '';
$orderSaved = false;
$customerPhone = '';

/**
 * Форматирует телефон в вид +7 (123) 456-78-90
 */
function formatPhoneDisplay($phone) {
    $d = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($d) < 11) return $phone;
    return '+7 (' . substr($d, 1, 3) . ') ' . substr($d, 4, 3) . '-' . substr($d, 7, 2) . '-' . substr($d, 9, 2);
}

/**
 * Загружает товары из указанной таблицы по ID
 */
function loadItemsFromSource(PDO $pdo, string $source, array $ids): array {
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

/**
 * Возвращает читаемое название источника
 */
function getSourceLabel(string $source): string {
    $labels = [
        'products' => 'Товары под заказ',
        'products_instock' => 'Товары в наличии',
        'products_digital' => 'Цифровые товары',
    ];
    return $labels[$source] ?? 'Товары';
}

// =========================================
// Если передан параметр order — загружаем заказ из БД
// =========================================
if ($orderParam !== '') {
    try {
        $stmt = $pdo->prepare("SELECT * FROM admin_orders WHERE order_number = ?");
        $stmt->execute([$orderParam]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($order) {
            $orderNumber = $order['order_number'];
            $totalSum = (float)$order['total_sum'];
            $totalCount = (int)$order['total_items'];
            $customerPhone = $order['phone'] ?? '';
            $orderSaved = true;
            
            $itemsData = json_decode($order['items_json'], true);
            if ($itemsData && isset($itemsData['items'])) {
                $items = $itemsData['items'];
            } elseif ($itemsData && isset($itemsData['groups'])) {
                foreach ($itemsData['groups'] as $g) {
                    foreach ($g['items'] as $item) {
                        $items[] = $item;
                    }
                }
            }
        }
    } catch (Exception $e) {
        error_log('Ошибка загрузки заказа: ' . $e->getMessage());
    }
} elseif ($type === 'cart' && !empty($_SESSION['cart'])) {
    // Группируем ID по источникам
    $sourceIds = [];
    $sourceQtys = [];
    foreach ($_SESSION['cart'] as $cartKey => $data) {
        $s = $data['source'] ?? 'products';
        $pid = $data['id'] ?? 0;
        $qty = (int)($data['qty'] ?? 0);
        if ($pid > 0 && $qty > 0) {
            $sourceIds[$s][] = $pid;
            $sourceQtys[$s . '_' . $pid] = $qty;
        }
    }

    // Загружаем товары из каждой таблицы
    $allProducts = [];
    foreach ($sourceIds as $s => $ids) {
        $loaded = loadItemsFromSource($pdo, $s, $ids);
        foreach ($loaded as $p) {
            $allProducts[$s . '_' . $p['id']] = $p;
        }
    }

    // Собираем с группировкой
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
            'id' => (int)$product['id'],
            'title' => $product['title'],
            'article' => $product['article'] ?? '',
            'art' => $product['art'] ?? '',
            'price' => $price,
            'qty' => $qty,
            'sum' => $sum,
            'image' => $product['img'] ?? '',
        ];
    }

    // Плоский список для обратной совместимости
    foreach ($groups as $g) {
        foreach ($g['items'] as $item) {
            $items[] = $item;
        }
    }
}

if ($type === 'favorites' && !empty($_SESSION['favorites'])) {
    $ids = $_SESSION['favorites'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, title, article, art, price, img_1 FROM products WHERE id IN ($placeholders) ORDER BY title ASC");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $p) {
        $items[] = [
            'id' => (int)$p['id'],
            'title' => $p['title'],
            'article' => $p['article'] ?? '',
            'art' => $p['art'] ?? '',
            'price' => (float)$p['price'],
            'qty' => 1,
            'sum' => (float)$p['price'],
            'image' => $p['img_1'] ?? '',
        ];
    }
}

// =========================================
// ГЕНЕРАЦИЯ НОМЕРА ЗАКАЗА И СОХРАНЕНИЕ В БД (только если нет orderParam)
// =========================================
if ($orderParam === '' && $type === 'cart' && !empty($items) && empty($orderNumber)) {
    try {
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
            json_encode(['groups' => $groups ?? [], 'items' => $items], JSON_UNESCAPED_UNICODE),
            $ip,
            $ua,
            'Сформирован через корзину на сайте',
            '+' . preg_replace('/[^0-9]/', '', $customerPhone),
        ]);
        
        $orderSaved = true;
        $_SESSION['cart'] = [];
        
    } catch (Exception $e) {
        error_log('Ошибка сохранения заказа: ' . $e->getMessage());
        $orderNumber = 'ERR-' . date('Ymd') . '-' . str_pad(random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }
}

// Форматируем телефон для отображения
$customerPhoneFormatted = $customerPhone ? formatPhoneDisplay($customerPhone) : '';

$date = date('d.m.Y H:i');
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<title><?= $title ?> №<?= htmlspecialchars($orderNumber) ?> — Город Детства</title>
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; padding: 40px; color: #1a1a1a; }
h1 { font-size: 24px; margin-bottom: 4px; }
.order-number { font-size: 18px; color: #FF6B35; font-weight: 800; margin-bottom: 4px; }
.date { color: #999; font-size: 13px; margin-bottom: 24px; }
.success-badge { display: inline-block; background: #e8f5e9; color: #2e7d32; padding: 4px 12px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-bottom: 16px; }
.group-header { font-size: 16px; font-weight: 800; color: #2c3e50; padding: 16px 0 8px; border-bottom: 2px solid #FF6B35; margin-top: 20px; }
.group-header:first-of-type { margin-top: 0; }
table { width: 100%; border-collapse: collapse; margin-top: 8px; }
th { background: #f5f5f5; text-align: left; padding: 10px 12px; font-size: 13px; text-transform: uppercase; color: #666; border-bottom: 2px solid #e0e0e0; }
td { padding: 12px; border-bottom: 1px solid #eee; font-size: 14px; vertical-align: middle; }
td.img-cell { width: 60px; }
td.img-cell img { width: 50px; height: 50px; object-fit: contain; border-radius: 4px; background: #fafafa; }
td.price-cell, td.sum-cell { text-align: right; white-space: nowrap; }
td.qty-cell { text-align: center; }
.total-row td { font-weight: 700; font-size: 16px; border-top: 2px solid #333; padding-top: 16px; }
.total-row td:last-child { text-align: right; }
.footer { margin-top: 32px; text-align: center; color: #999; font-size: 12px; border-top: 1px solid #eee; padding-top: 16px; }
.info-block { background: #fff8f0; border: 1px solid #ffe0cc; border-radius: 8px; padding: 16px; margin-bottom: 20px; }
.info-block strong { color: #e67e22; }
@media print {
    body { padding: 20px; }
    .no-print { display: none; }
}
</style>
</head>
<body>
    <h1><?= $title ?></h1>
    
    <?php if ($orderNumber): ?>
        <div class="order-number">№ <?= htmlspecialchars($orderNumber) ?></div>
    <?php endif; ?>
    
    <?php if ($orderSaved): ?>
        <div class="success-badge">✅ Заказ сохранён</div>
    <?php endif; ?>
    
    <?php if ($customerPhoneFormatted): ?>
        <div class="success-badge" style="background:#fff0e6;color:#e67e22;">📞 Телефон: <?= htmlspecialchars($customerPhoneFormatted) ?></div>
    <?php endif; ?>
    
    <div class="date">Сформировано: <?= $date ?></div>

    <?php if (empty($items)): ?>
        <p style="color: #999; font-size: 16px; margin-top: 40px;">Нет товаров</p>
    <?php else: ?>
    
        <?php if ($orderNumber): ?>
        <div class="info-block">
            <strong>📋 Номер заказа:</strong> <?= htmlspecialchars($orderNumber) ?><br>
            <strong>📅 Дата:</strong> <?= $date ?><br>
            <strong>📦 Статус:</strong> Новый
            <?php if ($customerPhoneFormatted): ?><br><strong>📞 Телефон:</strong> <?= htmlspecialchars($customerPhoneFormatted) ?><?php endif; ?>
        </div>
        <?php endif; ?>
    
        <?php if (!empty($groups) && $type === 'cart'): ?>
            <!-- Группированный вывод -->
            <?php foreach ($groups as $g): ?>
                <div class="group-header">📦 <?= htmlspecialchars($g['label']) ?></div>
                <table>
                    <thead>
                        <tr>
                            <th></th>
                            <th>Артикул</th>
                            <th>Наименование</th>
                            <th style="text-align:right;">Цена</th>
                            <th style="text-align:center;">Кол-во</th>
                            <th style="text-align:right;">Сумма</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($g['items'] as $item): ?>
                        <tr>
                            <td class="img-cell"><?php if (!empty($item['image'])): ?><img src="<?= htmlspecialchars($item['image']) ?>" alt=""><?php endif; ?></td>
                            <td><?= htmlspecialchars($item['article'] ?? '') ?><?php if (!empty($item['art'])): ?><br><span style="color:#e67e22;font-size:12px;">Арт: <?= htmlspecialchars($item['art']) ?></span><?php endif; ?></td>
                            <td><?= htmlspecialchars($item['title'] ?? '') ?></td>
                            <td class="price-cell"><?= number_format((float)($item['price'] ?? 0), 0, '.', ' ') ?> ₽</td>
                            <td class="qty-cell"><?= (int)($item['qty'] ?? 1) ?></td>
                            <td class="sum-cell"><?= number_format((float)($item['sum'] ?? 0), 0, '.', ' ') ?> ₽</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endforeach; ?>
            
            <!-- Итог -->
            <table>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="4">Итого:</td>
                        <td style="text-align:center;"><?= $totalCount ?> шт.</td>
                        <td style="text-align:right;"><?= number_format($totalSum, 0, '.', ' ') ?> ₽</td>
                    </tr>
                </tfoot>
            </table>
        <?php else: ?>
            <!-- Плоский вывод (избранное или обратная совместимость) -->
            <table>
                <thead>
                    <tr>
                        <th></th>
                        <th>Артикул</th>
                        <th>Наименование</th>
                        <th style="text-align:right;">Цена</th>
                        <?php if ($type === 'cart'): ?>
                            <th style="text-align:center;">Кол-во</th>
                            <th style="text-align:right;">Сумма</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="img-cell"><?php if (!empty($item['image'])): ?><img src="<?= htmlspecialchars($item['image']) ?>" alt=""><?php endif; ?></td>
                        <td><?= htmlspecialchars($item['article'] ?? '') ?><?php if (!empty($item['art'])): ?><br><span style="color:#e67e22;font-size:12px;">Арт: <?= htmlspecialchars($item['art']) ?></span><?php endif; ?></td>
                        <td><?= htmlspecialchars($item['title'] ?? '') ?></td>
                        <td class="price-cell"><?= number_format((float)($item['price'] ?? 0), 0, '.', ' ') ?> ₽</td>
                        <?php if ($type === 'cart'): ?>
                            <td class="qty-cell"><?= (int)($item['qty'] ?? 1) ?></td>
                            <td class="sum-cell"><?= number_format((float)($item['sum'] ?? 0), 0, '.', ' ') ?> ₽</td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <?php if ($type === 'cart'): ?>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="4">Итого:</td>
                        <td style="text-align:center;"><?= $totalCount ?> шт.</td>
                        <td style="text-align:right;"><?= number_format($totalSum, 0, '.', ' ') ?> ₽</td>
                    </tr>
                </tfoot>
                <?php endif; ?>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <div class="footer">
        <p>Интернет-магазин «Город Детства» — mini-city.ru</p>
        <?php if ($orderNumber): ?>
            <p style="margin-top:4px;">Номер заказа: <?= htmlspecialchars($orderNumber) ?></p>
        <?php endif; ?>
    </div>

    <div class="no-print" style="text-align:center;margin-top:24px;">
        <button onclick="window.print()" style="padding:12px 32px;background:linear-gradient(135deg,#FF6B35,#FF8F5E);color:#fff;border:none;border-radius:8px;font-size:16px;font-weight:700;cursor:pointer;box-shadow:0 4px 15px rgba(255,107,53,0.3);">📄 Сохранить PDF / Распечатать</button>
        <button onclick="window.close()" style="padding:12px 32px;background:#f5f5f5;color:#333;border:2px solid #ddd;border-radius:8px;font-size:16px;font-weight:600;cursor:pointer;margin-left:12px;">✕ Закрыть</button>
    </div>
</body>
</html>