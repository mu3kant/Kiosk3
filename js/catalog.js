// js/catalog.js — логика каталога (попап категорий, переключение вида, обновление текста)

document.addEventListener('DOMContentLoaded', () => {

    // =========================================
    // 1. ПОПАП КАТЕГОРИЙ (открытие/закрытие)
    // =========================================
    const toggleBtn = document.getElementById('btnCategoriesToggle');
    const popup = document.getElementById('categories-popup');

    if (toggleBtn && popup) {
        // Открытие
        toggleBtn.addEventListener('click', () => {
            popup.classList.toggle('active');
            const isOpen = popup.classList.contains('active');
            toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (isOpen) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        });

        // Закрытие по оверлею
        const overlay = popup.querySelector('.popup-overlay');
        if (overlay) {
            overlay.addEventListener('click', () => {
                popup.classList.remove('active');
                toggleBtn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            });
        }

        // Закрытие по кнопке закрытия
        const closeBtn = popup.querySelector('.popup-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => {
                popup.classList.remove('active');
                toggleBtn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            });
        }

        // Закрытие по Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && popup.classList.contains('active')) {
                popup.classList.remove('active');
                toggleBtn.setAttribute('aria-expanded', 'false');
                document.body.style.overflow = '';
            }
        });
    }

    // =========================================
    // 2. ПЕРЕКЛЮЧАТЕЛЬ ВИДА (плитка / список)
    // =========================================
    const viewBtns = document.querySelectorAll('.view-btn');
    const productsContainer = document.getElementById('productsContainer');

    viewBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            viewBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const view = btn.dataset.view;
            if (productsContainer) {
                productsContainer.dataset.view = view;
            }
        });
    });

    // =========================================
    // 3. Обновление текста кнопки «Категории»
    // =========================================
    function updateCategoryButtonText() {
        const btnTextEl = document.getElementById('btnCategoriesText');
        if (!btnTextEl) return;

        // Ищем current-category внутри дерева категорий (может быть на cat-row или cat-link)
        const currentEl = document.querySelector('.categories-tree .current-category');
        if (!currentEl) {
            // Если ничего не нашли — не трогаем то, что вывел PHP
            return;
        }

        // Берём текст из cat-link внутри current-category
        const linkEl = currentEl.querySelector('.cat-link') || currentEl;
        const currentText = linkEl.textContent.trim();

        // Собираем полный путь от корня до текущей категории
        const pathParts = [];
        pathParts.unshift(currentText);

        // Поднимаемся по родительским .cat-node (вложенным в .cat-children)
        let parent = currentEl.closest('.cat-node');
        if (parent) {
            let parentContainer = parent.parentElement;
            while (parentContainer && parentContainer.classList.contains('cat-children')) {
                const parentNode = parentContainer.closest('.cat-node');
                if (parentNode) {
                    const parentLink = parentNode.querySelector('.cat-row > .cat-link');
                    if (parentLink) {
                        pathParts.unshift(parentLink.textContent.trim());
                    }
                    parentContainer = parentNode.parentElement;
                } else {
                    break;
                }
            }
        }

        btnTextEl.textContent = pathParts.join(' → ');
    }
    updateCategoryButtonText();

});