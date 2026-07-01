<?php
/**
 * import_moysklad/CmlParser.php
 * 
 * Парсер CommerceML (версии 2.0x) от МойСклад.
 * 
 * Разбирает XML с русскими тегами:
 *   - Каталог (товары + категории)
 *   - ПакетПредложений (цены + остатки)
 *   - Картинка (изображения)
 * 
 * МойСклад выгружает в два этапа:
 *   1. Файл с товарами (каталог + предложения)
 *   2. Файл с изображениями (или наоборот)
 * 
 * Поэтому обработчик должен уметь принимать несколько файлов
 * и накапливать данные.
 */

class CmlParser
{
    private InstockDatabase $db;
    private array $log = [];

    // Внешние коды товаров, которые были в текущем импорте
    private array $processedProductIds = [];
    private array $processedCategoryIds = [];

    public function __construct(InstockDatabase $db)
    {
        $this->db = $db;
    }

    /**
     * Удаляет пространства имён из XML, чтобы xpath работал с русскими тегами
     */
    private function stripNamespaces(string $xmlString): string
    {
        // Удаляем xmlns="..." и xmlns:префикс="..."
        return preg_replace('/\s+xmlns[^=]*=\s*["\'][^"\']*["\']/i', '', $xmlString);
    }

    /**
     * Разобрать XML-файл CommerceML
     * 
     * @param string $xmlString Содержимое XML-файла
     * @return array ['success' => bool, 'log' => [...], 'has_catalog' => bool, 'has_offers' => bool]
     */
    public function parse(string $xmlString): array
    {
        $this->log = [];
        $hasCatalog = false;
        $hasOffers = false;

        // Удаляем пространства имён, чтобы xpath работал с русскими тегами
        $xmlString = $this->stripNamespaces($xmlString);

        // Отключаем libxml errors, чтобы ловить ошибки парсинга
        libxml_use_internal_errors(true);

        $xml = simplexml_load_string($xmlString);
        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            $errorMsg = 'Ошибка парсинга XML: ';
            foreach ($errors as $e) {
                $errorMsg .= trim($e->message) . '; ';
            }
            $this->log[] = $errorMsg;
            return [
                'success' => false,
                'log' => $this->log,
                'has_catalog' => false,
                'has_offers' => false,
            ];
        }

        // Определяем, что внутри: Каталог или ПакетПредложений
        $catalog = null;
        $offersPackage = null;

        // Пробуем найти Каталог
        $catalogNodes = $xml->xpath('//Каталог');
        if (!empty($catalogNodes)) {
            $catalog = $catalogNodes[0];
            $hasCatalog = true;
        }

        // Пробуем найти ПакетПредложений
        $offersNodes = $xml->xpath('//ПакетПредложений');
        if (!empty($offersNodes)) {
            $offersPackage = $offersNodes[0];
            $hasOffers = true;
        }

        // Если не нашли ни того, ни другого — возможно, это классическая структура
        if (!$catalog && !$offersPackage) {
            // Проверяем, есть ли дочерние элементы КоммерческаяИнформация
            $ci = $xml->xpath('//КоммерческаяИнформация');
            if (!empty($ci)) {
                $ci = $ci[0];
                $catalogNodes = $ci->xpath('Каталог');
                if (!empty($catalogNodes)) {
                    $catalog = $catalogNodes[0];
                    $hasCatalog = true;
                }
                $offersNodes = $ci->xpath('ПакетПредложений');
                if (!empty($offersNodes)) {
                    $offersPackage = $offersNodes[0];
                    $hasOffers = true;
                }
            }
        }

        // Обрабатываем Каталог (группы + товары)
        if ($catalog) {
            $this->parseCatalog($catalog);
        }

        // Обрабатываем ПакетПредложений (цены + остатки)
        if ($offersPackage) {
            $this->parseOffersPackage($offersPackage);
        }

