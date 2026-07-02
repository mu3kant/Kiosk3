<?php
session_start();

// =========================================
// АДМИН-ПАНЕЛЬ — Город Детства v3.0
// Заказы, графики, статистика, управление товарами
// =========================================

/**
 * Форматирует телефон в вид +7 (123) 456-78-90
 */
function formatPhoneDisplay($phone) {
    $d = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($d) < 11) return $phone;
    return '+7 (' . substr($d, 1, 3) . ') ' . substr($d, 4, 3) . '-' . substr($d, 7, 2) . '-' . substr($d, 9, 2);
}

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
    header('Location: /admin');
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
            header('Location: /admin?action=view_order&order=' . urlencode($orderNumber));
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

        /* Навигация по вкладкам — группированная */
        .admin-tabs {
            display: flex;
            gap: 4px;
            margin-bottom: 24px;
            flex-wrap: wrap;
            align-items: stretch;
        }
        .tab-group {
            display: flex;
            gap: 4px;
            align-items: stretch;
            background: #fff;
            border-radius: 12px;
            padding: 4px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .tab-group-label {
            display: flex;
            align-items: center;
            padding: 6px 10px 6px 14px;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #999;
            border-right: 1px solid #eee;
            white-space: nowrap;
        }
        .admin-tab {
            padding: 8px 14px;
            border-radius: 8px;
            background: transparent;
            border: none;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            color: #666;
            transition: all 0.2s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            white-space: nowrap;
        }
        .admin-tab:hover { background: #f5f5f5; color: #FF6B35; }
        .admin-tab.active { background: linear-gradient(135deg, #FF6B35, #FF8F5E); color: #fff; box-shadow: 0 4px 12px rgba(255,107,53,0.2); }
        .admin-tab .badge {
            background: #FF006E;
            color: #fff;
            padding: 1px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: 800;
        }
        .admin-tab.active .badge { background: rgba(255,255,255,0.3); }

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
        .btn-back { padding: 8px 16px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; text-decoration: none; color: #333; font-family: inherit; display:inline-flex;align-items:center;gap:6px; }
        .btn-back:hover { background: #eee; }
        .btn-primary {
            padding: 8px 18px;
            background: linear-gradient(135deg, #FF6B35, #FF8F5E);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-primary:hover { transform: translateY(-1px); box-shadow: 0 4px 12px rgba(255,107,53,0.3); }
        .btn-danger { padding: 8px 16px; background: #FF006E; color: #fff; border: none; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .btn-danger:hover { background: #d0005a; }

        .empty-state-icon { font-size: 3rem; margin-bottom: 12px; }

        /* Фильтр по категориям */
        .filter-bar {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .filter-bar select {
            padding: 8px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 13px;
            outline: none;
            font-family: inherit;
            background: #fff;
            cursor: pointer;
        }
        .filter-bar select:focus { border-color: #FF6B35; }

        /* Модальное окно редактирования */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .modal-overlay.active { display: flex; }
        .modal {
            background: #fff;
            border-radius: 16px;
            max-width: 700px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            padding: 28px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }
        .modal h2 { font-size: 18px; font-weight: 800; margin-bottom: 20px; display: flex; align-items: center; gap: 8px; }
        .modal .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 12px;
        }
        .modal .form-row.full { grid-template-columns: 1fr; }
        .modal label { display: block; font-size: 12px; font-weight: 700; color: #666; margin-bottom: 4px; text-transform: uppercase; letter-spacing: 0.3px; }
        .modal input, .modal textarea, .modal select {
            width: 100%;
            padding: 10px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            font-family: inherit;
            transition: border-color 0.2s;
        }
        .modal input:focus, .modal textarea:focus, .modal select:focus { border-color: #FF6B35; }
        .modal textarea { min-height: 80px; resize: vertical; }
        .modal .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 16px;
            border-top: 1px solid #f0f0f0;
        }
        .modal .btn-cancel { padding: 10px 20px; background: #f5f5f5; border: 1px solid #ddd; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; font-family: inherit; }
        .modal .btn-cancel:hover { background: #eee; }
        .modal .btn-save { padding: 10px 24px; background: linear-gradient(135deg, #FF6B35, #FF8F5E); color: #fff; border: none; border-radius: 8px; font-size: 14px; font-weight: 700; cursor: pointer; font-family: inherit; }
        .modal .btn-save:hover { box-shadow: 0 4px 12px rgba(255,107,53,0.3); }

        /* Пагинация */
        .pagination {
            display: flex;
            gap: 6px;
            justify-content: center;
            padding: 16px;
            flex-wrap: wrap;
        }
        .pagination a, .pagination span {
            padding: 6px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            color: #666;
            background: #f5f5f5;
        }
        .pagination a:hover { background: #FF6B35; color: #fff; }
        .pagination .current { background: #FF6B35; color: #fff; }

        /* Импорт */
        .import-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
            padding: 20px;
        }
        .import-card {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
        }
        .import-card h3 { font-size: 16px; font-weight: 800; margin-bottom: 8px; }
        .import-card .import-stat { font-size: 13px; color: #666; margin-bottom: 16px; }
        .import-card .import-result {
            background: #fff;
            border-radius: 8px;
            padding: 12px;
            margin-top: 12px;
            font-size: 12px;
            text-align: left;
            max-height: 200px;
            overflow-y: auto;
            font-family: monospace;
            white-space: pre-wrap;
            border: 1px solid #eee;
        }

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
            .tab-group { flex-wrap: wrap; }
            .tab-group-label { display: none; }
            .import-grid { grid-template-columns: 1fr; }
            .modal .form-row { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="admin-header">
    <h1>🔐 Админ-панель «Город Детства»</h1>
    <div class="header-links">
        <a href="/" class="nav-link">🏠 На сайт</a>
        <?php if ($isAuthorized): ?>
            <a href="/admin?logout=1" class="nav-link" style="color:#FF6B35;">🚪 Выйти</a>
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
    <a href="/admin?tab=orders" class="btn-back" style="margin-bottom:16px;">← Назад к заказам</a>
    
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
                    <select class="status-select" onchange="if(this.value) window.location.href='/admin?action=update_status&order=<?= urlencode($orderDetail['order_number']) ?>&status='+this.value">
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
                    <div class="label">Телефон</div>
                    <div class="value"><?= htmlspecialchars(formatPhoneDisplay($orderDetail['phone'] ?? '')) ?></div>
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
            $orderItemsData = json_decode($orderDetail['items_json'], true) ?? [];
            $orderItems = $orderItemsData['items'] ?? [];
            ?>
            
            <?php if (!empty($orderItems)): ?>
            <table>
                <thead>
                    <tr>
                        <th style="width:50px;">Фото</th>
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
                        <td style="text-align:center;">
                            <?php if (!empty($item['image'])): ?>
                                <img src="<?= htmlspecialchars($item['image']) ?>" alt="" style="width:40px;height:40px;object-fit:contain;border-radius:4px;background:#f5f5f5;">
                            <?php else: ?>
                                <span style="color:#ccc;">—</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $idx++ ?></td>
                        <td><?= htmlspecialchars($item['article'] ?? '') ?><?php if (!empty($item['art'])): ?><br><span style="color:#e67e22;font-size:11px;">Арт: <?= htmlspecialchars($item['art']) ?></span><?php endif; ?></td>
                        <td><?= htmlspecialchars($item['title'] ?? '') ?></td>
                        <td style="text-align:right;"><?= number_format((float)($item['price'] ?? 0), 0, '.', ' ') ?> ₽</td>
                        <td style="text-align:center;"><?= (int)($item['qty'] ?? 1) ?></td>
                        <td style="text-align:right;font-weight:700;"><?= number_format((float)($item['sum'] ?? 0), 0, '.', ' ') ?> ₽</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr style="background:#fafafa;">
                        <td colspan="5" style="font-weight:800;font-size:14px;">Итого:</td>
                        <td style="text-align:center;font-weight:800;"><?= (int)$orderDetail['total_items'] ?> шт.</td>
                        <td style="text-align:right;font-weight:900;font-size:16px;color:#FF6B35;"><?= number_format($orderDetail['total_sum'], 0, '.', ' ') ?> ₽</td>
                    </tr>
                </tfoot>
            </table>
            <?php else: ?>
                <div class="empty-state">Нет данных о товарах</div>
            <?php endif; ?>
            
            <div style="margin-top:16px;">
                <a href="/php/generate-pdf.php?type=cart&order=<?= urlencode($orderDetail['order_number']) ?>" class="btn-back" target="_blank">📄 Открыть PDF</a>
            </div>
        </div>
    </div>

<?php else: ?>
    
    <?php if (isset($dbError)): ?>
        <div class="db-error">⚠️ <?= htmlspecialchars($dbError) ?></div>
    <?php endif; ?>

    <!-- Вкладки — сгруппированные -->
    <?php
    $activeTab = $_GET['tab'] ?? 'dashboard';
    ?>
    <div class="admin-tabs">
        <!-- Группа: Главное -->
        <div class="tab-group">
            <span class="tab-group-label">Главное</span>
            <a href="/admin?tab=dashboard" class="admin-tab <?= $activeTab === 'dashboard' ? 'active' : '' ?>">📊 Дашборд</a>
            <a href="/admin?tab=orders" class="admin-tab <?= $activeTab === 'orders' ? 'active' : '' ?>">📦 Заказы <?php if (($stats['new_orders'] ?? 0) > 0): ?><span class="badge"><?= $stats['new_orders'] ?></span><?php endif; ?></a>
        </div>
        
        <!-- Группа: Товары -->
        <div class="tab-group">
            <span class="tab-group-label">Товары</span>
            <a href="/admin?tab=products" class="admin-tab <?= $activeTab === 'products' ? 'active' : '' ?>">📦 Под заказ</a>
            <a href="/admin?tab=products_instock" class="admin-tab <?= $activeTab === 'products_instock' ? 'active' : '' ?>">📦 В наличии</a>
            <a href="/admin?tab=products_digital" class="admin-tab <?= $activeTab === 'products_digital' ? 'active' : '' ?>">💻 Цифровые</a>
        </div>
        
        <!-- Группа: Категории -->
        <div class="tab-group">
            <span class="tab-group-label">Категории</span>
            <a href="/admin?tab=categories" class="admin-tab <?= $activeTab === 'categories' ? 'active' : '' ?>">📁 Под заказ</a>
            <a href="/admin?tab=categories_instock" class="admin-tab <?= $activeTab === 'categories_instock' ? 'active' : '' ?>">📁 В наличии</a>
            <a href="/admin?tab=categories_digital" class="admin-tab <?= $activeTab === 'categories_digital' ? 'active' : '' ?>">💻 Цифровые</a>
        </div>
        
        <!-- Группа: Система -->
        <div class="tab-group">
            <span class="tab-group-label">Система</span>
            <a href="/admin?tab=import" class="admin-tab <?= $activeTab === 'import' ? 'active' : '' ?>">📥 Импорт</a>
            <a href="/admin?tab=visits" class="admin-tab <?= $activeTab === 'visits' ? 'active' : '' ?>">👁️ Посещения</a>
            <a href="/admin?tab=cart" class="admin-tab <?= $activeTab === 'cart' ? 'active' : '' ?>">🛒 Корзина</a>
            <a href="/admin?tab=pages" class="admin-tab <?= $activeTab === 'pages' ? 'active' : '' ?>">📄 Страницы</a>
            <a href="/admin?tab=kiosk" class="admin-tab <?= $activeTab === 'kiosk' ? 'active' : '' ?>">🖼️ Киоск</a>
        </div>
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
            <a href="/admin?tab=orders" style="color:#FF6B35;font-size:13px;font-weight:600;text-decoration:none;">Все заказы →</a>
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
                        <td><a href="/admin?action=view_order&order=<?= urlencode($o['order_number']) ?>" style="color:#FF6B35;font-weight:600;font-size:13px;">Подробнее</a></td>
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
                        <a href="/admin?tab=orders" style="padding:8px 12px;background:#f5f5f5;border-radius:8px;font-size:13px;color:#666;text-decoration:none;">✕ Сброс</a>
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
                        <th>Телефон</th>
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
                        <td style="font-size:13px;"><?= htmlspecialchars(formatPhoneDisplay($o['phone'] ?? '')) ?></td>
                        <td><a href="/admin?action=view_order&order=<?= urlencode($o['order_number']) ?>" style="color:#FF6B35;font-weight:600;font-size:13px;">📋 Подробнее</a></td>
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
    <!-- ТОВАРЫ ПОД ЗАКАЗ (Урал Тойз) -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'products'): ?>
    <div class="section">
        <div class="section-header">
            <h2>📦 Товары под заказ (Урал Тойз)</h2>
            <div class="filter-bar">
                <select id="productCatFilter" onchange="loadProducts()">
                    <option value="0">🏷️ Все категории</option>
                </select>
                <input type="text" id="productSearch" placeholder="🔍 Поиск..." style="padding:8px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:13px;outline:none;font-family:inherit;width:180px;">
                <button class="btn-primary" onclick="openProductModal()">➕ Добавить</button>
            </div>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Артикул</th>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>Остаток</th>
                        <th>Категория</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="productTableBody"></tbody>
            </table>
            <div id="productPagination" class="pagination"></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- ТОВАРЫ В НАЛИЧИИ (МойСклад) -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'products_instock'): ?>
    <div class="section">
        <div class="section-header">
            <h2>📦 Товары в наличии (МойСклад)</h2>
            <div class="filter-bar">
                <select id="instockCatFilter" onchange="loadInstockProducts()">
                    <option value="0">🏷️ Все категории</option>
                </select>
                <input type="text" id="instockSearch" placeholder="🔍 Поиск..." style="padding:8px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:13px;outline:none;font-family:inherit;width:180px;">
                <button class="btn-primary" onclick="openInstockModal()">➕ Добавить</button>
            </div>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Артикул</th>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>Кол-во</th>
                        <th>Категория</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="instockTableBody"></tbody>
            </table>
            <div id="instockPagination" class="pagination"></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- ЦИФРОВЫЕ ТОВАРЫ -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'products_digital'): ?>
    <div class="section">
        <div class="section-header">
            <h2>💻 Цифровые товары</h2>
            <div class="filter-bar">
                <select id="digitalCatFilter" onchange="loadDigitalProducts()">
                    <option value="0">🏷️ Все категории</option>
                </select>
                <input type="text" id="digitalSearch" placeholder="🔍 Поиск..." style="padding:8px 14px;border:2px solid #e0e0e0;border-radius:8px;font-size:13px;outline:none;font-family:inherit;width:180px;">
                <button class="btn-primary" onclick="openDigitalModal()">➕ Добавить</button>
            </div>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Цена</th>
                        <th>Старая цена</th>
                        <th>Категория</th>
                        <th>Активен</th>
                        <th>Сортировка</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="digitalTableBody"></tbody>
            </table>
            <div id="digitalPagination" class="pagination"></div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- КАТЕГОРИИ (Урал Тойз) -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'categories'): ?>
    <div class="section">
        <div class="section-header">
            <h2>📁 Категории (Урал Тойз)</h2>
            <button class="btn-primary" onclick="openCategoryModal()">➕ Добавить</button>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Родитель</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="categoryTableBody"></tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- КАТЕГОРИИ (МойСклад) -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'categories_instock'): ?>
    <div class="section">
        <div class="section-header">
            <h2>📁 Категории (МойСклад)</h2>
            <button class="btn-primary" onclick="openCategoryInstockModal()">➕ Добавить</button>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Родитель</th>
                        <th>External ID</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="categoryInstockTableBody"></tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- КАТЕГОРИИ ЦИФРОВЫХ ТОВАРОВ -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'categories_digital'): ?>
    <div class="section">
        <div class="section-header">
            <h2>💻 Категории цифровых товаров</h2>
            <button class="btn-primary" onclick="openDigitalCategoryModal()">➕ Добавить</button>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Название</th>
                        <th>Родитель</th>
                        <th>Сортировка</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="digitalCategoryTableBody"></tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================= -->
    <!-- ИМПОРТ -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'import'): ?>
    <div class="section">
        <div class="section-header">
            <h2>📥 Импорт товаров</h2>
        </div>
        <div class="import-grid">
            <div class="import-card">
                <h3>📦 Урал Тойз</h3>
                <div class="import-stat" id="uralStats">Загрузка...</div>
                <button class="btn-primary" onclick="runImport('ural')">🚀 Запустить импорт</button>
                <div class="import-result" id="uralResult"></div>
            </div>
            <div class="import-card">
                <h3>📦 МойСклад</h3>
                <div class="import-stat" id="moyskladStats">Загрузка...</div>
                <button class="btn-primary" onclick="runImport('moysklad')">🔗 Инструкция</button>
                <div class="import-result" id="moyskladResult"></div>
            </div>
        </div>
    </div>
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

    <!-- ========================================= -->
    <!-- КИОСК -->
    <!-- ========================================= -->
    <?php if ($activeTab === 'kiosk'): ?>
    
    <div class="section">
        <div class="section-header">
            <h2>🖼️ Слайды для киоска</h2>
            <div style="display:flex;gap:8px;align-items:center;">
                <span style="font-size:12px;color:#999;">Слайд-шоу: <a href="/kiosk/slide/index.php" target="_blank" style="color:#FF6B35;">/kiosk/slide/index.php</a></span>
                <button class="btn-primary" onclick="openKioskSlideModal()">➕ Добавить слайд</button>
            </div>
        </div>
        <div class="section-body">
            <table>
                <thead>
                    <tr>
                        <th style="width:60px;">ID</th>
                        <th style="width:120px;">Изображение</th>
                        <th>URL</th>
                        <th style="width:80px;">Сортировка</th>
                        <th style="width:80px;">Активен</th>
                        <th style="width:120px;">Дата</th>
                        <th style="width:100px;"></th>
                    </tr>
                </thead>
                <tbody id="kioskSlidesBody"></tbody>
            </table>
        </div>
    </div>
    
    <?php endif; ?>

<?php endif; ?>
</div>

<!-- ========================================= -->
<!-- МОДАЛЬНЫЕ ОКНА -->
<!-- ========================================= -->

<!-- Модалка: товар (Урал Тойз) -->
<div class="modal-overlay" id="productModal">
    <div class="modal">
        <h2 id="productModalTitle">✏️ Редактировать товар</h2>
        <form id="productForm" onsubmit="return saveProduct(event)">
            <input type="hidden" name="id" id="productId" value="0">
            <div class="form-row">
                <div>
                    <label>Название *</label>
                    <input type="text" name="title" id="p_title" required>
                </div>
                <div>
                    <label>Артикул (article)</label>
                    <input type="text" name="article" id="p_article">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Арт (art)</label>
                    <input type="text" name="art" id="p_art">
                </div>
                <div>
                    <label>Арт полный</label>
                    <input type="text" name="art_full" id="p_art_full">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Цена *</label>
                    <input type="number" step="0.01" name="price" id="p_price" required>
                </div>
                <div>
                    <label>Закупочная цена</label>
                    <input type="number" step="0.01" name="zakup" id="p_zakup">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Остаток</label>
                    <input type="number" name="count" id="p_count">
                </div>
                <div>
                    <label>Категория</label>
                    <select name="category_id" id="p_category_id">
                        <option value="">Без категории</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Бренд</label>
                    <input type="text" name="brand_name" id="p_brand_name">
                </div>
                <div>
                    <label>Страна</label>
                    <input type="text" name="country_name" id="p_country_name">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Длина</label>
                    <input type="text" name="dlina" id="p_dlina">
                </div>
                <div>
                    <label>Ширина</label>
                    <input type="text" name="shirina" id="p_shirina">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Высота</label>
                    <input type="text" name="vysota" id="p_vysota">
                </div>
                <div>
                    <label>Мороз</label>
                    <input type="number" name="moroz" id="p_moroz">
                </div>
            </div>
            <div class="form-row full">
                <label>Описание</label>
                <textarea name="description" id="p_description"></textarea>
            </div>
            <div class="form-row full">
                <label>Изображения (URL, по одному на строку)</label>
                <textarea name="imgs" id="p_imgs" placeholder="img_1&#10;img_2&#10;img_3&#10;..."></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('productModal')">Отмена</button>
                <button type="submit" class="btn-save">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<!-- Модалка: товар в наличии (МойСклад) -->
<div class="modal-overlay" id="instockModal">
    <div class="modal">
        <h2 id="instockModalTitle">✏️ Редактировать товар в наличии</h2>
        <form id="instockForm" onsubmit="return saveInstockProduct(event)">
            <input type="hidden" name="id" id="instockId" value="0">
            <div class="form-row">
                <div>
                    <label>Название *</label>
                    <input type="text" name="title" id="is_title" required>
                </div>
                <div>
                    <label>Артикул (article)</label>
                    <input type="text" name="article" id="is_article">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Арт (art)</label>
                    <input type="text" name="art" id="is_art">
                </div>
                <div>
                    <label>Арт полный</label>
                    <input type="text" name="art_full" id="is_art_full">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Цена *</label>
                    <input type="number" step="0.01" name="price" id="is_price" required>
                </div>
                <div>
                    <label>Закупочная цена</label>
                    <input type="number" step="0.01" name="zakup" id="is_zakup">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Количество</label>
                    <input type="number" step="0.01" name="quantity" id="is_quantity">
                </div>
                <div>
                    <label>Категория</label>
                    <select name="category_id" id="is_category_id">
                        <option value="">Без категории</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Бренд</label>
                    <input type="text" name="brand_name" id="is_brand_name">
                </div>
                <div>
                    <label>Страна</label>
                    <input type="text" name="country_name" id="is_country_name">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Длина</label>
                    <input type="text" name="dlina" id="is_dlina">
                </div>
                <div>
                    <label>Ширина</label>
                    <input type="text" name="shirina" id="is_shirina">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Высота</label>
                    <input type="text" name="vysota" id="is_vysota">
                </div>
                <div>
                    <label>Мороз</label>
                    <input type="number" name="moroz" id="is_moroz">
                </div>
            </div>
            <div class="form-row full">
                <label>Описание</label>
                <textarea name="description" id="is_description"></textarea>
            </div>
            <div class="form-row full">
                <label>Изображения (URL, по одному на строку)</label>
                <textarea name="imgs" id="is_imgs" placeholder="img_1&#10;img_2&#10;..."></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('instockModal')">Отмена</button>
                <button type="submit" class="btn-save">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<!-- Модалка: цифровой товар -->
<div class="modal-overlay" id="digitalModal">
    <div class="modal">
        <h2 id="digitalModalTitle">✏️ Редактировать цифровой товар</h2>
        <form id="digitalForm" onsubmit="return saveDigitalProduct(event)">
            <input type="hidden" name="id" id="digitalId" value="0">
            <div class="form-row">
                <div>
                    <label>Название *</label>
                    <input type="text" name="title" id="d_title" required>
                </div>
                <div>
                    <label>Категория</label>
                    <select name="category_id" id="d_category_id">
                        <option value="">Без категории</option>
                    </select>
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Цена *</label>
                    <input type="number" step="0.01" name="price" id="d_price" required>
                </div>
                <div>
                    <label>Старая цена (скидка)</label>
                    <input type="number" step="0.01" name="old_price" id="d_old_price">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Ссылка на файл</label>
                    <input type="text" name="file_url" id="d_file_url" placeholder="https://...">
                </div>
                <div>
                    <label>Изображение (URL)</label>
                    <input type="text" name="img" id="d_img" placeholder="https://...">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Сортировка</label>
                    <input type="number" name="sort_order" id="d_sort_order" value="0">
                </div>
                <div>
                    <label>Активен</label>
                    <select name="is_active" id="d_is_active">
                        <option value="1">✅ Да</option>
                        <option value="0">❌ Нет</option>
                    </select>
                </div>
            </div>
            <div class="form-row full">
                <label>Описание</label>
                <textarea name="description" id="d_description" placeholder="Описание цифрового товара"></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('digitalModal')">Отмена</button>
                <button type="submit" class="btn-save">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<!-- Модалка: категория (Урал Тойз) -->
<div class="modal-overlay" id="categoryModal">
    <div class="modal" style="max-width:450px;">
        <h2 id="categoryModalTitle">✏️ Редактировать категорию</h2>
        <form id="categoryForm" onsubmit="return saveCategory(event)">
            <input type="hidden" name="id" id="catId" value="0">
            <div class="form-row full">
                <label>Название *</label>
                <input type="text" name="name" id="catName" required>
            </div>
            <div class="form-row full">
                <label>Родительская категория</label>
                <select name="parent_id" id="catParentId">
                    <option value="">Нет (корневая)</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('categoryModal')">Отмена</button>
                <button type="submit" class="btn-save">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<!-- Модалка: категория (МойСклад) -->
<div class="modal-overlay" id="categoryInstockModal">
    <div class="modal" style="max-width:450px;">
        <h2 id="categoryInstockModalTitle">✏️ Редактировать категорию (МойСклад)</h2>
        <form id="categoryInstockForm" onsubmit="return saveCategoryInstock(event)">
            <input type="hidden" name="id" id="catInstockId" value="0">
            <div class="form-row full">
                <label>Название *</label>
                <input type="text" name="name" id="catInstockName" required>
            </div>
            <div class="form-row full">
                <label>Родительская категория</label>
                <select name="parent_id" id="catInstockParentId">
                    <option value="">Нет (корневая)</option>
                </select>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('categoryInstockModal')">Отмена</button>
                <button type="submit" class="btn-save">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<!-- Модалка: категория цифровых товаров -->
<div class="modal-overlay" id="digitalCategoryModal">
    <div class="modal" style="max-width:450px;">
        <h2 id="digitalCategoryModalTitle">✏️ Редактировать категорию цифровых товаров</h2>
        <form id="digitalCategoryForm" onsubmit="return saveDigitalCategory(event)">
            <input type="hidden" name="id" id="dcatId" value="0">
            <div class="form-row full">
                <label>Название *</label>
                <input type="text" name="name" id="dcatName" required>
            </div>
            <div class="form-row">
                <div>
                    <label>Родительская категория</label>
                    <select name="parent_id" id="dcatParentId">
                        <option value="">Нет (корневая)</option>
                    </select>
                </div>
                <div>
                    <label>Сортировка</label>
                    <input type="number" name="sort_order" id="dcatSortOrder" value="0">
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('digitalCategoryModal')">Отмена</button>
                <button type="submit" class="btn-save">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<!-- Модалка: слайд киоска -->
<div class="modal-overlay" id="kioskSlideModal">
    <div class="modal" style="max-width:550px;">
        <h2 id="kioskSlideModalTitle">🖼️ Добавить/редактировать слайд</h2>
        <form id="kioskSlideForm" onsubmit="return saveKioskSlide(event)">
            <input type="hidden" name="id" id="ksId" value="0">
            <div class="form-row full">
                <label>Изображение (URL)</label>
                <div style="display:flex;gap:8px;">
                    <input type="text" name="image_url" id="ksImageUrl" placeholder="https://... или загрузите файл" style="flex:1;">
                    <button type="button" class="btn-back" onclick="document.getElementById('ksFileInput').click()" style="white-space:nowrap;">📁 Загрузить</button>
                </div>
                <input type="file" id="ksFileInput" accept="image/*" style="display:none;" onchange="uploadKioskSlideImage(this)">
                <div id="ksPreview" style="margin-top:8px;display:none;">
                    <img src="" alt="" style="max-height:120px;border-radius:8px;border:2px solid #eee;">
                </div>
            </div>
            <div class="form-row">
                <div>
                    <label>Сортировка</label>
                    <input type="number" name="sort_order" id="ksSortOrder" value="0">
                </div>
                <div>
                    <label>Активен</label>
                    <select name="is_active" id="ksIsActive">
                        <option value="1">✅ Да</option>
                        <option value="0">❌ Нет</option>
                    </select>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn-cancel" onclick="closeModal('kioskSlideModal')">Отмена</button>
                <button type="submit" class="btn-save">💾 Сохранить</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================= -->
<!-- СКРИПТЫ -->
<!-- ========================================= -->

<script>
// =========================================
// ВСПОМОГАТЕЛЬНЫЕ
// =========================================
function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function openModal(id) {
    document.getElementById(id).classList.add('active');
}

// =========================================
// ТОВАРЫ (Урал Тойз)
// =========================================
let productPage = 1;

function loadProducts() {
    const search = document.getElementById('productSearch').value;
    const catId = document.getElementById('productCatFilter').value;
    const url = `php/admin-handlers.php?action=get_products&page=${productPage}&search=${encodeURIComponent(search)}&cat_id=${catId}`;
    
    fetch(url)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const tbody = document.getElementById('productTableBody');
            tbody.innerHTML = '';
            data.items.forEach(item => {
                tbody.innerHTML += `<tr>
                    <td>${item.id}</td>
                    <td>${item.art || item.article || '—'}</td>
                    <td><strong>${esc(item.title)}</strong></td>
                    <td style="font-weight:700;color:#FF6B35;">${Number(item.price).toLocaleString()} ₽</td>
                    <td>${item.count}</td>
                    <td>${item.category_id || '—'}</td>
                    <td>
                        <button class="btn-back" onclick="editProduct(${item.id})" style="padding:4px 10px;font-size:12px;">✏️</button>
                        <button class="btn-danger" onclick="deleteProduct(${item.id})" style="padding:4px 10px;font-size:12px;">🗑️</button>
                    </td>
                </tr>`;
            });
            // Пагинация
            const pag = document.getElementById('productPagination');
            pag.innerHTML = '';
            for (let i = 1; i <= data.pages; i++) {
                pag.innerHTML += i === data.page
                    ? `<span class="current">${i}</span>`
                    : `<a href="#" onclick="productPage=${i};loadProducts();return false;">${i}</a>`;
            }
        });
}

function editProduct(id) {
    fetch(`php/admin-handlers.php?action=get_product&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const p = data.item;
            document.getElementById('productId').value = p.id;
            document.getElementById('p_title').value = p.title || '';
            document.getElementById('p_article').value = p.article || '';
            document.getElementById('p_art').value = p.art || '';
            document.getElementById('p_art_full').value = p.art_full || '';
            document.getElementById('p_price').value = p.price || 0;
            document.getElementById('p_zakup').value = p.zakup || 0;
            document.getElementById('p_count').value = p.count || 0;
            document.getElementById('p_category_id').value = p.category_id || '';
            document.getElementById('p_brand_name').value = p.brand_name || '';
            document.getElementById('p_country_name').value = p.country_name || '';
            document.getElementById('p_dlina').value = p.dlina || '';
            document.getElementById('p_shirina').value = p.shirina || '';
            document.getElementById('p_vysota').value = p.vysota || '';
            document.getElementById('p_moroz').value = p.moroz || 0;
            document.getElementById('p_description').value = p.description || '';
            // Изображения
            let imgs = '';
            for (let i = 1; i <= 8; i++) {
                if (p['img_' + i]) imgs += p['img_' + i] + '\n';
            }
            document.getElementById('p_imgs').value = imgs.trim();
            document.getElementById('productModalTitle').textContent = '✏️ Редактировать товар #' + p.id;
            openModal('productModal');
        });
}

function openProductModal() {
    document.getElementById('productForm').reset();
    document.getElementById('productId').value = 0;
    document.getElementById('productModalTitle').textContent = '➕ Новый товар';
    openModal('productModal');
}

function saveProduct(event) {
    event.preventDefault();
    const form = document.getElementById('productForm');
    const fd = new FormData();
    fd.append('action', 'save_product');
    fd.append('id', document.getElementById('productId').value);
    fd.append('title', document.getElementById('p_title').value);
    fd.append('article', document.getElementById('p_article').value);
    fd.append('art', document.getElementById('p_art').value);
    fd.append('art_full', document.getElementById('p_art_full').value);
    fd.append('price', document.getElementById('p_price').value);
    fd.append('zakup', document.getElementById('p_zakup').value);
    fd.append('count', document.getElementById('p_count').value);
    fd.append('category_id', document.getElementById('p_category_id').value);
    fd.append('brand_name', document.getElementById('p_brand_name').value);
    fd.append('country_name', document.getElementById('p_country_name').value);
    fd.append('dlina', document.getElementById('p_dlina').value);
    fd.append('shirina', document.getElementById('p_shirina').value);
    fd.append('vysota', document.getElementById('p_vysota').value);
    fd.append('moroz', document.getElementById('p_moroz').value);
    fd.append('description', document.getElementById('p_description').value);
    // Изображения
    const imgs = document.getElementById('p_imgs').value.split('\n').filter(s => s.trim());
    for (let i = 0; i < 8; i++) {
        fd.append('img_' + (i+1), imgs[i] || '');
    }
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('productModal');
                loadProducts();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    return false;
}

function deleteProduct(id) {
    if (!confirm('Удалить товар #' + id + '?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_product');
    fd.append('id', id);
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadProducts();
        });
}

// =========================================
// ТОВАРЫ В НАЛИЧИИ (МойСклад)
// =========================================
let instockPage = 1;

function loadInstockProducts() {
    const search = document.getElementById('instockSearch').value;
    const catId = document.getElementById('instockCatFilter').value;
    const url = `php/admin-handlers.php?action=get_products_instock&page=${instockPage}&search=${encodeURIComponent(search)}&cat_id=${catId}`;
    
    fetch(url)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const tbody = document.getElementById('instockTableBody');
            tbody.innerHTML = '';
            data.items.forEach(item => {
                tbody.innerHTML += `<tr>
                    <td>${item.id}</td>
                    <td>${item.art || item.article || '—'}</td>
                    <td><strong>${esc(item.title)}</strong></td>
                    <td style="font-weight:700;color:#FF6B35;">${Number(item.price).toLocaleString()} ₽</td>
                    <td>${item.quantity || item.count || 0}</td>
                    <td>${item.category_id || '—'}</td>
                    <td>
                        <button class="btn-back" onclick="editInstockProduct(${item.id})" style="padding:4px 10px;font-size:12px;">✏️</button>
                        <button class="btn-danger" onclick="deleteInstockProduct(${item.id})" style="padding:4px 10px;font-size:12px;">🗑️</button>
                    </td>
                </tr>`;
            });
            const pag = document.getElementById('instockPagination');
            pag.innerHTML = '';
            for (let i = 1; i <= data.pages; i++) {
                pag.innerHTML += i === data.page
                    ? `<span class="current">${i}</span>`
                    : `<a href="#" onclick="instockPage=${i};loadInstockProducts();return false;">${i}</a>`;
            }
        });
}

function editInstockProduct(id) {
    fetch(`php/admin-handlers.php?action=get_product_instock&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const p = data.item;
            document.getElementById('instockId').value = p.id;
            document.getElementById('is_title').value = p.title || '';
            document.getElementById('is_article').value = p.article || '';
            document.getElementById('is_art').value = p.art || '';
            document.getElementById('is_art_full').value = p.art_full || '';
            document.getElementById('is_price').value = p.price || 0;
            document.getElementById('is_zakup').value = p.zakup || 0;
            document.getElementById('is_quantity').value = p.quantity || 0;
            document.getElementById('is_category_id').value = p.category_id || '';
            document.getElementById('is_brand_name').value = p.brand_name || '';
            document.getElementById('is_country_name').value = p.country_name || '';
            document.getElementById('is_dlina').value = p.dlina || '';
            document.getElementById('is_shirina').value = p.shirina || '';
            document.getElementById('is_vysota').value = p.vysota || '';
            document.getElementById('is_moroz').value = p.moroz || 0;
            document.getElementById('is_description').value = p.description || '';
            let imgs = '';
            for (let i = 1; i <= 8; i++) {
                if (p['img_' + i]) imgs += p['img_' + i] + '\n';
            }
            document.getElementById('is_imgs').value = imgs.trim();
            document.getElementById('instockModalTitle').textContent = '✏️ Редактировать товар #' + p.id;
            openModal('instockModal');
        });
}

function openInstockModal() {
    document.getElementById('instockForm').reset();
    document.getElementById('instockId').value = 0;
    document.getElementById('instockModalTitle').textContent = '➕ Новый товар в наличии';
    openModal('instockModal');
}

function saveInstockProduct(event) {
    event.preventDefault();
    const fd = new FormData();
    fd.append('action', 'save_product_instock');
    fd.append('id', document.getElementById('instockId').value);
    fd.append('title', document.getElementById('is_title').value);
    fd.append('article', document.getElementById('is_article').value);
    fd.append('art', document.getElementById('is_art').value);
    fd.append('art_full', document.getElementById('is_art_full').value);
    fd.append('price', document.getElementById('is_price').value);
    fd.append('zakup', document.getElementById('is_zakup').value);
    fd.append('quantity', document.getElementById('is_quantity').value);
    fd.append('category_id', document.getElementById('is_category_id').value);
    fd.append('brand_name', document.getElementById('is_brand_name').value);
    fd.append('country_name', document.getElementById('is_country_name').value);
    fd.append('dlina', document.getElementById('is_dlina').value);
    fd.append('shirina', document.getElementById('is_shirina').value);
    fd.append('vysota', document.getElementById('is_vysota').value);
    fd.append('moroz', document.getElementById('is_moroz').value);
    fd.append('description', document.getElementById('is_description').value);
    const imgs = document.getElementById('is_imgs').value.split('\n').filter(s => s.trim());
    for (let i = 0; i < 8; i++) {
        fd.append('img_' + (i+1), imgs[i] || '');
    }
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('instockModal');
                loadInstockProducts();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    return false;
}

function deleteInstockProduct(id) {
    if (!confirm('Удалить товар #' + id + '?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_product_instock');
    fd.append('id', id);
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadInstockProducts();
        });
}

// =========================================
// ЦИФРОВЫЕ ТОВАРЫ
// =========================================
let digitalPage = 1;

function loadDigitalProducts() {
    const search = document.getElementById('digitalSearch').value;
    const catId = document.getElementById('digitalCatFilter').value;
    const url = `php/admin-handlers.php?action=get_products_digital&page=${digitalPage}&search=${encodeURIComponent(search)}&cat_id=${catId}`;
    
    fetch(url)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const tbody = document.getElementById('digitalTableBody');
            tbody.innerHTML = '';
            data.items.forEach(item => {
                tbody.innerHTML += `<tr>
                    <td>${item.id}</td>
                    <td><strong>${esc(item.title)}</strong></td>
                    <td style="font-weight:700;color:#FF6B35;">${Number(item.price).toLocaleString()} ₽</td>
                    <td>${item.old_price ? Number(item.old_price).toLocaleString() + ' ₽' : '—'}</td>
                    <td>${item.category_id || '—'}</td>
                    <td>${item.is_active == 1 ? '✅' : '❌'}</td>
                    <td>${item.sort_order}</td>
                    <td>
                        <button class="btn-back" onclick="editDigitalProduct(${item.id})\" style="padding:4px 10px;font-size:12px;">✏️</button>
                        <button class="btn-danger" onclick="deleteDigitalProduct(${item.id})\" style="padding:4px 10px;font-size:12px;">🗑️</button>
                    </td>
                </tr>`;
            });
            const pag = document.getElementById('digitalPagination');
            pag.innerHTML = '';
            for (let i = 1; i <= data.pages; i++) {
                pag.innerHTML += i === data.page
                    ? `<span class="current">${i}</span>`
                    : `<a href="#" onclick="digitalPage=${i};loadDigitalProducts();return false;">${i}</a>`;
            }
        });
}

function editDigitalProduct(id) {
    fetch(`php/admin-handlers.php?action=get_product_digital&id=${id}`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const p = data.item;
            document.getElementById('digitalId').value = p.id;
            document.getElementById('d_title').value = p.title || '';
            document.getElementById('d_price').value = p.price || 0;
            document.getElementById('d_old_price').value = p.old_price || '';
            document.getElementById('d_category_id').value = p.category_id || '';
            document.getElementById('d_file_url').value = p.file_url || '';
            document.getElementById('d_img').value = p.img || '';
            document.getElementById('d_sort_order').value = p.sort_order || 0;
            document.getElementById('d_is_active').value = p.is_active || 1;
            document.getElementById('d_description').value = p.description || '';
            document.getElementById('digitalModalTitle').textContent = '✏️ Редактировать цифровой товар #' + p.id;
            openModal('digitalModal');
        });
}

function openDigitalModal() {
    document.getElementById('digitalForm').reset();
    document.getElementById('digitalId').value = 0;
    document.getElementById('d_sort_order').value = 0;
    document.getElementById('d_is_active').value = 1;
    document.getElementById('digitalModalTitle').textContent = '➕ Новый цифровой товар';
    openModal('digitalModal');
}

function saveDigitalProduct(event) {
    event.preventDefault();
    const fd = new FormData();
    fd.append('action', 'save_product_digital');
    fd.append('id', document.getElementById('digitalId').value);
    fd.append('title', document.getElementById('d_title').value);
    fd.append('price', document.getElementById('d_price').value);
    fd.append('old_price', document.getElementById('d_old_price').value || '');
    fd.append('category_id', document.getElementById('d_category_id').value);
    fd.append('file_url', document.getElementById('d_file_url').value);
    fd.append('img', document.getElementById('d_img').value);
    fd.append('sort_order', document.getElementById('d_sort_order').value);
    fd.append('is_active', document.getElementById('d_is_active').value);
    fd.append('description', document.getElementById('d_description').value);
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('digitalModal');
                loadDigitalProducts();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    return false;
}

function deleteDigitalProduct(id) {
    if (!confirm('Удалить цифровой товар #' + id + '?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_product_digital');
    fd.append('id', id);
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadDigitalProducts();
        });
}

// =========================================
// КАТЕГОРИИ (Урал Тойз)
// =========================================
function loadCategories() {
    fetch('php/admin-handlers.php?action=get_categories')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const tbody = document.getElementById('categoryTableBody');
            tbody.innerHTML = '';
            data.items.forEach(cat => {
                tbody.innerHTML += `<tr>
                    <td>${cat.id}</td>
                    <td><strong>${esc(cat.name)}</strong></td>
                    <td>${cat.parent_id || '—'}</td>
                    <td>
                        <button class="btn-back" onclick="editCategory(${cat.id})" style="padding:4px 10px;font-size:12px;">✏️</button>
                        <button class="btn-danger" onclick="deleteCategory(${cat.id})" style="padding:4px 10px;font-size:12px;">🗑️</button>
                    </td>
                </tr>`;
            });
            // Обновляем селекты
            fillCategorySelect('catParentId', data.items);
            fillCategorySelect('p_category_id', data.items);
        });
}

function fillCategorySelect(selectId, items) {
    const sel = document.getElementById(selectId);
    if (!sel) return;
    const val = sel.value;
    sel.innerHTML = '<option value="">Без категории</option>';
    items.forEach(cat => {
        sel.innerHTML += `<option value="${cat.id}">${esc(cat.name)}</option>`;
    });
    sel.value = val;
}

function editCategory(id) {
    fetch(`php/admin-handlers.php?action=get_categories`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const cat = data.items.find(c => c.id == id);
            if (!cat) return;
            document.getElementById('catId').value = cat.id;
            document.getElementById('catName').value = cat.name;
            document.getElementById('catParentId').value = cat.parent_id || '';
            document.getElementById('categoryModalTitle').textContent = '✏️ Редактировать категорию #' + cat.id;
            // Заполняем селект
            fillCategorySelect('catParentId', data.items.filter(c => c.id != id));
            openModal('categoryModal');
        });
}

