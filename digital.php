<?php
session_start();
/**
 * digital.php — каталог цифровых товаров
 */
require_once __DIR__ . '/config/config.php';

$categoryId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;

// Получаем категории
$categories = [];
if (isset($pdo)) {
    $stmt = $pdo->query("SELECT id, parent_id, name FROM categories_digital ORDER BY sort_order ASC, name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Строим дерево
    $catTree = [];
    foreach ($categories as $c) {
        if (!$c['parent_id']) {
            $catTree[$c['id']] = $c;
            $catTree[$c['id']]['children'] = [];
        }
    }
    foreach ($categories as $c) {
        if ($c['parent_id'] && isset($catTree[$c['parent_id']])) {
            $catTree[$c['parent_id']]['children'][] = $c;
        }
    }
}
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Цифровые товары — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/catalog.css">
    <style>
        .digital-header {
            text-align: center;
            padding: 40px 20px 20px;
            max-width: 900px;
            margin: 0 auto;
        }
        .digital-header h1 {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            font-weight: 900;
            background: var(--gradient-sunset);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
        }
        .digital-header .subtitle {
            color: var(--text-secondary);
            font-size: 1.05rem;
            font-weight: 600;
        }

        /* Категории */
        .digital-categories {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: center;
            padding: 20px;
            max-width: 900px;
            margin: 0 auto;
        }
        .digital-categories a {
            padding: 10px 22px;
            border-radius: var(--radius-full);
            background: #fff;
            border: 2px solid #e0e0e0;
            color: var(--text-primary);
            font-weight: 700;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.25s ease;
        }
        .digital-categories a:hover {
            border-color: var(--color-orange);
            color: var(--color-orange);
            transform: translateY(-2px);
        }
        .digital-categories a.active {
            background: var(--gradient-sunset);
            border-color: transparent;
            color: #fff;
            box-shadow: 0 4px 15px rgba(255,107,53,0.3);
        }

        /* Сетка цифровых товаров */
        .digital-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        .digital-card {
            background: #fff;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            border: 2px solid transparent;
        }
        .digital-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
            border-color: var(--color-orange);
        }

        .digital-card-img {
            height: 180px;
            background: var(--gradient-ocean);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            position: relative;
        }
        .digital-card-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .digital-card-img .placeholder-icon {
            opacity: 0.3;
            filter: brightness(0) invert(1);
        }
        .digital-card-body {
            padding: 16px 20px 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .digital-card-body h3 {
            font-size: 1.05rem;
            font-weight: 800;
            margin-bottom: 8px;
            color: var(--text-primary);
            line-height: 1.3;
        }
        .digital-card-body .desc {
            font-size: 0.88rem;
            color: var(--text-secondary);
            margin-bottom: 12px;
            flex: 1;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .digital-card-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .digital-price {
            font-size: 1.4rem;
            font-weight: 900;
            color: var(--color-orange);
        }
        .digital-price .old {
            font-size: 0.95rem;
            color: #999;
            text-decoration: line-through;
            font-weight: 600;
            margin-right: 8px;
        }
        .digital-card-footer .btn-buy {
            padding: 10px 20px;
            background: var(--gradient-sunset);
            color: #fff;
            border: none;
            border-radius: var(--radius-full);
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.25s ease;
            font-family: inherit;
            white-space: nowrap;
        }
        .digital-card-footer .btn-buy:hover {
            transform: scale(1.05);
            box-shadow: 0 4px 15px rgba(255,107,53,0.3);
        }

        .digital-empty {
            text-align: center;
            padding: 60px 20px;
            color: var(--text-secondary);
        }
        .digital-empty .empty-icon {
            font-size: 4rem;
            margin-bottom: 16px;
        }
        .digital-empty p {
            font-size: 1.1rem;
            font-weight: 600;
        }

        @media (max-width: 600px) {
            .digital-grid {
                grid-template-columns: 1fr;
                padding: 12px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="page-content">
        <div class="digital-header">
            <h1>💻 Цифровые товары</h1>
            <p class="subtitle">Обучающие программы, пособия, шаблоны и многое другое</p>
        </div>

        <!-- Категории -->
        <?php if (!empty($catTree)): ?>
        <div class="digital-categories">
            <a href="digital.php" class="<?= !$categoryId ? 'active' : '' ?>">🏠 Все</a>
            <?php foreach ($catTree as $cat): ?>
                <a href="digital.php?cat=<?= $cat['id'] ?>" class="<?= $categoryId === (int)$cat['id'] ? 'active' : '' ?>">
                    <?= htmlspecialchars($cat['name']) ?>
                </a>
                <?php foreach ($cat['children'] as $child): ?>
                    <a href="digital.php?cat=<?= $child['id'] ?>" class="<?= $categoryId === (int)$child['id'] ? 'active' : '' ?>" style="margin-left:8px;font-size:0.85rem;">
                        ─ <?= htmlspecialchars($child['name']) ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Товары -->
        <?php if (isset($pdo)): 
            $where = "WHERE is_active = 1";
            $params = [];
            if ($categoryId > 0) {
                $where .= " AND (category_id = ? OR category_id IN (SELECT id FROM categories_digital WHERE parent_id = ?))";
                $params[] = $categoryId;
                $params[] = $categoryId;
            }
            
            $stmt = $pdo->prepare("SELECT * FROM products_digital $where ORDER BY sort_order ASC, id DESC");
            $stmt->execute($params);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        ?>
            <?php if (!empty($items)): ?>
            <div class="digital-grid">
                <?php foreach ($items as $item): ?>
                <div class="digital-card">
                    <div class="digital-card-img">
                        <?php if ($item['img']): ?>
                            <img src="<?= htmlspecialchars($item['img']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <div style="font-size:3.5rem;opacity:0.3;filter:brightness(0) invert(1);">💻</div>
                        <?php endif; ?>
                    </div>
                    <div class="digital-card-body">
                        <h3><?= htmlspecialchars($item['title']) ?></h3>
                        <?php if ($item['description']): ?>
                            <div class="desc"><?= nl2br(htmlspecialchars($item['description'])) ?></div>
                        <?php endif; ?>
                        <div class="digital-card-footer">
                            <div class="digital-price">
                                <?php if ($item['old_price'] > 0): ?>
                                    <span class="old"><?= number_format($item['old_price'], 0, '.', ' ') ?> ₽</span>
                                <?php endif; ?>
                                <?= number_format($item['price'], 0, '.', ' ') ?> ₽
                            </div>
                            <?php if ($item['file_url']): ?>
                                <a href="<?= htmlspecialchars($item['file_url']) ?>" class="btn-buy" target="_blank" rel="noopener">📥 Скачать</a>
                            <?php else: ?>
                                <button class="btn-buy" onclick="alert('Способ получения будет доступен скоро')">💳 Купить</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="digital-empty">
                <div class="empty-icon">💻</div>
                <p>В этой категории пока нет цифровых товаров</p>
            </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="digital-empty">
                <div class="empty-icon">⚠️</div>
                <p>База данных недоступна</p>
            </div>
        <?php endif; ?>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>