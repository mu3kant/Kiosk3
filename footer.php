<footer class="site-footer">
  <style>
    .site-footer {
      background: #fffdf5;
      color: #4a4a4a;
      padding: 24px 16px 20px;
      margin: 0 auto 0;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
      box-shadow: 0 -2px 20px rgba(0,0,0,0.04);
      border-top: 3px solid #FF7A45;
    }
    .footer-inner {
      max-width: 1100px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1fr 1fr 1.4fr;
      gap: 24px;
    }
    .footer-col-title {
      margin: 0 0 12px 0;
      font-size: 0.82rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-weight: 700;
      color: #FF7A45;
      padding-bottom: 6px;
      border-bottom: 2px solid #ffede3;
    }
    .footer-link {
      color: #555;
      text-decoration: none;
      font-size: 0.88rem;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 4px 0;
      transition: color 0.2s;
    }
    .footer-link:hover {
      color: #FF7A45;
    }
    .footer-nav {
      display: flex;
      flex-direction: column;
      gap: 2px;
    }
    .footer-contact-row {
      display: flex;
      align-items: flex-start;
      gap: 8px;
      font-size: 0.88rem;
      line-height: 1.5;
      color: #555;
      padding: 4px 0;
    }
    .footer-contact-row strong {
      color: #2c3e50;
      display: block;
      font-size: 0.78rem;
      text-transform: uppercase;
      letter-spacing: 0.5px;
      opacity: 0.7;
    }
    .footer-icon {
      width: 18px;
      height: 18px;
      flex-shrink: 0;
      margin-top: 2px;
      opacity: 0.6;
    }
    .footer-divider {
      height: 1px;
      background: linear-gradient(to right, transparent, #ffede3, transparent);
      margin: 20px auto;
      max-width: 600px;
    }
    .footer-slogan {
      text-align: center;
      font-size: 0.9rem;
      color: #FF7A45;
      font-weight: 600;
      margin: 0 0 4px;
    }
    .footer-slogan-sub {
      text-align: center;
      font-size: 0.78rem;
      color: #999;
      margin: 0;
    }
    .footer-copy {
      text-align: center;
      font-size: 0.78rem;
      color: #aaa;
      margin-top: 14px;
      padding-top: 14px;
      border-top: 1px solid #f5f0e8;
    }

    @media (max-width: 768px) {
      .footer-inner {
        grid-template-columns: 1fr 1fr;
        gap: 20px;
      }
      .site-footer {
        padding: 20px 14px 16px;
      }
    }
    @media (max-width: 480px) {
      .footer-inner {
        grid-template-columns: 1fr;
        gap: 18px;
      }
      .footer-col-title {
        margin-bottom: 8px;
      }
      .footer-nav {
        gap: 0;
      }
    }
  </style>

  <div class="footer-inner">
    <!-- Информация -->
    <div>
      <h4 class="footer-col-title">📄 Информация</h4>
      <nav class="footer-nav">
        <a href="https://mini-city.ru/pages/oferta" class="footer-link">
          <img src="icon/policy.svg" alt="" class="footer-icon"> Публичная оферта
        </a>
        <a href="https://mini-city.ru/pages/payment" class="footer-link">
          <img src="icon/pay.svg" alt="" class="footer-icon"> Оплата
        </a>
        <a href="https://mini-city.ru/pages/shipping" class="footer-link">
          <img src="icon/deliver.svg" alt="" class="footer-icon"> Доставка
        </a>
      </nav>
    </div>

    <!-- Соцсети -->
    <div>
      <h4 class="footer-col-title">🌐 Мы в сети</h4>
      <nav class="footer-nav">
        <a href="https://vk.com/mini_city_ru" target="_blank" rel="noopener noreferrer" class="footer-link">
          <img src="icon/vk.svg" alt="" class="footer-icon"> ВКонтакте
        </a>
      </nav>
    </div>

    <!-- Контакты -->
    <div>
      <h4 class="footer-col-title">📞 Контакты</h4>
      <div class="footer-contact-row">
        <img src="icon/phone.svg" alt="" class="footer-icon">
        <div>
          <strong>Телефон</strong>
          +7 927 239‑61‑74
        </div>
      </div>
      <div class="footer-contact-row">
        <img src="icon/location.svg" alt="" class="footer-icon">
        <div>
          <strong>Адрес</strong>
          г. Уфа, ул. Машиностроителей, 21/1
        </div>
      </div>
      <div class="footer-contact-row">
        <img src="icon/site.svg" alt="" class="footer-icon">
        <div>
          <strong>Сайт</strong>
          mini-city.ru
        </div>
      </div>
    </div>
  </div>

  <div class="footer-divider"></div>

  <p class="footer-slogan">✨ Пусть детство будет волшебным!</p>
  <p class="footer-slogan-sub">«Город Детства» — где рождаются счастливые моменты ❤️</p>

  <p class="footer-copy">© 2026 ООО «Город Детства». Все права защищены.</p>
</footer>

<?php include __DIR__ . '/inc/tracker.php'; ?>