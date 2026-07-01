-- sql/migration.sql
-- Создание таблиц для заказов и обновление админ-панели

-- Таблица заказов
CREATE TABLE IF NOT EXISTS admin_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(20) NOT NULL UNIQUE COMMENT 'Номер заказа (формат: GD-YYYYMMDD-XXXX)',
    status ENUM('new', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'new' COMMENT 'Статус заказа',
    total_sum DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'Общая сумма',
    total_items INT NOT NULL DEFAULT 0 COMMENT 'Количество товаров',
    items_json LONGTEXT COMMENT 'Товары в формате JSON',
    customer_ip VARCHAR(45) DEFAULT NULL,
    customer_agent TEXT DEFAULT NULL,
    notes TEXT DEFAULT NULL COMMENT 'Примечание',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_order_number (order_number),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Добавляем колонку order_id в таблицу посещений для связи
-- (необязательно, но может пригодиться)
-- ALTER TABLE admin_visits ADD COLUMN IF NOT EXISTS order_id INT DEFAULT NULL;