function openCategoryModal() {
    document.getElementById('categoryForm').reset();
    document.getElementById('catId').value = 0;
    document.getElementById('categoryModalTitle').textContent = '➕ Новая категория';
    fetch('php/admin-handlers.php?action=get_categories')
        .then(r => r.json())
        .then(data => {
            if (data.success) fillCategorySelect('catParentId', data.items);
        });
    openModal('categoryModal');
}

function saveCategory(event) {
    event.preventDefault();
    const fd = new FormData();
    fd.append('action', 'save_category');
    fd.append('id', document.getElementById('catId').value);
    fd.append('name', document.getElementById('catName').value);
    fd.append('parent_id', document.getElementById('catParentId').value);
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('categoryModal');
                loadCategories();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    return false;
}

function deleteCategory(id) {
    if (!confirm('Удалить категорию #' + id + '?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_category');
    fd.append('id', id);
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadCategories();
        });
}

// =========================================
// КАТЕГОРИИ (МойСклад)
// =========================================
function loadCategoriesInstock() {
    fetch('php/admin-handlers.php?action=get_categories_instock')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const tbody = document.getElementById('categoryInstockTableBody');
            tbody.innerHTML = '';
            data.items.forEach(cat => {
                tbody.innerHTML += `<tr>
                    <td>${cat.id}</td>
                    <td><strong>${esc(cat.name)}</strong></td>
                    <td>${cat.parent_id || '—'}</td>
                    <td style="font-size:11px;color:#999;">${cat.external_id || '—'}</td>
                    <td>
                        <button class="btn-back" onclick="editCategoryInstock(${cat.id})" style="padding:4px 10px;font-size:12px;">✏️</button>
                        <button class="btn-danger" onclick="deleteCategoryInstock(${cat.id})" style="padding:4px 10px;font-size:12px;">🗑️</button>
                    </td>
                </tr>`;
            });
            fillCategorySelect('catInstockParentId', data.items);
            fillCategorySelect('is_category_id', data.items);
        });
}

