document.addEventListener('DOMContentLoaded', () => {
  const popup = document.getElementById('productPopup');
  if (!popup) return;

  const overlay = popup.querySelector('.popup-overlay');
  const closeBtn = popup.querySelector('.popup-close-btn');
  const thumbsContainer = document.getElementById('thumbsContainer');
  const mainImg = document.getElementById('popupMainImg');

  // Поля попапа
  const titleEl = document.getElementById('popupProductTitle');
  const skuEl = document.getElementById('popupSku');
  const artFullEl = document.getElementById('popupArtFull');
  const priceEl = document.getElementById('popupPrice');
  const dimEl = document.getElementById('popupDimensions');
  const brandEl = document.getElementById('popupBrandCountry');
  const morozBlock = document.getElementById('popupMorozBlock');
  const descEl = document.getElementById('popupDescription');
  const addToCartBtn = document.getElementById('popupAddToCart');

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
    return 'products'; // по умолчанию — Урал Тойз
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
      console.warn('Не удалось распарсить data-images', e);
      return [];
    }
  }

  /**
   * Экранирование HTML-спецсимволов
   */
  function escapeHtml(str) {
    if (!str) return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  /**
   * Форматирование описания: экранируем HTML и заменяем \\n на <br>
   */
  function formatDescription(text) {
    if (!text) return '';
    return escapeHtml(String(text).trim())
      .replace(/\\\\n/g, '<br>')
      .replace(/\\n/g, '<br>');
  }

  /**
   * Рендер бейджей габаритов
   */
  function renderDimensions(dlina, shirina, vysota) {
    dimEl.innerHTML = '';
    const parts = [];
    if (dlina) parts.push(`Д: ${dlina}`);
    if (shirina) parts.push(`Ш: ${shirina}`);
    if (vysota) parts.push(`В: ${vysota}`);

    if (parts.length === 0) {
      dimEl.style.display = 'none';
      return;
    }

    dimEl.style.display = 'flex';
    parts.forEach(text => {
      const span = document.createElement('span');
      span.textContent = text;
      dimEl.appendChild(span);
    });
  }

  /**
   * Обновить состояние кнопки корзины в попапе
   */
  function updatePopupCartButton(qty) {
    const textSpan = addToCartBtn.querySelector('.btn-cart-text');
    const qtyControl = addToCartBtn.querySelector('.cart-qty-control');
    const qtyValue = addToCartBtn.querySelector('.cart-qty-value');

    if (qty > 0) {
      addToCartBtn.classList.add('in-cart');
      if (textSpan) textSpan.textContent = 'В корзине';
      if (qtyControl) {
        qtyControl.style.display = 'inline-flex';
        if (qtyValue) qtyValue.textContent = qty;
      }
    } else {
      addToCartBtn.classList.remove('in-cart');
      if (textSpan) textSpan.textContent = 'В корзину';
      if (qtyControl) qtyControl.style.display = 'none';
    }
  }

  /**
   * Загрузить состояние корзины для текущего товара
   */
  function loadCartStateForPopup() {
    if (!currentProductId) return;
    const cartKey = currentSource + '_' + currentProductId;

    fetch('/php/cart-favorite-handler.php?action=get_cart_map')
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          const map = data.map || {};
          const qty = map[cartKey] || 0;
          updatePopupCartButton(qty);
        }
      })
      .catch(() => {});
  }

  /**
   * Открытие попапа
   */
  function openPopup(product) {
    // Валидация
    if (!product || typeof product !== 'object') return;
    if (typeof product.id !== 'number' || product.id <= 0) return;

    // Сохраняем текущую позицию скролла
    savedScrollPosition = window.scrollY;

    currentProductId = product.id;
    currentSource = getCurrentSource();

    // Заголовок
    titleEl.textContent = product.title ? String(product.title).trim() : 'Товар';

    // Артикул и код
    skuEl.textContent = product.article ? 'Арт: ' + String(product.article).trim() : '';
    artFullEl.textContent = product.art_full ? 'Код: ' + String(product.art_full).trim() : '';

    // Цена
    const priceValue = typeof product.price === 'number' ? product.price : 0;
    priceEl.textContent = priceValue > 0
      ? new Intl.NumberFormat('ru-RU').format(priceValue) + ' ₽'
      : '';

    // Габариты
    renderDimensions(product.dlina, product.shirina, product.vysota);

    // Бренд и страна
    let brandCountryText = '';
    if (product.brand) brandCountryText += product.brand;
    if (product.country) {
      if (brandCountryText) brandCountryText += ', ';
      brandCountryText += product.country;
    }
    brandEl.textContent = brandCountryText;
    brandEl.style.display = brandCountryText ? 'block' : 'none';

    // Морозостойкость
    if (morozBlock) {
      morozBlock.style.display = product.moroz === 1 ? 'flex' : 'none';
    }

    // Описание — теперь через innerHTML с обработкой \\n
    descEl.innerHTML = formatDescription(product.description);

    // Сброс кнопки корзины
    addToCartBtn.dataset.productId = String(product.id);
    addToCartBtn.dataset.source = currentSource;
    updatePopupCartButton(0);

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

    // Сброс скролла внутри попапа
    const inner = popup.querySelector('.popup-inner');
    if (inner) inner.scrollTop = 0;

    // Открытие — НЕ меняем overflow, чтобы страница не прыгала
    popup.classList.add('active');
    popup.removeAttribute('hidden');
    // Фиксируем body на текущей позиции, чтобы не скроллилось под попапом
    document.body.style.top = `-${savedScrollPosition}px`;
    document.body.style.position = 'fixed';
    document.body.style.left = '0';
    document.body.style.right = '0';
    document.body.style.width = '100%';

    // Загружаем состояние корзины для этого товара
    loadCartStateForPopup();
  }

  /**
   * Переключение на выбранную миниатюру + автоскролл к активной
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
   * Закрытие попапа — восстанавливаем позицию скролла
   */
  function closePopup() {
    popup.classList.remove('active');
    
    // Восстанавливаем скролл
    document.body.style.position = '';
    document.body.style.top = '';
    document.body.style.left = '';
    document.body.style.right = '';
    document.body.style.width = '';
    window.scrollTo(0, savedScrollPosition);
    
    setTimeout(() => {
      popup.setAttribute('hidden', 'true');
    }, 300);
  }

  /**
   * Обработка добавления в корзину из попапа
   */
  function handleAddToCart() {
    const productId = parseInt(addToCartBtn.dataset.productId, 10);
    if (!productId) return;

    const source = addToCartBtn.dataset.source || 'products';
    const cartKey = source + '_' + productId;

    // Проверяем, есть ли уже в корзине
    fetch('/php/cart-favorite-handler.php?action=get_cart_map')
      .then(r => r.json())
      .then(data => {
        const map = data.map || {};
        const currentQty = map[cartKey] || 0;

        if (currentQty > 0) {
          // Уже в корзине — ничего не делаем
          return;
        }

        // Добавляем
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
          updatePopupCartButton(data.qty || 1);

          // Обновляем счётчик корзины
          if (typeof window.updateCartCount === 'function') {
            window.updateCartCount(data.totalItems || 0);
          }

          // Синхронизируем кнопки в сетке
          document.dispatchEvent(new CustomEvent('cart-updated'));
        }
      })
      .catch(err => {
        console.error(err);
      });
  }

  // =========================================
  // СЧЁТЧИК В ПОПАПЕ: +/-
  // =========================================
  addToCartBtn.addEventListener('click', (e) => {
    // Если клик по кнопкам +/- внутри счётчика
    if (e.target.closest('.cart-qty-btn')) {
      const qtyBtn = e.target.closest('.cart-qty-btn');
      const productId = parseInt(addToCartBtn.dataset.productId, 10);
      if (!productId) return;

      const source = addToCartBtn.dataset.source || 'products';
      const cartKey = source + '_' + productId;

      // Получаем текущее количество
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
            updatePopupCartButton(Math.max(0, newQty));
            if (typeof window.updateCartCount === 'function') {
              window.updateCartCount(resp.totalItems || 0);
            }
            document.dispatchEvent(new CustomEvent('cart-updated'));
          }
        })
        .catch(() => {});
      return;
    }

    // Обычный клик по кнопке — добавляем в корзину
    handleAddToCart();
  });

  /**
   * Поиск карточек товаров и вешаем открытие попапа
   */
  document.querySelectorAll('[data-product-id]').forEach(el => {
    el.addEventListener('click', (e) => {
      // Не открываем попап при клике на кнопки корзины/избранного внутри карточки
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

      openPopup(product);
    });
  });

  // Закрытие по оверлею
  if (overlay) overlay.addEventListener('click', closePopup);

  // Закрытие по кнопке
  if (closeBtn) closeBtn.addEventListener('click', closePopup);

  // Закрытие по Esc
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && popup.classList.contains('active')) {
      closePopup();
    }
  });
});