<?php
/**
 * import_moysklad/ImageDownloader.php
 * 
 * Скачивает изображения товаров из МойСклад по URL
 * и сохраняет локально. В БД записывается URL-путь к файлу.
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
     * @param string $imageUrl  URL изображения (от МойСклад)
     * @param string $externalId Внешний код товара (для имени файла)
     * @return array ['success' => bool, 'url' => string, 'error' => string]
     */
    public function download(string $imageUrl, string $externalId): array
    {
        // Определяем расширение по URL
        $ext = $this->getExtension($imageUrl);
        if (empty($ext)) {
            $ext = '.jpg'; // по умолчанию
        }

        $filename = $externalId . $ext;
        $filePath = $this->saveDir . '/' . $filename;

        // Если файл уже существует — проверяем, не нужно ли обновить
        // (МойСклад может прислать ту же картинку повторно)
        if (file_exists($filePath)) {
            // Просто возвращаем существующий URL
            return [
                'success' => true,
                'url'     => $this->urlPrefix . '/' . $filename,
                'error'   => '',
            ];
        }

        // Скачиваем файл
        $context = stream_context_create([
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
        ]);

        $fileContent = @file_get_contents($imageUrl, false, $context);
        if ($fileContent === false) {
            return [
                'success' => false,
                'url'     => '',
                'error'   => "Не удалось скачать: {$imageUrl}",
            ];
        }

        // Проверяем, что это действительно изображение
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_buffer($finfo, $fileContent);
        finfo_close($finfo);

        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($mimeType, $allowedMimes)) {
            return [
                'success' => false,
                'url'     => '',
                'error'   => "Файл не является изображением: {$mimeType}",
            ];
        }

        // Сохраняем
        $written = file_put_contents($filePath, $fileContent);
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
     * Определить расширение файла по URL
     */
    private function getExtension(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if ($path === false || $path === null) {
            return '.jpg';
        }
        $ext = pathinfo($path, PATHINFO_EXTENSION);
        if (!empty($ext)) {
            return '.' . $ext;
        }
        return '.jpg';
    }
}