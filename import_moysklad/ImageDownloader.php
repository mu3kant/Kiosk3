<?php
/**
 * import_moysklad/ImageDownloader.php
 * 
 * Скачивает изображения товаров из МойСклад по URL
 * и сохраняет локально. В БД записывается URL-путь к файлу.
 * 
 * МойСклад в CommerceML передаёт изображения в формате:
 *   <Картинка>872f00d0-d1c9-4360-89fa-43c1f59a778c_imageid.jpg</Картинка>
 * 
 * Это идентификатор изображения. Реальный URL для скачивания:
 *   https://online.moysklad.ru/app/download/{uuid}?miniature=true
 * 
 * Также поддерживается новый формат, где идентификатор передан
 * в base64 URL-safe encoding (22 символа без паддинга).
 * В этом случае файл изображения может быть загружен на шаге file
 * во временную директорию, и его нужно скопировать оттуда.
 * 
 * Поиск во временной директории выполняется по нескольким шаблонам:
 *   - {uuid}_imageid.*  (старый формат имени файла)
 *   - {uuid}.*          (UUID как имя файла)
 *   - {base64}.*        (base64 строка как имя файла)
 */

class ImageDownloader
{
    private string $saveDir;
    private string $urlPrefix;
    private string $tempDir;

    /**
     * @param string $saveDir  Абсолютный путь к папке для сохранения (на сервере)
     * @param string $urlPrefix URL-префикс для доступа к изображениям (от корня сайта)
     * @param string $tempDir   Абсолютный путь к временной директории с загруженными файлами
     */
    public function __construct(string $saveDir, string $urlPrefix, string $tempDir = '')
    {
        $this->saveDir   = rtrim($saveDir, '/');
        $this->urlPrefix = rtrim($urlPrefix, '/');
        $this->tempDir   = $tempDir ? rtrim($tempDir, '/') : '';
    }

    /**
     * Декодировать base64 URL-safe в UUID (hex с дефисами).
     * 
     * МойСклад в новом формате передаёт идентификаторы изображений
     * в base64 URL-safe encoding (без паддинга '=').
     * Например: GpLMwswhir6eutHKtAfyt3 -> 6f3d1e5b-2553-4986-9524-4f79f01468cc
     *
     * @param string $base64 Base64 URL-safe строка (22 символа)
     * @return string|null UUID в формате xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx или null
     */
    private function base64ToUuid(string $base64): ?string
    {
        // Проверяем длину: base64 URL-safe UUID без паддинга = 22 символа
        if (strlen($base64) !== 22) {
            return null;
        }

        // Восстанавливаем паддинг
        $padded = $base64 . '==';

        // Заменяем URL-safe символы на стандартные base64
        $standard = strtr($padded, '-_', '+/');

        $decoded = @base64_decode($standard, true);
        if ($decoded === false || strlen($decoded) !== 16) {
            return null;
        }

        // Форматируем как UUID: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx
        $hex = bin2hex($decoded);
        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }

    /**
     * Поиск файла изображения во временной директории по UUID или base64.
     * 
     * МойСклад может загружать файлы изображений на шаге file с разными
     * именами. Ищем по нескольким шаблонам:
     *   1. {uuid}_imageid.*  — старый формат
     *   2. {uuid}.*          — UUID как имя файла
     *   3. {base64}.*        — base64 строка как имя файла (новый формат)
     *
     * @param string $uuid    UUID изображения
     * @param string $base64  Исходная base64 строка (для поиска по base64-имени)
     * @return string|null Абсолютный путь к файлу или null
     */
    private function findInTempDir(string $uuid, string $base64 = ''): ?string
    {
        if (empty($this->tempDir)) {
            return null;
        }

        // Шаблон 1: {uuid}_imageid.* (старый формат МойСклад)
        $pattern = $this->tempDir . '/' . $uuid . '_imageid.*';
        $files = glob($pattern);
        if (!empty($files)) {
            return $files[0];
        }

        // Шаблон 2: {uuid}.* (UUID как имя файла)
        $pattern = $this->tempDir . '/' . $uuid . '.*';
        $files = glob($pattern);
        if (!empty($files)) {
            return $files[0];
        }

        // Шаблон 3: {base64}.* (base64 строка как имя файла, новый формат)
        if (!empty($base64)) {
            $pattern = $this->tempDir . '/' . $base64 . '.*';
            $files = glob($pattern);
            if (!empty($files)) {
                return $files[0];
            }
        }

        return null;
    }

