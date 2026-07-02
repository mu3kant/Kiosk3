<?php
session_start();
if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
if (!isset($_SESSION['favorites'])) $_SESSION['favorites'] = [];
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<title>Киоск — Город Детства</title>
<link rel="stylesheet" href="/css/style.css">
<link rel="stylesheet" href="/kiosk/style.css">
<link rel="manifest" href="/kiosk/manifest.json">
</head>
<body class="kiosk-body">
<div id="kiosk-app">
    <!-- ===== АНИМИРОВАННЫЙ ФОН ===== -->
    <div class="kiosk-bg" id="kioskBg" aria-hidden="true">
        <div class="kiosk-bg-shape shape-circle" style="top:8%;left:5%;width:80px;height:80px;animation-delay:0s;"></div>
        <div class="kiosk-bg-shape shape-triangle" style="top:15%;right:8%;animation-delay:0.5s;"></div>
        <div class="kiosk-bg-shape shape-star" style="bottom:20%;left:10%;animation-delay:1s;"></div>
        <div class="kiosk-bg-shape shape-circle" style="bottom:10%;right:15%;width:50px;height:50px;animation-delay:1.5s;"></div>
        <div class="kiosk-bg-shape shape-triangle" style="top:40%;left:3%;animation-delay:2s;"></div>
        <div class="kiosk-bg-shape shape-star" style="top:30%;right:5%;animation-delay:2.5s;"></div>
        <div class="kiosk-bg-shape shape-circle" style="top:60%;right:20%;width:35px;height:35px;animation-delay:3s;"></div>
        <div class="kiosk-bg-shape shape-triangle" style="bottom:35%;left:20%;animation-delay:3.5s;"></div>
        <div class="kiosk-bg-shape shape-star" style="bottom:5%;left:40%;animation-delay:4s;"></div>
        <div class="kiosk-bg-shape shape-circle" style="top:5%;left:45%;width:25px;height:25px;animation-delay:4.5s;"></div>
        <!-- Игрушки-эмодзи -->
        <div class="kiosk-bg-toy" style="top:12%;left:20%;font-size:2rem;animation-delay:0.2s;">🧸</div>
        <div class="kiosk-bg-toy" style="top:25%;right:25%;font-size:1.8rem;animation-delay:1.2s;">🎈</div>
        <div class="kiosk-bg-toy" style="bottom:30%;left:8%;font-size:2.2rem;animation-delay:2.2s;">🎠</div>
        <div class="kiosk-bg-toy" style="bottom:15%;right:10%;font-size:1.6rem;animation-delay:3.2s;">🎨</div>
        <div class="kiosk-bg-toy" style="top:50%;left:50%;font-size:2rem;animation-delay:4.2s;">🌈</div>
        <div class="kiosk-bg-toy" style="top:70%;left:35%;font-size:1.5rem;animation-delay:1.7s;">⭐</div>
        <div class="kiosk-bg-toy" style="top:10%;right:40%;font-size:1.4rem;animation-delay:3.7s;">🎪</div>
        <div class="kiosk-bg-toy" style="bottom:40%;right:5%;font-size:1.7rem;animation-delay:0.7s;">🎀</div>
    </div>

    <!-- ===== ВЕРХНЯЯ ПАНЕЛЬ ===== -->
    <header class="kiosk-header" id="kioskHeader">
        <div class="kiosk-header-row">
            <div class="kiosk-logo">
                <img src="/img/logo.png" alt="Город Детства" height="48">
                <span class="kiosk-logo-label">Киоск</span>
            </div>
            <div class="kiosk-header-center">
                <div class="kiosk-search-wrap">
                    <svg class="kiosk-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" class="kiosk-search-input" id="kioskSearch" placeholder="🔍 Поиск товаров во всех базах..." autocomplete="off">
                    <button class="kiosk-search-clear" id="kioskSearchClear" aria-label="Очистить"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>
                    <!-- Выпадающий список подсказок -->
                    <div class="kiosk-search-suggestions" id="kioskSearchSuggestions" style="display:none;"></div>
                </div>
            </div>
            <div class="kiosk-header-right">
                <button class="kiosk-theme-toggle" id="kioskThemeToggle" aria-label="Переключить тему" title="Переключить тему">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
                    </svg>
                </button>
                <button class="kiosk-cart-btn" id="kioskCartBtn" aria-label="Корзина">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <span class="kiosk-cart-badge" id="kioskCartBadge">0</span>
                    <span class="kiosk-cart-sum" id="kioskCartSum">0 ₽</span>
                </button>
                <button class="kiosk-layout-btn" id="kioskLayoutBtn" aria-label="Переключить ориентацию" title="Переключить ориентацию">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                </button>
            </div>
        </div>
    </header>

    <!-- ===== ОСНОВНОЙ КОНТЕНТ ===== -->
    <main class="kiosk-main" id="kioskMain">
        <!-- Главный экран -->
        <div class="kiosk-home" id="kioskHome">
            <div class="kiosk-home-title animate-slide-up">
                <h1>🧸 Добро пожаловать в <span class="title-orange">Город Детства</span></h1>
                <p>Выберите раздел для просмотра и заказа товаров</p>
            </div>
            <div class="kiosk-home-cards">
                <button class="kiosk-home-card card-preorder animate-scale-in" data-section="preorder" style="animation-delay:0.1s;">
                    <div class="kiosk-home-card-icon animate-float">📦</div>
                    <div class="kiosk-home-card-title">Товары для предзаказа</div>
                    <div class="kiosk-home-card-desc">Широкий ассортимент игрушек под заказ</div>
                </button>
                <button class="kiosk-home-card card-instock animate-scale-in" data-section="instock" style="animation-delay:0.2s;">
                    <div class="kiosk-home-card-icon animate-float" style="animation-delay:0.5s;">✅</div>
                    <div class="kiosk-home-card-title">Товары в наличии</div>
                    <div class="kiosk-home-card-desc">То, что уже есть на складе</div>
                </button>
                <button class="kiosk-home-card card-digital animate-scale-in" data-section="digital" style="animation-delay:0.3s;">
                    <div class="kiosk-home-card-icon animate-float" style="animation-delay:1s;">💻</div>
                    <div class="kiosk-home-card-title">Цифровые товары</div>
                    <div class="kiosk-home-card-desc">Электронные товары и услуги</div>
                </button>
            </div>
            <div class="kiosk-home-decor">
                <span class="decor-emoji animate-float" style="animation-delay:0.3s;">🎈</span>
                <span class="decor-emoji animate-float" style="animation-delay:1.3s;">🌟</span>
                <span class="decor-emoji animate-float" style="animation-delay:2.3s;">🎪</span>
            </div>
        </div>

        <!-- Экран каталога -->
        <div class="kiosk-catalog" id="kioskCatalog" style="display:none;">
            <div class="kiosk-catalog-top">
                <button class="kiosk-back-btn" id="kioskBackHome" aria-label="На главную">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                    На главную
                </button>
                <h2 class="kiosk-catalog-title" id="kioskCatalogTitle">Каталог</h2>
                <div class="kiosk-column-controls" id="kioskColumnControls">
                    <span class="kiosk-column-label">Колонки:</span>
                    <div class="kiosk-column-btns" id="kioskColumnBtns"></div>
                </div>
            </div>

            <!-- Фильтры и категории -->
            <div class="kiosk-catalog-filters" id="kioskFilters">
                <button class="kiosk-filter-btn" id="kioskCatBtn" aria-label="Категории">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="6" r="3"/><circle cx="18" cy="18" r="3"/></svg>
                    <span id="kioskCatName">Все категории</span>
                </button>
                <button class="kiosk-filter-btn" id="kioskFilterToggle" aria-label="Фильтры">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="4" y1="6" x2="20" y2="6"/><line x1="8" y1="12" x2="20" y2="12"/><line x1="12" y1="18" x2="20" y2="18"/><circle cx="6" cy="6" r="2" fill="currentColor"/><circle cx="10" cy="12" r="2" fill="currentColor"/><circle cx="14" cy="18" r="2" fill="currentColor"/></svg>
                    Фильтры
                </button>
                <select class="kiosk-sort-select" id="kioskSort">
                    <option value="newest">✨ Новинки</option>
                    <option value="title_asc">🔤 По названию (А-Я)</option>
                    <option value="price_asc">💰 Сначала дешёвые</option>
                    <option value="price_desc">💎 Сначала дорогие</option>
                </select>
            </div>

            <!-- Результаты поиска с разделением -->
            <div class="kiosk-search-results" id="kioskSearchResults" style="display:none;">
                <div class="kiosk-search-section" id="kioskSearchSection"></div>
                <div class="kiosk-search-other" id="kioskSearchOther"></div>
            </div>

            <!-- Сетка товаров -->
            <div class="kiosk-products" id="kioskProducts">
                <div class="kiosk-loading">🔍 Загрузка товаров...</div>
            </div>
        </div>

        <!-- Полноэкранная карточка товара -->
        <div class="kiosk-product-full" id="kioskProductFull" style="display:none;">
            <button class="kiosk-back-btn kiosk-full-back" id="kioskFullBack">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                Назад
            </button>
            <div class="kiosk-full-content" id="kioskFullContent"></div>
        </div>

        <!-- Корзина -->
        <div class="kiosk-cart-screen" id="kioskCartScreen" style="display:none;">
            <div class="kiosk-cart-top">
                <button class="kiosk-back-btn" id="kioskCartBack">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"/></svg>
                    Назад
                </button>
                <h2 class="kiosk-catalog-title">🛒 Корзина</h2>
            </div>
            <div class="kiosk-cart-items" id="kioskCartItems">
                <div class="kiosk-loading">🛒 Загрузка корзины...</div>
            </div>
            <div class="kiosk-cart-footer" id="kioskCartFooter" style="display:none;">
                <div class="kiosk-cart-total">
                    <span>Итого:</span>
                    <span class="kiosk-cart-total-sum" id="kioskCartTotalSum">0 ₽</span>
                </div>
                <button class="kiosk-checkout-btn" id="kioskCheckoutBtn">
                    📋 Сформировать заказ
                </button>
            </div>
        </div>

        <!-- Экран оформления заказа (телефон) -->
        <div class="kiosk-checkout-screen" id="kioskCheckoutScreen" style="display:none;">
            <div class="kiosk-checkout-box animate-scale-in">
                <h2 class="kiosk-checkout-title">📋 Оформление заказа</h2>
                <p class="kiosk-checkout-subtitle">Введите номер телефона для связи</p>
                <div class="kiosk-phone-input-wrap">
                    <input type="tel" class="kiosk-phone-input" id="kioskPhoneInput" placeholder="+7 (___) ___-__-__" maxlength="18" inputmode="numeric">
                </div>
                <div class="kiosk-numpad" id="kioskNumpad">
                    <button class="numpad-btn" data-num="1">1</button>
                    <button class="numpad-btn" data-num="2">2</button>
                    <button class="numpad-btn" data-num="3">3</button>
                    <button class="numpad-btn" data-num="4">4</button>
                    <button class="numpad-btn" data-num="5">5</button>
                    <button class="numpad-btn" data-num="6">6</button>
                    <button class="numpad-btn" data-num="7">7</button>
                    <button class="numpad-btn" data-num="8">8</button>
                    <button class="numpad-btn" data-num="9">9</button>
                    <button class="numpad-btn numpad-clear" data-num="clear">⌫</button>
                    <button class="numpad-btn" data-num="0">0</button>
                    <button class="numpad-btn numpad-ok" data-num="ok">✓</button>
                </div>
                <button class="kiosk-submit-order" id="kioskSubmitOrder" disabled>
                    ✅ Оформить заказ
                </button>
            </div>
        </div>

        <!-- Экран "Спасибо за заказ" -->
        <div class="kiosk-thanks-screen" id="kioskThanksScreen" style="display:none;">
            <div class="kiosk-thanks-box">
                <div class="kiosk-thanks-icon animate-bounce">🎉</div>
                <h2 class="kiosk-thanks-title">Спасибо за заказ!</h2>
                <p class="kiosk-thanks-order" id="kioskThanksOrder">№ GD-000000-0000</p>
                <p class="kiosk-thanks-text">Ваш заказ принят и передан в обработку.</p>
                <p class="kiosk-thanks-text">PDF-файл с заказом скачивается...</p>
                <div class="kiosk-thanks-confetti">🎊🎉✨🎈🌟</div>
                <button class="kiosk-thanks-btn" id="kioskThanksBtn">
                    🏠 На главный экран
                </button>
            </div>
        </div>
    </main>

    <!-- ===== ПАНЕЛЬ КАТЕГОРИЙ (слева) ===== -->
    <div class="kiosk-categories-panel" id="kioskCategoriesPanel">
        <div class="kiosk-panel-overlay" id="kioskPanelOverlay"></div>
        <aside class="kiosk-panel-sidebar">
            <div class="kiosk-panel-header">
                <h3>📂 Категории</h3>
                <button class="kiosk-panel-close" id="kioskPanelClose" aria-label="Закрыть">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="kiosk-panel-scroll" id="kioskCategoriesList"></div>
        </aside>
    </div>

    <!-- ===== ПАНЕЛЬ ФИЛЬТРОВ (справа) ===== -->
    <div class="kiosk-filters-panel" id="kioskFiltersPanel">
        <div class="kiosk-panel-overlay" id="kioskFiltersOverlay"></div>
        <aside class="kiosk-panel-sidebar kiosk-panel-right">
            <div class="kiosk-panel-header">
                <h3>🔧 Фильтры</h3>
                <button class="kiosk-panel-close" id="kioskFiltersClose" aria-label="Закрыть">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
            <div class="kiosk-panel-scroll" id="kioskFiltersContent"></div>
        </aside>
    </div>
</div>

<script src="/kiosk/app.js"></script>
</body>
</html>