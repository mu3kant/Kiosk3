// js/cart-popup.js — логика попапа корзины

document.addEventListener('DOMContentLoaded', () => {
    const popup = document.getElementById('cartPopup');
    if (!popup) return;

    const overlay = document.getElementById('cartOverlay');
    const closeBtn = document.getElementById('cartCloseBtn');
    const cartItems = document.getElementById('cartItems');
    const cartFooter = document.getElementById('cartFooter');
    const cartTotalPrice = document.getElementById('cartTotalPrice');

    // =========================================
    // 1. ОТКРЫТИЕ / ЗАКРЫТИЕ ПОПАПА
    // =========================================

    function openCart() {
        popup.classList.add('active');
        document.body.style.overflow = 'hidden';
        loadCartItems(); // Загружаем товары при открытии
    }

    function closeCart() {
        popup.classList.remove('active');
        setTimeout(() => {
            document.body.style.overflow = '';
        }, 300);
    }

    // Открытие по клику на любую ссылку/кнопку корзины
    document.addEventListener('click', (e) => {
        const cartTrigger = e.target.closest('[data-cart-toggle]');
        if (cartTrigger) {
            e.preventDefault();
            openCart();
            return;
        }

        // Также открываем по клику на .hp-nav-icon-btn[href="/cart"] и .hp-nav-mob-item[href="/cart"]
        const cartLink = e.target.closest('a[href="/cart"]');
        if (cartLink && !e.target.closest('.cart-count-badge')) {
            e.preventDefault();
            openCart();
            return;
        }
    });

    if (overlay) overlay.addEventListener('click', closeCart);
    if (closeBtn) closeBtn.addEventListener('click', closeCart);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && popup.classList.contains('active')) {
            closeCart();
        }
    });

    // =========================================
    // 2. ЗАГРУЗКА ТОВАРОВ КОРЗИНЫ
    // =========================================

    async function loadCartItems() {
        try {
            const response = await fetch('/php/cart-favorite-handler.php?action=get_cart');
            const data = await response.json();

            if (!data.success) {
                showEmptyCart();
                return;
            }

            if (!data.items || data.items.length === 0) {
                showEmptyCart();
                return;
            }

            renderCartItems(data.items, data.totalSum, data.totalCount);
        } catch (err) {
            console.error('Ошибка загрузки корзины:', err);
            showEmptyCart();
        }
    }

    function showEmptyCart() {
        cartItems.innerHTML = `
            <div class="cart-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <div class="cart-empty-text">Корзина пуста</div>
                <div style="font-size: 0.9rem;">Добавьте товары из каталога</div>
            </div>
        `;
        cartFooter.style.display = 'none';
        if (typeof window.updateCartCount === 'function') {
            window.updateCartCount(0);
        }
    }

    function renderCartItems(items, totalSum, totalCount) {
        let html = '';
        items.forEach(item => {
            const imageHtml = item.image
                ? `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" loading="lazy">`
                : '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#f5f5f5;color:#ccc;font-size:12px;">Нет фото</div>';

            html += `
                <div class="cart-item" data-product-id="${item.id}">
                    <button type="button" class="cart-item-remove" data-action="remove" data-product-id="${item.id}" aria-label="Удалить">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <polyline points="3 6 5 6 21 6"></polyline>
                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        </svg>
                    </button>

                    <div class="cart-item-img">${imageHtml}</div>

                    <div class="cart-item-info">
                        <h4 class="cart-item-title">${escapeHtml(item.title)}</h4>
                        ${item.article ? `<div class="cart-item-sku">Арт: ${escapeHtml(item.article)}</div>` : ''}

                        <div class="cart-item-bottom">
                            <span class="cart-item-price">${formatPrice(item.price)} ₽</span>

                            <div class="cart-qty-control">
                                <button type="button" class="cart-qty-btn" data-action="decrease" data-product-id="${item.id}" ${item.qty <= 1 ? 'disabled' : ''}>−</button>
                                <span class="cart-qty-value">${item.qty}</span>
                                <button type="button" class="cart-qty-btn" data-action="increase" data-product-id="${item.id}">+</button>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        });

        cartItems.innerHTML = html;
        cartFooter.style.display = 'block';
        cartTotalPrice.textContent = formatPrice(totalSum) + ' ₽';

        // Обновляем счётчик в шапке
        if (typeof window.updateCartCount === 'function') {
            window.updateCartCount(totalCount);
        }
    }

    // =========================================
    // 3. ОБРАБОТКА КЛИКОВ ВНУТРИ КОРЗИНЫ
    // =========================================

    cartItems.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        const productId = parseInt(btn.dataset.productId, 10);
        if (!productId) return;

        if (action === 'remove') {
            await removeFromCart(productId);
        } else if (action === 'increase') {
            await updateQty(productId, 1, 'increase');
        } else if (action === 'decrease') {
            await updateQty(productId, -1, 'decrease');
        }
    });

    async function removeFromCart(productId) {
        try {
            const response = await fetch('/php/cart-favorite-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=remove_from_cart&product_id=${productId}`
            });
            const data = await response.json();
            if (data.success) {
                // Анимированно удаляем элемент
                const item = cartItems.querySelector(`.cart-item[data-product-id="${productId}"]`);
                if (item) {
                    item.style.transition = 'all 0.3s ease';
                    item.style.opacity = '0';
                    item.style.transform = 'translateX(50px)';
                    setTimeout(() => loadCartItems(), 300);
                } else {
                    loadCartItems();
                }
            }
        } catch (err) {
            console.error('Ошибка удаления:', err);
        }
    }

    async function updateQty(productId, delta, action) {
        const item = cartItems.querySelector(`.cart-item[data-product-id="${productId}"]`);
        if (!item) return;

        const qtyEl = item.querySelector('.cart-qty-value');
        let currentQty = parseInt(qtyEl.textContent, 10);
        let newQty = action === 'increase' ? currentQty + 1 : currentQty - 1;
        newQty = Math.max(0, newQty);

        if (newQty === 0) {
            await removeFromCart(productId);
            return;
        }

        try {
            const response = await fetch('/php/cart-favorite-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=update_cart_qty&product_id=${productId}&qty=${newQty}`
            });
            const data = await response.json();
            if (data.success) {
                // Обновляем UI без полной перезагрузки
                qtyEl.textContent = newQty;

                // Обновляем кнопку "−"
                const decreaseBtn = item.querySelector('[data-action="decrease"]');
                if (decreaseBtn) {
                    decreaseBtn.disabled = newQty <= 1;
                }

                // Обновляем итоговую сумму — перезагружаем данные
                loadCartItems();
            }
        } catch (err) {
            console.error('Ошибка обновления количества:', err);
        }
    }

    // =========================================
    // 4. ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
    // =========================================

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function formatPrice(price) {
        return new Intl.NumberFormat('ru-RU').format(price);
    }

    // =========================================
    // 5. ПЕРЕХВАТ КНОПОК "В КОРЗИНУ" ДЛЯ ОБНОВЛЕНИЯ ПОПАПА
    // =========================================

    // После добавления товара в корзину — обновляем счётчик
    document.addEventListener('cart-updated', () => {
        if (popup.classList.contains('active')) {
            loadCartItems();
        }
    });

    // Также слушаем клики по кнопкам .btn-cart, .list-btn-cart, .btn-cart-large
    // чтобы обновить корзину, если она открыта
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.btn-cart, .list-btn-cart, .btn-cart-large');
        if (!btn) return;

        // Ждём немного, чтобы запрос завершился
        setTimeout(() => {
            if (popup.classList.contains('active')) {
                loadCartItems();
            }
            // Обновляем счётчик в любом случае
            fetch('/php/cart-favorite-handler.php?action=get_cart_count')
                .then(res => res.json())
                .then(data => {
                    if (typeof window.updateCartCount === 'function') {
                        window.updateCartCount(data.count || 0);
                    }
                })
                .catch(() => {});
        }, 200);
    });
});