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