<?php
session_start();

// =========================================
// АДМИН-ПАНЕЛЬ — Город Детства v2.0
// Заказы, графики, статистика
// =========================================

// Простая аутентификация по паролю
$adminPassword = 'admin123'; // ← СМЕНИ ПАРОЛЬ!

$isAuthorized = false;
$error = '';

if (isset($_POST['password'])) {
    if ($_POST['password'] === $adminPassword) {
        $_SESSION['admin_auth'] = true;
        $isAuthorized = true;
    } else {
        $error = 'Неверный пароль';
    }
}

if (isset($_GET['logout'])) {
    unset($_SESSION['admin_auth']);
    header('Location: admin.php');
    exit;
}

if (!empty($_SESSION['admin_auth'])) {
    $isAuthorized = true;
}

// Подключаем БД
try {
    require_once __DIR__ . '/config/config.php';
} catch (Exception $e) {
    $dbError = 'Ошибка подключения к БД: ' . $e->getMessage();
}

// =========================================
// ОБРАБОТКА ДЕЙСТВИЙ
// =========================================
$action = $_GET['action'] ?? '';
$orderNumber = $_GET['order'] ?? '';
$orderDetail = null;

if ($isAuthorized && isset($pdo)) {
    // Просмотр деталей заказа
    if ($action === 'view_order' && $orderNumber) {
        $stmt = $pdo->prepare("SELECT * FROM admin_orders WHERE order_number = ?");
        $stmt->execute([$orderNumber]);
        $orderDetail = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Обновление статуса заказа
    if ($action === 'update_status' && $orderNumber && isset($_GET['status'])) {
        $newStatus = $_GET['status'];
        $allowedStatuses = ['new', 'confirmed', 'completed', 'cancelled'];
        if (in_array($newStatus, $allowedStatuses)) {
            $stmt = $pdo->prepare("UPDATE admin_orders SET status = ? WHERE order_number = ?");
            $stmt->execute([$newStatus, $orderNumber]);
            header('Location: admin.php?action=view_order&order=' . urlencode($orderNumber));
            exit;
        }
    }
    
    // Поиск заказа
    $searchQuery = $_GET['search_orders'] ?? '';
}

// =========================================
// СТАТИСТИКА И ДАННЫЕ
// =========================================
$stats = [];
$visits = [];
$cartLog = [];
$pageStats = [];
$orders = [];
$ordersStats = [];

if ($isAuthorized && isset($pdo)) {
    try {
        // Общая статистика
        $stats['total_visits'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits")->fetchColumn();
        $stats['today_visits'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
        $stats['unique_ips'] = (int)$pdo->query("SELECT COUNT(DISTINCT ip_address) FROM admin_visits")->fetchColumn();
        $stats['unique_ips_today'] = (int)$pdo->query("SELECT COUNT(DISTINCT ip_address) FROM admin_visits WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
        
        // Статистика заказов
        $stats['total_orders'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_orders")->fetchColumn();
        $stats['today_orders'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
        $stats['new_orders'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_orders WHERE status = 'new'")->fetchColumn();
        $stats['total_revenue'] = (float)$pdo->query("SELECT COALESCE(SUM(total_sum), 0) FROM admin_orders")->fetchColumn();
        
        // Статистика по дням (последние 30 дней) — для графика посещений
        $stmt = $pdo->query("
            SELECT DATE(visited_at) as day, COUNT(*) as cnt 
            FROM admin_visits 
            WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY DATE(visited_at) 
            ORDER BY day ASC
        ");
        $visitsByDay = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Статистика по дням для заказов (последние 30 дней)
        $stmt = $pdo->query("
            SELECT DATE(created_at) as day, COUNT(*) as cnt, COALESCE(SUM(total_sum), 0) as revenue
            FROM admin_orders 
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY DATE(created_at) 
            ORDER BY day ASC
        ");
        $ordersByDay = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Статистика по статусам заказов
        $stmt = $pdo->query("SELECT status, COUNT(*) as cnt FROM admin_orders GROUP BY status");
        $ordersStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Последние 50 посещений
        $stmt = $pdo->query("SELECT id, page_url, ip_address, user_agent, visited_at FROM admin_visits ORDER BY visited_at DESC LIMIT 50");
        $visits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Статистика по страницам (топ-20)
        $stmt = $pdo->query("SELECT page_url, COUNT(*) as cnt FROM admin_visits GROUP BY page_url ORDER BY cnt DESC LIMIT 20");
        $pageStats = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Лог корзины (последние 50)
        $stmt = $pdo->query("SELECT id, action_type, product_id, ip_address, user_agent, details, created_at FROM admin_cart_log ORDER BY created_at DESC LIMIT 50");
        $cartLog = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Статистика по корзине
        $stats['total_cart_actions'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_cart_log")->fetchColumn();
        $stats['cart_adds'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_cart_log WHERE action_type = 'add_to_cart'")->fetchColumn();
        $stats['cart_removes'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_cart_log WHERE action_type = 'remove_from_cart'")->fetchColumn();
        
        // Список заказов
        $orderQuery = "SELECT * FROM admin_orders ORDER BY created_at DESC";
        $params = [];
        
        if ($searchQuery) {
            $orderQuery = "SELECT * FROM admin_orders WHERE order_number LIKE ? OR notes LIKE ? ORDER BY created_at DESC";
            $params = ['%' . $searchQuery . '%', '%' . $searchQuery . '%'];
        }
        
        $stmt = $pdo->prepare($orderQuery . " LIMIT 100");
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch (Exception $e) {
        $dbError = 'Ошибка загрузки статистики. Возможно, таблицы ещё не созданы.';
    }
}

// Подготовка данных для графиков
$chartLabels = [];
$chartVisits = [];
$chartOrders = [];
$chartRevenue = [];

if (!empty($visitsByDay)) {
    // Создаём массив всех дней за последние 30 дней
    $dayMap = [];
    $orderDayMap = [];
    $revenueDayMap = [];
    
    foreach ($visitsByDay as $v) {
        $dayMap[$v['day']] = (int)$v['cnt'];
    }
    foreach ($ordersByDay as $o) {
        $orderDayMap[$o['day']] = (int)$o['cnt'];
        $revenueDayMap[$o['day']] = (float)$o['revenue'];
    }
    
    for ($i = 29; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-{$i} days"));
        $chartLabels[] = date('d.m', strtotime($day));
        $chartVisits[] = $dayMap[$day] ?? 0;
        $chartOrders[] = $orderDayMap[$day] ?? 0;
        $chartRevenue[] = $revenueDayMap[$day] ?? 0;
    }
}
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Админ-панель — Город Детства</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #f0f2f5;
            color: #333;
            min-height: 100vh;
        }
        
        /* Шапка */
        .admin-header {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: #fff;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .admin-header h1 { font-size: 20px; font-weight: 800; }
        .admin-header .header-links { display: flex; gap: 16px; align-items: center; }
        .admin-header a { color: #FFD166; text-decoration: none; font-size: 14px; font-weight: 600; transition: color 0.2s; }
        .admin-header a:hover { color: #FF6B35; }
        .admin-header .nav-link { 
            padding: 6px 14px; border-radius: 8px; background: rgba(255,255,255,0.1);
            transition: background 0.2s;
        }
        .admin-header .nav-link:hover { background: rgba(255,255,255,0.2); color: #FFD166; }
        .admin-header .nav-link.active { background: rgba(255,209,102,0.2); color: #FFD166; }
        
        .admin-container { max-width: 1400px; margin: 0 auto; padding: 24px 16px; }
        
        /* Логин */
        .login-box {
            max-width: 380px;
            margin: 100px auto;
            background: #fff;
            border-radius: 16px;
            padding: 40px 32px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            text-align: center;
        }
        .login-box .login-icon { font-size: 3rem; margin-bottom: 16px; }
        .login-box h2 { margin-bottom: 24px; font-size: 22px; font-weight: 800; }
        .login-box input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            outline: none;
            transition: border-color 0.2s;
            margin-bottom: 12px;
            font-family: inherit;
        }
        .login-box input:focus { border-color: #FF6B35; box-shadow: 0 0 0 3px rgba(255,107,53,0.1); }
        .login-box button {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #FF6B35, #FF8F5E);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }
        .login-box button:hover { transform: translateY(-1px); box-shadow: 0 4px 15px rgba(255,107,53,0.3); }
        .login-error { color: #e53935; font-size: 14px; margin-bottom: 12px; font-weight: 600; }
        .login-hint { font-size: 12px; color: #999; margin-top: 16px; }

        /* Навигация по вкладкам */
        .admin-tabs {
            display: flex;
            gap: 8px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }
        .admin-tab {
            padding: 10px 20px;
            border-radius: 12px;
            background: #fff;
            border: 2px solid #e0e0e0;
            cursor: pointer;
            font-weight: 700;
            font-size: 14px;
            color: #666;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .admin-tab:hover { border-color: #FF6B35; color: #FF6B35; }
        .admin-tab.active { background: linear-gradient(135deg, #FF6B35, #FF8F5E); border-color: #FF6B35; color: #fff; box-shadow: 0 4px 12px rgba(255,107,53,0.2); }

        /* Карточки статистики */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #fff;
            border-radius: 12px;
            padding: 16px 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border-left: 4px solid #ddd;
            transition: transform 0.2s;
        }
        .stat-card:hover { transform: translateY(-2px); }
        .stat-card .stat-value { font-size: 26px; font-weight: 900; color: #2c3e50; }
        .stat-card .stat-label { font-size: 12px; color: #888; margin-top: 4px; font-weight: 600; }
        .stat-card.orange { border-left-color: #FF6B35; }
        .stat-card.blue { border-left-color: #00B4D8; }
        .stat-card.green { border-left-color: #06D6A0; }
        .stat-card.red { border-left-color: #FF006E; }
        .stat-card.purple { border-left-color: #7B2FF7; }
        .stat-card.yellow { border-left-color: #FFD166; }
        .stat-card.teal { border-left-color: #00BFA6; }

        /* Графики */
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            margin-bottom: 24px;
        }
        .chart-card {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .chart-card h3 { font-size: 15px; font-weight: 700; color: #2c3e50; margin-bottom: 16px; }
        .chart-card canvas { max-height: 250px; }

        /* Секции */
        .section {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            margin-bottom: 20px;
            overflow: hidden;
        }
        .section-header {
            padding: 14px 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .section-header h2 { font-size: 16px; font-weight: 700; color: #2c3e50; display: flex; align-items: center; gap: 8px; }
        .section-header .badge {
            background: #f0f0f0;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            color: #666;
            font-weight: 600;
        }
        .section-header .badge-new { background: #FF6B35; color: #fff; }
        .section-header .badge-green { background: #e8f5e9; color: #2e7d32; }
        .section-body { padding: 0; overflow-x: auto; }

        /* Таблицы */
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        th {
            text-align: left;
            padding: 10px 16px;
            background: #fafafa;
            color: #666;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid #f0f0f0;
            white-space: nowrap;
        }
        td {
            padding: 10px 16px;
            border-bottom: 1px solid #f5f5f5;
            color: #555;
        }
        tr:hover td { background: #fafafa; }
        .td-url { max-width: 300px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .td-ua { max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #999; font-size: 11px; }
        .td-time { white-space: nowrap; color: #999; font-size: 12px; }
        .td-ip { font-family: monospace; font-size: 12px; color: #666; }
        
        /* Теги */
        .tag {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
        }
        .tag-add { background: #e8f5e9; color: #2e7d32; }
        .tag-remove { background: #ffebee; color: #c62828; }
        .tag-update { background: #fff3e0; color: #e65100; }
        
        /* Статусы заказов */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
        }
        .status-new { background: #fff3e0; color: #e65100; }
        .status-confirmed { background: #e3f2fd; color: #1565c0; }
        .status-completed { background: #e8f5e9; color: #2e7d32; }
        .status-cancelled { background: #ffebee; color: #c62828; }

        .empty-state { padding: 40px; text-align: center; color: #999; font-size: 14px; }
        .db-error { background: #fff3e0; border: 1px solid #ffe0b2; color: #e65100; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }

        /* Поиск */
        .search-box {
            display: flex;
            gap: 8px;
            align-items: center;
        }
        .search-box input {
            padding: 8px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 13px;
            outline: none;
            font-family: inherit;
            width: 200px;
            transition: border-color 0.2s;
        }
        .search-box input:focus { border-color: #FF6B35; }
        .search-box button {
            padding: 8px 16px;
            background: #FF6B35;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            font-family: inherit;
        }

        /* Детали заказа */
        .order-detail { padding: 24px; }
        .order-detail-header { display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px; margin-bottom: 20px; }
        .order-detail-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 20px; }
        .order-info-item { background: #f8f9fa; padding: 12px 16px; border-radius: 8px; }
        .order-info-item .label { font-size: 11px; color: #999; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; }
        .order-info-item .value { font-size: 15px; font-weight: 700; color: #2c3e50; margin-top: 4px; }
        .status-select { padding: 8px 14px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; outline: none; font-family: inherit; }
        .status-select:focus { border-color: #FF6B35; }
        .btn-back { padding: 8px 16px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; color: #333; font-family: inherit; }
        .btn-back:hover { background: #eee; }

        .empty-state-icon { font-size: 3rem; margin-bottom: 12px; }

        @media (max-width: 768px) {
            .admin-header { padding: 12px 16px; flex-direction: column; gap: 8px; }
            .admin-header h1 { font-size: 16px; }
            .admin-container { padding: 16px 8px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; }
            .stat-card { padding: 12px 14px; }
            .stat-card .stat-value { font-size: 20px; }
            .charts-grid { grid-template-columns: 1fr; }
            th, td { padding: 8px 10px; font-size: 12px; }
            .td-url { max-width: 120px; }
            .td-ua { max-width: 80px; }
            .search-box input { width: 140px; }
            .order-detail-header { flex-direction: column; }
        }
    </style>
</head>
<body>

<div class="admin-header">
    <h1>🔐 Админ-панель «Город Детства»</h1>
    <div class="header-links">
        <a href="/" class="nav-link">🏠 На сайт</a>
        <?php if ($isAuthorized): ?>
            <a href="?logout=1" class="nav-link" style="color:#FF6B35;">🚪 Выйти</a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-container">

<?php if (!$isAuthorized): ?>
    <!-- Логин -->
    <div class="login-box">
        <div class="login-icon">🔐</div>
        <h2>Вход в админ-панель</h2>
        <?php if ($error): ?>
            <div class="login-error">✕ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="password" name="password" placeholder="Пароль" autofocus>
            <button type="submit">Войти</button>
        </form>
        <div class="login-hint">Пароль по умолчанию: admin123</div>
    </div>
<?php elseif ($action === 'view_order' && $orderDetail): ?>
    
    <!-- ========================================= -->
    <!-- ДЕТАЛИ ЗАКАЗА -->
    <!-- ========================================= -->
    <a href="admin.php?tab=orders" class="btn-back" style="margin-bottom:16px;display:inline-flex;">← Назад к заказам</a>
    
    <div class="section">
        <div class="order-detail">
            <div class="order-detail-header">
                <div>
                    <h2 style="font-size:22px;font-weight:900;">📋 Заказ № <?= htmlspecialchars($orderDetail['order_number']) ?></h2>
                    <p style="color:#999;font-size:13px;margin-top:4px;">Создан: <?= date('d.m.Y H:i', strtotime($orderDetail['created_at'])) ?></p>
                </div>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <span class="status-badge status-<?= $orderDetail['status'] ?>">
                        <?php
                        $statusLabels = ['new' => '🆕 Новый', 'confirmed' => '✅ Подтверждён', 'completed' => '✔️ Выполнен', 'cancelled' => '❌ Отменён'];
                        echo $statusLabels[$orderDetail['status']] ?? $orderDetail['status'];
                        ?>
                    </span>
                    <select class="status-select" onchange="if(this.value) window.location.href='admin.php?action=update_status&order=<?= urlencode($orderDetail['order_number']) ?>&status='+this.value">
                        <option value="">✏️ Сменить статус</option>
                        <option value="new">🆕 Новый</option>
                        <option value="confirmed">✅ Подтверждён</option>
                        <option value="completed">✔️ Выполнен</option>
                        <option value="cancelled">❌ Отменён</option>
                    </select>
                </div>
            </div>
            
            <div class="order-detail-info">
                <div class="order-info-item">
                    <div class="label">Сумма заказа</div>
                    <div class="value" style="color:#FF6B35;"><?= number_format($orderDetail['total_sum'], 0, '.', ' ') ?> ₽</div>
                </div>
                <div class="order-info-item">
                    <div class="label">Товаров</div>
                    <div class="value"><?= (int)$orderDetail['total_items'] ?> шт.</div>
                </div>
                <div class="order-info-item">
                    <div class="label">IP покупателя</div>
                    <div class="value" style="font-family:monospace;font-size:13px;"><?= htmlspecialchars($orderDetail['customer_ip'] ?? '—') ?></div>
                </div>
                <div class="order-info-item">
                    <div class="label">Дата создания</div>
                    <div class="value"><?= date('d.m.Y H:i', strtotime($orderDetail['created_at'])) ?></div>
                </div>
            </div>
            
            <?php if ($orderDetail['notes']): ?>
            <div style="background:#fff8f0;border:1px solid #ffe0cc;border-radius:8px;padding:12px 16px;margin-bottom:20px;">
                <strong style="color:#e67e22;">📝 Примечание:</strong>
                <p style="margin-top:4px;color:#666;"><?= htmlspecialchars($orderDetail['notes']) ?></p>
            </div>
            <?php endif; ?>
            
            <!-- Товары в заказе -->
            <h3 style="font-size:15px;font-weight:700;margin-bottom:12px;">🛍️ Товары в заказе</h3>
            
            <?php
            $orderItems = json_decode($orderDetail['items_json'], true) ?? [];
            ?>
            
            <?php if (!empty($orderItems)): ?>
            <table>
                <thead>
                    <tr>
                        <th>№</th>
                        <th>Артикул</th>
                        <th>Наименование</th>
                        <th style="text-align:right;">Цена</th>
                        <th style="text-align:center;">Кол-во</th>
                        <th style="text-align:right;">Сумма</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $idx = 1; foreach ($orderItems as $item): ?>
                    <tr>
                        <td><?= $idx++ ?></td>
                        <td><?= htmlspecialchars($item['article'] ?? '') ?></td>
                        <td><?= htmlspecialchars($item['title'] ?? '') ?></td>
                        <td style="text-align:right;"><?= number_format((float)($item['price'] ?? 0), 0, '.', ' ') ?> ₽</td>
                        <td style="text-align:center;"><?= (int)($item['qty'] ?? 1) ?></td>
                        <td style="text-align:right;font-weight:700;"><?= number_format((float)($item['sum'] ?? 0), 0, '.', ' ') ?> ₽</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#fafafa;">
                        <td colspan="4" style="font-weight:800;font-size:14px;">Итого:</td>
                        <td style="text-align:center;font-weight:800;"><?= (int)$orderDetail['total_items'] ?> шт.</td>
                        <td style="text-align:right;font-weight:900;font-size:16px;color:#FF6B35;"><?= number_format($orderDetail['total_sum'], 0, '.', ' ') ?> ₽</td>
                    </tr>
                </tfoot>
            </table>
            <?php else: ?>
                <div class="empty-state">Нет данных о товарах</div>
            <?php endif; ?>
            
            <div style="margin-top:16px;">
                <a href="admin.php?action=view_order&order=<?= urlencode($orderDetail['order_number']) ?>" class="btn-back" onclick="window.open('/php/generate-pdf.php?type=cart', '_blank'); return false;">📄 Открыть PDF</a>
            </div>
        </div>
    </div>

<?php else: ?>
    
    <?php if (isset($dbError)): ?>
        <div class="db-error">⚠️ <?= htmlspecialchars($dbError) ?></div>
    <?php endif; ?>

    <!-- Вкладки -->
    <?php
    $activeTab = $_GET['tab'] ?? 'dashboard';
    ?>
    <div class="admin-tabs">
        <a href="?tab=dashboard" class="admin-tab <?= $activeTab === 'dashboard' ? 'active' : '' ?>">📊 Дашборд</a>
        <a href="?tab=orders" class="admin-tab <?= $activeTab === 'orders' ? 'active' : '' ?>">📦 Заказы <?php if (($stats['new_orders'] ?? 0) > 0): ?><span class="badge badge-new"><?= $stats['new_orders'] ?></span><?php endif; ?></a>
        <a href="?tab=visits" class="admin-tab <?= $activeTab === 'visits' ? 'active' : '' ?>">👁️ Посещения</a>
        <a href="?tab=cart" class="admin-tab <?= $activeTab === 'cart' ? 'active' : '' ?>">🛒 Корзина</a>
        <a href="?tab=pages" class="admin-tab <?= $activeTab === 'pages' ? 'active' : '' ?>">📄 Страницы</a>
    </div>

    <!-- ========================================= -->
    <!-- DASHBOARD -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'dashboard'): ?>
    
    <div class="stats-grid">
        <div class="stat-card orange">
            <div class="stat-value"><?= number_format($stats['total_visits'] ?? 0) ?></div>
            <div class="stat-label">👁️ Всего посещений</div>
        </div>
        <div class="stat-card blue">
            <div class="stat-value"><?= number_format($stats['today_visits'] ?? 0) ?></div>
            <div class="stat-label">📅 Сегодня</div>
        </div>
        <div class="stat-card green">
            <div class="stat-value"><?= number_format($stats['total_orders'] ?? 0) ?></div>
            <div class="stat-label">📦 Всего заказов</div>
        </div>
        <div class="stat-card red">
            <div class="stat-value"><?= number_format($stats['new_orders'] ?? 0) ?></div>
            <div class="stat-label">🆕 Новых заказов</div>
        </div>
        <div class="stat-card purple">
            <div class="stat-value"><?= number_format($stats['total_revenue'] ?? 0, 0, '.', ' ') ?> ₽</div>
            <div class="stat-label">💰 Выручка</div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-value"><?= number_format($stats['today_orders'] ?? 0) ?></div>
            <div class="stat-label">📦 Заказов сегодня</div>
        </div>
        <div class="stat-card teal">
            <div class="stat-value"><?= number_format($stats['unique_ips'] ?? 0) ?></div>
            <div class="stat-label">🌐 Уникальных IP</div>
        </div>
        <div class="stat-card orange">
            <div class="stat-value"><?= number_format($stats['cart_adds'] ?? 0) ?></div>
            <div class="stat-label">🛒 Добавлений в корзину</div>
        </div>
    </div>

    <!-- Графики -->
    <div class="charts-grid">
        <div class="chart-card">
            <h3>📈 Посещения за 30 дней</h3>
            <canvas id="visitsChart"></canvas>
        </div>
        <div class="chart-card">
            <h3>📦 Заказы за 30 дней</h3>
            <canvas id="ordersChart"></canvas>
        </div>
    </div>
    
    <!-- Новые заказы (последние 5) -->
    <?php if (!empty($orders)): 
        $recentOrders = array_slice($orders, 0, 5);
    ?>
    <div class="section">
        <div class="section-header">
            <h2>📦 Последние заказы</h2>
            <a href="?tab=orders" style="color:#FF6B35;font-size:13px;font-weight:600;text-decoration:none;">Все заказы →</a>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th>Номер заказа</th>
                        <th>Дата</th>
                        <th>Сумма</th>
                        <th>Товаров</th>
                        <th>Статус</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td style="font-weight:700;"><?= htmlspecialchars($o['order_number']) ?></td>
                        <td class="td-time"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                        <td style="font-weight:700;color:#FF6B35;"><?= number_format($o['total_sum'], 0, '.', ' ') ?> ₽</td>
                        <td style="text-align:center;"><?= (int)$o['total_items'] ?> шт.</td>
                        <td>
                            <span class="status-badge status-<?= $o['status'] ?>">
                                <?= $statusLabels[$o['status']] ?? $o['status'] ?>
                            </span>
                        </td>
                        <td><a href="?action=view_order&order=<?= urlencode($o['order_number']) ?>" style="color:#FF6B35;font-weight:600;font-size:13px;">Подробнее</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>

    <!-- ========================================= -->
    <!-- ЗАКАЗЫ -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'orders'): ?>
    
    <div class="section">
        <div class="section-header">
            <h2>📦 Все заказы</h2>
            <div class="search-box">
                <form method="get" style="display:flex;gap:8px;">
                    <input type="hidden" name="tab" value="orders">
                    <input type="text" name="search_orders" placeholder="Поиск по номеру..." value="<?= htmlspecialchars($searchQuery) ?>">
                    <button type="submit">🔍 Найти</button>
                    <?php if ($searchQuery): ?>
                        <a href="?tab=orders" style="padding:8px 12px;background:#f5f5f5;border-radius:8px;font-size:13px;color:#666;text-decoration:none;">✕ Сброс</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>
        <div class="section-body">
            <?php if (!empty($orders)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Номер заказа</th>
                        <th>Дата</th>
                        <th>Сумма</th>
                        <th>Товаров</th>
                        <th>Статус</th>
                        <th>IP</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td style="font-weight:700;font-family:monospace;"><?= htmlspecialchars($o['order_number']) ?></td>
                        <td class="td-time"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                        <td style="font-weight:700;color:#FF6B35;"><?= number_format($o['total_sum'], 0, '.', ' ') ?> ₽</td>
                        <td style="text-align:center;"><?= (int)$o['total_items'] ?> шт.</td>
                        <td>
                            <span class="status-badge status-<?= $o['status'] ?>">
                                <?= $statusLabels[$o['status']] ?? $o['status'] ?>
                            </span>
                        </td>
                        <td class="td-ip"><?= htmlspecialchars($o['customer_ip'] ?? '—') ?></td>
                        <td><a href="?action=view_order&order=<?= urlencode($o['order_number']) ?>" style="color:#FF6B35;font-weight:600;font-size:13px;">📋 Подробнее</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📦</div>
                    <?php if ($searchQuery): ?>
                        Заказы по запросу «<?= htmlspecialchars($searchQuery) ?>» не найдены
                    <?php else: ?>
                        Заказов пока нет. Сформируйте заказ через корзину на сайте.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Статистика по статусам -->
    <?php if (!empty($ordersStats)): ?>
    <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);">
        <?php 
        $statusColors = ['new' => 'orange', 'confirmed' => 'blue', 'completed' => 'green', 'cancelled' => 'red'];
        $statusIcons = ['new' => '🆕', 'confirmed' => '✅', 'completed' => '✔️', 'cancelled' => '❌'];
        foreach ($ordersStats as $os): 
        ?>
        <div class="stat-card <?= $statusColors[$os['status']] ?? 'orange' ?>">
            <div class="stat-value"><?= number_format((int)$os['cnt']) ?></div>
            <div class="stat-label"><?= $statusIcons[$os['status']] ?? '' ?> <?= $statusLabels[$os['status']] ?? $os['status'] ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- ПОСЕЩЕНИЯ -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'visits'): ?>
    
    <div class="stats-grid">
        <div class="stat-card orange">
            <div class="stat-value"><?= number_format($stats['total_visits'] ?? 0) ?></div>
            <div class="stat-label">👁️ Всего посещений</div>
        </div>
        <div class="stat-card blue">
            <div class="stat-value"><?= number_format($stats['today_visits'] ?? 0) ?></div>
            <div class="stat-label">📅 Сегодня</div>
        </div>
        <div class="stat-card green">
            <div class="stat-value"><?= number_format($stats['unique_ips'] ?? 0) ?></div>
            <div class="stat-label">🌐 Уникальных IP</div>
        </div>
        <div class="stat-card red">
            <div class="stat-value"><?= number_format($stats['unique_ips_today'] ?? 0) ?></div>
            <div class="stat-label">🆕 Уникальных сегодня</div>
        </div>
    </div>
    
    <div class="chart-card" style="margin-bottom:20px;">
        <h3>📈 Посещения за 30 дней</h3>
        <canvas id="visitsChartFull" style="max-height:300px;"></canvas>
    </div>
    
    <div class="section">
        <div class="section-header">
            <h2>👁️ Последние посещения</h2>
            <span class="badge">Последние 50</span>
        </div>
        <div class="section-body">
            <?php if (!empty($visits)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Страница</th>
                        <th>IP</th>
                        <th>User-Agent</th>
                        <th>Время</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($visits as $v): ?>
                    <tr>
                        <td class="td-url"><?= htmlspecialchars($v['page_url']) ?></td>
                        <td class="td-ip"><?= htmlspecialchars($v['ip_address']) ?></td>
                        <td class="td-ua"><?= htmlspecialchars($v['user_agent']) ?></td>
                        <td class="td-time"><?= date('d.m.Y H:i', strtotime($v['visited_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">👁️</div>
                    Нет данных. Посетите сайт, чтобы появилась статистика.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- КОРЗИНА -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'cart'): ?>
    
    <div class="stats-grid">
        <div class="stat-card orange">
            <div class="stat-value"><?= number_format($stats['total_cart_actions'] ?? 0) ?></div>
            <div class="stat-label">🛒 Всего действий</div>
        </div>
        <div class="stat-card green">
            <div class="stat-value"><?= number_format($stats['cart_adds'] ?? 0) ?></div>
            <div class="stat-label">➕ Добавлений</div>
        </div>
        <div class="stat-card red">
            <div class="stat-value"><?= number_format($stats['cart_removes'] ?? 0) ?></div>
            <div class="stat-label">➖ Удалений</div>
        </div>
    </div>
    
    <div class="section">
        <div class="section-header">
            <h2>🛒 Действия с корзиной</h2>
            <span class="badge">Последние 50</span>
        </div>
        <div class="section-body">
            <?php if (!empty($cartLog)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Действие</th>
                        <th>Товар ID</th>
                        <th>IP</th>
                        <th>Детали</th>
                        <th>Время</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartLog as $log): ?>
                    <tr>
                        <td>
                            <?php if ($log['action_type'] === 'add_to_cart'): ?>
                                <span class="tag tag-add">➕ Добавление</span>
                            <?php elseif ($log['action_type'] === 'remove_from_cart'): ?>
                                <span class="tag tag-remove">➖ Удаление</span>
                            <?php elseif ($log['action_type'] === 'update_cart_qty'): ?>
                                <span class="tag tag-update">✏️ Изменение</span>
                            <?php else: ?>
                                <span class="tag"><?= htmlspecialchars($log['action_type']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?= (int)$log['product_id'] ?: '—' ?></td>
                        <td class="td-ip"><?= htmlspecialchars($log['ip_address']) ?></td>
                        <td style="font-size:11px;color:#999;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <?= htmlspecialchars($log['details'] ?? '') ?>
                        </td>
                        <td class="td-time"><?= date('d.m.Y H:i', strtotime($log['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">🛒</div>
                    Нет данных. Добавьте товары в корзину на сайте.
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- СТРАНИЦЫ -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'pages'): ?>
    
    <div class="section">
        <div class="section-header">
            <h2>📄 Популярные страницы</h2>
            <span class="badge">Топ-20</span>
        </div>
        <div class="section-body">
            <?php if (!empty($pageStats)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Страница</th>
                        <th style="text-align:center;width:100px;">Просмотров</th>
                        <th style="width:200px;">Визуализация</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $maxCnt = max(array_column($pageStats, 'cnt'));
                    foreach ($pageStats as $ps): 
                        $pct = $maxCnt > 0 ? round(((int)$ps['cnt'] / $maxCnt) * 100) : 0;
                    ?>
                    <tr>
                        <td class="td-url"><?= htmlspecialchars($ps['page_url']) ?></td>
                        <td style="text-align:center;font-weight:700;"><?= number_format((int)$ps['cnt']) ?></td>
                        <td>
                            <div style="height:20px;background:#f0f0f0;border-radius:10px;overflow:hidden;">
                                <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(90deg,#FF6B35,#FFD166);border-radius:10px;transition:width 0.5s;"></div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">📄</div>
                    Нет данных
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>

<?php endif; ?>
</div>

<?php if ($isAuthorized && $activeTab === 'dashboard' && !empty($chartLabels)): ?>
<script>
// График посещений
new Chart(document.getElementById('visitsChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Посещения',
            data: <?= json_encode($chartVisits) ?>,
            borderColor: '#FF6B35',
            backgroundColor: 'rgba(255,107,53,0.1)',
            fill: true,
            tension: 0.4,
            pointRadius: 3,
            pointBackgroundColor: '#FF6B35',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } },
            x: { ticks: { maxTicksLimit: 10, font: { size: 10 } } }
        }
    }
});

// График заказов
new Chart(document.getElementById('ordersChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [
            {
                label: 'Заказы',
                data: <?= json_encode($chartOrders) ?>,
                backgroundColor: 'rgba(0,180,216,0.6)',
                borderColor: '#00B4D8',
                borderWidth: 1,
                borderRadius: 4,
                order: 1
            },
            {
                label: 'Выручка (₽)',
                data: <?= json_encode($chartRevenue) ?>,
                type: 'line',
                borderColor: '#06D6A0',
                backgroundColor: 'rgba(6,214,160,0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointBackgroundColor: '#06D6A0',
                borderWidth: 2,
                yAxisID: 'y1',
                order: 0
            }
        ]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { 
            legend: { 
                position: 'top',
                labels: { font: { size: 11 }, boxWidth: 12, padding: 8 }
            } 
        },
        scales: {
            y: { 
                beginAtZero: true, 
                ticks: { stepSize: 1, font: { size: 10 } },
                title: { display: true, text: 'Заказы', font: { size: 10 } }
            },
            y1: {
                beginAtZero: true,
                position: 'right',
                grid: { drawOnChartArea: false },
                ticks: { font: { size: 10 } },
                title: { display: true, text: 'Выручка (₽)', font: { size: 10 } }
            },
            x: { ticks: { maxTicksLimit: 10, font: { size: 10 } } }
        }
    }
});
</script>
<?php endif; ?>

<?php if ($isAuthorized && $activeTab === 'visits' && !empty($chartLabels)): ?>
<script>
new Chart(document.getElementById('visitsChartFull'), {
    type: 'line',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Посещения',
            data: <?= json_encode($chartVisits) ?>,
            borderColor: '#FF6B35',
            backgroundColor: 'rgba(255,107,53,0.1)',
            fill: true,
            tension: 0.4,
            pointRadius: 4,
            pointBackgroundColor: '#FF6B35',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, ticks: { stepSize: 1 } },
            x: { ticks: { maxTicksLimit: 15, font: { size: 10 } } }
        }
    }
});
</script>
<?php endif; ?>

</body>
</html>