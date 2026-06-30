<?php
session_start();
// stock.php
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Акции — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include 'header.php'; ?>
    <main class="page-content">
        <div class="page-content" style="max-width: 900px; margin: 0 auto; padding: 20px;">
            <div style="background: #fff; border-radius: 20px; box-shadow: 0 8px 30px rgba(0,0,0,0.08); padding: 60px 40px; text-align: center;">
                <div style="font-size: 4rem; margin-bottom: 20px;">🎉</div>
                <h1 style="color: #2c3e50; font-size: 2rem; margin: 0 0 16px;">Акции и скидки</h1>
                <p style="color: #888; font-size: 1.1rem; max-width: 500px; margin: 0 auto 24px;">
                    Следите за новостями в нашем сообществе ВКонтакте — там мы публикуем акции, скидки и специальные предложения!
                </p>
                <a href="https://vk.com/mini_city_ru" style="display: inline-block; background: #e67e22; color: #fff; padding: 14px 36px; border-radius: 12px; text-decoration: none; font-weight: 700; font-size: 1.1rem; transition: background 0.2s;" target="_blank">👉 Подписаться на новости</a>
            </div>
        </div>
    </main>
    <?php include 'footer.php'; ?>
</body>
</html>