function editCategoryInstock(id) {
    fetch(`php/admin-handlers.php?action=get_categories_instock`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const cat = data.items.find(c => c.id == id);
            if (!cat) return;
            document.getElementById('catInstockId').value = cat.id;
            document.getElementById('catInstockName').value = cat.name;
            document.getElementById('catInstockParentId').value = cat.parent_id || '';
            document.getElementById('categoryInstockModalTitle').textContent = '✏️ Редактировать категорию #' + cat.id;
            fillCategorySelect('catInstockParentId', data.items.filter(c => c.id != id));
            openModal('categoryInstockModal');
        });
}

function openCategoryInstockModal() {
    document.getElementById('categoryInstockForm').reset();
    document.getElementById('catInstockId').value = 0;
    document.getElementById('categoryInstockModalTitle').textContent = '➕ Новая категория (МойСклад)';
    fetch('php/admin-handlers.php?action=get_categories_instock')
        .then(r => r.json())
        .then(data => {
            if (data.success) fillCategorySelect('catInstockParentId', data.items);
        });
    openModal('categoryInstockModal');
}

function saveCategoryInstock(event) {
    event.preventDefault();
    const fd = new FormData();
    fd.append('action', 'save_category_instock');
    fd.append('id', document.getElementById('catInstockId').value);
    fd.append('name', document.getElementById('catInstockName').value);
    fd.append('parent_id', document.getElementById('catInstockParentId').value);
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('categoryInstockModal');
                loadCategoriesInstock();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    return false;
}

