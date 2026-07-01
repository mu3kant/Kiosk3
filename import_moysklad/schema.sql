-- ============================================================
-- Полный SQL-код для создания таблиц товаров в наличии
-- ============================================================
-- Запустите этот SQL в phpMyAdmin, Adminer или через консоль MySQL.
-- Таблицы создаются с полной совместимостью с существующим кодом
-- (config_instock.php, inc/instock_inc.php) + поле external_id
-- для синхронизации с МойСклад.
-- ============================================================

-- -----------------------------------------------------------
-- 1. ТАБЛИЦА КАТЕГОРИЙ ТОВАРОВ В НАЛИЧИИ
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories_instock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `external_id` varchar(255) NOT NULL COMMENT 'UUID из МойСклад',
  `parent_id` int(11) DEFAULT NULL COMMENT 'ID родительской категории (из этой же таблицы)',
  `name` varchar(255) NOT NULL,
  `import_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_external_id` (`external_id`),
  KEY `idx_parent_id` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 2. ТАБЛИЦА ТОВАРОВ В НАЛИЧИИ
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products_instock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `external_id` varchar(255) NOT NULL COMMENT 'UUID из МойСклад',
  `art` varchar(255) DEFAULT NULL,
  `title` varchar(500) NOT NULL,
  `article` varchar(255) DEFAULT NULL,
  `art_full` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `zakup` decimal(10,2) NOT NULL DEFAULT 0.00,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Остаток на складе (из МойСклад)',
  `count` int(11) NOT NULL DEFAULT 0,
  `category_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `dlina` varchar(50) DEFAULT NULL,
  `shirina` varchar(50) DEFAULT NULL,
  `vysota` varchar(50) DEFAULT NULL,
  `volume` decimal(10,2) NOT NULL DEFAULT 0.00,
  `brand_name` varchar(255) DEFAULT NULL,
  `country_name` varchar(255) DEFAULT NULL,
  `moroz` int(11) DEFAULT 0,
  `inbox` int(11) NOT NULL DEFAULT 0,
  `cancel` int(11) NOT NULL DEFAULT 0,
  `kratno` int(11) NOT NULL DEFAULT 0,
  `shtrih` varchar(255) DEFAULT NULL,
  `material` varchar(255) DEFAULT NULL COMMENT 'Материал',
  `age` varchar(255) DEFAULT NULL COMMENT 'Возраст',
  `img_1` varchar(500) DEFAULT NULL,
  `img_2` varchar(500) DEFAULT NULL,
  `img_3` varchar(500) DEFAULT NULL,
  `img_4` varchar(500) DEFAULT NULL,
  `img_5` varchar(500) DEFAULT NULL,
  `img_6` varchar(500) DEFAULT NULL,
  `img_7` varchar(500) DEFAULT NULL,
  `img_8` varchar(500) DEFAULT NULL,
  `import_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_external_id` (`external_id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_article` (`article`),
  KEY `idx_art` (`art`),
  KEY `idx_title` (`title`(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;