/* =========================================
   KIOSK/APP.JS — SPA-приложение для планшетного киоска
   ========================================= */

(function() {
    'use strict';

    // ===== СОСТОЯНИЕ =====
    const state = {
        currentSection: 'home', // home, catalog, product, cart, checkout, thanks
        currentSource: 'products',
        currentCatId: 0,
        currentCatName: 'Все категории',
        searchQuery: '',
        sort: 'newest',
        minPrice: 0,
        maxPrice: 0,
        brand: '',
        country: '',
        page: 1,
        columns: 3,
        isVertical: false,
        products: [],
        totalPages: 1,
        cartItems: [],
        cartTotalCount: 0,
        cartTotalSum: 0,
        currentProduct: null,
        phoneDigits: '',
        orderNumber: '',
    };

    // ===== DOM-ССЫЛКИ =====
    const $ = (id) => document.getElementById(id);
    const $$ = (sel) => document.querySelectorAll(sel);
    const qs = (sel, ctx) => (ctx || document).querySelector(sel);

    const dom = {};

    function initDom() {
        dom.home = $('kioskHome');
        dom.catalog = $('kioskCatalog');
        dom.productFull = $('kioskProductFull');
        dom.cartScreen = $('kioskCartScreen');
        dom.checkoutScreen = $('kioskCheckoutScreen');
        dom.thanksScreen = $('kioskThanksScreen');
        dom.catalogTitle = $('kioskCatalogTitle');
        dom.products = $('kioskProducts');
        dom.fullContent = $('kioskFullContent');
        dom.cartItems = $('kioskCartItems');
        dom.cartFooter = $('kioskCartFooter');
        dom.cartTotalSum = $('kioskCartTotalSum');
        dom.cartBadge = $('kioskCartBadge');
        dom.cartSum = $('kioskCartSum');
        dom.searchInput = $('kioskSearch');
        dom.searchClear = $('kioskSearchClear');
        dom.catName = $('kioskCatName');
        dom.catBtn = $('kioskCatBtn');
        dom.filterToggle = $('kioskFilterToggle');
        dom.sortSelect = $('kioskSort');
        dom.columnBtns = $('kioskColumnBtns');
        dom.categoriesPanel = $('kioskCategoriesPanel');
        dom.categoriesList = $('kioskCategoriesList');
        dom.panelOverlay = $('kioskPanelOverlay');
        dom.panelClose = $('kioskPanelClose');
        dom.filtersPanel = $('kioskFiltersPanel');
        dom.filtersContent = $('kioskFiltersContent');
        dom.filtersOverlay = $('kioskFiltersOverlay');
        dom.filtersClose = $('kioskFiltersClose');
        dom.phoneInput = $('kioskPhoneInput');
        dom.numpad = $('kioskNumpad');
        dom.submitOrder = $('kioskSubmitOrder');
        dom.thanksOrder = $('kioskThanksOrder');
        dom.thanksBtn = $('kioskThanksBtn');
        dom.body = document.body;
        dom.layoutBtn = $('kioskLayoutBtn');
    }

    // ===== НАВИГАЦИЯ =====
    function showScreen(screen) {
        [dom.home, dom.catalog, dom.productFull, dom.cartScreen, dom.checkoutScreen, dom.thanksScreen].forEach(el => {
            if (el) el.style.display = 'none';
        });
        if (screen) screen.style.display = '';
    }

    function goHome() {
        state.currentSection = 'home';
        state.searchQuery = '';
        dom.searchInput.value = '';
        dom.searchClear.classList.remove('is-visible');
        showScreen(dom.home);
    }

    function goToCatalog(source, catName) {
        state.currentSection = 'catalog';
        state.currentSource = source;
        state.currentCatId = 0;
        state.currentCatName = catName || 'Все категории';
        state.page = 1;
        state.minPrice = 0;
        state.maxPrice = 0;
        state.brand = '';
        state.country = '';
        dom.catName.textContent = state.currentCatName;
        dom.catalogTitle.textContent = catName || 'Каталог';
        showScreen(dom.catalog);
        loadProducts();
        loadCategories();
        updateColumnControls();
    }

    function goToProduct(productId) {
        state.currentSection = 'product';
        showScreen(dom.productFull);
        dom.fullContent.innerHTML = '<div class="kiosk-loading">Загрузка...</div>';
        
        fetch(`/kiosk/api.php?action=get_product&product_id=${productId}&source=${state.currentSource}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    state.currentProduct = data.product;
                    renderProductFull(data.product);
                } else {
                    dom.fullContent.innerHTML = '<p style="text-align:center;padding:40px;color:#999;">Товар не найден</p>';
                }
            })
            .catch(() => {
                dom.fullContent.innerHTML = '<p style="text-align:center;padding:40px;color:#999;">Ошибка загрузки</p>';
            });
    }

    function goToCart() {
        state.currentSection = 'cart';
        showScreen(dom.cartScreen);
        loadCart();
    }

    function goToCheckout() {
        state.currentSection = 'checkout';
        state.phoneDigits = '';
        dom.phoneInput.value = '';
        dom.submitOrder.disabled = true;
        showScreen(dom.checkoutScreen);
    }

    function goToThanks(orderNumber) {
        state.currentSection = 'thanks';
        state.orderNumber = orderNumber;
        dom.thanksOrder.textContent = '№ ' + orderNumber;
        showScreen(dom.thanksScreen);
    }

    // ===== ЗАГРУЗКА ТОВАРОВ =====
    function loadProducts() {
        dom.products.innerHTML = '<div class="kiosk-loading">🔍 Загрузка товаров...</div>';

        const params = new URLSearchParams({
            action: 'get_products',
            source: state.currentSource,
            page: state.page,
            limit: 50,
            sort: state.sort,
        });

        if (state.currentCatId > 0) params.set('cat', state.currentCatId);
        if (state.searchQuery) params.set('search', state.searchQuery);
        if (state.minPrice > 0) params.set('min_price', state.minPrice);
        if (state.maxPrice > 0) params.set('max_price', state.maxPrice);
        if (state.brand) params.set('brand', state.brand);
        if (state.country) params.set('country', state.country);

        fetch(`/kiosk/api.php?${params}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    state.products = data.products;
                    state.totalPages = data.totalPages;
                    renderProducts(data.products);
                } else {
                    dom.products.innerHTML = '<p style="text-align:center;padding:40px;color:#999;">Ошибка загрузки товаров</p>';
                }
            })
            .catch(() => {
                dom.products.innerHTML = '<p style="text-align:center;padding:40px;color:#999;">Ошибка соединения</p>';
            });
    }

    function renderProducts(products) {
        if (!products || products.length === 0) {
            dom.products.innerHTML = '<p style="text-align:center;padding:60px 20px;color:#999;font-weight:700;font-size:1.2rem;">😕 Товары не найдены</p>';
            return;
        }

        const cols = state.isVertical ? Math.min(state.columns, 3) : state.columns;
        let html = `<div class="kiosk-products-grid" style="grid-template-columns: repeat(${cols}, 1fr);">`;

        products.forEach(p => {
            const img = p.image 
                ? `<img src="${escapeHtml(p.image)}" alt="${escapeHtml(p.title)}" class="kiosk-card-img" loading="lazy">`
                : `<div class="kiosk-card-noimg">📷 Нет фото</div>`;
            
            html += `
                <div class="kiosk-product-card" data-id="${p.id}">
                    <div class="kiosk-card-img-wrap" data-action="open" data-id="${p.id}">
                        ${img}
                    </div>
                    <div class="kiosk-card-body">
                        <div class="kiosk-card-title" data-action="open" data-id="${p.id}">${escapeHtml(p.title)}</div>
                        ${p.article ? `<div class="kiosk-card-article">Арт: ${escapeHtml(p.article)}</div>` : ''}
                        <div class="kiosk-card-price">${p.price_formatted || numberFormat(p.price) + ' ₽'}</div>
                        <button class="kiosk-card-btn" data-action="cart" data-id="${p.id}" data-source="${state.currentSource}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                            В корзину
                        </button>
                    </div>
                </div>
            `;
        });

        html += '</div>';

        // Пагинация
        if (state.totalPages > 1) {
            html += '<div style="display:flex;justify-content:center;gap:8px;padding:16px 0;">';
            for (let i = 1; i <= state.totalPages; i++) {
                const active = i === state.page ? ' style="background:var(--brand-orange);color:#fff;border-color:var(--brand-orange);"' : '';
                html += `<button class="kiosk-column-btn" data-action="page" data-page="${i}"${active}>${i}</button>`;
            }
            html += '</div>';
        }

        dom.products.innerHTML = html;
    }

    // ===== ПОЛНОЭКРАННЫЙ ТОВАР =====
    function renderProductFull(p) {
        let thumbsHtml = '';
        if (p.images && p.images.length > 0) {
            p.images.forEach((img, i) => {
                thumbsHtml += `<div class="kiosk-full-thumb ${i === 0 ? 'active' : ''}" data-index="${i}">
                    <img src="${escapeHtml(img)}" alt="">
                </div>`;
            });
        }

        const mainImg = p.images && p.images[0] 
            ? `<img src="${escapeHtml(p.images[0])}" alt="${escapeHtml(p.title)}">`
            : '<div style="font-size:3rem;color:#ccc;">📷</div>';

        const metaParts = [];
        if (p.brand_name) metaParts.push(`🏷️ ${escapeHtml(p.brand_name)}`);
        if (p.country_name) metaParts.push(`🌍 ${escapeHtml(p.country_name)}`);
        if (p.article) metaParts.push(`📄 Арт: ${escapeHtml(p.article)}`);
        if (p.dlina || p.shirina || p.vysota) {
            const dims = [p.dlina, p.shirina, p.vysota].filter(Boolean).join('×');
            if (dims) metaParts.push(`📏 ${dims}`);
        }

        dom.fullContent.innerHTML = `
            <div class="kiosk-full-layout">
                <div class="kiosk-full-gallery">
                    <div class="kiosk-full-main-img" id="kioskFullMainImg">${mainImg}</div>
                    ${thumbsHtml ? `<div class="kiosk-full-thumbs">${thumbsHtml}</div>` : ''}
                </div>
                <div class="kiosk-full-info">
                    <h1 class="kiosk-full-title">${escapeHtml(p.title)}</h1>
                    ${metaParts.length > 0 ? `<div class="kiosk-full-meta">${metaParts.join('')}</div>` : ''}
                    <div class="kiosk-full-price">${p.price_formatted || numberFormat(p.price) + ' ₽'}</div>
                    ${p.description ? `<div class="kiosk-full-desc">${escapeHtml(p.description)}</div>` : ''}
                    <button class="kiosk-full-add-btn" data-action="cart" data-id="${p.id}" data-source="${state.currentSource}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        Добавить в корзину
                    </button>
                </div>
            </div>
        `;

        // Переключение миниатюр
        dom.fullContent.querySelectorAll('.kiosk-full-thumb').forEach(el => {
            el.addEventListener('click', function() {
                const idx = parseInt(this.dataset.index);
                dom.fullContent.querySelectorAll('.kiosk-full-thumb').forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const mainImgEl = dom.fullContent.querySelector('#kioskFullMainImg');
                if (mainImgEl && p.images && p.images[idx]) {
                    mainImgEl.innerHTML = `<img src="${escapeHtml(p.images[idx])}" alt="${escapeHtml(p.title)}">`;
                }
            });
        });
    }

    // ===== КОРЗИНА =====
    function loadCart() {
        dom.cartItems.innerHTML = '<div class="kiosk-loading">🛒 Загрузка корзины...</div>';
        dom.cartFooter.style.display = 'none';

        fetch('/kiosk/api.php?action=get_cart')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    state.cartItems = data.items || [];
                    state.cartTotalCount = data.totalCount || 0;
                    state.cartTotalSum = data.totalSum || 0;
                    renderCart(data);
                    updateCartBadge();
                }
            })
            .catch(() => {
                dom.cartItems.innerHTML = '<div class="kiosk-cart-empty">Ошибка загрузки корзины</div>';
            });
    }

    function renderCart(data) {
        const items = data.items || [];
        if (items.length === 0) {
            dom.cartItems.innerHTML = '<div class="kiosk-cart-empty">🛒 Корзина пуста</div>';
            dom.cartFooter.style.display = 'none';
            return;
        }

        let html = '';
        items.forEach(item => {
            const img = item.image 
                ? `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}">`
                : '<div style="display:flex;align-items:center;justify-content:center;height:100%;color:#ccc;">📷</div>';

            html += `
                <div class="kiosk-cart-item" data-cartkey="${item.cartKey}">
                    <div class="kiosk-cart-item-img">${img}</div>
                    <div class="kiosk-cart-item-info">
                        <div class="kiosk-cart-item-title">${escapeHtml(item.title)}</div>
                        ${item.article ? `<div class="kiosk-cart-item-article">Арт: ${escapeHtml(item.article)}</div>` : ''}
                        <div class="kiosk-cart-item-price">${item.price_formatted || numberFormat(item.price) + ' ₽'}</div>
                    </div>
                    <div class="kiosk-cart-item-qty">
                        <button class="kiosk-cart-qty-btn" data-action="qty-minus" data-id="${item.id}" data-source="${item.source}">−</button>
                        <span class="kiosk-cart-qty-value">${item.qty}</span>
                        <button class="kiosk-cart-qty-btn" data-action="qty-plus" data-id="${item.id}" data-source="${item.source}">+</button>
                    </div>
                    <div class="kiosk-cart-item-sum">${item.sum_formatted || numberFormat(item.sum) + ' ₽'}</div>
                    <button class="kiosk-cart-item-remove" data-action="cart-remove" data-id="${item.id}" data-source="${item.source}" aria-label="Удалить">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                </div>
            `;
        });

        dom.cartItems.innerHTML = html;
        dom.cartTotalSum.textContent = data.totalSumFormatted || numberFormat(data.totalSum) + ' ₽';
        dom.cartFooter.style.display = 'flex';
    }

    function updateCartBadge() {
        const count = state.cartTotalCount;
        dom.cartBadge.textContent = count;
        dom.cartSum.textContent = numberFormat(state.cartTotalSum) + ' ₽';
    }

    function addToCart(productId, source) {
        const formData = new FormData();
        formData.append('action', 'add_to_cart');
        formData.append('product_id', productId);
        formData.append('source', source);

        fetch('/kiosk/api.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                state.cartTotalCount = data.totalItems;
                // Пересчитываем сумму
                fetch('/kiosk/api.php?action=get_cart')
                    .then(r => r.json())
                    .then(cartData => {
                        if (cartData.success) {
                            state.cartTotalSum = cartData.totalSum || 0;
                            state.cartTotalCount = cartData.totalCount || 0;
                            updateCartBadge();
                            // Обновляем кнопки
                            document.querySelectorAll(`.kiosk-card-btn[data-id="${productId}"], .kiosk-full-add-btn[data-id="${productId}"]`).forEach(btn => {
                                btn.classList.add('in-cart');
                                btn.innerHTML = '✅ В корзине';
                            });
                        }
                    });
            }
        })
        .catch(() => {});
    }

    function updateCartQty(productId, source, newQty) {
        const formData = new FormData();
        formData.append('action', 'update_cart_qty');
        formData.append('product_id', productId);
        formData.append('source', source);
        formData.append('qty', newQty);

        fetch('/kiosk/api.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                loadCart();
            }
        })
        .catch(() => {});
    }

    function removeFromCart(productId, source) {
        const formData = new FormData();
        formData.append('action', 'remove_from_cart');
        formData.append('product_id', productId);
        formData.append('source', source);

        fetch('/kiosk/api.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                loadCart();
            }
        })
        .catch(() => {});
    }

    // ===== КАТЕГОРИИ =====
    function loadCategories() {
        fetch(`/kiosk/api.php?action=get_categories&source=${state.currentSource}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    renderCategories(data.categories);
                }
            })
            .catch(() => {});
    }

    function renderCategories(categories) {
        if (!categories || categories.length === 0) {
            dom.categoriesList.innerHTML = '<p style="color:#999;padding:16px;">Нет категорий</p>';
            return;
        }

        let html = `<div class="kiosk-cat-item ${state.currentCatId === 0 ? 'active' : ''}" data-cat-id="0">📂 Все категории</div>`;

        // Только верхнеуровневые
        const topCats = categories.filter(c => !c.parent_id || parseInt(c.parent_id) === 0);
        
        topCats.forEach(cat => {
            const catId = parseInt(cat.id);
            const isActive = state.currentCatId === catId;
            const children = categories.filter(c => parseInt(c.parent_id) === catId);
            
            html += `<div class="kiosk-cat-item ${isActive ? 'active' : ''}" data-cat-id="${catId}">📁 ${escapeHtml(cat.name)}</div>`;
            
            children.forEach(child => {
                const childId = parseInt(child.id);
                const isChildActive = state.currentCatId === childId;
                html += `<div class="kiosk-cat-item kiosk-cat-item-sub ${isChildActive ? 'active' : ''}" data-cat-id="${childId}">📄 ${escapeHtml(child.name)}</div>`;
            });
        });

        dom.categoriesList.innerHTML = html;
    }

    // ===== ФИЛЬТРЫ =====
    function loadFilters() {
        const params = new URLSearchParams({ action: 'get_filters', source: state.currentSource });
        if (state.currentCatId > 0) params.set('cat', state.currentCatId);

        fetch(`/kiosk/api.php?${params}`)
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    renderFilters(data);
                }
            })
            .catch(() => {});
    }

    function renderFilters(data) {
        let html = '<form id="kioskFilterForm">';

        // Цена
        html += `
            <div class="kiosk-filter-section">
                <div class="kiosk-filter-section-title">💰 Цена</div>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="number" class="kiosk-phone-input" style="font-size:1rem;padding:10px;text-align:center;" name="min_price" placeholder="${data.minPrice}" value="${state.minPrice || ''}" min="0" style="flex:1;">
                    <span style="font-weight:800;">—</span>
                    <input type="number" class="kiosk-phone-input" style="font-size:1rem;padding:10px;text-align:center;" name="max_price" placeholder="${data.maxPrice}" value="${state.maxPrice || ''}" min="0" style="flex:1;">
                </div>
            </div>
        `;

        // Бренды
        if (data.brands && data.brands.length > 0) {
            html += `<div class="kiosk-filter-section"><div class="kiosk-filter-section-title">🏷️ Бренд</div>`;
            html += `<label class="kiosk-filter-option"><input type="radio" name="brand" value="" ${!state.brand ? 'checked' : ''}><span>Все бренды</span></label>`;
            data.brands.forEach(b => {
                html += `<label class="kiosk-filter-option"><input type="radio" name="brand" value="${escapeHtml(b)}" ${state.brand === b ? 'checked' : ''}><span>${escapeHtml(b)}</span></label>`;
            });
            html += `</div>`;
        }

        // Страны
        if (data.countries && data.countries.length > 0) {
            html += `<div class="kiosk-filter-section"><div class="kiosk-filter-section-title">🌍 Страна</div>`;
            html += `<label class="kiosk-filter-option"><input type="radio" name="country" value="" ${!state.country ? 'checked' : ''}><span>Все страны</span></label>`;
            data.countries.forEach(c => {
                html += `<label class="kiosk-filter-option"><input type="radio" name="country" value="${escapeHtml(c)}" ${state.country === c ? 'checked' : ''}><span>${escapeHtml(c)}</span></label>`;
            });
            html += `</div>`;
        }

        html += `
            <button type="submit" class="kiosk-filter-apply">✅ Применить</button>
            <div class="kiosk-filter-reset" id="kioskFilterReset">🔄 Сбросить фильтры</div>
        </form>`;

        dom.filtersContent.innerHTML = html;

        // Обработчик формы
        const form = dom.filtersContent.querySelector('#kioskFilterForm');
        if (form) {
            form.addEventListener('submit', function(e) {
                e.preventDefault();
                const fd = new FormData(this);
                state.minPrice = parseFloat(fd.get('min_price')) || 0;
                state.maxPrice = parseFloat(fd.get('max_price')) || 0;
                state.brand = fd.get('brand') || '';
                state.country = fd.get('country') || '';
                state.page = 1;
                closeFiltersPanel();
                loadProducts();
            });
        }

        const resetBtn = dom.filtersContent.querySelector('#kioskFilterReset');
        if (resetBtn) {
            resetBtn.addEventListener('click', function() {
                state.minPrice = 0;
                state.maxPrice = 0;
                state.brand = '';
                state.country = '';
                state.page = 1;
                closeFiltersPanel();
                loadProducts();
            });
        }
    }

    // ===== УПРАВЛЕНИЕ КОЛОНКАМИ =====
    function updateColumnControls() {
        const cols = state.isVertical ? [2, 3] : [3, 4, 5];
        let html = '';
        cols.forEach(c => {
            const active = state.columns === c ? ' active' : '';
            html += `<button class="kiosk-column-btn${active}" data-cols="${c}">${c}</button>`;
        });
        dom.columnBtns.innerHTML = html;
    }

    // ===== ПАНЕЛИ =====
    function openCategoriesPanel() {
        dom.categoriesPanel.classList.add('is-open');
        loadCategories();
    }

    function closeCategoriesPanel() {
        dom.categoriesPanel.classList.remove('is-open');
    }

    function openFiltersPanel() {
        dom.filtersPanel.classList.add('is-open');
        loadFilters();
    }

    function closeFiltersPanel() {
        dom.filtersPanel.classList.remove('is-open');
    }

    // ===== ТЕЛЕФОН И NUMPAD =====
    function formatPhone(digits) {
        // digits только цифры
        let d = digits.replace(/\D/g, '');
        let result = '+7';
        if (d.length > 1) result += ' (' + d.substring(1, 4);
        if (d.length >= 5) result += ') ' + d.substring(4, 7);
        if (d.length >= 8) result += '-' + d.substring(7, 9);
        if (d.length >= 10) result += '-' + d.substring(9, 11);
        return result;
    }

    function updatePhoneDisplay() {
        dom.phoneInput.value = formatPhone(state.phoneDigits);
        dom.submitOrder.disabled = state.phoneDigits.replace(/\D/g, '').length < 11;
    }

    // ===== ОФОРМЛЕНИЕ ЗАКАЗА =====
    function placeOrder() {
        const phone = state.phoneDigits.replace(/\D/g, '');
        if (phone.length < 11) return;

        dom.submitOrder.disabled = true;
        dom.submitOrder.textContent = '⏳ Оформляем...';

        const formData = new FormData();
        formData.append('action', 'place_order');
        formData.append('phone', phone);

        fetch('/kiosk/api.php', {
            method: 'POST',
            body: formData
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                state.cartTotalCount = 0;
                state.cartTotalSum = 0;
                updateCartBadge();
                goToThanks(data.orderNumber);
                
                // Скачиваем PDF
                if (data.pdfUrl) {
                    const link = document.createElement('a');
                    link.href = data.pdfUrl;
                    link.target = '_blank';
                    link.click();
                }
            } else {
                alert(data.message || 'Ошибка оформления заказа');
                dom.submitOrder.disabled = false;
                dom.submitOrder.textContent = '✅ Оформить заказ';
            }
        })
        .catch(() => {
            alert('Ошибка соединения');
            dom.submitOrder.disabled = false;
            dom.submitOrder.textContent = '✅ Оформить заказ';
        });
    }

    // ===== ОБРАБОТЧИКИ СОБЫТИЙ =====
    function setupEventListeners() {
        // Главный экран — выбор раздела
        document.querySelectorAll('.kiosk-home-card').forEach(card => {
            card.addEventListener('click', function() {
                const section = this.dataset.section;
                const names = {
                    preorder: '📦 Товары для предзаказа',
                    instock: '✅ Товары в наличии',
                    digital: '💻 Цифровые товары'
                };
                const sources = {
                    preorder: 'products',
                    instock: 'products_instock',
                    digital: 'products_digital'
                };
                goToCatalog(sources[section], names[section]);
            });
        });

        // Кнопка "На главную" в каталоге
        dom.catalog.querySelector('.kiosk-back-btn')?.addEventListener('click', goHome);

        // Кнопка "Назад" в полном просмотре
        dom.productFull.querySelector('.kiosk-full-back')?.addEventListener('click', function() {
            showScreen(dom.catalog);
            state.currentSection = 'catalog';
        });

        // Кнопка "Назад" в корзине
        dom.cartScreen.querySelector('.kiosk-back-btn')?.addEventListener('click', function() {
            if (state.currentSection === 'cart') {
                showScreen(dom.catalog);
                state.currentSection = 'catalog';
            }
        });

        // Кнопка корзины в шапке
        dom.cartBtn = $('kioskCartBtn');
        if (dom.cartBtn) {
            dom.cartBtn.addEventListener('click', goToCart);
        }

        // Переключение ориентации
        dom.layoutBtn.addEventListener('click', function() {
            state.isVertical = !state.isVertical;
            dom.body.classList.toggle('is-vertical', state.isVertical);
            // Сбрасываем колонки
            state.columns = state.isVertical ? 2 : 3;
            updateColumnControls();
            if (state.currentSection === 'catalog') {
                renderProducts(state.products);
            }
        });

        // Поиск
        dom.searchInput.addEventListener('input', function() {
            const val = this.value.trim();
            dom.searchClear.classList.toggle('is-visible', val.length > 0);
        });

        dom.searchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                state.searchQuery = this.value.trim();
                state.page = 1;
                if (state.currentSection === 'home') {
                    goToCatalog('products', '🔍 Результаты поиска');
                } else if (state.currentSection === 'catalog') {
                    loadProducts();
                }
            }
        });

        dom.searchClear.addEventListener('click', function() {
            dom.searchInput.value = '';
            dom.searchClear.classList.remove('is-visible');
            state.searchQuery = '';
            if (state.currentSection === 'catalog') {
                state.page = 1;
                loadProducts();
            }
        });

        // Категории
        dom.catBtn.addEventListener('click', openCategoriesPanel);
        dom.panelOverlay.addEventListener('click', closeCategoriesPanel);
        dom.panelClose.addEventListener('click', closeCategoriesPanel);

        // Фильтры
        dom.filterToggle.addEventListener('click', openFiltersPanel);
        dom.filtersOverlay.addEventListener('click', closeFiltersPanel);
        dom.filtersClose.addEventListener('click', closeFiltersPanel);

        // Сортировка
        dom.sortSelect.addEventListener('change', function() {
            state.sort = this.value;
            state.page = 1;
            loadProducts();
        });

        // Делегирование событий на клики
        document.addEventListener('click', function(e) {
            const target = e.target.closest('[data-action]');
            if (!target) return;

            const action = target.dataset.action;
            const id = target.dataset.id;
            const source = target.dataset.source;

            switch (action) {
                case 'open':
                    if (id) goToProduct(parseInt(id));
                    break;
                case 'cart':
                    if (id && source) {
                        addToCart(parseInt(id), source);
                    }
                    break;
                case 'page':
                    state.page = parseInt(target.dataset.page);
                    loadProducts();
                    break;
                case 'qty-minus':
                case 'qty-plus':
                    if (id && source) {
                        const item = state.cartItems.find(i => i.id == id && i.source === source);
                        if (item) {
                            const newQty = action === 'qty-plus' ? item.qty + 1 : item.qty - 1;
                            if (newQty <= 0) {
                                removeFromCart(parseInt(id), source);
                            } else {
                                updateCartQty(parseInt(id), source, newQty);
                            }
                        }
                    }
                    break;
                case 'cart-remove':
                    if (id && source) {
                        removeFromCart(parseInt(id), source);
                    }
                    break;
            }
        });

        // Клик по карточке товара (открытие)
        document.addEventListener('click', function(e) {
            const card = e.target.closest('.kiosk-product-card');
            if (!card) return;
            if (e.target.closest('[data-action]')) return; // Не перехватываем клики по кнопкам
            const id = card.dataset.id;
            if (id) goToProduct(parseInt(id));
        });

        // Выбор категории
        dom.categoriesList.addEventListener('click', function(e) {
            const item = e.target.closest('.kiosk-cat-item');
            if (!item) return;
            const catId = parseInt(item.dataset.catId);
            state.currentCatId = catId;
            state.currentCatName = item.textContent.trim().replace(/^[^\s]+\s/, '');
            state.page = 1;
            dom.catName.textContent = state.currentCatName;
            closeCategoriesPanel();
            loadProducts();
            loadFilters();
        });

        // Кнопка оформления заказа
        dom.checkoutBtn = $('kioskCheckoutBtn');
        if (dom.checkoutBtn) {
            dom.checkoutBtn.addEventListener('click', goToCheckout);
        }

        // Numpad
        dom.numpad.addEventListener('click', function(e) {
            const btn = e.target.closest('.numpad-btn');
            if (!btn) return;
            const num = btn.dataset.num;

            if (num === 'clear') {
                state.phoneDigits = state.phoneDigits.slice(0, -1);
            } else if (num === 'ok') {
                // Подтверждение — переносим фокус на кнопку оформить
                if (!dom.submitOrder.disabled) {
                    placeOrder();
                }
                return;
            } else {
                // Добавляем цифру, максимум 11 цифр (+7 и 10 цифр номера)
                const digits = state.phoneDigits.replace(/\D/g, '');
                if (digits.length < 11) {
                    state.phoneDigits += num;
                }
            }
            updatePhoneDisplay();
        });

        // Кнопка оформить заказ
        dom.submitOrder.addEventListener('click', placeOrder);

        // Кнопка "На главный экран" после заказа
        dom.thanksBtn.addEventListener('click', function() {
            goHome();
        });

        // Управление колонками (делегирование)
        dom.columnBtns.addEventListener('click', function(e) {
            const btn = e.target.closest('.kiosk-column-btn');
            if (!btn) return;
            state.columns = parseInt(btn.dataset.cols);
            dom.columnBtns.querySelectorAll('.kiosk-column-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            renderProducts(state.products);
        });
    }

    // ===== УТИЛИТЫ =====
    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function numberFormat(num) {
        return Math.round(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }

    // ===== ИНИЦИАЛИЗАЦИЯ =====
    function init() {
        initDom();
        setupEventListeners();
        updateCartBadge();
        
        // Загружаем корзину для обновления бейджа
        fetch('/kiosk/api.php?action=get_cart')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    state.cartTotalCount = data.totalCount || 0;
                    state.cartTotalSum = data.totalSum || 0;
                    updateCartBadge();
                }
            })
            .catch(() => {});
    }

    document.addEventListener('DOMContentLoaded', init);
})();