<?php
/**
 * import_moysklad/index.php
 * 
 * Главный обработчик CommerceML 2.0x от МойСклад.
 * 
 * Протокол CommerceML (последовательность запросов):
 *   1. ?type=catalog&mode=checkauth  — проверка авторизации
 *   2. ?type=catalog&mode=init       — инициализация сессии
 *   3. ?type=catalog&mode=file&filename=... — загрузка XML-файла
 *   4. ?type=catalog&mode=import     — импорт (обработка всех загруженных файлов)
 * 
 * МойСклад выгружает в два этапа:
 *   - Сначала товары (каталог + предложения)
 *   - Потом изображения (или наоборот)
 * 
 * Настройки:
 *   - Логин/пароль задаются в config.php (CML_LOGIN / CML_PASSWORD)
 *   - В МойСкладе при настройке выгрузки укажите URL:
 *     https://ваш-сайт.ru/import_moysklad/index.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CmlParser.php';
require_once __DIR__ . '/ImageDownloader.php';

// ============================================================
// 1. АВТОРИЗАЦИЯ (HTTP Basic Auth)
// ============================================================

function authenticate(): bool
{
    $login = $_SERVER['PHP_AUTH_USER'] ?? $_SERVER['HTTP_AUTH_USER'] ?? '';
    $pass  = $_SERVER['PHP_AUTH_PW']   ?? $_SERVER['HTTP_AUTH_PW']   ?? '';

    // Fallback: проверяем заголовок Authorization вручную
    if (empty($login) && empty($pass)) {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (preg_match('/Basic\s+(.+)/i', $authHeader, $m)) {
            $decoded = base64_decode($m[1]);
            if ($decoded !== false && strpos($decoded, ':') !== false) {
                [$login, $pass] = explode(':', $decoded, 2);
            }
        }
    }

    return ($login === CML_LOGIN && $pass === CML_PASSWORD);
}

// ============================================================
// 2. ОБРАБОТКА ЗАПРОСА
// ============================================================

$mode = $_GET['mode'] ?? '';
$type = $_GET['type'] ?? 'catalog';

// Логируем запрос
$logEntry = date('Y-m-d H:i:s') . " [{$_SERVER['REMOTE_ADDR']}] type={$type} mode={$mode}";
file_put_contents(CML_TEMP_DIR . '/import.log', $logEntry . "\n", FILE_APPEND);

// Заголовки для CommerceML
header('Content-Type: text/plain; charset=utf-8');

switch ($mode) {

    // ============================================================
    // ШАГ 1: checkauth — проверка авторизации
    // ============================================================
    case 'checkauth':
        if (!authenticate()) {
            header('HTTP/1.1 401 Unauthorized');
            echo "failure\n";
            echo "Неверный логин или пароль";
            file_put_contents(CML_TEMP_DIR . '/import.log', "  -> AUTH FAILED\n", FILE_APPEND);
            exit;
        }

        // Успешная авторизация
        echo "success\n";
        echo CML_LOGIN . "\n";          // имя для cookie (не используется, но нужно)
        echo "1\n";                     // использовать cookie (1 = да)
        file_put_contents(CML_TEMP_DIR . '/import.log', "  -> AUTH OK\n", FILE_APPEND);
        break;

    // ============================================================
    // ШАГ 2: init — инициализация сессии
    // ============================================================
    case 'init':
        if (!authenticate()) {
            header('HTTP/1.1 401 Unauthorized');
            echo "failure\n";
            exit;
        }

        // Создаём уникальный ZIP-файл для этой сессии импорта
        $zipFilename = 'import_' . date('Ymd_His') . '.zip';
        $zipPath = CML_TEMP_DIR . '/' . $zipFilename;

        // Сохраняем имя файла в сессию (через файл, т.к. МойСклад не поддерживает куки)
        file_put_contents(CML_TEMP_DIR . '/session.txt', $zipFilename);

        echo "zip=yes\n";               // поддерживаем ZIP
        echo "file_limit=10485760\n";   // лимит 10MB за раз
        echo $zipFilename . "\n";       // имя файла для загрузки
        file_put_contents(CML_TEMP_DIR . '/import.log', "  -> INIT: {$zipFilename}\n", FILE_APPEND);
        break;

    // ============================================================
    // ШАГ 3: file — загрузка файла
    // ============================================================
    case 'file':
        if (!authenticate()) {
            header('HTTP/1.1 401 Unauthorized');
            echo "failure\n";
            exit;
        }

        $filename = $_GET['filename'] ?? '';
        if (empty($filename)) {
            echo "failure\nНет имени файла";
            exit;
        }

        // Читаем тело запроса (содержимое файла)
        $fileContent = file_get_contents('php://input');
        if ($fileContent === false || strlen($fileContent) === 0) {
            echo "failure\nПустой файл";
            exit;
        }

        // Сохраняем во временную директорию
        $savePath = CML_TEMP_DIR . '/' . basename($filename);
        $written = file_put_contents($savePath, $fileContent);
        if ($written === false) {
            echo "failure\nОшибка сохранения файла";
            exit;
        }

        echo "success\n";
        file_put_contents(CML_TEMP_DIR . '/import.log', "  -> FILE: {$filename} ({$written} bytes)\n", FILE_APPEND);
        break;

    // ============================================================
    // ШАГ 4: import — обработка загруженных файлов
    // ============================================================
    case 'import':
        if (!authenticate()) {
            header('HTTP/1.1 401 Unauthorized');
            echo "failure\n";
            exit;
        }

        // Получаем имя сессионного файла
        $sessionFile = CML_TEMP_DIR . '/session.txt';
        $zipFilename = file_exists($sessionFile) ? trim(file_get_contents($sessionFile)) : '';
        $zipPath = CML_TEMP_DIR . '/' . $zipFilename;

        // Ищем все XML-файлы во временной директории
        $files = glob(CML_TEMP_DIR . '/*.xml');
        if (empty($files)) {
            // Если есть ZIP — распаковываем
            if (!empty($zipFilename) && file_exists($zipPath)) {
                $zip = new ZipArchive();
                if ($zip->open($zipPath) === true) {
                    $zip->extractTo(CML_TEMP_DIR);
                    $zip->close();
                    $files = glob(CML_TEMP_DIR . '/*.xml');
                }
            }
        }

        if (empty($files)) {
            echo "failure\nНет XML-файлов для импорта";
            file_put_contents(CML_TEMP_DIR . '/import.log', "  -> IMPORT: нет файлов\n", FILE_APPEND);
            exit;
        }

        // Инициализируем классы
        $db = new InstockDatabase($pdo);
        $parser = new CmlParser($db);
        $downloader = new ImageDownloader(INSTOCK_IMG_DIR, INSTOCK_IMG_URL);

        $totalProcessed = 0;
        $hasCatalogData = false;
        $hasImageData = false;

        // Обрабатываем каждый XML-файл
        foreach ($files as $filePath) {
            $xmlContent = file_get_contents($filePath);
            if ($xmlContent === false || empty(trim($xmlContent))) {
                continue;
            }

            $filename = basename($filePath);
            file_put_contents(CML_TEMP_DIR . '/import.log', "  -> Обработка: {$filename}\n", FILE_APPEND);

            // Пробуем распарсить как каталог/предложения
            $result = $parser->parse($xmlContent);

            if ($result['success']) {
                if ($result['has_catalog'] || $result['has_offers']) {
                    $hasCatalogData = true;
                    $totalProcessed += count($parser->getProcessedProductIds());
                    foreach ($result['log'] as $logLine) {
                        file_put_contents(CML_TEMP_DIR . '/import.log', "    {$logLine}\n", FILE_APPEND);
                    }
                }

                // Пробуем распарсить как файл с картинками
                $imageResult = $parser->parseAndDownloadImages($xmlContent, $downloader);
                if ($imageResult['success']) {
                    foreach ($imageResult['log'] as $logLine) {
                        file_put_contents(CML_TEMP_DIR . '/import.log', "    {$logLine}\n", FILE_APPEND);
                    }
                    $hasImageData = true;
                }
            } else {
                foreach ($result['log'] as $logLine) {
                    file_put_contents(CML_TEMP_DIR . '/import.log', "    ОШИБКА: {$logLine}\n", FILE_APPEND);
                }
            }

            // Удаляем обработанный файл
            @unlink($filePath);
        }

        // Если были данные каталога — удаляем товары, которых нет в выгрузке
        if ($hasCatalogData) {
            $processedIds = $parser->getProcessedProductIds();
            if (!empty($processedIds)) {
                $db->deleteProductsNotIn($processedIds);
                file_put_contents(CML_TEMP_DIR . '/import.log', "  -> Удалены товары не из выгрузки\n", FILE_APPEND);
            }

            $processedCatIds = $parser->getProcessedCategoryIds();
            if (!empty($processedCatIds)) {
                $db->deleteCategoriesNotIn($processedCatIds);
                file_put_contents(CML_TEMP_DIR . '/import.log', "  -> Удалены категории не из выгрузки\n", FILE_APPEND);
            }
        }

        // Очищаем временные файлы
        @unlink($sessionFile);
        if (!empty($zipFilename) && file_exists($zipPath)) {
            @unlink($zipPath);
        }

        echo "success\n";
        file_put_contents(CML_TEMP_DIR . '/import.log', "  -> IMPORT OK: {$totalProcessed} товаров\n", FILE_APPEND);
        break;

    // ============================================================
    // НЕИЗВЕСТНЫЙ РЕЖИМ
    // ============================================================
    default:
        header('HTTP/1.1 400 Bad Request');
        echo "failure\nНеизвестный режим: {$mode}";
        file_put_contents(CML_TEMP_DIR . '/import.log', "  -> UNKNOWN MODE: {$mode}\n", FILE_APPEND);
        break;
}