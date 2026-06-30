-- ============================================================
-- SQL-схема для таблиц товаров в наличии (МойСклад / CommerceML)
-- ============================================================
-- Запустите этот SQL в вашей базе данных MySQL.
-- Таблицы создаются с такой же структурой, как основные,
-- но с добавлением поля external_id для синхронизации с МойСклад.
-- ============================================================

-- -----------------------------------------------------------
-- 1. Таблица категорий товаров в наличии
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories_instock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `external_id` varchar(255) NOT NULL COMMENT 'UUID из МойСклад',
  `name` varchar(255) NOT NULL,
  `parent_id` int(11) DEFAULT NULL COMMENT 'ID родительской категории (в этой же таблице)',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_external_id` (`external_id`),
  KEY `idx_parent_id` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------
-- 2. Таблица товаров в наличии
-- -----------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products_instock` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `external_id` varchar(255) NOT NULL COMMENT 'UUID из МойСклад',
  `title` varchar(500) NOT NULL,
  `article` varchar(255) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `dlina` varchar(50) DEFAULT NULL,
  `shirina` varchar(50) DEFAULT NULL,
  `vysota` varchar(50) DEFAULT NULL,
  `brand_name` varchar(255) DEFAULT NULL,
  `country_name` varchar(255) DEFAULT NULL,
  `art_full` varchar(255) DEFAULT NULL,
  `moroz` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `quantity` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Остаток на складе',
  `img_1` varchar(500) DEFAULT NULL,
  `img_2` varchar(500) DEFAULT NULL,
  `img_3` varchar(500) DEFAULT NULL,
  `img_4` varchar(500) DEFAULT NULL,
  `img_5` varchar(500) DEFAULT NULL,
  `img_6` varchar(500) DEFAULT NULL,
  `img_7` varchar(500) DEFAULT NULL,
  `img_8` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_external_id` (`external_id`),
  KEY `idx_category_id` (`category_id`),
  KEY `idx_article` (`article`),
  KEY `idx_title` (`title`(255))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;