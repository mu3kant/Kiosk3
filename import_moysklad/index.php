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
// 2. ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// ============================================================

/**
 * Определить, является ли содержимое XML
 */
function isXmlContent(string $content): bool
{
    $trimmed = trim($content);
    return (strpos($trimmed, '<?xml') === 0 || strpos($trimmed, '<') === 0)
        && strpos($trimmed, '</') !== false;
}

/**
 * Проверить, похоже ли содержимое на XML (более мягкая проверка для чанков)
 * Используется, когда isXmlContent() не сработала из-за неполного чанка.
 */
function looksLikeXml(string $content): bool
{
    $trimmed = trim($content);
    // Начинается с '<' и содержит '>' — возможно, это начало XML
    return strpos($trimmed, '<') === 0 && strpos($trimmed, '>') !== false;
}

/**
 * Получить список файлов для импорта (XML + распакованные ZIP)
 */
function getImportFiles(string $tempDir): array
{
    $allFiles = glob($tempDir . '/*');
    if ($allFiles === false) return [];

    $files = [];
    $skipFiles = ['session.txt', 'files.txt', 'import.log', '.', '..'];

    foreach ($allFiles as $filePath) {
        $basename = basename($filePath);
        if (in_array($basename, $skipFiles)) continue;
        if (!is_file($filePath)) continue;

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        if ($ext === 'xml') {
            $files[] = $filePath;
        } elseif ($ext === 'zip') {
            // Пробуем распаковать ZIP
            $zip = new ZipArchive();
            $zipOpenResult = $zip->open($filePath);
            if ($zipOpenResult === true) {
                $zip->extractTo($tempDir);
                $zip->close();
                // Добавляем извлечённые XML
                $extracted = glob($tempDir . '/*.xml');
                if ($extracted) {
                    $files = array_merge($files, $extracted);
                }
                file_put_contents($tempDir . '/import.log', "    ZIP распакован: {$basename}\n", FILE_APPEND);
            } else {
                // ZIP не открылся — возможно, это XML, сохранённый с расширением .zip
                // (например, при чанковой загрузке первый чанк не прошёл isXmlContent)
                file_put_contents($tempDir . '/import.log', "    ZIP не открывается (код: {$zipOpenResult}): {$basename}, пробуем как XML\n", FILE_APPEND);
                
                $content = file_get_contents($filePath);
                if ($content !== false && isXmlContent($content)) {
                    // Переименовываем в .xml
                    $newPath = $filePath . '.xml';
                    rename($filePath, $newPath);
                    $files[] = $newPath;
                    file_put_contents($tempDir . '/import.log', "    Файл переименован в XML: {$basename}\n", FILE_APPEND);
                } else {
                    file_put_contents($tempDir . '/import.log', "    Не удалось прочитать как XML: {$basename}\n", FILE_APPEND);
                    @unlink($filePath);
                }
            }
            // Удаляем ZIP-файл после обработки (если он ещё существует)
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
        } else {
            // Файл с неизвестным расширением — пробуем прочитать как XML
            $content = file_get_contents($filePath);
            if ($content !== false && isXmlContent($content)) {
                // Переименовываем в .xml
                $newPath = $filePath . '.xml';
                rename($filePath, $newPath);
                $files[] = $newPath;
                file_put_contents($tempDir . '/import.log', "    Файл переименован в XML: {$basename}\n", FILE_APPEND);
            } else {
                file_put_contents($tempDir . '/import.log', "    Неизвестный файл удалён: {$basename}\n", FILE_APPEND);
                @unlink($filePath);
            }
        }
    }

    return array_unique($files);
}

// ============================================================
// 3. ОБРАБОТКА ЗАПРОСА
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

        // Очищаем временную директорию от предыдущих файлов (кроме лога)
        $oldFiles = glob(CML_TEMP_DIR . '/*');
        if ($oldFiles) {
            foreach ($oldFiles as $f) {
                $bn = basename($f);
                if (!in_array($bn, ['import.log', '.', '..'])) {
                    @unlink($f);
                }
            }
        }

        // Создаём уникальное имя для сессии
        $sessionId = date('Ymd_His');

        // Сохраняем ID сессии
        file_put_contents(CML_TEMP_DIR . '/session.txt', $sessionId);

        echo "zip=yes\n";               // поддерживаем ZIP
        echo "file_limit=10485760\n";   // лимит 10MB за раз
        echo "import_{$sessionId}.zip\n"; // имя файла для загрузки
        file_put_contents(CML_TEMP_DIR . '/import.log', "  -> INIT: session={$sessionId}\n", FILE_APPEND);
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

        // Определяем реальный тип содержимого
        $saveName = basename($filename);

        // Проверяем, является ли содержимое XML.
        // ВАЖНО: МойСклад может присылать файл частями (chunks).
        // Первый чанк может быть маленьким и не содержать закрывающего тега.
        // Если isXmlContent не сработала, но содержимое похоже на XML — 
        // всё равно сохраняем как .xml, чтобы getImportFiles() могла его обработать.
        if (isXmlContent($fileContent) || looksLikeXml($fileContent)) {
            // Это XML — сохраняем с расширением .xml
            $saveName = preg_replace('/\.\w+$/', '', $saveName) . '.xml';
            if ($saveName === '.xml') {
                $saveName = 'import_' . date('Ymd_His') . '_' . substr(uniqid(), -4) . '.xml';
            }
        }

        // Сохраняем во временную директорию
        $savePath = CML_TEMP_DIR . '/' . $saveName;

        // ВАЖНО: МойСклад может присылать файл частями (chunks) с одинаковым именем.
        // Используем FILE_APPEND, чтобы дописывать, а не перезаписывать.
        $written = file_put_contents($savePath, $fileContent, FILE_APPEND);
        if ($written === false) {
            echo "failure\nОшибка сохранения файла";
            exit;
        }

        echo "success\n";
        $fileSize = filesize($savePath);
        file_put_contents(CML_TEMP_DIR . '/import.log', "  -> FILE: {$saveName} (+{$written} bytes, всего {$fileSize} bytes)\n", FILE_APPEND);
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

        // Получаем список всех файлов для импорта
        $files = getImportFiles(CML_TEMP_DIR);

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
        $oldFiles = glob(CML_TEMP_DIR . '/*');
        if ($oldFiles) {
            foreach ($oldFiles as $f) {
                $bn = basename($f);
                if (!in_array($bn, ['import.log', '.', '..'])) {
                    @unlink($f);
                }
            }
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