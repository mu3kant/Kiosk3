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

        // ============================================================
        // ПРОХОД 1: Парсинг каталога и предложений (товары в БД)
        // ============================================================
        foreach ($files as $filePath) {
            $xmlContent = file_get_contents($filePath);
            if ($xmlContent === false || empty(trim($xmlContent))) {
                continue;
            }

            $filename = basename($filePath);
            file_put_contents(CML_TEMP_DIR . '/import.log', "  -> Обработка каталога: {$filename}\n", FILE_APPEND);

            $result = $parser->parse($xmlContent);

            if ($result['success']) {
                if ($result['has_catalog'] || $result['has_offers']) {
                    $hasCatalogData = true;
                    $totalProcessed += count($parser->getProcessedProductIds());
                    foreach ($result['log'] as $logLine) {
                        file_put_contents(CML_TEMP_DIR . '/import.log', "    {$logLine}\n", FILE_APPEND);
                    }
                }
            } else {
                foreach ($result['log'] as $logLine) {
                    file_put_contents(CML_TEMP_DIR . '/import.log', "    ОШИБКА: {$logLine}\n", FILE_APPEND);
                }
            }
        }

        // ============================================================
        // ПРОХОД 2: Скачивание картинок (товары уже в БД)
        // ============================================================
        foreach ($files as $filePath) {
            $xmlContent = file_get_contents($filePath);
            if ($xmlContent === false || empty(trim($xmlContent))) {
                continue;
            }

            $filename = basename($filePath);
            file_put_contents(CML_TEMP_DIR . '/import.log', "  -> Обработка картинок: {$filename}\n", FILE_APPEND);

            $imageResult = $parser->parseAndDownloadImages($xmlContent, $downloader);
            if ($imageResult['success']) {
                foreach ($imageResult['log'] as $logLine) {
                    file_put_contents(CML_TEMP_DIR . '/import.log', "    {$logLine}\n", FILE_APPEND);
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