<?php
session_start();
// catalog-landing.php — промежуточная страница каталога
?><!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Каталог — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .catalog-landing {
            max-width: 1000px;
            margin: 0 auto;
            padding: 60px 20px;
            text-align: center;
        }

        .catalog-landing h1 {
            font-size: clamp(1.8rem, 4vw, 2.5rem);
            margin-bottom: 12px;
            font-weight: 900;
            background: var(--gradient-sunset);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .catalog-landing .subtitle {
            font-size: 1.1rem;
            color: var(--text-secondary);
            margin-bottom: 48px;
            line-height: 1.5;
            font-weight: 600;
        }

        .catalog-choices {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 20px;
            max-width: 900px;
            margin: 0 auto;
        }

        .catalog-choice-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 24px;
            border-radius: var(--radius-xl);
            text-decoration: none;
            color: #fff;
            transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
            min-height: 260px;
        }

        .catalog-choice-card:hover {
            transform: translateY(-6px);
        }

        .catalog-choice-card.order-card {
            background: var(--gradient-ocean);
            box-shadow: var(--shadow-purple);
        }

        .catalog-choice-card.order-card:hover {
            box-shadow: 0 20px 50px rgba(123, 47, 247, 0.5);
        }

        .catalog-choice-card.instock-card {
            background: var(--gradient-pink);
            box-shadow: var(--shadow-pink);
        }

        .catalog-choice-card.instock-card:hover {
            box-shadow: 0 20px 50px rgba(255, 107, 157, 0.5);
        }

        .catalog-choice-card.digital-card {
            background: linear-gradient(135deg, #00B4D8, #0077B6);
            box-shadow: 0 8px 30px rgba(0, 180, 216, 0.3);
        }

        .catalog-choice-card.digital-card:hover {
            box-shadow: 0 20px 50px rgba(0, 180, 216, 0.5);
        }

        .catalog-choice-card .icon-wrap {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: rgba(255,255,255,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            transition: transform 0.35s ease;
        }

        .catalog-choice-card:hover .icon-wrap {
            transform: scale(1.1) rotate(-5deg);
        }

        .catalog-choice-card .icon-wrap svg {
            width: 36px;
            height: 36px;
        }

        .catalog-choice-card .card-title {
            font-size: 1.4rem;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .catalog-choice-card .card-desc {
            font-size: 0.9rem;
            opacity: 0.85;
            line-height: 1.5;
        }

        .catalog-choice-card .card-badge {
            margin-top: 20px;
            padding: 8px 20px;
            border-radius: var(--radius-full);
            background: rgba(255,255,255,0.2);
            font-size: 0.85rem;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .catalog-landing {
                padding: 40px 16px;
            }

            .catalog-choices {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .catalog-choice-card {
                padding: 32px 20px;
                min-height: 200px;
            }

            .catalog-choice-card .card-title {
                font-size: 1.2rem;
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

                <a href="/digital.php" class="catalog-choice-card digital-card">
                    <div class="icon-wrap">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                            <rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect>
                            <line x1="8" y1="21" x2="16" y2="21"></line>
                            <line x1="12" y1="17" x2="12" y2="21"></line>
                        </svg>
                    </div>
                    <span class="card-title">Цифровые товары</span>
                    <span class="card-desc">Обучающие программы, пособия, шаблоны и многое другое</span>
                    <span class="card-badge">Мгновенное получение</span>
                </a>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>