<?php
/**
 * import_moysklad/index.php
 * 
 * Обработчик CommerceML для МойСклад.
 * Поддерживает два формата запросов:
 *   Новый: ?step=check-auth | ?step=init | ?step=file | ?step=import
 *   Старый (1С): ?type=sale&mode=checkauth | mode=init | mode=file | mode=import
 * 
 * МойСклад отправляет HTTP Basic Auth (логин/пароль из config.php).
 * 
 * ВАЖНО: МойСклад может делать два import-запроса подряд:
 *   1. import.xml — каталог (товары, категории, свойства, картинки)
 *   2. offers.xml — предложения (цены, остатки)
 * Файлы НЕ удаляются после первого import, чтобы второй мог их обработать.
 * Очистка временной директории происходит только на шаге init.
 * 
 * После обработки CommerceML выполняется дополнительный проход:
 *   - Загрузка изображений через REST API МойСклад для товаров,
 *     у которых нет изображений (если CommerceML их не передал).
 */

// ============================================================
// ПОДКЛЮЧЕНИЕ КОНФИГУРАЦИИ И КЛАССОВ
// ============================================================
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/CmlParser.php';
require_once __DIR__ . '/ImageDownloader.php';
require_once __DIR__ . '/MoyskladApiClient.php';

// ============================================================
// РАСШИРЕННОЕ ЛОГИРОВАНИЕ ВСЕХ ВХОДЯЩИХ ЗАПРОСОВ
// ============================================================
(function () {
    $logFile = CML_TEMP_DIR . '/import.log';
    $timestamp = date('Y-m-d H:i:s');
    
    // Собираем максимум информации о запросе
    $method = $_SERVER['REQUEST_METHOD'] ?? 'UNKNOWN';
    $uri = $_SERVER['REQUEST_URI'] ?? 'UNKNOWN';
    $queryString = $_SERVER['QUERY_STRING'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? 'not set';
    $contentLength = $_SERVER['CONTENT_LENGTH'] ?? '0';
    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'not set';
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] 
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] 
        ?? 'not set';
    
    // Размер тела запроса (первые 200 символов для диагностики)
    $bodyPreview = '';
    $rawBody = '';
    if (in_array($method, ['POST', 'PUT'])) {
        $rawBody = file_get_contents('php://input');
        if ($rawBody !== false && strlen($rawBody) > 0) {
            $bodyPreview = ' (первые 200: ' . substr($rawBody, 0, 200) . ')';
            // Сохраняем тело, чтобы основной код мог его прочитать
            $_REQUEST['_raw_body'] = $rawBody;
        }
    }
    
    $logMessage = "=== ВХОДЯЩИЙ ЗАПРОС ===\n"
        . "  Время: {$timestamp}\n"
        . "  Метод: {$method}\n"
        . "  URI: {$uri}\n"
        . "  Query: {$queryString}\n"
        . "  Content-Type: {$contentType}\n"
        . "  Content-Length: {$contentLength}\n"
        . "  IP: {$remoteAddr}\n"
        . "  User-Agent: {$userAgent}\n"
        . "  Authorization: {$authHeader}\n"
        . "  Размер тела: " . strlen($rawBody ?? '') . " байт{$bodyPreview}\n"
        . "=== КОНЕЦ ЗАПРОСА ===";
    
    file_put_contents($logFile, $logMessage . "\n", FILE_APPEND);
})();

// ============================================================
// ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// ============================================================

/**
 * Проверка HTTP Basic Auth
 */
function authenticate(): bool
{
    if (!isset($_SERVER['PHP_AUTH_USER']) || !isset($_SERVER['PHP_AUTH_PW'])) {
        // Пробуем получить из заголовка Authorization
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] 
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] 
            ?? '';
        
        if (preg_match('/Basic\s+(.+)/i', $authHeader, $m)) {
            $decoded = base64_decode($m[1]);
            if ($decoded !== false && strpos($decoded, ':') !== false) {
                list($_SERVER['PHP_AUTH_USER'], $_SERVER['PHP_AUTH_PW']) = explode(':', $decoded, 2);
            }
        }
    }

    $user = $_SERVER['PHP_AUTH_USER'] ?? '';
    $pass = $_SERVER['PHP_AUTH_PW'] ?? '';

    return ($user === CML_LOGIN && $pass === CML_PASSWORD);
}

