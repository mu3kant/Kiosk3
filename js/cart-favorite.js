document.addEventListener('DOMContentLoaded', () => {
    // -----------------------------------------
    // ИЗБРАННОЕ (кнопки .card-favorite-btn)
    // -----------------------------------------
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
                // Обновляем счётчик избранного
                updateFavCount();
                // Обновляем все такие же кнопки на странице
                document.querySelectorAll(`.card-favorite-btn[data-product-id="${productId}"]`).forEach(otherBtn => {
                    otherBtn.classList.toggle('favorite-active', data.is_favorite);
                });
                // Сообщаем другим компонентам об обновлении
                document.dispatchEvent(new CustomEvent('favorites-updated'));
            }
        })
        .catch(err => {
            console.error('Ошибка избранного:', err);
        })
        .finally(() => {
            btn.disabled = false;
        });
    });

    // -----------------------------------------
    // КОРЗИНА (кнопки .btn-cart, .list-btn-cart)
    // -----------------------------------------
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-cart, .list-btn-cart');
        if (!btn) return;

        e.stopPropagation();
        const productId = parseInt(btn.dataset.productId, 10);
        if (!productId) return;

        const originalText = btn.innerText;
        btn.innerText = 'Добавляю...';
        btn.disabled = true;

        fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=add_to_cart&product_id=${productId}`
        })
        .then(response => {
            if (!response.ok) throw new Error('Ошибка сервера');
            btn.innerText = 'В корзине';
            btn.classList.add('in-cart');
            // Обновляем счётчик корзины
            updateCartCount();
        })
        .catch(err => {
            console.error('Ошибка корзины:', err);
            btn.innerText = originalText;
        })
        .finally(() => {
            btn.disabled = false;
        });
    });

    // -----------------------------------------
    // ОБНОВЛЕНИЕ СЧЁТЧИКА КОРЗИНЫ
    // -----------------------------------------
    function updateCartCount() {
        fetch('/php/cart-favorite-handler.php?action=get_cart_count')
            .then(res => res.json())
            .then(data => {
                const count = data.count ?? 0;
                // Обновляем через глобальную функцию из header.php, если доступна
                if (typeof window.updateCartCount === 'function') {
                    window.updateCartCount(count);
                } else {
                    // Fallback: обновляем все .cart-count-badge
                    const badges = document.querySelectorAll('.cart-count-badge');
                    badges.forEach(badge => {
                        if (count > 0) {
                            badge.textContent = count;
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }
                    });
                }
            })
            .catch(() => {
                // Если сервер недоступен — ничего не делаем
            });
    }

    // -----------------------------------------
    // ОБНОВЛЕНИЕ СЧЁТЧИКА ИЗБРАННОГО
    // -----------------------------------------
    function updateFavCount() {
        fetch('/php/cart-favorite-handler.php?action=get_favorites_count')
            .then(res => res.json())
            .then(data => {
                const count = data.count ?? 0;
                // Обновляем через глобальную функцию из header.php, если доступна
                if (typeof window.updateFavCount === 'function') {
                    window.updateFavCount(count);
                } else {
                    // Fallback: обновляем все .fav-count-badge
                    const badges = document.querySelectorAll('.fav-count-badge');
                    badges.forEach(badge => {
                        if (count > 0) {
                            badge.textContent = count;
                            badge.classList.remove('hidden');
                        } else {
                            badge.classList.add('hidden');
                        }
                    });
                }
            })
            .catch(() => {});
    }

    // При загрузке страницы сразу подгрузить счётчики
    updateCartCount();
    updateFavCount();
});