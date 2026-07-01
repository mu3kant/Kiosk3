<?php
/**
 * import_moysklad/test.php
 * 
 * Диагностический скрипт для проверки работы обработчика CommerceML.
 * Просто откройте этот файл в браузере:
 *   https://mini-city.ru/import_moysklad/test.php
 */

echo "<h1>🔍 Диагностика обработчика CommerceML</h1>\n";

// ============================================================
// 1. PHP
// ============================================================
echo "<h2>1. Версия PHP</h2>\n";
echo "<p>" . PHP_VERSION . "</p>\n";

// ============================================================
// 2. Необходимые модули
// ============================================================
echo "<h2>2. Проверка модулей</h2>\n";
$checks = [
    'simplexml' => 'SimpleXML (для парсинга XML)',
    'pdo_mysql' => 'PDO MySQL (для работы с БД)',
    'zip' => 'ZipArchive (для распаковки архивов)',
    'mbstring' => 'mbstring (для работы с UTF-8)',
];

foreach ($checks as $ext => $desc) {
    $ok = extension_loaded($ext);
    echo "<p style='color:" . ($ok ? 'green' : 'red') . "'>" . ($ok ? '✅' : '❌') . " {$desc}: " . ($ok ? 'доступен' : 'НЕ ДОСТУПЕН') . "</p>\n";
}

// ============================================================
// 3. Подключение к БД
// ============================================================
echo "<h2>3. Подключение к БД</h2>\n";

try {
    require_once __DIR__ . '/config.php';
    
    if (isset($pdo) && $pdo instanceof PDO) {
        echo "<p style='color:green'>✅ PDO подключён успешно</p>\n";
        
        // Проверяем таблицы
        $tables = ['products_instock', 'categories_instock'];
        foreach ($tables as $table) {
            try {
                $stmt = $pdo->query("SELECT COUNT(*) FROM {$table}");
                $count = $stmt->fetchColumn();
                echo "<p style='color:green'>✅ Таблица {$table}: {$count} записей</p>\n";
            } catch (Exception $e) {
                echo "<p style='color:red'>❌ Таблица {$table}: " . $e->getMessage() . "</p>\n";
            }
        }
    } else {
        echo "<p style='color:red'>❌ PDO не подключён (проверьте .env файл)</p>\n";
    }
} catch (Exception $e) {
    echo "<p style='color:red'>❌ Ошибка: " . $e->getMessage() . "</p>\n";
}

// ============================================================
// 4. Проверка временной директории
// ============================================================
echo "<h2>4. Временная директория</h2>\n";

$tempDir = __DIR__ . '/temp';
if (is_dir($tempDir)) {
    echo "<p style='color:green'>✅ Директория существует: {$tempDir}</p>\n";
    if (is_writable($tempDir)) {
        echo "<p style='color:green'>✅ Директория доступна для записи</p>\n";
    } else {
        echo "<p style='color:red'>❌ Директория НЕ доступна для записи</p>\n";
    }
} else {
    echo "<p style='color:red'>❌ Директория НЕ существует: {$tempDir}</p>\n";
}

// ============================================================
// 5. Проверка URL обработчика
// ============================================================
echo "<h2>5. Проверка URL обработчика</h2>\n";

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'mini-city.ru';
$url = $protocol . '://' . $host . '/import_moysklad/index.php';

echo "<p>URL для настройки в МойСклад: <strong>{$url}</strong></p>\n";
echo "<p>Логин: <strong>moysklad</strong></p>\n";
echo "<p>Пароль: <strong>moysklad_pass</strong></p>\n";

// ============================================================
// 6. Тест check-auth
// ============================================================
echo "<h2>6. Тест check-auth</h2>\n";
echo "<p>Проверьте вручную: <a href='{$url}?step=check-auth' target='_blank'>{$url}?step=check-auth</a></p>\n";
echo "<p>Если открывается с ошибкой 401 — это нормально (нужна авторизация).</p>\n";
echo "<p>Если ошибка 500 — проблема на сервере.</p>\n";

echo "<hr>\n";
echo "<p style='color:gray'>Создано: " . date('Y-m-d H:i:s') . "</p>\n";