/**
 * Получить список XML-файлов во временной директории
 */
function getImportFiles(string $tempDir): array
{
    $files = glob($tempDir . '/*.xml');
    if (empty($files)) {
        // Пробуем также .zip архивы
        $zips = glob($tempDir . '/*.zip');
        foreach ($zips as $zip) {
            $zipObj = new ZipArchive();
            if ($zipObj->open($zip) === true) {
                $zipObj->extractTo($tempDir);
                $zipObj->close();
            }
            @unlink($zip);
        }
        $files = glob($tempDir . '/*.xml');
    }
    return $files ?: [];
}

/**
 * Логирование в файл
 */
function cml_log(string $message): void
{
    $logFile = CML_TEMP_DIR . '/import.log';
    $timestamp = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
}

// ============================================================
// ОПРЕДЕЛЕНИЕ ШАГА (поддержка двух форматов)
// ============================================================

// Новый формат: ?step=check-auth
$step = $_GET['step'] ?? '';

// Старый формат (1С/МойСклад): ?type=sale&mode=checkauth
if (empty($step)) {
    $mode = $_GET['mode'] ?? '';
    $type = $_GET['type'] ?? '';
    
    if (!empty($mode) && !empty($type)) {
        // Маппинг старых mode на новые step
        $modeMap = [
            'checkauth' => 'check-auth',
            'init'      => 'init',
            'file'      => 'file',
            'import'    => 'import',
        ];
        $step = $modeMap[$mode] ?? $mode;
        cml_log("  -> Определён старый формат: type={$type}, mode={$mode} -> step={$step}");
    }
}

cml_log("=== ЗАПРОС: step={$step} ===");

// ============================================================
// ОСНОВНОЙ ОБРАБОТЧИК
// ============================================================

