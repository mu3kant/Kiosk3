document.addEventListener('DOMContentLoaded', () => {
  const page = document.getElementById('productPage');
  if (!page) return;

  const closeBtn = page.querySelector('.product-page-close');
  const thumbsContainer = document.getElementById('thumbsContainer');
  const mainImg = document.getElementById('popupMainImg');

  // Поля страницы
  const titleEl = document.getElementById('popupProductTitle');
  const skuEl = document.getElementById('popupSku');
  const artFullEl = document.getElementById('popupArtFull');
  const priceEl = document.getElementById('popupPrice');
  const dimEl = document.getElementById('popupDimensions');
  const brandEl = document.getElementById('popupBrandCountry');
  const morozBlock = document.getElementById('popupMorozBlock');
  const descEl = document.getElementById('popupDescription');
  const cartGroup = document.getElementById('popupCartGroup');
  const addToCartBtn = document.getElementById('popupAddToCart');
  const addToFavBtn = document.getElementById('popupAddToFav');

  // Сохраняем позицию скролла
  let savedScrollPosition = 0;
  let currentProductId = 0;
  let currentSource = 'products';

  /**
   * Определяет источник (source) по data-page на .catalog-wrapper
   */
  function getCurrentSource() {
    const wrapper = document.querySelector('.catalog-wrapper');
    if (wrapper) {
      const page = wrapper.getAttribute('data-page');
      if (page === 'instock') return 'products_instock';
      if (page === 'digital') return 'products_digital';
    }
    return 'products';
  }

  /**
   * Безопасный парсинг JSON из data-атрибута
   */
  function safeJsonParse(str) {
    if (!str) return [];
    try {
      const parsed = JSON.parse(str);
      return Array.isArray(parsed) ? parsed : [];
    } catch (e) {
      return [];
    }
  }

  /**
   * Экранирование HTML
   */
  function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  /**
   * Форматирование описания
   */
  function formatDescription(text) {
    if (!text) return '';
    return escapeHtml(String(text).trim())
      .replace(/\\\\n/g, '<br>')
      .replace(/\\n/g, '<br>');
  }

  /**
   * Рендер характеристик
   */
  function renderChars(container, items) {
    if (!container) return;
    container.innerHTML = '';
    const filtered = items.filter(item => item.value);
    if (filtered.length === 0) {
      container.style.display = 'none';
      return;
    }
    container.style.display = 'flex';
    filtered.forEach(item => {
      const label = document.createElement('span');
      label.className = 'char-label';
      label.textContent = item.label;
      const value = document.createElement('span');
      value.className = 'char-value';
      value.textContent = item.value;
      container.appendChild(label);
      container.appendChild(value);
    });
  }

  /**
   * Обновить состояние группы корзины (как в каталоге)
   */
  function updateCartButton(qty) {
    if (!cartGroup) return;
    const isInCart = qty > 0;

    const textSpan = addToCartBtn.querySelector('.btn-cart-text');
    const qtyControl = cartGroup.querySelector('.cart-qty-control');
    const qtyValue = cartGroup.querySelector('.cart-qty-value');

    if (isInCart) {
      cartGroup.classList.add('in-cart');
      addToCartBtn.classList.add('in-cart');
      if (textSpan) textSpan.textContent = 'В корзине';
      if (qtyControl) {
        qtyControl.style.display = 'inline-flex';
        if (qtyValue) qtyValue.textContent = qty;
      }
    } else {
      cartGroup.classList.remove('in-cart');
      addToCartBtn.classList.remove('in-cart');
      if (textSpan) textSpan.textContent = 'В корзину';
      if (qtyControl) qtyControl.style.display = 'none';
    }
  }

  /**
   * Обновить состояние кнопки избранного
   */
  function updateFavButton(isFav) {
    if (!addToFavBtn) return;
    if (isFav) {
      addToFavBtn.classList.add('fav-active');
      addToFavBtn.querySelector('span').textContent = 'В избранном';
    } else {
      addToFavBtn.classList.remove('fav-active');
      addToFavBtn.querySelector('span').textContent = 'В избранное';
    }
  }

  /**
   * Загрузить состояние корзины для текущего товара
   */
  function loadCartState() {
    if (!currentProductId) return;
    const cartKey = currentSource + '_' + currentProductId;

    fetch('/php/cart-favorite-handler.php?action=get_cart_map')
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          const map = data.map || {};
          const qty = map[cartKey] || 0;
          updateCartButton(qty);
        }
      })
      .catch(() => {});
  }

  /**
   * Загрузить состояние избранного для текущего товара
   */
  function loadFavState() {
    if (!currentProductId) return;

    fetch('/php/cart-favorite-handler.php?action=get_favorites')
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          const favs = data.favorites || [];
          const isFav = favs.includes(currentProductId);
          updateFavButton(isFav);
        }
      })
      .catch(() => {});
  }

  /**
   * Открытие страницы товара
   */
  function openPage(product) {
    if (!product || typeof product !== 'object') return;
    if (typeof product.id !== 'number' || product.id <= 0) return;

    // Сохраняем позицию скролла
    savedScrollPosition = window.scrollY;

    currentProductId = product.id;
    currentSource = getCurrentSource();

    // Заголовок
    titleEl.textContent = product.title ? String(product.title).trim() : 'Товар';

    // Артикул
    skuEl.textContent = product.article ? 'Арт: ' + String(product.article).trim() : '';
    artFullEl.textContent = product.art_full ? 'Код: ' + String(product.art_full).trim() : '';

    // Цена
    const priceValue = typeof product.price === 'number' ? product.price : 0;
    priceEl.textContent = priceValue > 0
      ? new Intl.NumberFormat('ru-RU').format(priceValue) + ' ₽'
      : '';

    // Характеристики: габариты
    const dims = [];
    if (product.dlina) dims.push({ label: 'Длина:', value: product.dlina });
    if (product.shirina) dims.push({ label: 'Ширина:', value: product.shirina });
    if (product.vysota) dims.push({ label: 'Высота:', value: product.vysota });
    renderChars(dimEl, dims);

    // Характеристики: бренд и страна
    const brandItems = [];
    if (product.brand) brandItems.push({ label: 'Бренд:', value: product.brand });
    if (product.country) brandItems.push({ label: 'Страна:', value: product.country });
    renderChars(brandEl, brandItems);

    // Морозостойкость
    if (morozBlock) {
      morozBlock.style.display = product.moroz === 1 ? 'flex' : 'none';
    }

    // Описание
    descEl.innerHTML = formatDescription(product.description);

    // Сброс кнопки корзины
    addToCartBtn.dataset.productId = String(product.id);
    addToCartBtn.dataset.source = currentSource;
    if (cartGroup) {
      cartGroup.dataset.productId = String(product.id);
      cartGroup.dataset.source = currentSource;
    }
    updateCartButton(0);

    // Сброс кнопки избранного
    if (addToFavBtn) {
      addToFavBtn.dataset.productId = String(product.id);
      addToFavBtn.dataset.source = currentSource;
      updateFavButton(false);
    }

    // Галерея
    const images = safeJsonParse(product.images);
    const mainImage = images[0] || '';

    mainImg.src = mainImage;
    mainImg.alt = titleEl.textContent;

    // Рендер миниатюр
    thumbsContainer.innerHTML = '';
    images.forEach((img, idx) => {
      if (!img) return;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'thumb-btn' + (idx === 0 ? ' active' : '');
      btn.setAttribute('aria-label', 'Миниатюра фото');
      btn.dataset.index = idx;

      const imgEl = document.createElement('img');
      imgEl.src = img;
      imgEl.alt = 'Миниатюра';
      imgEl.loading = 'lazy';
      btn.appendChild(imgEl);

      btn.onclick = () => setMainImage(idx, images);
      thumbsContainer.appendChild(btn);
    });

    // Сброс скролла страницы
    page.scrollTop = 0;

    // Открываем страницу — фиксируем body
    page.style.display = 'flex';
    document.body.style.top = `-${savedScrollPosition}px`;
    document.body.style.position = 'fixed';
    document.body.style.left = '0';
    document.body.style.right = '0';
    document.body.style.width = '100%';

    // Загружаем состояние корзины и избранного
    loadCartState();
    loadFavState();
  }

  /**
   * Переключение миниатюры
   */
  function setMainImage(index, images) {
    if (!mainImg || index < 0 || index >= images.length) return;
    const img = images[index];
    if (!img) return;

    mainImg.src = img;
    mainImg.alt = titleEl.textContent;

    const btns = thumbsContainer.querySelectorAll('.thumb-btn');
    btns.forEach((b, i) => b.classList.toggle('active', i === index));

    const activeBtn = thumbsContainer.querySelector('.thumb-btn.active');
    if (activeBtn) {
      activeBtn.scrollIntoView({ behavior: 'smooth', block: 'center', inline: 'center' });
    }
  }

  /**
   * Закрытие страницы — восстанавливаем скролл
   */
  function closePage() {
    page.style.display = 'none';

    // Восстанавливаем скролл
    document.body.style.position = '';
    document.body.style.top = '';
    document.body.style.left = '';
    document.body.style.right = '';
    document.body.style.width = '';
    window.scrollTo(0, savedScrollPosition);
  }

  /**
   * Обработка добавления в корзину
   */
  function handleAddToCart() {
    const productId = parseInt(addToCartBtn.dataset.productId, 10);
    if (!productId) return;

    const source = addToCartBtn.dataset.source || 'products';
    const cartKey = source + '_' + productId;

    fetch('/php/cart-favorite-handler.php?action=get_cart_map')
      .then(r => r.json())
      .then(data => {
        const map = data.map || {};
        const currentQty = map[cartKey] || 0;

        if (currentQty > 0) return;

        return fetch('/php/cart-favorite-handler.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: `action=add_to_cart&product_id=${productId}&source=${encodeURIComponent(source)}`
        });
      })
      .then(response => {
        if (!response) return;
        if (!response.ok) throw new Error('Ошибка добавления в корзину');
        return response.json();
      })
      .then(data => {
        if (!data) return;
        if (data.success) {
          updateCartButton(data.qty || 1);
          if (typeof window.updateCartCount === 'function') {
            window.updateCartCount(data.totalItems || 0);
          }
          document.dispatchEvent(new CustomEvent('cart-updated'));
        }
      })
      .catch(err => console.error(err));
  }

  /**
   * Обработка добавления в избранное
   */
  function handleAddToFav() {
    const productId = parseInt(addToFavBtn.dataset.productId, 10);
    if (!productId) return;

    const isFav = addToFavBtn.classList.contains('fav-active');
    const action = isFav ? 'remove_from_favorites' : 'add_to_favorites';

    fetch('/php/cart-favorite-handler.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: `action=${action}&product_id=${productId}`
    })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          updateFavButton(!isFav);
          if (typeof window.updateFavCount === 'function') {
            window.updateFavCount(data.totalFavorites || 0);
          }
          document.dispatchEvent(new CustomEvent('favorites-updated'));
        }
      })
      .catch(err => console.error(err));
  }

  // =========================================
  // СЧЁТЧИК В КОРЗИНЕ: +/-
  // =========================================
  addToCartBtn.addEventListener('click', (e) => {
    if (e.target.closest('.cart-qty-btn')) {
      const qtyBtn = e.target.closest('.cart-qty-btn');
      const productId = parseInt(addToCartBtn.dataset.productId, 10);
      if (!productId) return;

      const source = addToCartBtn.dataset.source || 'products';
      const cartKey = source + '_' + productId;

      fetch('/php/cart-favorite-handler.php?action=get_cart_map')
        .then(r => r.json())
        .then(data => {
          const map = data.map || {};
          const currentQty = map[cartKey] || 0;
          const isPlus = qtyBtn.classList.contains('cart-qty-plus');
          const newQty = isPlus ? currentQty + 1 : currentQty - 1;

          return fetch('/php/cart-favorite-handler.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `action=update_cart_qty&product_id=${productId}&source=${encodeURIComponent(source)}&qty=${newQty}`
          })
          .then(r => r.json())
          .then(resp => ({ newQty, resp }));
        })
        .then(({ newQty, resp }) => {
          if (resp.success) {
            updateCartButton(Math.max(0, newQty));
            if (typeof window.updateCartCount === 'function') {
              window.updateCartCount(resp.totalItems || 0);
            }
            document.dispatchEvent(new CustomEvent('cart-updated'));
          }
        })
        .catch(() => {});
      return;
    }

    handleAddToCart();
  });

  // Избранное
  if (addToFavBtn) {
    addToFavBtn.addEventListener('click', handleAddToFav);
  }

  /**
   * Поиск карточек товаров и вешаем открытие страницы
   */
  document.querySelectorAll('[data-product-id]').forEach(el => {
    el.addEventListener('click', (e) => {
      // Не открываем страницу при клике на кнопки корзины/избранного
      if (e.target.closest('.btn-cart, .list-btn-cart, .card-favorite-btn, .cart-qty-btn')) {
        return;
      }

      if (e.target.tagName === 'A' || e.target.closest('a')) {
        e.preventDefault();
      }

      const product = {
        id: parseInt(el.dataset.productId, 10),
        title: el.dataset.title || '',
        article: el.dataset.article || '',
        art_full: el.dataset.artFull || '',
        price: parseFloat(el.dataset.price) || 0,
        dlina: el.dataset.dlina || '',
        shirina: el.dataset.shirina || '',
        vysota: el.dataset.vysota || '',
        brand: el.dataset.brandName || '',
        country: el.dataset.countryName || '',
        moroz: parseInt(el.dataset.moroz, 10) || 0,
        description: el.dataset.description || '',
        images: el.dataset.images || '[]'
      };

      openPage(product);
    });
  });

  // Закрытие по кнопке
  if (closeBtn) closeBtn.addEventListener('click', closePage);

  // Закрытие по Esc
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && page.style.display !== 'none') {
      closePage();
    }
  });
});