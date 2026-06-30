<?php
session_start();
// game-zone.php — интерактивные развивающие игры для детей
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Игровая зона — развивающие игры для детей — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .games-page {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .games-header {
            text-align: center;
            margin-bottom: 32px;
        }

        .games-header h1 {
            font-size: 2rem;
            color: #2c3e50;
            margin: 0 0 8px;
        }

        .games-header p {
            color: #888;
            font-size: 1.05rem;
        }

        /* Переключатель игр */
        .games-tabs {
            display: flex;
            gap: 10px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 32px;
        }

        .games-tab {
            padding: 12px 24px;
            border-radius: 12px;
            border: 2px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            font-weight: 600;
            font-size: 1rem;
            transition: all 0.25s ease;
            color: #555;
        }

        .games-tab:hover {
            border-color: #FF7A45;
            color: #FF7A45;
        }

        .games-tab.active {
            background: #FF7A45;
            border-color: #FF7A45;
            color: #fff;
            box-shadow: 0 4px 15px rgba(255,122,69,0.3);
        }

        .games-tab .tab-emoji {
            margin-right: 6px;
        }

        /* Контейнер игры */
        .game-container {
            display: none;
            background: #fff;
            border-radius: 24px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            padding: 32px;
            min-height: 400px;
        }

        .game-container.active {
            display: block;
        }

        .game-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .game-header h2 {
            font-size: 1.5rem;
            color: #2c3e50;
            margin: 0 0 6px;
        }

        .game-header p {
            color: #888;
            font-size: 0.95rem;
            margin: 0;
        }

        .game-stats {
            display: flex;
            justify-content: center;
            gap: 24px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .game-stat {
            background: #f8f9fa;
            padding: 8px 18px;
            border-radius: 10px;
            font-size: 0.95rem;
            color: #555;
        }

        .game-stat strong {
            color: #2c3e50;
        }

        /* ========== ИГРА 1: МЕМОРИ (Найди пару) ========== */
        .memory-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            max-width: 500px;
            margin: 0 auto;
        }

        .memory-card {
            aspect-ratio: 1;
            border-radius: 16px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            background: linear-gradient(135deg, #667eea, #764ba2);
            transition: all 0.3s ease;
            border: 3px solid transparent;
            user-select: none;
        }

        .memory-card:hover {
            transform: scale(1.03);
        }

        .memory-card.flipped {
            background: #fff;
            border-color: #667eea;
            box-shadow: 0 4px 15px rgba(102,126,234,0.2);
        }

        .memory-card.matched {
            background: #e8f5e9;
            border-color: #4CAF50;
            cursor: default;
            opacity: 0.7;
            transform: scale(0.95);
        }

        .memory-card .card-back {
            color: #fff;
            font-size: 1.8rem;
        }

        .memory-card.flipped .card-back,
        .memory-card.matched .card-back {
            display: none;
        }

        /* ========== ИГРА 2: УГАДАЙ ЦВЕТ ========== */
        .color-game-area {
            text-align: center;
        }

        .color-display {
            width: 200px;
            height: 200px;
            border-radius: 24px;
            margin: 0 auto 24px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
            transition: background 0.5s ease;
        }

        .color-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .color-option {
            width: 80px;
            height: 80px;
            border-radius: 16px;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .color-option:hover {
            transform: scale(1.1);
        }

        .color-option:active {
            transform: scale(0.95);
        }

        .color-option.selected {
            border-color: #333;
            box-shadow: 0 0 0 3px #fff, 0 0 0 5px #333;
        }

        /* ========== ИГРА 3: ПОСЧИТАЙ ========== */
        .count-game-area {
            text-align: center;
        }

        .count-items {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            justify-content: center;
            font-size: 3rem;
            margin-bottom: 24px;
            min-height: 100px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 16px;
        }

        .count-item {
            animation: bounceIn 0.3s ease;
        }

        @keyframes bounceIn {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .count-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .count-option {
            width: 70px;
            height: 70px;
            border-radius: 16px;
            border: 2px solid #e0e0e0;
            background: #fff;
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .count-option:hover {
            border-color: #FF7A45;
            color: #FF7A45;
        }

        .count-option:active {
            transform: scale(0.95);
        }

        /* ========== ИГРА 4: ПАЗЛ (Собери картинку) ========== */
        .puzzle-area {
            text-align: center;
        }

        .puzzle-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 4px;
            max-width: 300px;
            margin: 0 auto 20px;
            background: #f0f0f0;
            padding: 4px;
            border-radius: 12px;
        }

        .puzzle-piece {
            aspect-ratio: 1;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            background: #fff;
            transition: all 0.2s ease;
            border: 2px solid #e0e0e0;
            user-select: none;
        }

        .puzzle-piece:hover {
            border-color: #FF7A45;
            transform: scale(1.02);
        }

        .puzzle-piece.empty {
            background: transparent;
            border-color: transparent;
            cursor: default;
        }

        .puzzle-piece.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
        }

        /* ========== ИГРА 5: АЛФАВИТ ========== */
        .alphabet-area {
            text-align: center;
        }

        .alphabet-letter {
            font-size: 6rem;
            font-weight: 800;
            color: #667eea;
            margin-bottom: 20px;
            line-height: 1;
            text-shadow: 0 4px 15px rgba(102,126,234,0.3);
        }

        .alphabet-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .alphabet-option {
            width: 100px;
            height: 100px;
            border-radius: 16px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }

        .alphabet-option:hover {
            border-color: #667eea;
            transform: scale(1.1);
        }

        .alphabet-option.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
        }

        .alphabet-option.wrong {
            border-color: #e53935;
            background: #ffebee;
        }

        /* ========== ИГРА 6: ФИГУРЫ ========== */
        .shapes-area {
            text-align: center;
        }

        .shape-display {
            font-size: 6rem;
            margin-bottom: 20px;
            line-height: 1;
        }

        .shape-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .shape-option {
            padding: 14px 28px;
            border-radius: 14px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            transition: all 0.2s ease;
        }

        .shape-option:hover {
            border-color: #FF7A45;
            color: #FF7A45;
        }

        .shape-option.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
            color: #2e7d32;
        }

        .shape-option.wrong {
            border-color: #e53935;
            background: #ffebee;
            color: #c62828;
        }

        /* ========== ИГРА 7: БОЛЬШЕ-МЕНЬШЕ ========== */
        .compare-area {
            text-align: center;
        }

        .compare-numbers {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
            font-size: 4rem;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .compare-number {
            width: 120px;
            height: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 20px;
        }

        .compare-sign {
            font-size: 3rem;
            color: #FF7A45;
            width: 60px;
            text-align: center;
        }

        .compare-options {
            display: flex;
            gap: 16px;
            justify-content: center;
        }

        .compare-option {
            width: 80px;
            height: 80px;
            border-radius: 16px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .compare-option:hover {
            border-color: #FF7A45;
            color: #FF7A45;
        }

        .compare-option.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
        }

        .compare-option.wrong {
            border-color: #e53935;
            background: #ffebee;
        }

        /* ========== ИГРА 8: КРЕСТИКИ-НОЛИКИ ========== */
        .tictactoe-area {
            text-align: center;
        }

        .ttt-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 8px;
            max-width: 300px;
            margin: 0 auto 20px;
        }

        .ttt-cell {
            aspect-ratio: 1;
            border-radius: 12px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3.5rem;
            font-weight: 700;
            transition: all 0.2s ease;
            user-select: none;
        }

        .ttt-cell:hover {
            border-color: #FF7A45;
        }

        .ttt-cell.x {
            color: #667eea;
        }

        .ttt-cell.o {
            color: #FF7A45;
        }

        .ttt-cell.win {
            background: #e8f5e9;
            border-color: #4CAF50;
        }

        .ttt-status {
            font-size: 1.2rem;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 12px;
        }

        /* ========== ИГРА 9: НАЙДИ ЛИШНЕЕ ========== */
        .odd-area {
            text-align: center;
        }

        .odd-items {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .odd-item {
            width: 100px;
            height: 100px;
            border-radius: 16px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            transition: all 0.2s ease;
        }

        .odd-item:hover {
            border-color: #FF7A45;
            transform: scale(1.05);
        }

        .odd-item.selected {
            border-color: #4CAF50;
            background: #e8f5e9;
        }

        .odd-item.wrong {
            border-color: #e53935;
            background: #ffebee;
        }

        /* ========== ИГРА 10: ПРОДОЛЖИ РЯД ========== */
        .pattern-area {
            text-align: center;
        }

        .pattern-row {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .pattern-item {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .pattern-item.empty {
            border: 2px dashed #FF7A45;
            background: #fff8f5;
        }

        .pattern-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .pattern-option {
            width: 70px;
            height: 70px;
            border-radius: 12px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            transition: all 0.2s ease;
        }

        .pattern-option:hover {
            border-color: #FF7A45;
            transform: scale(1.1);
        }

        .pattern-option.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
        }

        .pattern-option.wrong {
            border-color: #e53935;
            background: #ffebee;
        }

        /* ========== ИГРА 11: СОБЕРИ СЛОВО ========== */
        .word-area {
            text-align: center;
        }

        .word-hint {
            font-size: 3rem;
            margin-bottom: 16px;
        }

        .word-letters {
            display: flex;
            gap: 8px;
            justify-content: center;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .word-letter {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #2c3e50;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .word-letter:hover {
            border-color: #667eea;
        }

        .word-letter.used {
            opacity: 0.3;
            cursor: default;
        }

        .word-answer {
            display: flex;
            gap: 6px;
            justify-content: center;
            margin-bottom: 16px;
            min-height: 50px;
        }

        .word-slot {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            border: 2px dashed #ccc;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            color: #667eea;
            background: #f8f9fa;
        }

        .word-slot.filled {
            border-style: solid;
            border-color: #667eea;
            background: #eef0ff;
        }

        /* ========== ИГРА 12: УГАДАЙ ЖИВОТНОЕ ========== */
        .animal-area {
            text-align: center;
        }

        .animal-emoji {
            font-size: 6rem;
            margin-bottom: 16px;
            line-height: 1;
        }

        .animal-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .animal-option {
            padding: 14px 28px;
            border-radius: 14px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            font-size: 1.1rem;
            font-weight: 600;
            color: #2c3e50;
            transition: all 0.2s ease;
        }

        .animal-option:hover {
            border-color: #FF7A45;
            color: #FF7A45;
        }

        .animal-option.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
            color: #2e7d32;
        }

        .animal-option.wrong {
            border-color: #e53935;
            background: #ffebee;
            color: #c62828;
        }

        /* ========== ИГРА 13: МАТЕМАТИКА ========== */
        .math-area {
            text-align: center;
        }

        .math-example {
            font-size: 4rem;
            font-weight: 800;
            color: #2c3e50;
            margin-bottom: 20px;
        }

        .math-options {
            display: flex;
            gap: 12px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .math-option {
            width: 80px;
            height: 80px;
            border-radius: 16px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            font-size: 1.8rem;
            font-weight: 700;
            color: #2c3e50;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .math-option:hover {
            border-color: #FF7A45;
            color: #FF7A45;
        }

        .math-option.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
            color: #2e7d32;
        }

        .math-option.wrong {
            border-color: #e53935;
            background: #ffebee;
            color: #c62828;
        }

        /* ========== ИГРА 14: НАЙДИ ТЕНЬ ========== */
        .shadow-area {
            text-align: center;
        }

        .shadow-item {
            font-size: 5rem;
            margin-bottom: 16px;
            line-height: 1;
        }

        .shadow-options {
            display: flex;
            gap: 16px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .shadow-option {
            width: 100px;
            height: 100px;
            border-radius: 16px;
            border: 3px solid #e0e0e0;
            background: #fff;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            transition: all 0.2s ease;
            filter: brightness(0);
        }

        .shadow-option:hover {
            border-color: #FF7A45;
            transform: scale(1.05);
        }

        .shadow-option.correct {
            border-color: #4CAF50;
            background: #e8f5e9;
            filter: none;
        }

        .shadow-option.wrong {
            border-color: #e53935;
            background: #ffebee;
        }

        /* Кнопка рестарта */
        .btn-restart {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 28px;
            background: #FF7A45;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            margin-top: 16px;
        }

        .btn-restart:hover {
            background: #e6673a;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(255,122,69,0.3);
        }

        /* Сообщение о победе */
        .win-message {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            border-radius: 16px;
            margin-top: 20px;
            display: none;
        }

        .win-message.show {
            display: block;
            animation: bounceIn 0.5s ease;
        }

        .win-message .win-emoji {
            font-size: 3rem;
            display: block;
            margin-bottom: 8px;
        }

        .win-message .win-text {
            font-size: 1.2rem;
            font-weight: 700;
            color: #2e7d32;
        }

        /* Адаптив */
        @media (max-width: 600px) {
            .memory-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 8px;
            }

            .memory-card {
                font-size: 1.8rem;
            }

            .color-display {
                width: 150px;
                height: 150px;
            }

            .color-option {
                width: 60px;
                height: 60px;
            }

            .game-container {
                padding: 20px 16px;
            }

            .games-tab {
                padding: 10px 16px;
                font-size: 0.9rem;
            }

            .alphabet-letter,
            .shape-display,
            .animal-emoji {
                font-size: 4rem;
            }

            .compare-numbers {
                font-size: 2.5rem;
            }

            .compare-number {
                width: 80px;
                height: 80px;
            }

            .math-example {
                font-size: 2.5rem;
            }

            .odd-item {
                width: 70px;
                height: 70px;
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="page-content">
        <div class="games-page">
            <div class="games-header">
                <div style="font-size: 3rem; margin-bottom: 8px;">🎮</div>
                <h1>Игровая зона</h1>
                <p>Развивающие игры для детей — играйте и учитесь вместе с нами!</p>
            </div>

            <!-- Вкладки игр -->
            <div class="games-tabs">
                <button class="games-tab active" data-game="memory">
                    <span class="tab-emoji">🧠</span> Найди пару
                </button>
                <button class="games-tab" data-game="color">
                    <span class="tab-emoji">🎨</span> Угадай цвет
                </button>
                <button class="games-tab" data-game="count">
                    <span class="tab-emoji">🔢</span> Посчитай
                </button>
                <button class="games-tab" data-game="puzzle">
                    <span class="tab-emoji">🧩</span> Собери картинку
                </button>
                <button class="games-tab" data-game="alphabet">
                    <span class="tab-emoji">🔤</span> Алфавит
                </button>
                <button class="games-tab" data-game="shapes">
                    <span class="tab-emoji">🔷</span> Фигуры
                </button>
                <button class="games-tab" data-game="compare">
                    <span class="tab-emoji">⚖️</span> Больше-меньше
                </button>
                <button class="games-tab" data-game="tictactoe">
                    <span class="tab-emoji">❌</span> Крестики-нолики
                </button>
                <button class="games-tab" data-game="oddone">
                    <span class="tab-emoji">🔍</span> Найди лишнее
                </button>
                <button class="games-tab" data-game="pattern">
                    <span class="tab-emoji">📊</span> Продолжи ряд
                </button>
                <button class="games-tab" data-game="word">
                    <span class="tab-emoji">📝</span> Собери слово
                </button>
                <button class="games-tab" data-game="animal">
                    <span class="tab-emoji">🐾</span> Угадай животное
                </button>
                <button class="games-tab" data-game="math">
                    <span class="tab-emoji">🧮</span> Математика
                </button>
                <button class="games-tab" data-game="shadow">
                    <span class="tab-emoji">🌓</span> Найди тень
                </button>
            </div>

            <!-- ===== ИГРА 1: МЕМОРИ ===== -->
            <div class="game-container active" id="game-memory">
                <div class="game-header">
                    <h2>🧠 Найди пару</h2>
                    <p>Найди все пары одинаковых картинок. Тренируй память!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Ходов: <strong id="memoryMoves">0</strong></div>
                    <div class="game-stat">Найдено: <strong id="memoryFound">0</strong>/8</div>
                </div>
                <div class="memory-grid" id="memoryGrid"></div>
                <div class="win-message" id="memoryWin">
                    <span class="win-emoji">🎉</span>
                    <span class="win-text">Поздравляем! Ты нашёл все пары за <span id="memoryFinalMoves">0</span> ходов!</span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartMemory()">🔄 Начать заново</button>
                </div>
            </div>

            <!-- ===== ИГРА 2: УГАДАЙ ЦВЕТ ===== -->
            <div class="game-container" id="game-color">
                <div class="game-header">
                    <h2>🎨 Угадай цвет</h2>
                    <p>Посмотри на цвет и выбери правильное название!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="colorScore">0</strong></div>
                </div>
                <div class="color-game-area">
                    <div class="color-display" id="colorDisplay"></div>
                    <div class="color-options" id="colorOptions"></div>
                </div>
                <div class="win-message" id="colorWin">
                    <span class="win-emoji">🌟</span>
                    <span class="win-text">Молодец! Правильно! Счёт: <span id="colorFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartColorGame()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 3: ПОСЧИТАЙ ===== -->
            <div class="game-container" id="game-count">
                <div class="game-header">
                    <h2>🔢 Посчитай</h2>
                    <p>Сосчитай, сколько предметов на картинке, и выбери правильный ответ!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="countScore">0</strong></div>
                </div>
                <div class="count-game-area">
                    <div class="count-items" id="countItems"></div>
                    <div class="count-options" id="countOptions"></div>
                </div>
                <div class="win-message" id="countWin">
                    <span class="win-emoji">🎯</span>
                    <span class="win-text">Верно! Счёт: <span id="countFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartCountGame()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 4: ПАЗЛ ===== -->
            <div class="game-container" id="game-puzzle">
                <div class="game-header">
                    <h2>🧩 Собери картинку</h2>
                    <p>Переставляй кусочки, чтобы собрать картинку!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Ходов: <strong id="puzzleMoves">0</strong></div>
                </div>
                <div class="puzzle-area">
                    <div class="puzzle-grid" id="puzzleGrid"></div>
                </div>
                <div class="win-message" id="puzzleWin">
                    <span class="win-emoji">🧩</span>
                    <span class="win-text">Ура! Ты собрал картинку за <span id="puzzleFinalMoves">0</span> ходов!</span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartPuzzle()">🔄 Перемешать</button>
                </div>
            </div>

            <!-- ===== ИГРА 5: АЛФАВИТ ===== -->
            <div class="game-container" id="game-alphabet">
                <div class="game-header">
                    <h2>🔤 Алфавит</h2>
                    <p>Посмотри на букву и выбери картинку, которая с неё начинается!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="alphabetScore">0</strong></div>
                </div>
                <div class="alphabet-area">
                    <div class="alphabet-letter" id="alphabetLetter">А</div>
                    <div class="alphabet-options" id="alphabetOptions"></div>
                </div>
                <div class="win-message" id="alphabetWin">
                    <span class="win-emoji">🌟</span>
                    <span class="win-text">Отлично! Счёт: <span id="alphabetFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartAlphabet()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 6: ФИГУРЫ ===== -->
            <div class="game-container" id="game-shapes">
                <div class="game-header">
                    <h2>🔷 Геометрические фигуры</h2>
                    <p>Угадай, как называется фигура!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="shapesScore">0</strong></div>
                </div>
                <div class="shapes-area">
                    <div class="shape-display" id="shapeDisplay">⬛</div>
                    <div class="shape-options" id="shapeOptions"></div>
                </div>
                <div class="win-message" id="shapesWin">
                    <span class="win-emoji">⭐</span>
                    <span class="win-text">Правильно! Счёт: <span id="shapesFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartShapes()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 7: БОЛЬШЕ-МЕНЬШЕ ===== -->
            <div class="game-container" id="game-compare">
                <div class="game-header">
                    <h2>⚖️ Больше-меньше</h2>
                    <p>Сравни два числа и выбери правильный знак!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="compareScore">0</strong></div>
                </div>
                <div class="compare-area">
                    <div class="compare-numbers">
                        <div class="compare-number" id="compareNum1">5</div>
                        <div class="compare-sign" id="compareSign">?</div>
                        <div class="compare-number" id="compareNum2">3</div>
                    </div>
                    <div class="compare-options" id="compareOptions"></div>
                </div>
                <div class="win-message" id="compareWin">
                    <span class="win-emoji">🎯</span>
                    <span class="win-text">Верно! Счёт: <span id="compareFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartCompare()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 8: КРЕСТИКИ-НОЛИКИ ===== -->
            <div class="game-container" id="game-tictactoe">
                <div class="game-header">
                    <h2>❌ Крестики-нолики</h2>
                    <p>Сыграй против компьютера! Поставь три в ряд!</p>
                </div>
                <div class="tictactoe-area">
                    <div class="ttt-status" id="tttStatus">Твой ход (X)</div>
                    <div class="ttt-grid" id="tttGrid"></div>
                </div>
                <div class="win-message" id="tttWin">
                    <span class="win-emoji">🏆</span>
                    <span class="win-text" id="tttWinText">Ты победил!</span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartTicTacToe()">🔄 Новая игра</button>
                </div>
            </div>

            <!-- ===== ИГРА 9: НАЙДИ ЛИШНЕЕ ===== -->
            <div class="game-container" id="game-oddone">
                <div class="game-header">
                    <h2>🔍 Найди лишнее</h2>
                    <p>Среди предметов найди один лишний!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="oddScore">0</strong></div>
                </div>
                <div class="odd-area">
                    <div class="odd-items" id="oddItems"></div>
                </div>
                <div class="win-message" id="oddWin">
                    <span class="win-emoji">🎯</span>
                    <span class="win-text">Молодец! Счёт: <span id="oddFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartOddOne()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 10: ПРОДОЛЖИ РЯД ===== -->
            <div class="game-container" id="game-pattern">
                <div class="game-header">
                    <h2>📊 Продолжи ряд</h2>
                    <p>Найди закономерность и выбери следующий элемент!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="patternScore">0</strong></div>
                </div>
                <div class="pattern-area">
                    <div class="pattern-row" id="patternRow"></div>
                    <div class="pattern-options" id="patternOptions"></div>
                </div>
                <div class="win-message" id="patternWin">
                    <span class="win-emoji">🧩</span>
                    <span class="win-text">Правильно! Счёт: <span id="patternFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartPattern()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 11: СОБЕРИ СЛОВО ===== -->
            <div class="game-container" id="game-word">
                <div class="game-header">
                    <h2>📝 Собери слово</h2>
                    <p>Переставь буквы, чтобы получилось правильное слово!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="wordScore">0</strong></div>
                </div>
                <div class="word-area">
                    <div class="word-hint" id="wordHint">🍎</div>
                    <div class="word-answer" id="wordAnswer"></div>
                    <div class="word-letters" id="wordLetters"></div>
                </div>
                <div class="win-message" id="wordWin">
                    <span class="win-emoji">📖</span>
                    <span class="win-text">Верно! Счёт: <span id="wordFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartWordGame()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 12: УГАДАЙ ЖИВОТНОЕ ===== -->
            <div class="game-container" id="game-animal">
                <div class="game-header">
                    <h2>🐾 Угадай животное</h2>
                    <p>Посмотри на эмодзи и угадай, кто это!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="animalScore">0</strong></div>
                </div>
                <div class="animal-area">
                    <div class="animal-emoji" id="animalEmoji">🐶</div>
                    <div class="animal-options" id="animalOptions"></div>
                </div>
                <div class="win-message" id="animalWin">
                    <span class="win-emoji">🌟</span>
                    <span class="win-text">Правильно! Счёт: <span id="animalFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartAnimalGame()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 13: МАТЕМАТИКА ===== -->
            <div class="game-container" id="game-math">
                <div class="game-header">
                    <h2>🧮 Математика</h2>
                    <p>Реши пример и выбери правильный ответ!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="mathScore">0</strong></div>
                </div>
                <div class="math-area">
                    <div class="math-example" id="mathExample">2 + 3 = ?</div>
                    <div class="math-options" id="mathOptions"></div>
                </div>
                <div class="win-message" id="mathWin">
                    <span class="win-emoji">🏅</span>
                    <span class="win-text">Молодец! Счёт: <span id="mathFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartMathGame()">🔄 Сыграть ещё</button>
                </div>
            </div>

            <!-- ===== ИГРА 14: НАЙДИ ТЕНЬ ===== -->
            <div class="game-container" id="game-shadow">
                <div class="game-header">
                    <h2>🌓 Найди тень</h2>
                    <p>Посмотри на предмет и найди его тень!</p>
                </div>
                <div class="game-stats">
                    <div class="game-stat">Счёт: <strong id="shadowScore">0</strong></div>
                </div>
                <div class="shadow-area">
                    <div class="shadow-item" id="shadowItem">🍎</div>
                    <div class="shadow-options" id="shadowOptions"></div>
                </div>
                <div class="win-message" id="shadowWin">
                    <span class="win-emoji">🌟</span>
                    <span class="win-text">Правильно! Счёт: <span id="shadowFinalScore">0</span></span>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <button class="btn-restart" onclick="restartShadowGame()">🔄 Сыграть ещё</button>
                </div>
            </div>
        </div>
    </main>

    <?php include 'footer.php'; ?>

    <script>
    // =============================================
    // ИГРА 1: МЕМОРИ (Найди пару)
    // =============================================
    const memoryEmojis = ['🐶', '🐱', '🐼', '🦊', '🐸', '🐵', '🦄', '🐙'];
    let memoryCards = [];
    let memoryFlipped = [];
    let memoryLocked = false;
    let memoryMoves = 0;
    let memoryFound = 0;

    function initMemory() {
        memoryCards = [...memoryEmojis, ...memoryEmojis];
        for (let i = memoryCards.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [memoryCards[i], memoryCards[j]] = [memoryCards[j], memoryCards[i]];
        }
        memoryFlipped = [];
        memoryLocked = false;
        memoryMoves = 0;
        memoryFound = 0;
        document.getElementById('memoryMoves').textContent = '0';
        document.getElementById('memoryFound').textContent = '0';
        document.getElementById('memoryWin').classList.remove('show');

        const grid = document.getElementById('memoryGrid');
        grid.innerHTML = '';
        memoryCards.forEach((emoji, index) => {
            const card = document.createElement('div');
            card.className = 'memory-card';
            card.dataset.index = index;
            card.dataset.emoji = emoji;
            card.innerHTML = `<span class="card-back">?</span>`;
            card.addEventListener('click', () => flipMemoryCard(index));
            grid.appendChild(card);
        });
    }

    function flipMemoryCard(index) {
        if (memoryLocked) return;
        const cards = document.querySelectorAll('.memory-card');
        const card = cards[index];
        if (card.classList.contains('flipped') || card.classList.contains('matched')) return;

        card.classList.add('flipped');
        card.innerHTML = memoryCards[index];
        memoryFlipped.push(index);

        if (memoryFlipped.length === 2) {
            memoryMoves++;
            document.getElementById('memoryMoves').textContent = memoryMoves;
            memoryLocked = true;

            const [i1, i2] = memoryFlipped;
            if (memoryCards[i1] === memoryCards[i2]) {
                setTimeout(() => {
                    cards[i1].classList.add('matched');
                    cards[i2].classList.add('matched');
                    memoryFound++;
                    document.getElementById('memoryFound').textContent = memoryFound;
                    memoryFlipped = [];
                    memoryLocked = false;

                    if (memoryFound === 8) {
                        document.getElementById('memoryFinalMoves').textContent = memoryMoves;
                        document.getElementById('memoryWin').classList.add('show');
                    }
                }, 500);
            } else {
                setTimeout(() => {
                    cards[i1].classList.remove('flipped');
                    cards[i1].innerHTML = '<span class="card-back">?</span>';
                    cards[i2].classList.remove('flipped');
                    cards[i2].innerHTML = '<span class="card-back">?</span>';
                    memoryFlipped = [];
                    memoryLocked = false;
                }, 800);
            }
        }
    }

    function restartMemory() {
        initMemory();
    }

    // =============================================
    // ИГРА 2: УГАДАЙ ЦВЕТ
    // =============================================
    const colorNames = {
        '#FF6B6B': 'Красный',
        '#4ECDC4': 'Бирюзовый',
        '#45B7D1': 'Голубой',
        '#96CEB4': 'Зелёный',
        '#FFEAA7': 'Жёлтый',
        '#DDA0DD': 'Фиолетовый',
        '#FF9FF3': 'Розовый',
        '#FF8C42': 'Оранжевый'
    };

    let colorScore = 0;
    let currentColor = '';

    function initColorGame() {
        colorScore = 0;
        document.getElementById('colorScore').textContent = '0';
        document.getElementById('colorWin').classList.remove('show');
        nextColorRound();
    }

    function nextColorRound() {
        const colors = Object.keys(colorNames);
        currentColor = colors[Math.floor(Math.random() * colors.length)];
        document.getElementById('colorDisplay').style.background = currentColor;

        const allNames = Object.values(colorNames);
        const correctName = colorNames[currentColor];
        let options = [correctName];
        while (options.length < 4) {
            const randomName = allNames[Math.floor(Math.random() * allNames.length)];
            if (!options.includes(randomName)) options.push(randomName);
        }
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const container = document.getElementById('colorOptions');
        container.innerHTML = '';
        options.forEach(name => {
            const btn = document.createElement('button');
            btn.className = 'color-option';
            btn.style.background = Object.keys(colorNames).find(k => colorNames[k] === name) || '#ccc';
            btn.title = name;
            btn.dataset.name = name;
            btn.addEventListener('click', () => checkColorAnswer(name, btn));
            container.appendChild(btn);
        });
    }

    function checkColorAnswer(name, btn) {
        const correctName = colorNames[currentColor];
        if (name === correctName) {
            colorScore++;
            document.getElementById('colorScore').textContent = colorScore;
            document.getElementById('colorFinalScore').textContent = colorScore;
            document.getElementById('colorWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('colorWin').classList.remove('show');
                nextColorRound();
            }, 1000);
        } else {
            btn.style.transform = 'scale(0.9)';
            btn.style.opacity = '0.5';
            setTimeout(() => {
                btn.style.transform = '';
                btn.style.opacity = '';
            }, 300);
        }
    }

    function restartColorGame() {
        initColorGame();
    }

    // =============================================
    // ИГРА 3: ПОСЧИТАЙ
    // =============================================
    const countEmojis = ['🌟', '🍎', '🌈', '🎈', '🐥', '🌸', '⭐', '🍭', '🦋', '🎀'];
    let countScore = 0;
    let currentCount = 0;

    function initCountGame() {
        countScore = 0;
        document.getElementById('countScore').textContent = '0';
        document.getElementById('countWin').classList.remove('show');
        nextCountRound();
    }

    function nextCountRound() {
        currentCount = Math.floor(Math.random() * 5) + 3;
        const emoji = countEmojis[Math.floor(Math.random() * countEmojis.length)];

        const container = document.getElementById('countItems');
        container.innerHTML = '';
        for (let i = 0; i < currentCount; i++) {
            const span = document.createElement('span');
            span.className = 'count-item';
            span.textContent = emoji;
            container.appendChild(span);
        }

        const correct = currentCount;
        let options = [correct];
        while (options.length < 4) {
            const random = Math.floor(Math.random() * 8) + 2;
            if (!options.includes(random)) options.push(random);
        }
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const optContainer = document.getElementById('countOptions');
        optContainer.innerHTML = '';
        options.forEach(num => {
            const btn = document.createElement('button');
            btn.className = 'count-option';
            btn.textContent = num;
            btn.addEventListener('click', () => checkCountAnswer(num, btn));
            optContainer.appendChild(btn);
        });
    }

    function checkCountAnswer(num, btn) {
        if (num === currentCount) {
            countScore++;
            document.getElementById('countScore').textContent = countScore;
            document.getElementById('countFinalScore').textContent = countScore;
            document.getElementById('countWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('countWin').classList.remove('show');
                nextCountRound();
            }, 1000);
        } else {
            btn.style.background = '#ffebee';
            btn.style.borderColor = '#e53935';
            setTimeout(() => {
                btn.style.background = '';
                btn.style.borderColor = '';
            }, 400);
        }
    }

    function restartCountGame() {
        initCountGame();
    }

    // =============================================
    // ИГРА 4: ПАЗЛ (Собери картинку)
    // =============================================
    const puzzleEmojis = ['🐱', '🐶', '🐰', '🦊', '🐼', '🐸', '🐵', '🦄', ''];
    let puzzleState = [];
    let puzzleMoves = 0;
    let puzzleEmptyIndex = 8;

    function initPuzzle() {
        puzzleState = [...puzzleEmojis];
        do {
            for (let i = puzzleState.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [puzzleState[i], puzzleState[j]] = [puzzleState[j], puzzleState[i]];
            }
        } while (isPuzzleSolved() || !isPuzzleSolvable());

        puzzleEmptyIndex = puzzleState.indexOf('');
        puzzleMoves = 0;
        document.getElementById('puzzleMoves').textContent = '0';
        document.getElementById('puzzleWin').classList.remove('show');
        renderPuzzle();
    }

    function isPuzzleSolved() {
        return puzzleState.every((val, idx) => val === puzzleEmojis[idx]);
    }

    function isPuzzleSolvable() {
        let inversions = 0;
        const flat = puzzleState.filter(v => v !== '');
        for (let i = 0; i < flat.length; i++) {
            for (let j = i + 1; j < flat.length; j++) {
                if (puzzleEmojis.indexOf(flat[i]) > puzzleEmojis.indexOf(flat[j])) inversions++;
            }
        }
        return inversions % 2 === 0;
    }

    function renderPuzzle() {
        const grid = document.getElementById('puzzleGrid');
        grid.innerHTML = '';
        puzzleState.forEach((emoji, index) => {
            const piece = document.createElement('div');
            piece.className = 'puzzle-piece';
            if (emoji === '') piece.classList.add('empty');
            if (emoji !== '' && puzzleEmojis.indexOf(emoji) === index) piece.classList.add('correct');
            piece.textContent = emoji;
            piece.dataset.index = index;
            piece.addEventListener('click', () => movePuzzle(index));
            grid.appendChild(piece);
        });
    }

    function movePuzzle(index) {
        if (isPuzzleSolved()) return;

        const emptyRow = Math.floor(puzzleEmptyIndex / 3);
        const emptyCol = puzzleEmptyIndex % 3;
        const row = Math.floor(index / 3);
        const col = index % 3;

        const isAdjacent = (Math.abs(row - emptyRow) + Math.abs(col - emptyCol)) === 1;
        if (!isAdjacent) return;

        puzzleState[puzzleEmptyIndex] = puzzleState[index];
        puzzleState[index] = '';
        puzzleEmptyIndex = index;
        puzzleMoves++;
        document.getElementById('puzzleMoves').textContent = puzzleMoves;
        renderPuzzle();

        if (isPuzzleSolved()) {
            document.getElementById('puzzleFinalMoves').textContent = puzzleMoves;
            document.getElementById('puzzleWin').classList.add('show');
        }
    }

    function restartPuzzle() {
        initPuzzle();
    }

    // =============================================
    // ИГРА 5: АЛФАВИТ
    // =============================================
    const alphabetData = {
        'А': '🍉', 'Б': '🐿️', 'В': '🐺', 'Г': '🍐', 'Д': '🏠',
        'Е': '🦔', 'Ё': '🎄', 'Ж': '🦒', 'З': '🐇', 'И': '🧵',
        'К': '🐄', 'Л': '🦁', 'М': '🐻', 'Н': '🦏', 'О': '🦅',
        'П': '🐧', 'Р': '🐟', 'С': '🐘', 'Т': '🐯', 'У': '🐌',
        'Ф': '🦉', 'Х': '🐹', 'Ц': '🐔', 'Ч': '🐢', 'Ш': '🍫',
        'Щ': '🦎', 'Э': '🦆', 'Ю': '🌀', 'Я': '🍎'
    };

    let alphabetScore = 0;
    let currentAlphabetLetter = '';

    function initAlphabet() {
        alphabetScore = 0;
        document.getElementById('alphabetScore').textContent = '0';
        document.getElementById('alphabetWin').classList.remove('show');
        nextAlphabetRound();
    }

    function nextAlphabetRound() {
        const letters = Object.keys(alphabetData);
        currentAlphabetLetter = letters[Math.floor(Math.random() * letters.length)];
        document.getElementById('alphabetLetter').textContent = currentAlphabetLetter;

        const allEmojis = Object.values(alphabetData);
        const correctEmoji = alphabetData[currentAlphabetLetter];
        let options = [correctEmoji];
        while (options.length < 4) {
            const randomEmoji = allEmojis[Math.floor(Math.random() * allEmojis.length)];
            if (!options.includes(randomEmoji)) options.push(randomEmoji);
        }
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const container = document.getElementById('alphabetOptions');
        container.innerHTML = '';
        options.forEach(emoji => {
            const btn = document.createElement('button');
            btn.className = 'alphabet-option';
            btn.textContent = emoji;
            btn.dataset.emoji = emoji;
            btn.addEventListener('click', () => checkAlphabetAnswer(emoji, btn));
            container.appendChild(btn);
        });
    }

    function checkAlphabetAnswer(emoji, btn) {
        const correctEmoji = alphabetData[currentAlphabetLetter];
        if (emoji === correctEmoji) {
            alphabetScore++;
            document.getElementById('alphabetScore').textContent = alphabetScore;
            document.getElementById('alphabetFinalScore').textContent = alphabetScore;
            document.getElementById('alphabetWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('alphabetWin').classList.remove('show');
                nextAlphabetRound();
            }, 1000);
        } else {
            btn.classList.add('wrong');
            setTimeout(() => btn.classList.remove('wrong'), 400);
        }
    }

    function restartAlphabet() {
        initAlphabet();
    }

    // =============================================
    // ИГРА 6: ФИГУРЫ
    // =============================================
    const shapesData = {
        '⬛': 'Квадрат',
        '🔴': 'Круг',
        '🔺': 'Треугольник',
        '⬠': 'Пятиугольник',
        '🔶': 'Ромб',
        '▭': 'Прямоугольник',
        '⬡': 'Шестиугольник',
        '⭐': 'Звезда'
    };

    let shapesScore = 0;
    let currentShape = '';

    function initShapes() {
        shapesScore = 0;
        document.getElementById('shapesScore').textContent = '0';
        document.getElementById('shapesWin').classList.remove('show');
        nextShapeRound();
    }

    function nextShapeRound() {
        const shapes = Object.keys(shapesData);
        currentShape = shapes[Math.floor(Math.random() * shapes.length)];
        document.getElementById('shapeDisplay').textContent = currentShape;

        const allNames = Object.values(shapesData);
        const correctName = shapesData[currentShape];
        let options = [correctName];
        while (options.length < 4) {
            const randomName = allNames[Math.floor(Math.random() * allNames.length)];
            if (!options.includes(randomName)) options.push(randomName);
        }
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const container = document.getElementById('shapeOptions');
        container.innerHTML = '';
        options.forEach(name => {
            const btn = document.createElement('button');
            btn.className = 'shape-option';
            btn.textContent = name;
            btn.dataset.name = name;
            btn.addEventListener('click', () => checkShapeAnswer(name, btn));
            container.appendChild(btn);
        });
    }

    function checkShapeAnswer(name, btn) {
        if (name === shapesData[currentShape]) {
            shapesScore++;
            document.getElementById('shapesScore').textContent = shapesScore;
            document.getElementById('shapesFinalScore').textContent = shapesScore;
            document.getElementById('shapesWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('shapesWin').classList.remove('show');
                nextShapeRound();
            }, 1000);
        } else {
            btn.classList.add('wrong');
            setTimeout(() => btn.classList.remove('wrong'), 400);
        }
    }

    function restartShapes() {
        initShapes();
    }

    // =============================================
    // ИГРА 7: БОЛЬШЕ-МЕНЬШЕ
    // =============================================
    let compareScore = 0;
    let compareAnswer = '';

    function initCompare() {
        compareScore = 0;
        document.getElementById('compareScore').textContent = '0';
        document.getElementById('compareWin').classList.remove('show');
        nextCompareRound();
    }

    function nextCompareRound() {
        const num1 = Math.floor(Math.random() * 9) + 1;
        const num2 = Math.floor(Math.random() * 9) + 1;
        document.getElementById('compareNum1').textContent = num1;
        document.getElementById('compareNum2').textContent = num2;
        document.getElementById('compareSign').textContent = '?';

        if (num1 > num2) compareAnswer = '>';
        else if (num1 < num2) compareAnswer = '<';
        else compareAnswer = '=';

        const container = document.getElementById('compareOptions');
        container.innerHTML = '';
        ['>', '<', '='].forEach(sign => {
            const btn = document.createElement('button');
            btn.className = 'compare-option';
            btn.textContent = sign;
            btn.addEventListener('click', () => checkCompareAnswer(sign, btn));
            container.appendChild(btn);
        });
    }

    function checkCompareAnswer(sign, btn) {
        if (sign === compareAnswer) {
            document.getElementById('compareSign').textContent = sign;
            compareScore++;
            document.getElementById('compareScore').textContent = compareScore;
            document.getElementById('compareFinalScore').textContent = compareScore;
            document.getElementById('compareWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('compareWin').classList.remove('show');
                nextCompareRound();
            }, 1000);
        } else {
            btn.classList.add('wrong');
            setTimeout(() => btn.classList.remove('wrong'), 400);
        }
    }

    function restartCompare() {
        initCompare();
    }

    // =============================================
    // ИГРА 8: КРЕСТИКИ-НОЛИКИ
    // =============================================
    let tttBoard = [];
    let tttPlayer = 'X';
    let tttGameOver = false;

    function initTicTacToe() {
        tttBoard = ['', '', '', '', '', '', '', '', ''];
        tttPlayer = 'X';
        tttGameOver = false;
        document.getElementById('tttStatus').textContent = 'Твой ход (X)';
        document.getElementById('tttWin').classList.remove('show');

        const grid = document.getElementById('tttGrid');
        grid.innerHTML = '';
        for (let i = 0; i < 9; i++) {
            const cell = document.createElement('div');
            cell.className = 'ttt-cell';
            cell.dataset.index = i;
            cell.addEventListener('click', () => tttMove(i));
            grid.appendChild(cell);
        }
    }

    function tttMove(index) {
        if (tttGameOver || tttBoard[index] !== '' || tttPlayer !== 'X') return;

        tttBoard[index] = 'X';
        const cells = document.querySelectorAll('.ttt-cell');
        cells[index].textContent = 'X';
        cells[index].classList.add('x');

        if (checkTttWin('X')) {
            document.getElementById('tttWinText').textContent = '🎉 Ты победил!';
            document.getElementById('tttWin').classList.add('show');
            tttGameOver = true;
            return;
        }

        if (tttBoard.every(c => c !== '')) {
            document.getElementById('tttWinText').textContent = '🤝 Ничья!';
            document.getElementById('tttWin').classList.add('show');
            tttGameOver = true;
            return;
        }

        tttPlayer = 'O';
        document.getElementById('tttStatus').textContent = 'Ход компьютера (O)...';

        setTimeout(() => tttComputerMove(), 500);
    }

    function tttComputerMove() {
        if (tttGameOver) return;

        // Простой AI: найти лучший ход
        let bestScore = -Infinity;
        let bestMove = -1;

        for (let i = 0; i < 9; i++) {
            if (tttBoard[i] === '') {
                tttBoard[i] = 'O';
                let score = tttMinimax(tttBoard, 0, false);
                tttBoard[i] = '';
                if (score > bestScore) {
                    bestScore = score;
                    bestMove = i;
                }
            }
        }

        if (bestMove === -1) {
            // fallback: случайный ход
            const empty = tttBoard.map((c, i) => c === '' ? i : -1).filter(i => i !== -1);
            if (empty.length > 0) bestMove = empty[Math.floor(Math.random() * empty.length)];
        }

        if (bestMove >= 0) {
            tttBoard[bestMove] = 'O';
            const cells = document.querySelectorAll('.ttt-cell');
            cells[bestMove].textContent = 'O';
            cells[bestMove].classList.add('o');

            if (checkTttWin('O')) {
                document.getElementById('tttWinText').textContent = '😅 Компьютер победил! Попробуй ещё!';
                document.getElementById('tttWin').classList.add('show');
                tttGameOver = true;
                return;
            }

            if (tttBoard.every(c => c !== '')) {
                document.getElementById('tttWinText').textContent = '🤝 Ничья!';
                document.getElementById('tttWin').classList.add('show');
                tttGameOver = true;
                return;
            }

            tttPlayer = 'X';
            document.getElementById('tttStatus').textContent = 'Твой ход (X)';
        }
    }

    function tttMinimax(board, depth, isMaximizing) {
        if (checkTttWin('O')) return 10 - depth;
        if (checkTttWin('X')) return depth - 10;
        if (board.every(c => c !== '')) return 0;

        if (isMaximizing) {
            let best = -Infinity;
            for (let i = 0; i < 9; i++) {
                if (board[i] === '') {
                    board[i] = 'O';
                    best = Math.max(best, tttMinimax(board, depth + 1, false));
                    board[i] = '';
                }
            }
            return best;
        } else {
            let best = Infinity;
            for (let i = 0; i < 9; i++) {
                if (board[i] === '') {
                    board[i] = 'X';
                    best = Math.min(best, tttMinimax(board, depth + 1, true));
                    board[i] = '';
                }
            }
            return best;
        }
    }

    function checkTttWin(player) {
        const wins = [
            [0,1,2], [3,4,5], [6,7,8],
            [0,3,6], [1,4,7], [2,5,8],
            [0,4,8], [2,4,6]
        ];
        return wins.some(combo => combo.every(i => tttBoard[i] === player));
    }

    function restartTicTacToe() {
        initTicTacToe();
    }

    // =============================================
    // ИГРА 9: НАЙДИ ЛИШНЕЕ
    // =============================================
    const oddCategories = [
        { items: ['🍎', '🍐', '🍊', '🚗'], correct: 3 },
        { items: ['🐶', '🐱', '🐰', '🌹'], correct: 3 },
        { items: ['✏️', '📚', '🎒', '🍕'], correct: 3 },
        { items: ['🚗', '🚌', '🚲', '🍩'], correct: 3 },
        { items: ['🌸', '🌻', '🌷', '🐟'], correct: 3 },
        { items: ['⚽', '🏀', '🎾', '📺'], correct: 3 },
        { items: ['🍔', '🍟', '🌭', '📱'], correct: 3 },
        { items: ['🐘', '🦒', '🦁', '✈️'], correct: 3 },
        { items: ['❄️', '☀️', '🌧️', '🧸'], correct: 3 },
        { items: ['🎸', '🎺', '🥁', '🛏️'], correct: 3 }
    ];

    let oddScore = 0;
    let oddCurrent = 0;

    function initOddOne() {
        oddScore = 0;
        document.getElementById('oddScore').textContent = '0';
        document.getElementById('oddWin').classList.remove('show');
        nextOddRound();
    }

    function nextOddRound() {
        oddCurrent = Math.floor(Math.random() * oddCategories.length);
        const category = oddCategories[oddCurrent];

        const container = document.getElementById('oddItems');
        container.innerHTML = '';
        category.items.forEach((item, index) => {
            const div = document.createElement('div');
            div.className = 'odd-item';
            div.textContent = item;
            div.dataset.index = index;
            div.addEventListener('click', () => checkOddAnswer(index, div));
            container.appendChild(div);
        });
    }

    function checkOddAnswer(index, el) {
        const category = oddCategories[oddCurrent];
        if (index === category.correct) {
            el.classList.add('selected');
            oddScore++;
            document.getElementById('oddScore').textContent = oddScore;
            document.getElementById('oddFinalScore').textContent = oddScore;
            document.getElementById('oddWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('oddWin').classList.remove('show');
                nextOddRound();
            }, 1000);
        } else {
            el.classList.add('wrong');
            setTimeout(() => el.classList.remove('wrong'), 400);
        }
    }

    function restartOddOne() {
        initOddOne();
    }

    // =============================================
    // ИГРА 10: ПРОДОЛЖИ РЯД
    // =============================================
    const patternSets = [
        { items: ['🔴', '🔵', '🔴', '🔵', '🔴'], answer: '🔵' },
        { items: ['🍎', '🍌', '🍎', '🍌', '🍎'], answer: '🍌' },
        { items: ['1', '2', '3', '1', '2'], answer: '3' },
        { items: ['⬆️', '➡️', '⬆️', '➡️', '⬆️'], answer: '➡️' },
        { items: ['🐱', '🐶', '🐱', '🐶', '🐱'], answer: '🐶' },
        { items: ['⭐', '⭐', '🌙', '⭐', '⭐'], answer: '🌙' },
        { items: ['A', 'B', 'C', 'A', 'B'], answer: 'C' },
        { items: ['🌸', '🌸', '🌺', '🌸', '🌸'], answer: '🌺' },
        { items: ['🔺', '🔺', '⬛', '🔺', '🔺'], answer: '⬛' },
        { items: ['🍕', '🍔', '🍕', '🍔', '🍕'], answer: '🍔' }
    ];

    let patternScore = 0;
    let patternCurrent = 0;

    function initPattern() {
        patternScore = 0;
        document.getElementById('patternScore').textContent = '0';
        document.getElementById('patternWin').classList.remove('show');
        nextPatternRound();
    }

    function nextPatternRound() {
        patternCurrent = Math.floor(Math.random() * patternSets.length);
        const set = patternSets[patternCurrent];

        const container = document.getElementById('patternRow');
        container.innerHTML = '';
        set.items.forEach(item => {
            const div = document.createElement('div');
            div.className = 'pattern-item';
            div.textContent = item;
            container.appendChild(div);
        });
        const empty = document.createElement('div');
        empty.className = 'pattern-item empty';
        empty.textContent = '?';
        container.appendChild(empty);

        // Варианты
        const allAnswers = patternSets.map(s => s.answer);
        const correct = set.answer;
        let options = [correct];
        while (options.length < 4) {
            const random = allAnswers[Math.floor(Math.random() * allAnswers.length)];
            if (!options.includes(random)) options.push(random);
        }
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const optContainer = document.getElementById('patternOptions');
        optContainer.innerHTML = '';
        options.forEach(item => {
            const btn = document.createElement('button');
            btn.className = 'pattern-option';
            btn.textContent = item;
            btn.addEventListener('click', () => checkPatternAnswer(item, btn));
            optContainer.appendChild(btn);
        });
    }

    function checkPatternAnswer(item, btn) {
        const set = patternSets[patternCurrent];
        if (item === set.answer) {
            patternScore++;
            document.getElementById('patternScore').textContent = patternScore;
            document.getElementById('patternFinalScore').textContent = patternScore;
            document.getElementById('patternWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('patternWin').classList.remove('show');
                nextPatternRound();
            }, 1000);
        } else {
            btn.classList.add('wrong');
            setTimeout(() => btn.classList.remove('wrong'), 400);
        }
    }

    function restartPattern() {
        initPattern();
    }

    // =============================================
    // ИГРА 11: СОБЕРИ СЛОВО
    // =============================================
    const wordData = [
        { word: 'МЯЧ', hint: '⚽' },
        { word: 'ДОМ', hint: '🏠' },
        { word: 'КОТ', hint: '🐱' },
        { word: 'СОК', hint: '🧃' },
        { word: 'ЛЕС', hint: '🌲' },
        { word: 'НОС', hint: '👃' },
        { word: 'СЫР', hint: '🧀' },
        { word: 'ШАР', hint: '🎈' },
        { word: 'МАК', hint: '🌸' },
        { word: 'ЖУК', hint: '🐞' }
    ];

    let wordScore = 0;
    let wordCurrent = 0;
    let wordSelected = [];

    function initWordGame() {
        wordScore = 0;
        document.getElementById('wordScore').textContent = '0';
        document.getElementById('wordWin').classList.remove('show');
        nextWordRound();
    }

    function nextWordRound() {
        wordCurrent = Math.floor(Math.random() * wordData.length);
        const data = wordData[wordCurrent];
        document.getElementById('wordHint').textContent = data.hint;

        const letters = data.word.split('');
        // Перемешиваем
        for (let i = letters.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [letters[i], letters[j]] = [letters[j], letters[i]];
        }

        wordSelected = [];

        // Слоты для ответа
        const answerContainer = document.getElementById('wordAnswer');
        answerContainer.innerHTML = '';
        for (let i = 0; i < data.word.length; i++) {
            const slot = document.createElement('div');
            slot.className = 'word-slot';
            slot.dataset.index = i;
            slot.addEventListener('click', () => removeWordLetter(i));
            answerContainer.appendChild(slot);
        }

        // Буквы для выбора
        const lettersContainer = document.getElementById('wordLetters');
        lettersContainer.innerHTML = '';
        letters.forEach((letter, index) => {
            const div = document.createElement('div');
            div.className = 'word-letter';
            div.textContent = letter;
            div.dataset.index = index;
            div.addEventListener('click', () => selectWordLetter(index, div));
            lettersContainer.appendChild(div);
        });
    }

    function selectWordLetter(index, el) {
        if (el.classList.contains('used')) return;
        const data = wordData[wordCurrent];
        if (wordSelected.length >= data.word.length) return;

        el.classList.add('used');
        wordSelected.push(index);

        const slots = document.querySelectorAll('#wordAnswer .word-slot');
        const pos = wordSelected.length - 1;
        const letters = document.querySelectorAll('#wordLetters .word-letter');
        slots[pos].textContent = letters[index].textContent;
        slots[pos].classList.add('filled');

        // Проверка
        if (wordSelected.length === data.word.length) {
            const answer = wordSelected.map(i => letters[i].textContent).join('');
            if (answer === data.word) {
                wordScore++;
                document.getElementById('wordScore').textContent = wordScore;
                document.getElementById('wordFinalScore').textContent = wordScore;
                document.getElementById('wordWin').classList.add('show');
                setTimeout(() => {
                    document.getElementById('wordWin').classList.remove('show');
                    nextWordRound();
                }, 1200);
            } else {
                setTimeout(() => {
                    // Сброс
                    wordSelected.forEach(i => {
                        letters[i].classList.remove('used');
                    });
                    wordSelected = [];
                    slots.forEach(s => {
                        s.textContent = '';
                        s.classList.remove('filled');
                    });
                }, 600);
            }
        }
    }

    function removeWordLetter(index) {
        const slots = document.querySelectorAll('#wordAnswer .word-slot');
        if (!slots[index].classList.contains('filled')) return;

        const letter = slots[index].textContent;
        slots[index].textContent = '';
        slots[index].classList.remove('filled');

        // Найти последнюю использованную букву с таким же значением
        const letters = document.querySelectorAll('#wordLetters .word-letter');
        for (let i = wordSelected.length - 1; i >= 0; i--) {
            if (letters[wordSelected[i]].textContent === letter && letters[wordSelected[i]].classList.contains('used')) {
                letters[wordSelected[i]].classList.remove('used');
                wordSelected.splice(i, 1);
                break;
            }
        }
    }

    function restartWordGame() {
        initWordGame();
    }

    // =============================================
    // ИГРА 12: УГАДАЙ ЖИВОТНОЕ
    // =============================================
    const animalData = {
        '🐶': 'Собака', '🐱': 'Кошка', '🐼': 'Панда', '🦊': 'Лиса',
        '🐸': 'Лягушка', '🐵': 'Обезьяна', '🦄': 'Единорог', '🐙': 'Осьминог',
        '🐘': 'Слон', '🦒': 'Жираф', '🦁': 'Лев', '🐯': 'Тигр',
        '🐰': 'Заяц', '🐻': 'Медведь', '🐧': 'Пингвин', '🦉': 'Сова'
    };

    let animalScore = 0;
    let currentAnimal = '';

    function initAnimalGame() {
        animalScore = 0;
        document.getElementById('animalScore').textContent = '0';
        document.getElementById('animalWin').classList.remove('show');
        nextAnimalRound();
    }

    function nextAnimalRound() {
        const animals = Object.keys(animalData);
        currentAnimal = animals[Math.floor(Math.random() * animals.length)];
        document.getElementById('animalEmoji').textContent = currentAnimal;

        const allNames = Object.values(animalData);
        const correctName = animalData[currentAnimal];
        let options = [correctName];
        while (options.length < 4) {
            const randomName = allNames[Math.floor(Math.random() * allNames.length)];
            if (!options.includes(randomName)) options.push(randomName);
        }
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const container = document.getElementById('animalOptions');
        container.innerHTML = '';
        options.forEach(name => {
            const btn = document.createElement('button');
            btn.className = 'animal-option';
            btn.textContent = name;
            btn.addEventListener('click', () => checkAnimalAnswer(name, btn));
            container.appendChild(btn);
        });
    }

    function checkAnimalAnswer(name, btn) {
        if (name === animalData[currentAnimal]) {
            animalScore++;
            document.getElementById('animalScore').textContent = animalScore;
            document.getElementById('animalFinalScore').textContent = animalScore;
            document.getElementById('animalWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('animalWin').classList.remove('show');
                nextAnimalRound();
            }, 1000);
        } else {
            btn.classList.add('wrong');
            setTimeout(() => btn.classList.remove('wrong'), 400);
        }
    }

    function restartAnimalGame() {
        initAnimalGame();
    }

    // =============================================
    // ИГРА 13: МАТЕМАТИКА
    // =============================================
    let mathScore = 0;
    let mathAnswer = 0;

    function initMathGame() {
        mathScore = 0;
        document.getElementById('mathScore').textContent = '0';
        document.getElementById('mathWin').classList.remove('show');
        nextMathRound();
    }

    function nextMathRound() {
        const ops = ['+', '-'];
        const op = ops[Math.floor(Math.random() * ops.length)];
        let num1, num2;

        if (op === '+') {
            num1 = Math.floor(Math.random() * 9) + 1;
            num2 = Math.floor(Math.random() * 9) + 1;
            mathAnswer = num1 + num2;
        } else {
            num1 = Math.floor(Math.random() * 9) + 2;
            num2 = Math.floor(Math.random() * (num1 - 1)) + 1;
            mathAnswer = num1 - num2;
        }

        document.getElementById('mathExample').textContent = `${num1} ${op} ${num2} = ?`;

        let options = [mathAnswer];
        while (options.length < 4) {
            const random = Math.floor(Math.random() * 17) + 1;
            if (!options.includes(random)) options.push(random);
        }
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const container = document.getElementById('mathOptions');
        container.innerHTML = '';
        options.forEach(num => {
            const btn = document.createElement('button');
            btn.className = 'math-option';
            btn.textContent = num;
            btn.addEventListener('click', () => checkMathAnswer(num, btn));
            container.appendChild(btn);
        });
    }

    function checkMathAnswer(num, btn) {
        if (num === mathAnswer) {
            mathScore++;
            document.getElementById('mathScore').textContent = mathScore;
            document.getElementById('mathFinalScore').textContent = mathScore;
            document.getElementById('mathWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('mathWin').classList.remove('show');
                nextMathRound();
            }, 1000);
        } else {
            btn.classList.add('wrong');
            setTimeout(() => btn.classList.remove('wrong'), 400);
        }
    }

    function restartMathGame() {
        initMathGame();
    }

    // =============================================
    // ИГРА 14: НАЙДИ ТЕНЬ
    // =============================================
    const shadowData = [
        { item: '🍎', shadows: ['🍎', '🍐', '🍊', '🍋'] },
        { item: '🐶', shadows: ['🐶', '🐱', '🐰', '🐼'] },
        { item: '🚗', shadows: ['🚗', '🚌', '🚲', '✈️'] },
        { item: '🌸', shadows: ['🌸', '🌻', '🌷', '🌺'] },
        { item: '⭐', shadows: ['⭐', '🌙', '☀️', '🌈'] },
        { item: '🎈', shadows: ['🎈', '🎁', '🎀', '🎪'] },
        { item: '🍕', shadows: ['🍕', '🍔', '🌭', '🍩'] },
        { item: '📚', shadows: ['📚', '✏️', '🎒', '📱'] },
        { item: '⚽', shadows: ['⚽', '🏀', '🎾', '🏈'] },
        { item: '🎸', shadows: ['🎸', '🎺', '🥁', '🎹'] }
    ];

    let shadowScore = 0;
    let shadowCurrent = 0;

    function initShadowGame() {
        shadowScore = 0;
        document.getElementById('shadowScore').textContent = '0';
        document.getElementById('shadowWin').classList.remove('show');
        nextShadowRound();
    }

    function nextShadowRound() {
        shadowCurrent = Math.floor(Math.random() * shadowData.length);
        const data = shadowData[shadowCurrent];
        document.getElementById('shadowItem').textContent = data.item;

        // Перемешиваем тени
        const options = [...data.shadows];
        for (let i = options.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [options[i], options[j]] = [options[j], options[i]];
        }

        const container = document.getElementById('shadowOptions');
        container.innerHTML = '';
        options.forEach(emoji => {
            const btn = document.createElement('button');
            btn.className = 'shadow-option';
            btn.textContent = emoji;
            btn.addEventListener('click', () => checkShadowAnswer(emoji, btn));
            container.appendChild(btn);
        });
    }

    function checkShadowAnswer(emoji, btn) {
        const data = shadowData[shadowCurrent];
        if (emoji === data.item) {
            btn.classList.add('correct');
            shadowScore++;
            document.getElementById('shadowScore').textContent = shadowScore;
            document.getElementById('shadowFinalScore').textContent = shadowScore;
            document.getElementById('shadowWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('shadowWin').classList.remove('show');
                nextShadowRound();
            }, 1000);
        } else {
            btn.classList.add('wrong');
            setTimeout(() => btn.classList.remove('wrong'), 400);
        }
    }

    function restartShadowGame() {
        initShadowGame();
    }

    // =============================================
    // ПЕРЕКЛЮЧЕНИЕ ВКЛАДОК
    // =============================================
    document.querySelectorAll('.games-tab').forEach(tab => {
        tab.addEventListener('click', () => {
            document.querySelectorAll('.games-tab').forEach(t => t.classList.remove('active'));
            tab.classList.add('active');

            document.querySelectorAll('.game-container').forEach(g => g.classList.remove('active'));
            const gameId = 'game-' + tab.dataset.game;
            document.getElementById(gameId).classList.add('active');
        });
    });

    // =============================================
    // ЗАПУСК ИГР
    // =============================================
    document.addEventListener('DOMContentLoaded', () => {
        initMemory();
        initColorGame();
        initCountGame();
        initPuzzle();
        initAlphabet();
        initShapes();
        initCompare();
        initTicTacToe();
        initOddOne();
        initPattern();
        initWordGame();
        initAnimalGame();
        initMathGame();
        initShadowGame();
    });
    </script>
</body>
</html>