// Инициализируем классы
            $db = new InstockDatabase($pdo);
            $parser = new CmlParser($db);
            $downloader = new ImageDownloader(INSTOCK_IMG_DIR, INSTOCK_IMG_URL, CML_TEMP_DIR);