switch ($step) {

    // ============================================================
    // ШАГ 1: check-auth — проверка авторизации
    // ============================================================
    case 'check-auth':
        if (!authenticate()) {
            header('HTTP/1.1 401 Unauthorized');
            header('WWW-Authenticate: Basic realm="CommerceML"');
            echo "failure\n";
            cml_log("  -> check-auth: ОТКАЗ (неверные логин/пароль)");
            exit;
        }
        
        // Старый формат (1С/МойСклад) ожидает:
        //   success
        //   cookie_name
        //   cookie_value
        // Запускаем сессию, чтобы получить реальные имя и ID
        session_start();
        $sessName = session_name();
        $sessId = session_id();
        cml_log("  -> check-auth: УСПЕХ, сессия {$sessName}={$sessId}");
        
        echo "success\n";
        echo $sessName . "\n";
        echo $sessId . "\n";
        break;

    // ============================================================
    // ШАГ 2: init — инициализация сессии импорта
    // ============================================================
    case 'init':
        if (!authenticate()) {
            header('HTTP/1.1 401 Unauthorized');
            echo "failure\n";
            exit;
        }

        // Очищаем временную директорию от старых файлов
        $oldFiles = glob(CML_TEMP_DIR . '/*');
        if ($oldFiles) {
            foreach ($oldFiles as $f) {
                $bn = basename($f);
                if (!in_array($bn, ['.gitkeep', '.', '..'])) {
                    @unlink($f);
                }
            }
        }

        // Старый формат ожидает: success\\nupload_url\\nfile_limit
        $uploadUrl = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://')
            . ($_SERVER['HTTP_HOST'] ?? 'mini-city.ru')
            . '/import_moysklad/index.php';
        echo "success\n";
        echo $uploadUrl . "\n";
        echo "104857600\n"; // 100 MB limit
        cml_log("  -> init: сессия инициализирована, временная директория очищена");
        break;

    // ============================================================
    // ШАГ 3: file — загрузка XML-файла
    // ============================================================
    case 'file':
        if (!authenticate()) {
            header('HTTP/1.1 401 Unauthorized');
            echo "failure\n";
            exit;
        }

        // Определяем имя файла
        $filename = $_GET['filename'] ?? ('import_' . date('Ymd_His') . '.xml');

        // Получаем содержимое из тела запроса
        $content = $_REQUEST['_raw_body'] ?? file_get_contents('php://input');
        if ($content === false || empty(trim($content))) {
            echo "failure\n";
            cml_log("  -> file: пустое тело запроса");
            exit;
        }

        // Сохраняем файл во временную директорию
        $filePath = CML_TEMP_DIR . '/' . basename($filename);
        $written = file_put_contents($filePath, $content);

        if ($written === false) {
            echo "failure\n";
            cml_log("  -> file: не удалось сохранить файл {$filename}");
            exit;
        }

        echo "success\n";
        cml_log("  -> file: сохранён файл {$filename} (" . strlen($content) . " байт)");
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

        // Снимаем ограничение времени выполнения (для больших XML)
        set_time_limit(0);

        // Получаем список всех файлов для импорта
        $files = getImportFiles(CML_TEMP_DIR);

        if (empty($files)) {
            echo "failure\nНет XML-файлов для импорта";
            cml_log("  -> IMPORT: нет файлов");
            exit;
        }

        try {
            // Проверяем, определена ли переменная $pdo
            if (!isset($pdo) || !($pdo instanceof PDO)) {
                throw new Exception('PDO не определён. Проверьте подключение к БД в config/config.php');
            }

            // Инициализируем классы
            $db = new InstockDatabase($pdo);
            $parser = new CmlParser($db);
            $downloader = new ImageDownloader(INSTOCK_IMG_DIR, INSTOCK_IMG_URL, CML_TEMP_DIR);

            $totalProcessed = 0;
            $hasCatalogData = false;

            cml_log("  -> IMPORT: найдено файлов: " . count($files));

            // ============================================================
            // ПРОХОД 1: Парсинг КАТАЛОГА (категории + товары)
            // ============================================================
            foreach ($files as $filePath) {
                $xmlContent = file_get_contents($filePath);
                if ($xmlContent === false || empty(trim($xmlContent))) {
                    cml_log("  -> ПРОПУЩЕН (пустой): {$filePath}");
                    continue;
                }

                $filename = basename($filePath);
                cml_log("  -> Проход 1 (каталог): {$filename} (" . strlen($xmlContent) . " байт)");

                $result = $parser->parseCatalogOnly($xmlContent);

                if ($result['success']) {
                    if ($result['has_catalog']) {
                        $hasCatalogData = true;
                        // Считаем количество обработанных товаров
                        $productIds = $parser->getProcessedProductIds();
                        $totalProcessed = count($productIds);
                        foreach ($result['log'] as $logLine) {
                            cml_log("    {$logLine}");
                        }
                    } else {
                        cml_log("    Нет данных каталога в файле");
                    }
                } else {
                    foreach ($result['log'] as $logLine) {
                        cml_log("    ОШИБКА: {$logLine}");
                    }
                }
                
                // Освобождаем память
                unset($xmlContent);
            }

            // ============================================================
            // ПРОХОД 2: Парсинг ПРЕДЛОЖЕНИЙ (цены + остатки)
            // ============================================================
            foreach ($files as $filePath) {
                $xmlContent = file_get_contents($filePath);
                if ($xmlContent === false || empty(trim($xmlContent))) {
                    continue;
                }

                $filename = basename($filePath);
                cml_log("  -> Проход 2 (предложения): {$filename}");

                $result = $parser->parseOffersOnly($xmlContent);

                if ($result['success']) {
                    if ($result['has_offers']) {
                        $hasCatalogData = true;
                        foreach ($result['log'] as $logLine) {
                            cml_log("    {$logLine}");
                        }
                    } else {
                        cml_log("    Нет данных предложений в файле");
                    }
                } else {
                    foreach ($result['log'] as $logLine) {
                        cml_log("    ОШИБКА: {$logLine}");
                    }
                }
                
                unset($xmlContent);
            }

            // ============================================================
            // ПРОХОД 3: Скачивание картинок (товары уже в БД)
            // ============================================================
            foreach ($files as $filePath) {
                $xmlContent = file_get_contents($filePath);
                if ($xmlContent === false || empty(trim($xmlContent))) {
                    continue;
                }

                $filename = basename($filePath);
                cml_log("  -> Проход 3 (картинки из XML): {$filename}");

                $imageResult = $parser->parseAndDownloadImages($xmlContent, $downloader);
                if ($imageResult['success']) {
                    foreach ($imageResult['log'] as $logLine) {
                        cml_log("    {$logLine}");
                    }
                } else {
                    foreach ($imageResult['log'] as $logLine) {
                        cml_log("    ОШИБКА: {$logLine}");
                    }
                }

                // НЕ удаляем файлы — МойСклад может сделать второй import-запрос
                // с offers.xml, и файлы должны быть доступны
                unset($xmlContent);
            }

            // ============================================================
            // ПРОХОД 4: Загрузка изображений через REST API МойСклад
            // для товаров, у которых нет изображений
            // ============================================================
            if (defined('CML_API_TOKEN') && !empty(CML_API_TOKEN)) {
                cml_log("  -> Проход 4 (изображения через API МойСклад)");

                $apiClient = new MoyskladApiClient(CML_API_TOKEN);

                // Получаем товары без изображений (пачками по 50)
                $productsWithoutImages = $db->getProductsWithoutImages(50);

                if (!empty($productsWithoutImages)) {
                    cml_log("  -> Найдено товаров без изображений: " . count($productsWithoutImages));

                    foreach ($productsWithoutImages as $product) {
                        $externalId = $product['external_id'];
                        $productDbId = (int)$product['id'];

                        cml_log("    API: запрос изображений для товара {$externalId}");

                        $images = $apiClient->getProductImages($externalId);

                        if (empty($images)) {
                            cml_log("    API: нет изображений для товара {$externalId}");
                            continue;
                        }

                        $downloadedUrls = [];
                        $maxImages = min(count($images), 8);

                        for ($i = 0; $i < $maxImages; $i++) {
                            $image = $images[$i];

                            // Пробуем скачать через miniature (меньший размер)
                            $downloadUrl = $image['miniature'] ?: $image['download'];
                            if (empty($downloadUrl)) {
                                continue;
                            }

                            $imageContent = $apiClient->downloadImageFile($downloadUrl);
                            if ($imageContent === null) {
                                cml_log("    API: не удалось скачать изображение {$image['id']} для товара {$externalId}");
                                continue;
                            }

                            // Сохраняем через ImageDownloader
                            $result = $downloader->saveImageContent($imageContent, $externalId, $i);
                            if ($result['success']) {
                                $downloadedUrls[] = $result['url'];
                                cml_log("    API: изображение {$externalId}[{$i}] -> {$result['url']}");
                            } else {
                                cml_log("    API: ошибка сохранения {$externalId}[{$i}]: {$result['error']}");
                            }
                        }

                        // Сохраняем URL в БД
                        if (!empty($downloadedUrls)) {
                            $db->updateProductImages($productDbId, $downloadedUrls);
                            cml_log("    API: сохранено " . count($downloadedUrls) . " изображений для товара {$externalId}");
                        }
                    }
                } else {
                    cml_log("  -> Все товары уже имеют изображения");
                }
            } else {
                cml_log("  -> Проход 4 пропущен: не задан CML_API_TOKEN");
            }

            // Если были данные каталога — удаляем товары, которых нет в выгрузке
            if ($hasCatalogData) {
                $processedIds = $parser->getProcessedProductIds();
                if (!empty($processedIds)) {
                    $db->deleteProductsNotIn($processedIds);
                    cml_log("  -> Удалены товары не из выгрузки");
                }

                $processedCatIds = $parser->getProcessedCategoryIds();
                if (!empty($processedCatIds)) {
                    $db->deleteCategoriesNotIn($processedCatIds);
                    cml_log("  -> Удалены категории не из выгрузки");
                }
            }

            // НЕ очищаем временные файлы — МойСклад может сделать
            // второй import-запрос с offers.xml. Очистка происходит
            // только на шаге init.

            echo "success\nmoysklad\n1\n";
            cml_log("  -> IMPORT OK: {$totalProcessed} товаров");
            
        } catch (Throwable $e) {
            $errorMsg = 'ОШИБКА: ' . $e->getMessage() . ' в файле ' . $e->getFile() . ':' . $e->getLine();
            cml_log("  -> IMPORT: {$errorMsg}");
            cml_log("  -> TRACE: " . $e->getTraceAsString());
            echo "failure\n{$errorMsg}";
        }
        break;

    // ============================================================
    // НЕИЗВЕСТНЫЙ ШАГ
    // ============================================================
    default:
        echo "failure\nНеизвестный шаг: {$step}";
        cml_log("  -> Неизвестный шаг: {$step}");
        break;
}