function deleteCategoryInstock(id) {
    if (!confirm('Удалить категорию #' + id + '?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_category_instock');
    fd.append('id', id);
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadCategoriesInstock();
        });
}

// =========================================
// КАТЕГОРИИ ЦИФРОВЫХ ТОВАРОВ
// =========================================
function loadDigitalCategories() {
    fetch('php/admin-handlers.php?action=get_categories_digital')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const tbody = document.getElementById('digitalCategoryTableBody');
            tbody.innerHTML = '';
            data.items.forEach(cat => {
                tbody.innerHTML += `<tr>
                    <td>${cat.id}</td>
                    <td><strong>${esc(cat.name)}</strong></td>
                    <td>${cat.parent_id || '—'}</td>
                    <td>${cat.sort_order}</td>
                    <td>
                        <button class="btn-back" onclick="editDigitalCategory(${cat.id})" style="padding:4px 10px;font-size:12px;">✏️</button>
                        <button class="btn-danger" onclick="deleteDigitalCategory(${cat.id})" style="padding:4px 10px;font-size:12px;">🗑️</button>
                    </td>
                </tr>`;
            });
            fillCategorySelect('dcatParentId', data.items);
            fillCategorySelect('d_category_id', data.items);
        });
}

function editDigitalCategory(id) {
    fetch(`php/admin-handlers.php?action=get_categories_digital`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const cat = data.items.find(c => c.id == id);
            if (!cat) return;
            document.getElementById('dcatId').value = cat.id;
            document.getElementById('dcatName').value = cat.name;
            document.getElementById('dcatParentId').value = cat.parent_id || '';
            document.getElementById('dcatSortOrder').value = cat.sort_order || 0;
            document.getElementById('digitalCategoryModalTitle').textContent = '✏️ Редактировать категорию #' + cat.id;
            fillCategorySelect('dcatParentId', data.items.filter(c => c.id != id));
            openModal('digitalCategoryModal');
        });
}

