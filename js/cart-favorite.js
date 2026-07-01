document.addEventListener('DOMContentLoaded', () => {
    // =========================================
    // ЗАГРУЗКА СОСТОЯНИЯ КОРЗИНЫ ПРИ СТАРТЕ
    // =========================================
    let cartMap = {}; // cartKey -> qty

    function loadCartState() {
        return fetch('/php/cart-favorite-handler.php?action=get_cart_map')
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    cartMap = data.map || {};
                    syncAllCartButtons();
                }
            })
            .catch(() => {});
    }

    /**
     * Синхронизирует все кнопки корзины на странице с состоянием cartMap
     */
    function syncAllCartButtons() {
        document.querySelectorAll('.btn-cart, .list-btn-cart, #popupAddToCart').forEach(btn => {
            const productId = parseInt(btn.dataset.productId, 10);
            const source = btn.dataset.source || 'products';
            if (!productId) return;
            const cartKey = source + '_' + productId;
            const qty = cartMap[cartKey] || 0;
            updateButtonState(btn, qty);
        });
    }

    /**
     * Обновляет состояние одной кнопки: текст, класс in-cart, счётчик
     */
    function updateButtonState(btn, qty) {
        if (!btn) return;
        const isInCart = qty > 0;

        // Ищем элементы внутри кнопки
        const textSpan = btn.querySelector('.btn-cart-text');
        const qtyControl = btn.querySelector('.cart-qty-control');
        const qtyValue = btn.querySelector('.cart-qty-value');

        if (isInCart) {
            btn.classList.add('in-cart');
            if (textSpan) textSpan.textContent = 'В корзине';
            else btn.textContent = ''; // очищаем, если нет обёртки

            if (qtyControl) {
                qtyControl.style.display = 'inline-flex';
                if (qtyValue) qtyValue.textContent = qty;
            } else {
                // Для кнопок без HTML-счётчика (старые) — просто текст
                if (!textSpan) btn.textContent = 'В корзине';
            }
        } else {
            btn.classList.remove('in-cart');
            if (textSpan) textSpan.textContent = 'В корзину';
            else btn.textContent = 'В корзину';
            if (qtyControl) qtyControl.style.display = 'none';
        }
    }

    /**
     * Обновить количество на сервере и синхронизировать UI
     */
    function updateCartQty(productId, source, newQty) {
        const cartKey = source + '_' + productId;

        return fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_cart_qty&product_id=${productId}&source=${encodeURIComponent(source)}&qty=${newQty}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                if (newQty <= 0) {
                    delete cartMap[cartKey];
                } else {
                    cartMap[cartKey] = newQty;
                }
                syncAllCartButtons();
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(data.totalItems || 0);
                }
            }
        })
        .catch(() => {});
    }

    /**
     * Добавить товар в корзину (qty +1)
     */
    function addToCart(productId, source) {
        const cartKey = source + '_' + productId;

        return fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=add_to_cart&product_id=${productId}&source=${encodeURIComponent(source)}`
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                cartMap[cartKey] = data.qty || 1;
                syncAllCartButtons();
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(data.totalItems || 0);
                }
            }
        })
        .catch(() => {});
    }

    // =========================================
    // ИЗБРАННОЕ (кнопки .card-favorite-btn)
    // =========================================
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.card-favorite-btn');
        if (!btn) return;

        e.stopPropagation();
        e.preventDefault();

        const productId = parseInt(btn.dataset.productId, 10);
        if (!productId) return;

        btn.disabled = true;

        fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=toggle_favorite&product_id=${productId}`
        })
        .then(response => {
            if (!response.ok) throw new Error('Ошибка сервера');
            return response.json();
        })
        .then(data => {
            if (data.success) {
                btn.classList.toggle('favorite-active', data.is_favorite);
                updateFavCount();
                document.querySelectorAll(`.card-favorite-btn[data-product-id="${productId}"]`).forEach(otherBtn => {
                    otherBtn.classList.toggle('favorite-active', data.is_favorite);
                });
                document.dispatchEvent(new CustomEvent('favorites-updated'));
            }
        })
        .catch(err => console.error('Ошибка избранного:', err))
        .finally(() => { btn.disabled = false; });
    });

    // =========================================
    // КОРЗИНА (кнопки .btn-cart, .list-btn-cart)
    // =========================================
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-cart, .list-btn-cart');
        if (!btn) return;

        // Если клик по кнопкам +/- внутри счётчика — обрабатываем отдельно
        if (e.target.closest('.cart-qty-btn')) return;

        e.stopPropagation();
        const productId = parseInt(btn.dataset.productId, 10);
        if (!productId) return;

        const source = btn.dataset.source || 'products';
        const cartKey = source + '_' + productId;
        const currentQty = cartMap[cartKey] || 0;

        if (currentQty > 0) {
            // Уже в корзине — ничего не делаем (счётчик уже виден)
            return;
        }

        // Добавляем
        btn.disabled = true;
        addToCart(productId, source)
            .catch(err => console.error('Ошибка корзины:', err))
            .finally(() => { btn.disabled = false; });
    });

    // =========================================
    // СЧЁТЧИК: +/-
    // =========================================
    document.addEventListener('click', (e) => {
        const qtyBtn = e.target.closest('.cart-qty-btn');
        if (!qtyBtn) return;

        e.stopPropagation();
        e.preventDefault();

        const btn = qtyBtn.closest('.btn-cart, .list-btn-cart, #popupAddToCart');
        if (!btn) return;

        const productId = parseInt(btn.dataset.productId, 10);
        if (!productId) return;

        const source = btn.dataset.source || 'products';
        const cartKey = source + '_' + productId;
        const currentQty = cartMap[cartKey] || 0;

        const isPlus = qtyBtn.classList.contains('cart-qty-plus');
        const newQty = isPlus ? currentQty + 1 : currentQty - 1;

        updateCartQty(productId, source, newQty);
    });

    // =========================================
    // ОБНОВЛЕНИЕ СЧЁТЧИКОВ В ШАПКЕ
    // =========================================
    function updateCartCount() {
        fetch('/php/cart-favorite-handler.php?action=get_cart_count')
            .then(res => res.json())
            .then(data => {
                const count = data.count ?? 0;
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(count);
                } else {
                    const badges = document.querySelectorAll('.cart-count-badge');
                    badges.forEach(badge => {
                        if (count > 0) { badge.textContent = count; badge.classList.remove('hidden'); }
                        else { badge.classList.add('hidden'); }
                    });
                }
            })
            .catch(() => {});
    }

    function updateFavCount() {
        fetch('/php/cart-favorite-handler.php?action=get_favorites_count')
            .then(res => res.json())
            .then(data => {
                const count = data.count ?? 0;
                if (typeof window.updateFavCount === 'function') {
                    window.updateFavCount(count);
                } else {
                    const badges = document.querySelectorAll('.fav-count-badge');
                    badges.forEach(badge => {
                        if (count > 0) { badge.textContent = count; badge.classList.remove('hidden'); }
                        else { badge.classList.add('hidden'); }
                    });
                }
            })
            .catch(() => {});
    }

    // Загружаем состояние корзины и обновляем счётчики
    loadCartState();
    updateCartCount();
    updateFavCount();

    // Слушаем кастомное событие обновления корзины (из попапа)
    document.addEventListener('cart-updated', () => {
        loadCartState();
        updateCartCount();
    });
});