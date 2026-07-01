<?php
/**
 * import_moysklad/MoyskladApiClient.php
 * 
 * Клиент для REST API МойСклад (JSON API 1.2).
 * Используется для загрузки изображений товаров, которые не были
 * переданы через CommerceML.
 * 
 * Документация:
 *   - Изображения товаров: https://dev.moysklad.ru/doc/api/remap/1.2/dictionaries/#suschnosti-towar-towary-izobrazheniq-towara
 *   - Получить изображения: GET https://api.moysklad.ru/api/remap/1.2/entity/product/{id}/images
 *   - Скачать файл: GET https://api.moysklad.ru/api/remap/1.2/download/{imageId}
 */

class MoyskladApiClient
{
    private string $apiUrl = 'https://api.moysklad.ru/api/remap/1.2';
    private string $token;

    public function __construct(string $token)
    {
        $this->token = $token;
    }

    /**
     * Выполнить GET-запрос к API МойСклад
     *
     * @param string $path Путь относительно базового URL (например, /entity/product/{id}/images)
     * @return array|null Ответ в виде массива или null при ошибке
     */
    private function apiGet(string $path): ?array
    {
        $url = $this->apiUrl . '/' . ltrim($path, '/');

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->token,
                'Accept: application/json',
                'Content-Type: application/json',
            ],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            return null;
        }

        $data = json_decode($response, true);
        if ($data === null) {
            return null;
        }

        return $data;
    }

    /**
     * Скачать бинарный файл изображения по URL из МойСклад
     *
     * @param string $downloadUrl URL для скачивания (из поля download или miniature)
     * @return string|null Бинарные данные или null при ошибке
     */
    public function downloadImageFile(string $downloadUrl): ?string
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL            => $downloadUrl,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->token,
            ],
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => false,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $httpCode !== 200) {
            return null;
        }

        return $response;
    }

    /**
     * Получить список изображений товара по его ID в МойСклад.
     *
     * @param string $moyskladId ID товара в МойСклад (UUID или base64)
     * @return array Массив изображений: [['id' => ..., 'miniature' => ..., 'download' => ...], ...]
     */
    public function getProductImages(string $moyskladId): array
    {
        // Экранируем ID для URL (может содержать /)
        $encodedId = rawurlencode($moyskladId);
        $data = $this->apiGet("/entity/product/{$encodedId}/images");

        if ($data === null || !isset($data['rows'])) {
            return [];
        }

        $images = [];
        foreach ($data['rows'] as $row) {
            $images[] = [
                'id'        => $row['id'] ?? '',
                'miniature' => $row['miniature'] ?? '',
                'download'  => $row['download'] ?? '',
                'filename'  => $row['filename'] ?? '',
            ];
        }

        return $images;
    }
}