function openDigitalCategoryModal() {
    document.getElementById('digitalCategoryForm').reset();
    document.getElementById('dcatId').value = 0;
    document.getElementById('dcatSortOrder').value = 0;
    document.getElementById('digitalCategoryModalTitle').textContent = '➕ Новая категория цифровых товаров';
    fetch('php/admin-handlers.php?action=get_categories_digital')
        .then(r => r.json())
        .then(data => {
            if (data.success) fillCategorySelect('dcatParentId', data.items);
        });
    openModal('digitalCategoryModal');
}

function saveDigitalCategory(event) {
    event.preventDefault();
    const fd = new FormData();
    fd.append('action', 'save_category_digital');
    fd.append('id', document.getElementById('dcatId').value);
    fd.append('name', document.getElementById('dcatName').value);
    fd.append('parent_id', document.getElementById('dcatParentId').value);
    fd.append('sort_order', document.getElementById('dcatSortOrder').value);
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('digitalCategoryModal');
                loadDigitalCategories();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    return false;
}

function deleteDigitalCategory(id) {
    if (!confirm('Удалить категорию #' + id + '?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_category_digital');
    fd.append('id', id);
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadDigitalCategories();
        });
}

// =========================================
// ИМПОРТ
// =========================================
function loadImportStats() {
    fetch('php/admin-handlers.php?action=get_import_stats')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const s = data.stats;
            document.getElementById('uralStats').innerHTML = `
                📦 Товаров: <strong>${s.ural_products}</strong> | 📁 Категорий: <strong>${s.ural_categories}</strong><br>
                Последний импорт: ${s.ural_last_import ? new Date(s.ural_last_import).toLocaleString() : 'не было'}
            `;
            document.getElementById('moyskladStats').innerHTML = `
                📦 Товаров: <strong>${s.moysklad_products}</strong> | 📁 Категорий: <strong>${s.moysklad_categories}</strong><br>
                Последний импорт: ${s.moysklad_last_import ? new Date(s.moysklad_last_import).toLocaleString() : 'не было'}
            `;
        });
}

