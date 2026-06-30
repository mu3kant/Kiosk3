// js/favorites-popup.js — логика попапа избранного

document.addEventListener('DOMContentLoaded', () => {
    const popup = document.getElementById('favoritesPopup');
    if (!popup) return;

    const overlay = document.getElementById('favoritesOverlay');
    const closeBtn = document.getElementById('favoritesCloseBtn');
    const favoritesItems = document.getElementById('favoritesItems');
    const favoritesFooter = document.getElementById('favoritesFooter');
    const favoritesTotalCount = document.getElementById('favoritesTotalCount');
    const pdfBtn = document.getElementById('favoritesPdfBtn');

    // =========================================
    // 1. ОТКРЫТИЕ / ЗАКРЫТИЕ
    // =========================================

    function openFavorites() {
        popup.classList.add('active');
        document.body.style.overflow = 'hidden';
        loadFavoritesItems();
    }

    function closeFavorites() {
        popup.classList.remove('active');
        setTimeout(() => {
            document.body.style.overflow = '';
        }, 300);
    }

    // Открытие по клику на ссылку избранного
    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-favorites-toggle]');
        if (trigger) {
            e.preventDefault();
            openFavorites();
            return;
        }

        const favLink = e.target.closest('a[href="/favorites"]');
        if (favLink) {
            e.preventDefault();
            openFavorites();
            return;
        }
    });

    if (overlay) overlay.addEventListener('click', closeFavorites);
    if (closeBtn) closeBtn.addEventListener('click', closeFavorites);

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && popup.classList.contains('active')) {
            closeFavorites();
        }
    });

    // =========================================
    // 2. ЗАГРУЗКА ТОВАРОВ
    // =========================================

    async function loadFavoritesItems() {
        try {
            const response = await fetch('/php/cart-favorite-handler.php?action=get_favorites');
            const data = await response.json();

            if (!data.success || !data.items || data.items.length === 0) {
                showEmptyFavorites();
                return;
            }

            renderFavoritesItems(data.items);
        } catch (err) {
            console.error('Ошибка загрузки избранного:', err);
            showEmptyFavorites();
        }
    }

    function showEmptyFavorites() {
        favoritesItems.innerHTML = `
            <div class="favorites-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                <div class="favorites-empty-text">Избранное пусто</div>
                <div style="font-size: 0.9rem;">Добавляйте товары сердечком</div>
            </div>
        `;
        favoritesFooter.style.display = 'none';
    }

    function renderFavoritesItems(items) {
        let html = '';
        items.forEach(item => {
            const imageHtml = item.image
                ? `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" loading="lazy">`
                : '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#f5f5f5;color:#ccc;font-size:12px;">Нет фото</div>';

            html += `
                <div class="favorites-item" data-product-id="${item.id}">
                    <button type="button" class="favorites-item-remove" data-action="remove-fav" data-product-id="${item.id}" aria-label="Удалить из избранного">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>

                    <div class="favorites-item-img">${imageHtml}</div>

                    <div class="favorites-item-info">
                        <h4 class="favorites-item-title">${escapeHtml(item.title)}</h4>
                        ${item.article ? `<div class="favorites-item-sku">Арт: ${escapeHtml(item.article)}</div>` : ''}
                        <span class="favorites-item-price">${formatPrice(item.price)} ₽</span>
                    </div>

                    <button type="button" class="favorites-item-cart-btn" data-action="fav-to-cart" data-product-id="${item.id}">В корзину</button>
                </div>
            `;
        });

        favoritesItems.innerHTML = html;
        favoritesFooter.style.display = 'block';
        favoritesTotalCount.textContent = items.length + ' шт.';

        // PDF кнопка
        pdfBtn.onclick = () => {
            window.open('/php/generate-pdf.php?type=favorites', '_blank');
        };
    }

    // =========================================
    // 3. ОБРАБОТКА КЛИКОВ
    // =========================================

    favoritesItems.addEventListener('click', async (e) => {
        const btn = e.target.closest('[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        const productId = parseInt(btn.dataset.productId, 10);
        if (!productId) return;

        if (action === 'remove-fav') {
            await toggleFavorite(productId, btn);
        } else if (action === 'fav-to-cart') {
            await addToCartFromFav(productId, btn);
        }
    });

    async function toggleFavorite(productId, btn) {
        try {
            const response = await fetch('/php/cart-favorite-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=toggle_favorite&product_id=${productId}`
            });
            const data = await response.json();
            if (data.success) {
                // Анимация удаления
                const item = btn.closest('.favorites-item');
                if (item) {
                    item.style.transition = 'all 0.3s ease';
                    item.style.opacity = '0';
                    item.style.transform = 'translateX(50px)';
                    setTimeout(() => loadFavoritesItems(), 300);
                }
                // Обновляем счётчик избранного
                updateFavCount();
                // Обновляем сердечки в каталоге
                updateFavoriteButtons(productId, data.is_favorite);
            }
        } catch (err) {
            console.error('Ошибка:', err);
        }
    }

    async function addToCartFromFav(productId, btn) {
        btn.disabled = true;
        btn.textContent = '...';

        try {
            const response = await fetch('/php/cart-favorite-handler.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `action=add_to_cart&product_id=${productId}`
            });
            const data = await response.json();
            if (data.success) {
                btn.textContent = 'В корзине';
                btn.classList.add('in-cart');
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(data.totalItems);
                }
            }
        } catch (err) {
            console.error(err);
            btn.textContent = 'В корзину';
        } finally {
            btn.disabled = false;
        }
    }

    // =========================================
    // 4. ВСПОМОГАТЕЛЬНЫЕ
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

    function updateFavCount() {
        fetch('/php/cart-favorite-handler.php?action=get_favorites_count')
            .then(res => res.json())
            .then(data => {
                if (typeof window.updateFavCount === 'function') {
                    window.updateFavCount(data.count || 0);
                }
            })
            .catch(() => {});
    }

    function updateFavoriteButtons(productId, isFavorite) {
        document.querySelectorAll(`.card-favorite-btn[data-product-id="${productId}"]`).forEach(btn => {
            btn.classList.toggle('favorite-active', isFavorite);
        });
    }

    // Обновление при добавлении/удалении избранного из каталога
    document.addEventListener('favorites-updated', () => {
        if (popup.classList.contains('active')) {
            loadFavoritesItems();
        }
    });
});