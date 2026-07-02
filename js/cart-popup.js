// js/cart-popup.js — логика попапа корзины с группировкой по источникам

document.addEventListener('DOMContentLoaded', () => {
    const popup = document.getElementById('cartPopup');
    const overlay = document.getElementById('cartOverlay');
    const closeBtn = document.getElementById('cartCloseBtn');
    const cartItems = document.getElementById('cartItems');
    const cartFooter = document.getElementById('cartFooter');
    const cartTotalPrice = document.getElementById('cartTotalPrice');
    const checkoutBtn = document.getElementById('cartCheckoutBtn');
    const phoneInput = document.getElementById('cartPhoneInput');

    if (!popup) return;

    // =========================================
    // МАСКА ТЕЛЕФОНА +7 (xxx) xxx-xx-xx
    // =========================================
    let phoneDigits = '';

    function formatPhone(digits) {
        let d = digits.replace(/\D/g, '');
        let result = '+7';
        if (d.length > 1) result += ' (' + d.substring(1, 4);
        if (d.length >= 5) result += ') ' + d.substring(4, 7);
        if (d.length >= 8) result += '-' + d.substring(7, 9);
        if (d.length >= 10) result += '-' + d.substring(9, 11);
        return result;
    }

    function updatePhoneUI() {
        if (phoneInput) {
            phoneInput.value = formatPhone(phoneDigits);
            const isValid = phoneDigits.replace(/\D/g, '').length >= 11;
            if (checkoutBtn) {
                checkoutBtn.disabled = !isValid;
                checkoutBtn.style.opacity = isValid ? '1' : '0.5';
                checkoutBtn.style.cursor = isValid ? 'pointer' : 'not-allowed';
            }
        }
    }

    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            const cursor = this.selectionStart;
            const prevLen = this.value.length;
            
            let raw = this.value.replace(/\D/g, '');
            // Если начинается не с 7, добавляем 7
            if (raw.length > 0 && raw[0] !== '7') {
                raw = '7' + raw;
            }
            // Ограничиваем 11 цифрами (7 + 10)
            phoneDigits = raw.substring(0, 11);
            
            updatePhoneUI();
            
            // Восстанавливаем позицию курсора
            const newLen = this.value.length;
            const diff = newLen - prevLen;
            setTimeout(() => {
                this.setSelectionRange(cursor + diff, cursor + diff);
            }, 0);
        });

        phoneInput.addEventListener('keydown', function(e) {
            // Разрешаем только цифры, Backspace, Delete, навигация
            if (e.key === 'Backspace' || e.key === 'Delete' || e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Tab' || e.key === 'Home' || e.key === 'End') {
                return;
            }
            if (!/^\d$/.test(e.key)) {
                e.preventDefault();
            }
        });

        phoneInput.addEventListener('focus', function() {
            if (!phoneDigits) {
                phoneDigits = '7';
                updatePhoneUI();
            }
            this.setSelectionRange(this.value.length, this.value.length);
        });
    }

    // =========================================
    // ОТКРЫТИЕ / ЗАКРЫТИЕ
    // =========================================
    function openCart() {
        popup.classList.add('active');
        document.body.style.overflow = 'hidden';
        loadCartItems();
    }

    function closeCart() {
        popup.classList.remove('active');
        document.body.style.overflow = '';
    }

    // Открытие по клику на триггер
    document.addEventListener('click', (e) => {
        const cartTrigger = e.target.closest('[data-cart-toggle]');
        if (cartTrigger) {
            e.preventDefault();
            openCart();
        }

        // Ссылка /cart
        const cartLink = e.target.closest('a[href="/cart"]');
        if (cartLink && !e.target.closest('.cart-count-badge')) {
            e.preventDefault();
            openCart();
        }
    });

    if (overlay) overlay.addEventListener('click', closeCart);
    if (closeBtn) closeBtn.addEventListener('click', closeCart);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && popup.classList.contains('active')) closeCart();
    });

    // =========================================
    // ЗАГРУЗКА ТОВАРОВ
    // =========================================
    async function loadCartItems() {
        try {
            const response = await fetch('/php/cart-favorite-handler.php?action=get_cart');
            if (!response.ok) { showEmptyCart(); return; }

            const data = await response.json();
            if (!data.success) { showEmptyCart(); return; }

            // Используем groups для группировки, если есть
            if (data.groups && data.groups.length > 0) {
                renderCartGroups(data.groups, data.totalSum, data.totalCount);
            } else if (data.items && data.items.length > 0) {
                // Обратная совместимость — плоский список
                renderCartItems(data.items, data.totalSum, data.totalCount);
            } else {
                showEmptyCart();
            }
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
            </div>`;
        cartFooter.style.display = 'none';
        if (typeof window.updateCartCount === 'function') window.updateCartCount(0);
    }

    // =========================================
    // ОТОБРАЖЕНИЕ С ГРУППИРОВКОЙ
    // =========================================
    function renderCartGroups(groups, totalSum, totalCount) {
        let html = '';

        groups.forEach(group => {
            // Заголовок группы
            html += `<div class="cart-group-header" style="padding:12px 16px 6px;font-weight:800;font-size:14px;color:#2c3e50;border-bottom:1px solid #f0f0f0;background:#fafafa;">${escapeHtml(group.label)}</div>`;

            group.items.forEach(item => {
                const imageHtml = item.image
                    ? `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" loading="lazy">`
                    : `<div style="width:50px;height:50px;background:#f0f0f0;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">📦</div>`;

                html += `
                    <div class="cart-item" data-product-id="${item.id}" data-cart-key="${item.cartKey}">
                        <button type="button" class="cart-item-remove" data-action="remove" data-product-id="${item.id}" data-source="${item.source}" aria-label="Удалить">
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
                                    <button type="button" class="cart-qty-btn" data-action="decrease" data-product-id="${item.id}" data-source="${item.source}" ${item.qty <= 1 ? 'disabled' : ''}>−</button>
                                    <span class="cart-qty-value">${item.qty}</span>
                                    <button type="button" class="cart-qty-btn" data-action="increase" data-product-id="${item.id}" data-source="${item.source}">+</button>
                                </div>
                            </div>
                        </div>
                    </div>`;
            });
        });

        cartItems.innerHTML = html;
        cartFooter.style.display = 'block';
        cartTotalPrice.textContent = formatPrice(totalSum) + ' ₽';

        if (typeof window.updateCartCount === 'function') window.updateCartCount(totalCount);
    }

    // =========================================
    // ОТОБРАЖЕНИЕ БЕЗ ГРУППИРОВКИ (обратная совместимость)
    // =========================================
    function renderCartItems(items, totalSum, totalCount) {
        let html = '';
        items.forEach(item => {
            const imageHtml = item.image
                ? `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" loading="lazy">`
                : `<div style="width:50px;height:50px;background:#f0f0f0;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">📦</div>`;

            html += `
                <div class="cart-item" data-product-id="${item.id}" data-cart-key="${item.cartKey || ''}">
                    <button type="button" class="cart-item-remove" data-action="remove" data-product-id="${item.id}" data-source="${item.source || 'products'}" aria-label="Удалить">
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
                                <button type="button" class="cart-qty-btn" data-action="decrease" data-product-id="${item.id}" data-source="${item.source || 'products'}" ${item.qty <= 1 ? 'disabled' : ''}>−</button>
                                <span class="cart-qty-value">${item.qty}</span>
                                <button type="button" class="cart-qty-btn" data-action="increase" data-product-id="${item.id}" data-source="${item.source || 'products'}">+</button>
                            </div>
                        </div>
                    </div>
                </div>`;
        });

        cartItems.innerHTML = html;
        cartFooter.style.display = 'block';
        cartTotalPrice.textContent = formatPrice(totalSum) + ' ₽';

        if (typeof window.updateCartCount === 'function') window.updateCartCount(totalCount);
    }

    // =========================================
    // ОФОРМЛЕНИЕ ЗАКАЗА
    // =========================================
    if (checkoutBtn) {
        checkoutBtn.addEventListener('click', async () => {
            const phone = phoneDigits.replace(/\D/g, '');
            if (phone.length < 11) {
                checkoutBtn.style.animation = 'shake 0.3s ease';
                setTimeout(() => { checkoutBtn.style.animation = ''; }, 300);
                return;
            }

            checkoutBtn.disabled = true;
            checkoutBtn.textContent = '⏳ Оформляем...';

            try {
                const formData = new FormData();
                formData.append('action', 'place_order');
                formData.append('phone', phone);

                const response = await fetch('/php/cart-favorite-handler.php', {
                    method: 'POST',
                    body: formData
                });

                const data = await response.json();

                if (data.success) {
                    // Очищаем корзину
                    if (typeof window.updateCartCount === 'function') window.updateCartCount(0);
                    
                    // Показываем сообщение об успехе
                    cartItems.innerHTML = `
                        <div class="cart-empty" style="padding:40px 20px;">
                            <div style="font-size:3rem;margin-bottom:12px;">🎉</div>
                            <div class="cart-empty-text">Заказ № ${data.orderNumber} оформлен!</div>
                            <div style="font-size:0.9rem;margin-top:8px;color:#666;">Спасибо! Мы свяжемся с вами в ближайшее время.</div>
                        </div>`;
                    cartFooter.style.display = 'none';

                    // Открываем PDF
                    if (data.pdfUrl) {
                        window.open(data.pdfUrl, '_blank');
                    }
                } else {
                    alert(data.message || 'Ошибка оформления заказа');
                    checkoutBtn.disabled = false;
                    checkoutBtn.textContent = 'Оформить заказ';
                    checkoutBtn.style.opacity = '1';
                    checkoutBtn.style.cursor = 'pointer';
                }
            } catch (err) {
                alert('Ошибка соединения');
                checkoutBtn.disabled = false;
                checkoutBtn.textContent = 'Оформить заказ';
                checkoutBtn.style.opacity = '1';
                checkoutBtn.style.cursor = 'pointer';
            }
        });
    }

    // =========================================
    // ДЕЙСТВИЯ С ТОВАРАМИ (удаление, изменение количества)
    // =========================================
    cartItems.addEventListener('click', async (e) => {
        const removeBtn = e.target.closest('.cart-item-remove');
        const qtyBtn = e.target.closest('.cart-qty-btn');

        if (removeBtn) {
            const productId = parseInt(removeBtn.dataset.productId, 10);
            const source = removeBtn.dataset.source || 'products';
            if (!productId) return;
            await removeFromCart(productId, source);
        }

        if (qtyBtn) {
            const productId = parseInt(qtyBtn.dataset.productId, 10);
            const source = qtyBtn.dataset.source || 'products';
            const action = qtyBtn.dataset.action;
            if (!productId) return;

            const item = cartItems.querySelector(`.cart-item[data-product-id="${productId}"]`);
            if (!item) return;
            const qtyEl = item.querySelector('.cart-qty-value');
            let currentQty = parseInt(qtyEl.textContent, 10);

            if (action === 'decrease') {
                if (currentQty <= 1) {
                    await removeFromCart(productId, source);
                    return;
                }
                currentQty--;
            } else if (action === 'increase') {
                currentQty++;
            }

            await updateQty(productId, source, currentQty, item, qtyEl);
        }
    });

    async function removeFromCart(productId, source) {
        const response = await fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=remove_from_cart&product_id=${productId}&source=${encodeURIComponent(source)}`
        });
        const data = await response.json();
        if (data.success) {
            const item = cartItems.querySelector(`.cart-item[data-product-id="${productId}"]`);
            if (item) {
                item.style.transition = 'all 0.3s ease';
                item.style.opacity = '0';
                item.style.transform = 'translateX(40px)';
                setTimeout(() => loadCartItems(), 300);
            } else {
                loadCartItems();
            }
        }
    }

    async function updateQty(productId, source, newQty, item, qtyEl) {
        qtyEl.textContent = newQty;
        const decreaseBtn = item.querySelector('.cart-qty-btn[data-action="decrease"]');
        if (decreaseBtn) decreaseBtn.disabled = newQty <= 1;

        const response = await fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_cart_qty&product_id=${productId}&source=${encodeURIComponent(source)}&qty=${newQty}`
        });
        const data = await response.json();
        if (data.success) {
            loadCartItems();
        }
    }

    // =========================================
    // ВСПОМОГАТЕЛЬНЫЕ
    // =========================================
    function formatPrice(price) {
        return Number(price).toLocaleString('ru-RU', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // =========================================
    // СЛУШАТЕЛЬ СОБЫТИЙ ОБНОВЛЕНИЯ КОРЗИНЫ
    // =========================================
    document.addEventListener('cart-updated', () => {
        if (popup.classList.contains('active')) {
            loadCartItems();
        }
    });

    // Если корзина открыта и добавляется товар — обновляем
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-cart, .list-btn-cart, .btn-cart-large');
        if (btn && popup.classList.contains('active')) {
            setTimeout(() => loadCartItems(), 200);
        }
    });
});