function runImport(type) {
    const resultDiv = document.getElementById(type + 'Result');
    resultDiv.textContent = '⏳ Запуск...';
    
    const fd = new FormData();
    fd.append('action', 'run_import_' + type);
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (type === 'moysklad') {
                resultDiv.textContent = data.message + '\n\nURL: ' + (data.url || '');
                return;
            }
            resultDiv.textContent = data.output || (data.success ? '✅ Импорт выполнен' : '❌ Ошибка');
            loadImportStats();
        });
}

// =========================================
// СЛАЙДЫ КИОСКА
// =========================================
function loadKioskSlides() {
    fetch('php/admin-handlers.php?action=get_kiosk_slides')
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const tbody = document.getElementById('kioskSlidesBody');
            tbody.innerHTML = '';
            data.items.forEach(slide => {
                const imgHtml = slide.image_url 
                    ? `<img src="${esc(slide.image_url)}" alt="" style="width:80px;height:50px;object-fit:cover;border-radius:4px;">`
                    : '—';
                tbody.innerHTML += `<tr>
                    <td>${slide.id}</td>
                    <td>${imgHtml}</td>
                    <td style="font-size:11px;max-width:250px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${esc(slide.image_url)}</td>
                    <td style="text-align:center;">${slide.sort_order}</td>
                    <td style="text-align:center;">${slide.is_active == 1 ? '✅' : '❌'}</td>
                    <td class="td-time">${slide.created_at ? new Date(slide.created_at).toLocaleString() : '—'}</td>
                    <td>
                        <button class="btn-back" onclick="editKioskSlide(${slide.id})" style="padding:4px 10px;font-size:12px;">✏️</button>
                        <button class="btn-danger" onclick="deleteKioskSlide(${slide.id})" style="padding:4px 10px;font-size:12px;">🗑️</button>
                    </td>
                </tr>`;
            });
        });
}

