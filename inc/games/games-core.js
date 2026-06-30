// inc/games/games-core.js — ядро игровой зоны
// Загружает игры, переключает вкладки, управляет тематиками

const GAMES_REGISTRY = {};
let GAMES_LOADED = false;
let CURRENT_GAME_SLUG = null;

function registerGame(slug, config) {
    GAMES_REGISTRY[slug] = config;
}

function getGameConfig(slug) {
    return GAMES_REGISTRY[slug] || null;
}

function initAllGames() {
    if (GAMES_LOADED) return;

    // Инициализируем только активную игру
    const activeTab = document.querySelector('.games-tab.active');
    if (activeTab) {
        const slug = activeTab.dataset.game;
        CURRENT_GAME_SLUG = slug;
        const game = GAMES_REGISTRY[slug];
        if (game && typeof game.init === 'function') {
            try { game.init(); } catch (e) { console.warn('Ошибка инициализации игры', slug, e); }
        }
    }

    updateGamesCount();
    GAMES_LOADED = true;
}

function switchToGame(slug) {
    if (slug === CURRENT_GAME_SLUG) return;

    // Останавливаем предыдущую игру
    if (CURRENT_GAME_SLUG && GAMES_REGISTRY[CURRENT_GAME_SLUG]) {
        const prevGame = GAMES_REGISTRY[CURRENT_GAME_SLUG];
        if (typeof prevGame.stop === 'function') {
            try { prevGame.stop(); } catch (e) { console.warn('Ошибка остановки игры', CURRENT_GAME_SLUG, e); }
        }
    }

    CURRENT_GAME_SLUG = slug;

    // Переключаем вкладки
    document.querySelectorAll('.games-tab').forEach(t => t.classList.remove('active'));
    const activeTab = document.querySelector(`.games-tab[data-game="${slug}"]`);
    if (activeTab) activeTab.classList.add('active');

    // Переключаем контейнеры
    document.querySelectorAll('.game-container').forEach(g => g.classList.remove('active'));
    const container = document.getElementById('game-' + slug);
    if (container) container.classList.add('active');

    // Запускаем новую игру
    const game = GAMES_REGISTRY[slug];
    if (game && typeof game.init === 'function') {
        try { game.init(); } catch (e) { console.warn('Ошибка инициализации игры', slug, e); }
    }
}

function restartGame(slug) {
    const game = GAMES_REGISTRY[slug];
    if (game && typeof game.restart === 'function') {
        game.restart();
    }
}

// =============================================
// ПЕРЕКЛЮЧЕНИЕ ВКЛАДОК
// =============================================
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.games-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            const slug = tab.dataset.game;
            switchToGame(slug);
        });
    });

    // Фильтр по тематикам
    const themeFilter = document.getElementById('themeFilter');
    if (themeFilter) {
        themeFilter.addEventListener('change', () => {
            const theme = themeFilter.value;
            document.querySelectorAll('.games-tab').forEach(tab => {
                if (!theme || tab.dataset.theme === theme) {
                    tab.style.display = '';
                } else {
                    tab.style.display = 'none';
                }
            });
            // Если активная вкладка скрыта — показать первую видимую
            const activeTab = document.querySelector('.games-tab.active');
            if (activeTab && activeTab.style.display === 'none') {
                const firstVisible = document.querySelector('.games-tab:not([style*="none"])');
                if (firstVisible) switchToGame(firstVisible.dataset.game);
            }
            updateGamesCount();
        });
    }

    // Поиск по играм
    const gameSearch = document.getElementById('gameSearch');
    if (gameSearch) {
        gameSearch.addEventListener('input', () => {
            const q = gameSearch.value.trim().toLowerCase();
            document.querySelectorAll('.games-tab').forEach(tab => {
                const text = tab.textContent.toLowerCase();
                if (!q || text.includes(q)) {
                    tab.style.display = '';
                } else {
                    tab.style.display = 'none';
                }
            });
            const activeTab = document.querySelector('.games-tab.active');
            if (activeTab && activeTab.style.display === 'none') {
                const firstVisible = document.querySelector('.games-tab:not([style*="none"])');
                if (firstVisible) switchToGame(firstVisible.dataset.game);
            }
            updateGamesCount();
        });
    }
});

function updateGamesCount() {
    const countEl = document.getElementById('gamesCount');
    if (!countEl) return;
    const visible = document.querySelectorAll('.games-tab:not([style*="none"])').length;
    const total = document.querySelectorAll('.games-tab').length;
    countEl.textContent = visible === total ? `Всего игр: ${total}` : `Найдено игр: ${visible} из ${total}`;
}

// =============================================
// ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// =============================================
function shuffleArray(arr) {
    for (let i = arr.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [arr[i], arr[j]] = [arr[j], arr[i]];
    }
    return arr;
}

function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function formatPrice(price) {
    return new Intl.NumberFormat('ru-RU').format(price);
}

function bounceIn(el) {
    el.style.animation = 'none';
    void el.offsetHeight;
    el.style.animation = 'bounceIn 0.3s ease';
}