        return [
            'success' => true,
            'log' => $this->log,
            'has_catalog' => $hasCatalog,
            'has_offers' => $hasOffers,
        ];
    }

    /**
     * Получить список обработанных external_id товаров
     */
    public function getProcessedProductIds(): array
    {
        return $this->processedProductIds;
    }

    /**
     * Получить список обработанных external_id категорий
     */
    public function getProcessedCategoryIds(): array
    {
        return $this->processedCategoryIds;
    }

    // ============================================================
    // ПАРСИНГ КАТАЛОГА
    // ============================================================

    private function parseCatalog(SimpleXMLElement $catalog): void
    {
        // 1. Парсим группы (категории)
        $groups = $catalog->xpath('Группы/Группа');
        if (!empty($groups)) {
            $this->parseGroups($groups, null);
        }

        // 2. Парсим товары
        $products = $catalog->xpath('Товары/Товар');
        if (!empty($products)) {
            $this->parseProducts($products);
        }
    }

    /**
     * Рекурсивный парсинг групп (категорий)
     */
    private function parseGroups(array $groups, ?int $parentDbId): void
    {
        foreach ($groups as $group) {
            $externalId = (string)$group->Ид;
            $name = (string)$group->Наименование;

            if (empty($externalId) || empty($name)) {
                continue;
            }

            $catData = [
                'external_id' => $externalId,
                'name'        => $name,
                'parent_id'   => $parentDbId,
            ];
            $catDbId = $this->db->upsertCategory($catData);
            $this->processedCategoryIds[] = $externalId;
            $this->log[] = "Категория: {$name} (ID: {$catDbId})";

            // Рекурсивно обрабатываем подгруппы
            $childGroups = $group->xpath('Группы/Группа');
            if (!empty($childGroups)) {
                $this->parseGroups($childGroups, $catDbId);
            }
        }
    }

    /**
     * Парсинг товаров из секции Каталог
     */
    private function parseProducts(array $products): void
    {
        // Получаем маппинг external_id категорий -> наши ID
        $categoriesMap = $this->db->getAllCategoriesMap();

        foreach ($products as $product) {
            $externalId = (string)$product->Ид;
            if (empty($externalId)) {
                continue;
            }

            $name = (string)$product->Наименование;
            $article = (string)$product->Артикул;
            $description = (string)$product->Описание;

            // Определяем категорию
            $categoryId = null;
            $groupNodes = $product->xpath('Группы/Ид');
            if (!empty($groupNodes)) {
                $groupExtId = (string)$groupNodes[0];
                if (isset($categoriesMap[$groupExtId])) {
                    $categoryId = (int)$categoriesMap[$groupExtId]['id'];
                }
            }

            // Извлекаем реквизиты (габариты, бренд, страна и т.д.)
            $requisites = $this->parseRequisites($product);

            // Если артикул пустой, пробуем взять из реквизитов
            if (empty($article) && !empty($requisites['art_full'])) {
                $article = $requisites['art_full'];
            }

            $data = [
                'external_id' => $externalId,
                'title'       => $name,
                'article'     => $article,
                'description' => $description,
                'category_id' => $categoryId,
                'price'       => 0,
                'dlina'       => $requisites['dlina'] ?? null,
                'shirina'     => $requisites['shirina'] ?? null,
                'vysota'      => $requisites['vysota'] ?? null,
                'brand_name'  => $requisites['brand_name'] ?? '',
                'country_name'=> $requisites['country_name'] ?? '',
                'art_full'    => $requisites['art_full'] ?? $article,
                'moroz'       => $requisites['moroz'] ?? 0,
                'quantity'    => 0,
            ];

            $productDbId = $this->db->upsertProduct($data);
            $this->processedProductIds[] = $externalId;
            $this->log[] = "Товар: {$name} (арт. {$article}, ID: {$productDbId})";
        }
    }

    /**
     * Парсинг реквизитов товара (ЗначенияРеквизитов)
     */
    private function parseRequisites(SimpleXMLElement $product): array
    {
        $result = [
            'dlina'       => null,
            'shirina'     => null,
            'vysota'      => null,
            'brand_name'  => '',
            'country_name'=> '',
            'art_full'    => '',
            'moroz'       => 0,
        ];

        $reqNodes = $product->xpath('ЗначенияРеквизитов/ЗначениеРеквизита');
        if (empty($reqNodes)) {
            return $result;
        }

        foreach ($reqNodes as $req) {
            $reqName = mb_strtolower(trim((string)$req->Наименование));
            $reqValue = trim((string)$req->Значение);

            switch ($reqName) {
                case 'длина':
                case 'длина, мм':
                    $result['dlina'] = $reqValue;
                    break;
                case 'ширина':
                case 'ширина, мм':
                    $result['shirina'] = $reqValue;
                    break;
                case 'высота':
                case 'высота, мм':
                    $result['vysota'] = $reqValue;
                    break;
                case 'бренд':
                case 'производитель':
                    $result['brand_name'] = $reqValue;
                    break;
                case 'страна':
                case 'страна производства':
                    $result['country_name'] = $reqValue;
                    break;
                case 'артикул':
                case 'артикул полный':
                case 'полный артикул':
                    $result['art_full'] = $reqValue;
                    break;
                case 'морозостойкость':
                case 'мороз':
                    $result['moroz'] = (int)$reqValue;
                    break;
            }
        }

        return $result;
    }

    // ============================================================
    // ПАРСИНГ ПАКЕТА ПРЕДЛОЖЕНИЙ (цены + остатки)
    // ============================================================

    private function parseOffersPackage(SimpleXMLElement $offersPackage): void
    {
        $offers = $offersPackage->xpath('Предложения/Предложение');
        if (empty($offers)) {
            $this->log[] = 'Нет предложений (цен/остатков)';
            return;
        }

        foreach ($offers as $offer) {
            $externalId = (string)$offer->Ид;
            if (empty($externalId)) {
                continue;
            }

            // Получаем цену
            $price = 0;
            $prices = $offer->xpath('Цены/Цена');
            if (!empty($prices)) {
                $priceValue = (string)$prices[0]->ЦенаЗаЕдиницу;
                $price = (float)str_replace(',', '.', $priceValue);
            }

            // Получаем количество (остаток)
            $quantity = 0;
            $qtyStr = (string)$offer->Количество;
            if ($qtyStr !== '') {
                $quantity = (float)str_replace(',', '.', $qtyStr);
            }

            // Обновляем только цену и количество (не затрагивая другие поля)
            $updated = $this->db->updateProductPriceAndQuantity($externalId, $price, $quantity);
            if ($updated) {
                $this->log[] = "Предложение: {$externalId} — цена {$price} руб., остаток {$quantity}";
            } else {
                $this->log[] = "Предложение: {$externalId} — товар не найден в каталоге, пропускаем";
            }

            $this->processedProductIds[] = $externalId;
        }
    }

    // ============================================================
    // ПАРСИНГ КАРТИНОК
    // ============================================================

    /**
     * Разобрать XML и извлечь картинки для товаров.
     * МойСклад может прислать отдельный файл с картинками,
     * где у каждого товара указаны ссылки на изображения.
     * 
     * @param string $xmlString
     * @param ImageDownloader $downloader
     * @return array ['success' => bool, 'log' => [...]]
     */
    public function parseAndDownloadImages(string $xmlString, ImageDownloader $downloader): array
    {
        $this->log = [];

        // Удаляем пространства имён, чтобы xpath работал с русскими тегами
        $xmlString = $this->stripNamespaces($xmlString);

        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($xmlString);
        if ($xml === false) {
            $errors = libxml_get_errors();
            libxml_clear_errors();
            $errorMsg = 'Ошибка парсинга XML с картинками: ';
            foreach ($errors as $e) {
                $errorMsg .= trim($e->message) . '; ';
            }
            $this->log[] = $errorMsg;
            return ['success' => false, 'log' => $this->log];
        }

        // Ищем товары с картинками
        $products = $xml->xpath('//Товар');
        if (empty($products)) {
            $this->log[] = 'Нет товаров с картинками';
            return ['success' => true, 'log' => $this->log];
        }

        $downloaded = 0;
        foreach ($products as $product) {
            $externalId = (string)$product->Ид;
            if (empty($externalId)) {
                continue;
            }

            // Получаем ссылки на картинки
            $imageRefs = [];
            $images = $product->xpath('Картинка');
            foreach ($images as $img) {
                $ref = trim((string)$img);
                if (!empty($ref)) {
                    $imageRefs[] = $ref;
                }
            }

            if (empty($imageRefs)) {
                continue;
            }

            // Находим товар в БД
            $productData = $this->db->getProductByExternalIdFull($externalId);
            if (!$productData) {
                $this->log[] = "Картинка: товар {$externalId} не найден, пропускаем";
                continue;
            }

            // Скачиваем первую картинку
            $result = $downloader->download($imageRefs[0], $externalId);
            if ($result['success']) {
                $this->db->updateProductImage((int)$productData['id'], $result['url']);
                $this->log[] = "Картинка: {$externalId} -> {$result['url']}";
                $downloaded++;
            } else {
                $this->log[] = "Ошибка картинки {$externalId}: {$result['error']}";
            }
        }

        $this->log[] = "Загружено изображений: {$downloaded}";
        return ['success' => true, 'log' => $this->log];
    }
}