function editKioskSlide(id) {
    fetch(`php/admin-handlers.php?action=get_kiosk_slides`)
        .then(r => r.json())
        .then(data => {
            if (!data.success) return;
            const slide = data.items.find(s => s.id == id);
            if (!slide) return;
            document.getElementById('ksId').value = slide.id;
            document.getElementById('ksImageUrl').value = slide.image_url || '';
            document.getElementById('ksSortOrder').value = slide.sort_order || 0;
            document.getElementById('ksIsActive').value = slide.is_active || 1;
            document.getElementById('kioskSlideModalTitle').textContent = '🖼️ Редактировать слайд #' + slide.id;
            // Превью
            const preview = document.getElementById('ksPreview');
            if (slide.image_url) {
                preview.style.display = 'block';
                preview.querySelector('img').src = slide.image_url;
            } else {
                preview.style.display = 'none';
            }
            openModal('kioskSlideModal');
        });
}

function openKioskSlideModal() {
    document.getElementById('kioskSlideForm').reset();
    document.getElementById('ksId').value = 0;
    document.getElementById('ksSortOrder').value = 0;
    document.getElementById('ksIsActive').value = 1;
    document.getElementById('ksPreview').style.display = 'none';
    document.getElementById('kioskSlideModalTitle').textContent = '🖼️ Новый слайд';
    openModal('kioskSlideModal');
}

