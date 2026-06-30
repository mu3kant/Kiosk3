<!-- inc/favorites_popup.php — попап избранного -->
<div id="favoritesPopup" class="favorites-popup" role="dialog" aria-modal="true" aria-labelledby="favoritesPopupTitle">
    <div class="popup-overlay" id="favoritesOverlay"></div>

    <div class="favorites-panel">
        <!-- Шапка -->
        <div class="favorites-header">
            <h2 id="favoritesPopupTitle" class="favorites-header-title">Избранное</h2>
            <button type="button" class="favorites-header-close" id="favoritesCloseBtn" aria-label="Закрыть избранное">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <!-- Список товаров -->
        <div class="favorites-items" id="favoritesItems">
            <div class="favorites-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                </svg>
                <div class="favorites-empty-text">Избранное пусто</div>
                <div style="font-size: 0.9rem;">Добавляйте товары сердечком</div>
            </div>
        </div>

        <!-- Футер -->
        <div class="favorites-footer" id="favoritesFooter" style="display: none;">
            <div class="favorites-total-row">
                <span class="favorites-total-label">Всего товаров:</span>
                <span class="favorites-total-count" id="favoritesTotalCount">0</span>
            </div>
            <button type="button" class="favorites-pdf-btn" id="favoritesPdfBtn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                    <polyline points="14 2 14 8 20 8"></polyline>
                    <line x1="16" y1="13" x2="8" y2="13"></line>
                    <line x1="16" y1="17" x2="8" y2="17"></line>
                    <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                Скачать PDF-список
            </button>
        </div>
    </div>
</div>