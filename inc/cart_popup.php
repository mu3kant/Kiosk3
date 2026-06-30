<!-- inc/cart_popup.php — попап корзины -->
<div id="cartPopup" class="cart-popup" role="dialog" aria-modal="true" aria-labelledby="cartPopupTitle">
    <div class="popup-overlay" id="cartOverlay"></div>

    <div class="cart-panel">
        <!-- Шапка -->
        <div class="cart-header">
            <h2 id="cartPopupTitle" class="cart-header-title">Корзина</h2>
            <button type="button" class="cart-header-close" id="cartCloseBtn" aria-label="Закрыть корзину">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Список товаров -->
        <div class="cart-items" id="cartItems">
            <div class="cart-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <circle cx="9" cy="21" r="1"></circle>
                    <circle cx="20" cy="21" r="1"></circle>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                </svg>
                <div class="cart-empty-text">Корзина пуста</div>
                <div style="font-size: 0.9rem;">Добавьте товары из каталога</div>
            </div>
        </div>

        <!-- Футер с итогом -->
        <div class="cart-footer" id="cartFooter" style="display: none;">
            <div class="cart-total-row">
                <span class="cart-total-label">Итого:</span>
                <span class="cart-total-price" id="cartTotalPrice">0 ₽</span>
            </div>
            <button type="button" class="cart-checkout-btn" id="cartCheckoutBtn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                </svg>
                Сформировать заказ (PDF)
            </button>
        </div>
    </div>
</div>