    /**
     * Скачать изображение по URL и сохранить локально.
     * 
     * Сначала пытается найти уже загруженный файл во временной директории.
     * Если не находит — пытается скачать через API МойСклад.
     * Сохраняет как {externalId}_{index}.{ext} для поддержки нескольких фото.
     * 
     * @param string $imageRef  Ссылка на изображение (идентификатор из МойСклад или URL)
     * @param string $externalId Внешний код товара (для имени файла)
     * @param int $index Индекс изображения (0 = первое, 1 = второе и т.д.)
     * @return array ['success' => bool, 'url' => string, 'error' => string]
     */
    public function download(string $imageRef, string $externalId, int $index = 0): array
    {
        // Формируем имя файла с учётом индекса
        $suffix = $index > 0 ? "_{$index}" : '';
        $filename = $externalId . $suffix . '.jpg';
        $filePath = $this->saveDir . '/' . $filename;

        // Если файл уже существует — возвращаем существующий URL
        if (file_exists($filePath)) {
            return [
                'success' => true,
                'url'     => $this->urlPrefix . '/' . $filename,
                'error'   => '',
            ];
        }

        // Пробуем найти UUID из разных форматов
        $uuid = null;
        $base64Input = '';

        // Вариант 1: Прямой UUID в имени файла (старый формат)
        // 872f00d0-d1c9-4360-89fa-43c1f59a778c_imageid.jpg
        if (preg_match('/([a-f0-9\\-]{36})_imageid\\./i', $imageRef, $m)) {
            $uuid = $m[1];
        }

        // Вариант 2: Base64 URL-safe encoded UUID (новый формат МойСклад)
        // GpLMwswhir6eutHKtAfyt3 (22 символа, без паддинга)
        if ($uuid === null && preg_match('/^[A-Za-z0-9\\-_]{22}$/', $imageRef)) {
            $base64Input = $imageRef;
            $decodedUuid = $this->base64ToUuid($imageRef);
            if ($decodedUuid !== null) {
                $uuid = $decodedUuid;
            }
        }

        // Если нашли UUID — ищем файл во временной директории
        if ($uuid !== null) {
            $tempFile = $this->findInTempDir($uuid, $base64Input);
            if ($tempFile !== null) {
                // Копируем из временной директории в целевую
                $ext = strtolower(pathinfo($tempFile, PATHINFO_EXTENSION));
                $targetFilename = $externalId . $suffix . '.' . $ext;
                $targetPath = $this->saveDir . '/' . $targetFilename;

                if (copy($tempFile, $targetPath)) {
                    return [
                        'success' => true,
                        'url'     => $this->urlPrefix . '/' . $targetFilename,
                        'error'   => '',
                    ];
                }

                return [
                    'success' => false,
                    'url'     => '',
                    'error'   => "Не удалось скопировать файл из временной директории: {$tempFile}",
                ];
            }

            // Файл не найден локально — пробуем скачать через API МойСклад
            $downloadUrl = "https://online.moysklad.ru/app/download/{$uuid}?miniature=true";
            $imageContent = $this->downloadUrl($downloadUrl, true);

            if ($imageContent !== null) {
                return $this->saveImageContent($imageContent, $externalId, $index);
            }
        }

        // Вариант 3: Прямая ссылка (полный URL)
        if (preg_match('#^https?://#i', $imageRef)) {
            $imageContent = $this->downloadUrl($imageRef);
            if ($imageContent !== null) {
                return $this->saveImageContent($imageContent, $externalId, $index);
            }
        }

        // Вариант 4: Пробуем как есть (если это относительный путь)
        $imageContent = $this->downloadUrl($imageRef);
        if ($imageContent !== null) {
            return $this->saveImageContent($imageContent, $externalId, $index);
        }

        return [
            'success' => false,
            'url'     => '',
            'error'   => "Не удалось скачать: {$imageRef}",
        ];
    }

    /**
     * Сохранить содержимое изображения в файл.
     * Публичный метод — может использоваться из MoyskladApiClient.
     *
     * @param string $imageContent Бинарные данные изображения
     * @param string $externalId Внешний код товара
     * @param int $index Индекс изображения
     * @return array
     */
    public function saveImageContent(string $imageContent, string $externalId, int $index = 0): array
    {
        // Проверяем, что это действительно изображение
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_buffer($finfo, $imageContent);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            return [
                'success' => false,
                'url'     => '',
                'error'   => "Файл не является изображением: {$mimeType}",
            ];
        }

        // Определяем расширение по MIME-типу
        $extMap = [
            'image/jpeg' => '.jpg',
            'image/png'  => '.png',
            'image/gif'  => '.gif',
            'image/webp' => '.webp',
        ];
        $ext = $extMap[$mimeType] ?? '.jpg';
        $suffix = $index > 0 ? "_{$index}" : '';
        $filename = $externalId . $suffix . $ext;
        $filePath = $this->saveDir . '/' . $filename;

        // Сохраняем
        $written = file_put_contents($filePath, $imageContent);
        if ($written === false) {
            return [
                'success' => false,
                'url'     => '',
                'error'   => "Не удалось сохранить файл: {$filePath}",
            ];
        }

        return [
            'success' => true,
            'url'     => $this->urlPrefix . '/' . $filename,
            'error'   => '',
        ];
    }

    /**
     * Скачать файл по URL
     */
    private function downloadUrl(string $url, bool $useMoyskladAuth = false): ?string
    {
        $opts = [
            'http' => [
                'timeout' => 30,
                'user_agent' => 'SourceCraft CommerceML Importer',
                'follow_location' => true,
                'max_redirects' => 5,
            ],
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ];

        // Для API МойСклад добавляем авторизацию
        if ($useMoyskladAuth) {
            $auth = base64_encode(CML_LOGIN . ':' . CML_PASSWORD);
            $opts['http']['header'] = "Authorization: Basic {$auth}\\r\\n";
        }

        $context = stream_context_create($opts);
        $result = @file_get_contents($url, false, $context);

        return $result !== false ? $result : null;
    }
}