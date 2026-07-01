<?php
// config/config_digital.php — конфиг для каталога "Цифровые товары"

if (!isset($pdo)) {
    require_once __DIR__ . '/config.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['favorites'])) $_SESSION['favorites'] = [];

define('DIGITAL_PRODUCTS_TABLE', 'products_digital');
define('DIGITAL_CATEGORIES_TABLE', 'categories_digital');

$currentCatId = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$page         = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit        = 20;
$offset       = ($page - 1) * $limit;

$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'sort_order';

// Загружаем категории
$stmtCats = $pdo->query("SELECT id, parent_id, name FROM " . DIGITAL_CATEGORIES_TABLE . " ORDER BY sort_order ASC, name");
$allCategories = $stmtCats->fetchAll(PDO::FETCH_ASSOC);

// Вспомогательные функции
function getCategoryById_digital(array $items, int $id): ?array
{
    foreach ($items as $item) {
        if ($item['id'] === $id) return $item;
    }
    return null;
}

function buildCategoryPath_digital(array $items, int $catId): array
{
    $path = [];
    $curId = $catId;
    while ($curId > 0) {
        $cat = getCategoryById_digital($items, $curId);
        if (!$cat) break;
        array_unshift($path, $cat);
        $curId = (int)($cat['parent_id'] ?? 0);
    }
    return $path;
}

function getChildCategoryIds_digital(array $items, int $parentId, array &$result = []): array
{
    foreach ($items as $item) {
        if ((int)($item['parent_id'] ?? 0) === $parentId) {
            $result[] = $item['id'];
            getChildCategoryIds_digital($items, $item['id'], $result);
        }
    }
    return $result;
}

// Логика текущей страницы
$currentCatRow = getCategoryById_digital($allCategories, $currentCatId);
$currentCatName = $currentCatRow ? $currentCatRow['name'] : 'Все товары';

$categoryPath = $currentCatId > 0 ? buildCategoryPath_digital($allCategories, $currentCatId) : [];

$targetCategoryIds = [];
if ($currentCatId > 0) {
    $targetCategoryIds[] = $currentCatId;
    getChildCategoryIds_digital($allCategories, $currentCatId, $targetCategoryIds);
} else {
    foreach ($allCategories as $c) {
        $targetCategoryIds[] = $c['id'];
    }
}
$targetCategoryIds = array_unique($targetCategoryIds);

// Сортировка
switch ($sort) {
    case 'price_asc':
        $orderSQL = 'ORDER BY price ASC';
        break;
    case 'price_desc':
        $orderSQL = 'ORDER BY price DESC';
        break;
    case 'title_asc':
        $orderSQL = 'ORDER BY title ASC';
        break;
    case 'sort_order':
    default:
        $orderSQL = 'ORDER BY sort_order ASC, id DESC';
        break;
}

// Подсчёт товаров
$totalProducts = 0;
if (!empty($targetCategoryIds)) {
    $placeholders = implode(',', array_fill(0, count($targetCategoryIds), '?'));
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM " . DIGITAL_PRODUCTS_TABLE . " WHERE is_active = 1 AND category_id IN ($placeholders)");
    $countStmt->execute($targetCategoryIds);
    $totalProducts = (int)$countStmt->fetchColumn();
}

if ($totalProducts === 0) {
    $page = 1;
    $totalPages = 1;
} else {
    $totalPages = max(1, ceil($totalProducts / $limit));
}

// Выборка товаров
$products = [];
if ($totalProducts > 0 && !empty($targetCategoryIds)) {
    $placeholders = implode(',', array_fill(0, count($targetCategoryIds), '?'));
    $sql = "SELECT 
                id, title, description, price, old_price,
                file_url, img, is_active, sort_order, category_id
            FROM " . DIGITAL_PRODUCTS_TABLE . " 
            WHERE is_active = 1 AND category_id IN ($placeholders)
            $orderSQL
            LIMIT ? OFFSET ?";
    $prodStmt = $pdo->prepare($sql);
    $params = array_merge($targetCategoryIds, [$limit, $offset]);
    $prodStmt->execute($params);
    $products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Обработка данных товаров
foreach ($products as &$p) {
    $p['mainImage'] = $p['img'] ?? '';
    $p['allImages'] = $p['img'] ? [$p['img']] : [];
    $p['is_favorite'] = in_array((int)$p['id'], $_SESSION['favorites'] ?? []);
}
unset($p);