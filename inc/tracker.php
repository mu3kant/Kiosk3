<?php
/**
 * inc/tracker.php — отслеживание посещений и действий
 * 
 * Автоматически логирует:
 * - Каждое посещение страницы (в таблицу admin_visits)
 * 
 * Использование: include в footer.php (уже подключён)
 */

// Защита от множественного вызова
if (defined('TRACKER_LOADED')) return;
define('TRACKER_LOADED', true);

function tracker_log_visit() {
    // Не логируем саму админку
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (strpos($uri, '/admin') === 0 || strpos($uri, 'admin.php') === 0) {
        return;
    }

    // Не логируем AJAX-запросы
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        return;
    }

    // Не логируем статику
    $ext = pathinfo(parse_url($uri, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION);
    if (in_array($ext, ['css', 'js', 'png', 'jpg', 'gif', 'svg', 'ico', 'webp', 'woff', 'woff2'])) {
        return;
    }

    try {
        require_once __DIR__ . '/../config/config.php';

        // Если БД не подключилась — выходим без ошибки
        if (!isset($pdo) || $pdo === null) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $page = mb_substr($uri, 0, 500);

        // Используем INSERT IGNORE — если таблицы нет, просто молча пропускаем
        $stmt = $pdo->prepare("INSERT INTO admin_visits (page_url, ip_address, user_agent) VALUES (?, ?, ?)");
        $stmt->execute([$page, $ip, $ua]);
    } catch (\Throwable $e) {
        // Ловим любые ошибки (Exception и Error), чтобы сайт не падал
        error_log('Tracker error: ' . $e->getMessage());
    }
}

// Вызываем логирование
tracker_log_visit();