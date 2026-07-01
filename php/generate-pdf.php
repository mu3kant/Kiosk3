<?php
// php/generate-pdf.php — генерация PDF заказа с номером и сохранением в БД
session_start();

$type = $_GET['type'] ?? '';

if (!in_array($type, ['cart', 'favorites'])) {
    die('Неверный тип');
}

require_once __DIR__ . '/../config/config.php';

$title = $type === 'cart' ? 'Заказ' : 'Избранное';
$items = [];
$totalSum = 0;
$totalCount = 0;

if ($type === 'cart' && !empty($_SESSION['cart'])) {
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, title, article, price, img_1 FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $productMap = [];
    foreach ($products as $p) { $productMap[$p['id']] = $p; }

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

if ($type === 'favorites' && !empty($_SESSION['favorites'])) {
    $ids = $_SESSION['favorites'];
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT id, title, article, price, img_1 FROM products WHERE id IN ($placeholders) ORDER BY title ASC");
    $stmt->execute($ids);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $p) {
        $items[] = [
            'id' => (int)$p['id'],
            'title' => $p['title'],
            'article' => $p['article'] ?? '',
            'price' => (float)$p['price'],
            'qty' => 1,
            'sum' => (float)$p['price'],
            'image' => $p['img_1'] ?? '',
        ];
    }
}

// =========================================
// ГЕНЕРАЦИЯ НОМЕРА ЗАКАЗА И СОХРАНЕНИЕ В БД
// =========================================
$orderNumber = '';
$orderSaved = false;

if ($type === 'cart' && !empty($items)) {
    try {
        // Генерируем номер: GD-YYYYMMDD-XXXX (XXXX — случайное число)
        $datePart = date('Ymd');
        $randomPart = str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $orderNumber = 'GD-' . $datePart . '-' . $randomPart;
        
        // Проверяем уникальность
        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM admin_orders WHERE order_number = ?");
        $checkStmt->execute([$orderNumber]);
        $attempts = 0;
        while ($checkStmt->fetchColumn() > 0 && $attempts < 10) {
            $randomPart = str_pad(random_int(1, 9999), 4, '0', STR_PAD_LEFT);
            $orderNumber = 'GD-' . $datePart . '-' . $randomPart;
            $checkStmt->execute([$orderNumber]);
            $attempts++;
        }
        
        // Сохраняем заказ в БД
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        
        $stmt = $pdo->prepare("
            INSERT INTO admin_orders (order_number, status, total_sum, total_items, items_json, customer_ip, customer_agent, notes)
            VALUES (?, 'new', ?, ?, ?, ?, ?, ?)
        ");
        
        $stmt->execute([
            $orderNumber,
            $totalSum,
            $totalCount,
            json_encode($items, JSON_UNESCAPED_UNICODE),
            $ip,
            $ua,
            'Сформирован через корзину на сайте'
        ]);
        
        $orderSaved = true;
        
        // Очищаем корзину после сохранения заказа
        $_SESSION['cart'] = [];
        
    } catch (Exception $e) {
        error_log('Ошибка сохранения заказа: ' . $e->getMessage());
        $orderNumber = 'ERR-' . date('Ymd') . '-' . str_pad(random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }
}

$date = date('d.m.Y H:i');
?>
<!DOCTYPE html>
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
table { width: 100%; border-collapse: collapse; }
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
    
    <div class="date">Сформировано: <?= $date ?></div>

    <?php if (empty($items)): ?>
        <p style="color: #999; font-size: 16px; margin-top: 40px;">Нет товаров</p>
    <?php else: ?>
    
        <?php if ($orderNumber): ?>
        <div class="info-block">
            <strong>📋 Номер заказа:</strong> <?= htmlspecialchars($orderNumber) ?><br>
            <strong>📅 Дата:</strong> <?= $date ?><br>
            <strong>📦 Статус:</strong> Новый
        </div>
        <?php endif; ?>
    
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
                    <td class="img-cell">
                        <?php if ($item['image']): ?>
                            <img src="<?= htmlspecialchars($item['image']) ?>" alt="">
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($item['article']) ?></td>
                    <td><?= htmlspecialchars($item['title']) ?></td>
                    <td class="price-cell"><?= number_format($item['price'], 0, '.', ' ') ?> ₽</td>
                    <?php if ($type === 'cart'): ?>
                        <td class="qty-cell"><?= $item['qty'] ?></td>
                        <td class="sum-cell"><?= number_format($item['sum'], 0, '.', ' ') ?> ₽</td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <?php if ($type === 'cart'): ?>
            <tfoot>
                <tr class="total-row">
                    <td colspan="4">Итого:</td>
                    <td style="text-align:center;"><?= array_sum(array_column($items, 'qty')) ?> шт.</td>
                    <td style="text-align:right;"><?= number_format($totalSum, 0, '.', ' ') ?> ₽</td>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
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