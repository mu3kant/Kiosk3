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
 */

class ImageDownloader
{
    private string $saveDir;
    private string $urlPrefix;

    /**
     * @param string $saveDir  Абсолютный путь к папке для сохранения (на сервере)
     * @param string $urlPrefix URL-префикс для доступа к изображениям (от корня сайта)
     */
    public function __construct(string $saveDir, string $urlPrefix)
    {
        $this->saveDir   = rtrim($saveDir, '/');
        $this->urlPrefix = rtrim($urlPrefix, '/');
    }

    /**
     * Скачать изображение по URL и сохранить локально.
     * 
     * @param string $imageRef  Ссылка на изображение (идентификатор из МойСклад или URL)
     * @param string $externalId Внешний код товара (для имени файла)
     * @return array ['success' => bool, 'url' => string, 'error' => string]
     */
    public function download(string $imageRef, string $externalId): array
    {
        $filename = $externalId . '.jpg';
        $filePath = $this->saveDir . '/' . $filename;

        // Если файл уже существует — возвращаем существующий URL
        if (file_exists($filePath)) {
            return [
                'success' => true,
                'url'     => $this->urlPrefix . '/' . $filename,
                'error'   => '',
            ];
        }

        // Пробуем получить изображение
        $imageContent = null;

        // Вариант 1: Идентификатор МойСклад (UUID_imageid.jpg или UUID_imageid.jpeg)
        // Формат: 872f00d0-d1c9-4360-89fa-43c1f59a778c_imageid.jpg
        if (preg_match('/([a-f0-9\-]{36})_imageid\./i', $imageRef, $m)) {
            $uuid = $m[1];
            $downloadUrl = "https://online.moysklad.ru/app/download/{$uuid}?miniature=true";
            $imageContent = $this->downloadUrl($downloadUrl, true);
        }

        // Вариант 2: Прямая ссылка (полный URL)
        if ($imageContent === null && preg_match('#^https?://#i', $imageRef)) {
            $imageContent = $this->downloadUrl($imageRef);
        }

        // Вариант 3: Пробуем как есть (если это относительный путь)
        if ($imageContent === null) {
            $imageContent = $this->downloadUrl($imageRef);
        }

        if ($imageContent === null) {
            return [
                'success' => false,
                'url'     => '',
                'error'   => "Не удалось скачать: {$imageRef}",
            ];
        }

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
        $filename = $externalId . $ext;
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
            $opts['http']['header'] = "Authorization: Basic {$auth}\r\n";
        }

        $context = stream_context_create($opts);
        $result = @file_get_contents($url, false, $context);

        return $result !== false ? $result : null;
    }
}