<?php
session_start();
// catalog-landing.php — промежуточная страница каталога
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Каталог — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .catalog-landing {
            max-width: 900px;
            margin: 0 auto;
            padding: 60px 20px;
            text-align: center;
        }

        .catalog-landing h1 {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            color: #1a1a1a;
            margin-bottom: 12px;
            font-weight: 800;
        }

        .catalog-landing .subtitle {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 48px;
            line-height: 1.5;
        }

        .catalog-choices {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            max-width: 700px;
            margin: 0 auto;
        }

        .catalog-choice-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 48px 28px;
            border-radius: 20px;
            text-decoration: none;
            color: #fff;
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
            min-height: 260px;
        }

        .catalog-choice-card::before {
            content: '';
            position: absolute;
            inset: 0;
            opacity: 0;
            transition: opacity 0.35s ease;
            border-radius: 20px;
        }

        .catalog-choice-card:hover {
            transform: translateY(-6px);
        }

        .catalog-choice-card.order-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.35);
        }

        .catalog-choice-card.order-card:hover {
            box-shadow: 0 20px 50px rgba(102, 126, 234, 0.5);
        }

        .catalog-choice-card.instock-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            box-shadow: 0 12px 35px rgba(245, 87, 108, 0.35);
        }

        .catalog-choice-card.instock-card:hover {
            box-shadow: 0 20px 50px rgba(245, 87, 108, 0.5);
        }

        .catalog-choice-card .icon-wrap {
            width: 64px;
            height: 64px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            transition: transform 0.35s ease;
        }

        .catalog-choice-card:hover .icon-wrap {
            transform: scale(1.1);
        }

        .catalog-choice-card .icon-wrap svg {
            width: 32px;
            height: 32px;
        }

        .catalog-choice-card .card-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .catalog-choice-card .card-desc {
            font-size: 0.95rem;
            opacity: 0.85;
            line-height: 1.5;
        }

        .catalog-choice-card .card-badge {
            margin-top: 20px;
            padding: 6px 16px;
            border-radius: 20px;
            background: rgba(255,255,255,0.2);
            font-size: 0.85rem;
            font-weight: 500;
        }

        @media (max-width: 600px) {
            .catalog-landing {
                padding: 40px 16px;
            }

            .catalog-choices {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .catalog-choice-card {
                padding: 36px 20px;
                min-height: 200px;
            }

            .catalog-choice-card .card-title {
                font-size: 1.3rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="page-content">
        <div class="catalog-landing">
            <h1>Каталог товаров</h1>
            <p class="subtitle">Выберите категорию товаров, которая вас интересует</p>

            <div class="catalog-choices">
                <a href="/catalog.php" class="catalog-choice-card order-card">
                    <div class="icon-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                    </div>
                    <span class="card-title">Товары под заказ</span>
                    <span class="card-desc">Широкий ассортимент игрушек и творчества с доставкой</span>
                    <span class="card-badge">Весь ассортимент</span>
                </a>

                <a href="/instock.php" class="catalog-choice-card instock-card">
                    <div class="icon-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                    <span class="card-title">Товары в наличии</span>
                    <span class="card-desc">Товары, доступные для быстрого заказа прямо сейчас</span>
                    <span class="card-badge">Быстрая отправка</span>
                </a>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>