function saveKioskSlide(event) {
    event.preventDefault();
    const fd = new FormData();
    fd.append('action', 'save_kiosk_slide');
    fd.append('id', document.getElementById('ksId').value);
    fd.append('image_url', document.getElementById('ksImageUrl').value);
    fd.append('sort_order', document.getElementById('ksSortOrder').value);
    fd.append('is_active', document.getElementById('ksIsActive').value);
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                closeModal('kioskSlideModal');
                loadKioskSlides();
            } else {
                alert('Ошибка: ' + data.message);
            }
        });
    return false;
}

function deleteKioskSlide(id) {
    if (!confirm('Удалить слайд #' + id + '?')) return;
    const fd = new FormData();
    fd.append('action', 'delete_kiosk_slide');
    fd.append('id', id);
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) loadKioskSlides();
        });
}

function uploadKioskSlideImage(input) {
    if (!input.files || !input.files[0]) return;
    const file = input.files[0];
    const fd = new FormData();
    fd.append('action', 'upload_kiosk_slide_image');
    fd.append('image', file);
    
    fetch('php/admin-handlers.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                document.getElementById('ksImageUrl').value = data.url;
                const preview = document.getElementById('ksPreview');
                preview.style.display = 'block';
                preview.querySelector('img').src = data.url;
            } else {
                alert('Ошибка загрузки: ' + (data.message || 'неизвестная ошибка'));
            }
        })
        .catch(() => alert('Ошибка соединения'));
}

// =========================================
// ESC ДЛЯ БЕЗОПАСНОСТИ
// =========================================
function esc(str) {
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

// =========================================
// ЗАГРУЗКА ПРИ СТАРТЕ
// =========================================
document.addEventListener('DOMContentLoaded', function() {
    const tab = '<?= $activeTab ?>';
    
    if (tab === 'products') {
        loadCategories();
        loadProducts();
    }
    if (tab === 'products_instock') {
        loadCategoriesInstock();
        loadInstockProducts();
    }
    if (tab === 'products_digital') {
        loadDigitalCategories();
        loadDigitalProducts();
    }
    if (tab === 'categories') {
        loadCategories();
    }
    if (tab === 'categories_instock') {
        loadCategoriesInstock();
    }
    if (tab === 'categories_digital') {
        loadDigitalCategories();
    }
    if (tab === 'import') {
        loadImportStats();
    }
    if (tab === 'kiosk') {
        loadKioskSlides();
    }
    
    // Поиск с debounce
    const searchInputs = ['productSearch', 'instockSearch', 'digitalSearch'];
    searchInputs.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', function() {
                clearTimeout(this._timer);
                this._timer = setTimeout(() => {
                    if (id === 'productSearch') { productPage = 1; loadProducts(); }
                    if (id === 'instockSearch') { instockPage = 1; loadInstockProducts(); }
                    if (id === 'digitalSearch') { digitalPage = 1; loadDigitalProducts(); }
                }, 400);
            });
        }
    });
});
</script>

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