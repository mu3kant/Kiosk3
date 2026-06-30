<!-- Сортировка -->
        <div class="sort-control">
            <label for="sortSelect" class="sort-label">Сортировка:</label>
            <select id="sortSelect" class="sort-select" onchange="applySort(this.value)">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Новинки</option>
                <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>По названию (А-Я)</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Сначала дешёвые</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Сначала дорогие</option>
            </select>
        </div>