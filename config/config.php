<?php
/**
 * config/config.php — подключение к БД
 * 
 * .env лежит вне веб-корня: /var/www/u3514800/.env
 */

/**
 * Загружает переменные из .env файла
 */
function loadEnvFile(string $path): void {
    if (!file_exists($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        // Пропускаем комментарии
        if (strpos(trim($line), '#') === 0) continue;
        if (false !== strpos($line, '=')) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value, "\"'");
            putenv("$name=$value");
        }
    }
}

// Путь к .env: поднимаемся на 3 уровня вверх от папки config
$envPath = __DIR__ . '/../../../.env';
loadEnvFile($envPath);

// Fallback для локальной разработки
if (!getenv('DB_NAME')) {
    loadEnvFile(__DIR__ . '/../.env');
}

$host = getenv('DB_HOST') ?: 'localhost';
$name = getenv('DB_NAME') ?: '';
$user = getenv('DB_USER') ?: '';
$pass = getenv('DB_PASS') ?: '';

if (empty($name) || empty($user)) {
    error_log('Ошибка config.php: Не настроены переменные окружения для БД. Проверьте .env');
    // Вместо throw — просто возвращаем, чтобы сайт показал частичный контент
    return;
}

$dsn = "mysql:host=$host;dbname=$name;charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    error_log('DB Connection Error: ' . $e->getMessage());
    // Вместо throw — просто логируем, сайт покажется без данных из БД
}