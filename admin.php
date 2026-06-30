<?php
session_start();

// =========================================
// АДМИН-ПАНЕЛЬ — Город Детства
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
// СТАТИСТИКА
// =========================================
$stats = [];
$visits = [];
$cartLog = [];
$pageStats = [];

if ($isAuthorized && isset($pdo)) {
    try {
        // Общая статистика
        $stats['total_visits'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits")->fetchColumn();
        $stats['today_visits'] = (int)$pdo->query("SELECT COUNT(*) FROM admin_visits WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
        $stats['unique_ips'] = (int)$pdo->query("SELECT COUNT(DISTINCT ip_address) FROM admin_visits")->fetchColumn();
        $stats['unique_ips_today'] = (int)$pdo->query("SELECT COUNT(DISTINCT ip_address) FROM admin_visits WHERE DATE(visited_at) = CURDATE()")->fetchColumn();
        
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
        
    } catch (Exception $e) {
        $dbError = 'Ошибка загрузки статистики. Возможно, таблицы ещё не созданы.';
    }
}
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Админ-панель — Город Детства</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
            background: #f5f5f5;
            color: #333;
            min-height: 100vh;
        }
        .admin-header {
            background: #2c3e50;
            color: #fff;
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        .admin-header h1 {
            font-size: 20px;
            font-weight: 700;
        }
        .admin-header a {
            color: #FF7A45;
            text-decoration: none;
            font-size: 14px;
        }
        .admin-header a:hover { text-decoration: underline; }
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 24px 16px;
        }
        
        /* Логин */
        .login-box {
            max-width: 360px;
            margin: 80px auto;
            background: #fff;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
        }
        .login-box h2 { margin-bottom: 20px; font-size: 22px; }
        .login-box input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            outline: none;
            transition: border-color 0.2s;
            margin-bottom: 12px;
        }
        .login-box input:focus { border-color: #FF7A45; }
        .login-box button {
            width: 100%;
            padding: 12px;
            background: #FF7A45;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .login-box button:hover { background: #e6673a; }
        .login-error { color: #e53935; font-size: 14px; margin-bottom: 12px; }
        .login-hint { font-size: 12px; color: #999; margin-top: 12px; }

        /* Карточки статистики */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 24px;
        }
        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 16px 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .stat-card .stat-value {
            font-size: 28px;
            font-weight: 800;
            color: #2c3e50;
        }
        .stat-card .stat-label {
            font-size: 13px;
            color: #888;
            margin-top: 4px;
        }
        .stat-card.orange { border-left: 4px solid #FF7A45; }
        .stat-card.blue { border-left: 4px solid #007bff; }
        .stat-card.green { border-left: 4px solid #28a745; }
        .stat-card.red { border-left: 4px solid #e53935; }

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
        }
        .section-header h2 {
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
        }
        .section-header .badge {
            background: #f0f0f0;
            padding: 4px 10px;
            border-radius: 12px;
            font-size: 12px;
            color: #666;
        }
        .section-body {
            padding: 0;
            overflow-x: auto;
        }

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
            font-weight: 600;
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
        .td-url {
            max-width: 300px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .td-ua {
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            color: #999;
            font-size: 11px;
        }
        .td-time {
            white-space: nowrap;
            color: #999;
            font-size: 12px;
        }
        .td-ip {
            font-family: monospace;
            font-size: 12px;
            color: #666;
        }
        .tag {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
        }
        .tag-add { background: #e8f5e9; color: #2e7d32; }
        .tag-remove { background: #ffebee; color: #c62828; }
        .tag-update { background: #fff3e0; color: #e65100; }

        .empty-state {
            padding: 32px;
            text-align: center;
            color: #999;
            font-size: 14px;
        }

        .db-error {
            background: #fff3e0;
            border: 1px solid #ffe0b2;
            color: #e65100;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            .admin-header { padding: 12px 16px; }
            .admin-header h1 { font-size: 16px; }
            .admin-container { padding: 16px 8px; }
            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 8px; }
            .stat-card { padding: 12px 14px; }
            .stat-card .stat-value { font-size: 22px; }
            th, td { padding: 8px 10px; font-size: 12px; }
            .td-url { max-width: 120px; }
            .td-ua { max-width: 80px; }
        }
    </style>
</head>
<body>

<div class="admin-header">
    <h1>🔐 Админ-панель</h1>
    <div>
        <?php if ($isAuthorized): ?>
            <a href="?logout=1">Выйти</a>
        <?php endif; ?>
    </div>
</div>

<div class="admin-container">

<?php if (!$isAuthorized): ?>
    <!-- Логин -->
    <div class="login-box">
        <h2>Вход в админ-панель</h2>
        <?php if ($error): ?>
            <div class="login-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="password" name="password" placeholder="Пароль" autofocus>
            <button type="submit">Войти</button>
        </form>
        <div class="login-hint">Пароль по умолчанию: admin123</div>
    </div>
<?php else: ?>

    <?php if (isset($dbError)): ?>
        <div class="db-error"><?= htmlspecialchars($dbError) ?></div>
    <?php endif; ?>

    <!-- Статистика -->
    <div class="stats-grid">
        <div class="stat-card orange">
            <div class="stat-value"><?= number_format($stats['total_visits'] ?? 0) ?></div>
            <div class="stat-label">Всего посещений</div>
        </div>
        <div class="stat-card blue">
            <div class="stat-value"><?= number_format($stats['today_visits'] ?? 0) ?></div>
            <div class="stat-label">Сегодня</div>
        </div>
        <div class="stat-card green">
            <div class="stat-value"><?= number_format($stats['unique_ips'] ?? 0) ?></div>
            <div class="stat-label">Уникальных IP</div>
        </div>
        <div class="stat-card red">
            <div class="stat-value"><?= number_format($stats['unique_ips_today'] ?? 0) ?></div>
            <div class="stat-label">Уникальных сегодня</div>
        </div>
        <div class="stat-card orange">
            <div class="stat-value"><?= number_format($stats['total_cart_actions'] ?? 0) ?></div>
            <div class="stat-label">Действий с корзиной</div>
        </div>
        <div class="stat-card green">
            <div class="stat-value"><?= number_format($stats['cart_adds'] ?? 0) ?></div>
            <div class="stat-label">Добавлений в корзину</div>
        </div>
    </div>

    <!-- Популярные страницы -->
    <div class="section">
        <div class="section-header">
            <h2>📊 Популярные страницы</h2>
            <span class="badge">Топ-20</span>
        </div>
        <div class="section-body">
            <?php if (!empty($pageStats)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Страница</th>
                        <th style="text-align:center;width:80px;">Просмотров</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pageStats as $ps): ?>
                    <tr>
                        <td class="td-url"><?= htmlspecialchars($ps['page_url']) ?></td>
                        <td style="text-align:center;font-weight:700;"><?= number_format((int)$ps['cnt']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <div class="empty-state">Нет данных</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Последние посещения -->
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
                <div class="empty-state">Нет данных. Посетите сайт, чтобы появилась ст��тистика.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Лог корзины -->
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
                <div class="empty-state">Нет данных. Добавьте товары в корзину на сайте.</div>
            <?php endif; ?>
        </div>
    </div>

<?php endif; ?>
</div>

</body>
</html>