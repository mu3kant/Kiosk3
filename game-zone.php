<?php
session_start();
// game-zone.php — интерактивные развивающие игры для детей
?><!DOCTYPE html>
<html lang="ru" class="fouc">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Игровая зона — 16 развивающих игр для детей — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
    <style>html.fouc body { opacity: 0; }</style>
    <style>
        .games-page { max-width: 1100px; margin: 0 auto; padding: 20px; }
        .games-header { text-align: center; margin-bottom: 24px; }
        .games-header h1 { font-size: 2rem; color: #2c3e50; margin: 0 0 8px; }
        .games-header p { color: #888; font-size: 1.05rem; margin: 0; }

        /* Фильтры */
        .games-controls { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-bottom: 24px; }
        .games-controls select, .games-controls input {
            padding: 10px 16px; border-radius: 12px; border: 2px solid #e0e0e0;
            background: #fff; font-size: 0.95rem; color: #333; outline: none;
            transition: border-color 0.2s;
        }
        .games-controls select:focus, .games-controls input:focus { border-color: #FF7A45; }
        .games-controls input { min-width: 200px; }
        .games-count { text-align: center; color: #888; font-size: 0.9rem; margin-bottom: 16px; }

        /* Вкладки */
        .games-tabs { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-bottom: 28px; }
        .games-tab {
            padding: 10px 18px; border-radius: 10px; border: 2px solid #e0e0e0;
            background: #fff; cursor: pointer; font-weight: 600; font-size: 0.9rem;
            transition: all 0.25s ease; color: #555;
        }
        .games-tab:hover { border-color: #FF7A45; color: #FF7A45; }
        .games-tab.active { background: #FF7A45; border-color: #FF7A45; color: #fff; box-shadow: 0 4px 15px rgba(255,122,69,0.3); }
        .games-tab .tab-emoji { margin-right: 4px; }

        /* Контейнер игры */
        .game-container { display: none; background: #fff; border-radius: 24px; box-shadow: 0 8px 30px rgba(0,0,0,0.08); padding: 28px; min-height: 380px; }
        .game-container.active { display: block; }
        .game-header { text-align: center; margin-bottom: 20px; }
        .game-header h2 { font-size: 1.4rem; color: #2c3e50; margin: 0 0 4px; }
        .game-header p { color: #888; font-size: 0.9rem; margin: 0; }
        .game-stats { display: flex; justify-content: center; gap: 20px; margin-bottom: 16px; flex-wrap: wrap; }
        .game-stat { background: #f8f9fa; padding: 6px 16px; border-radius: 10px; font-size: 0.9rem; color: #555; }
        .game-stat strong { color: #2c3e50; }

        /* ===== ИГРЫ ===== */
        .memory-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 10px; max-width: 460px; margin: 0 auto; }
        .memory-card { aspect-ratio:1; border-radius:14px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.2rem; background:linear-gradient(135deg,#667eea,#764ba2); transition:all 0.3s ease; border:3px solid transparent; user-select:none; }
        .memory-card:hover { transform:scale(1.03); }
        .memory-card.flipped { background:#fff; border-color:#667eea; }
        .memory-card.matched { background:#e8f5e9; border-color:#4CAF50; cursor:default; opacity:0.7; transform:scale(0.95); }
        .memory-card .card-back { color:#fff; font-size:1.6rem; }

        .color-game-area { text-align:center; }
        .color-display { width:160px; height:160px; border-radius:20px; margin:0 auto 20px; box-shadow:0 8px 25px rgba(0,0,0,0.15); transition:background 0.5s ease; }
        .color-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .color-option { width:70px; height:70px; border-radius:14px; border:3px solid transparent; cursor:pointer; transition:all 0.2s ease; }
        .color-option:hover { transform:scale(1.1); }

        .count-game-area { text-align:center; }
        .count-items { display:flex; flex-wrap:wrap; gap:14px; justify-content:center; font-size:2.5rem; margin-bottom:20px; min-height:80px; padding:16px; background:#f8f9fa; border-radius:14px; }
        .count-item { animation:bounceIn 0.3s ease; }
        @keyframes bounceIn { 0%{transform:scale(0)} 50%{transform:scale(1.2)} 100%{transform:scale(1)} }
        .count-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .count-option { width:60px; height:60px; border-radius:14px; border:2px solid #e0e0e0; background:#fff; font-size:1.3rem; font-weight:700; color:#2c3e50; cursor:pointer; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; }
        .count-option:hover { border-color:#FF7A45; color:#FF7A45; }

        .puzzle-area { text-align:center; }
        .puzzle-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:4px; max-width:260px; margin:0 auto 16px; background:#f0f0f0; padding:4px; border-radius:10px; }
        .puzzle-piece { aspect-ratio:1; border-radius:6px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.2rem; background:#fff; transition:all 0.2s ease; border:2px solid #e0e0e0; user-select:none; }
        .puzzle-piece:hover { border-color:#FF7A45; transform:scale(1.02); }
        .puzzle-piece.empty { background:transparent; border-color:transparent; cursor:default; }
        .puzzle-piece.correct { border-color:#4CAF50; background:#e8f5e9; }

        .alphabet-area { text-align:center; }
        .alphabet-letter { font-size:5rem; font-weight:800; color:#667eea; margin-bottom:16px; line-height:1; text-shadow:0 4px 15px rgba(102,126,234,0.3); }
        .alphabet-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .alphabet-option { width:90px; height:90px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; font-size:2.2rem; }
        .alphabet-option:hover { border-color:#667eea; transform:scale(1.1); }
        .alphabet-option.correct { border-color:#4CAF50; background:#e8f5e9; }
        .alphabet-option.wrong { border-color:#e53935; background:#ffebee; }

        .shapes-area { text-align:center; }
        .shape-display { font-size:5rem; margin-bottom:16px; line-height:1; }
        .shape-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .shape-option { padding:12px 24px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; color:#2c3e50; transition:all 0.2s ease; }
        .shape-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .shape-option.correct { border-color:#4CAF50; background:#e8f5e9; color:#2e7d32; }
        .shape-option.wrong { border-color:#e53935; background:#ffebee; color:#c62828; }

        .compare-area { text-align:center; }
        .compare-numbers { display:flex; align-items:center; justify-content:center; gap:16px; font-size:3.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .compare-number { width:100px; height:100px; display:flex; align-items:center; justify-content:center; background:#f8f9fa; border-radius:16px; }
        .compare-sign { font-size:2.5rem; color:#FF7A45; width:50px; text-align:center; }
        .compare-options { display:flex; gap:14px; justify-content:center; }
        .compare-option { width:70px; height:70px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:2.2rem; font-weight:700; color:#2c3e50; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; }
        .compare-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .compare-option.correct { border-color:#4CAF50; background:#e8f5e9; }
        .compare-option.wrong { border-color:#e53935; background:#ffebee; }

        .ttt-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:6px; max-width:260px; margin:0 auto 16px; }
        .ttt-cell { aspect-ratio:1; border-radius:10px; background:#f8f9fa; border:2px solid #e0e0e0; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:3rem; font-weight:700; transition:all 0.2s ease; user-select:none; }
        .ttt-cell:hover { border-color:#FF7A45; }
        .ttt-cell.x { color:#667eea; }
        .ttt-cell.o { color:#FF7A45; }
        .ttt-status { font-size:1.1rem; font-weight:600; color:#2c3e50; margin-bottom:10px; text-align:center; }

        .odd-area { text-align:center; }
        .odd-items { display:flex; gap:14px; justify-content:center; flex-wrap:wrap; margin-bottom:16px; }
        .odd-item { width:90px; height:90px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.5rem; transition:all 0.2s ease; }
        .odd-item:hover { border-color:#FF7A45; transform:scale(1.05); }
        .odd-item.selected { border-color:#4CAF50; background:#e8f5e9; }
        .odd-item.wrong { border-color:#e53935; background:#ffebee; }

        .pattern-area { text-align:center; }
        .pattern-row { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-bottom:16px; }
        .pattern-item { width:60px; height:60px; border-radius:10px; background:#f8f9fa; border:2px solid #e0e0e0; display:flex; align-items:center; justify-content:center; font-size:1.8rem; }
        .pattern-item.empty { border:2px dashed #FF7A45; background:#fff8f5; }
        .pattern-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .pattern-option { width:60px; height:60px; border-radius:10px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:1.8rem; transition:all 0.2s ease; }
        .pattern-option:hover { border-color:#FF7A45; transform:scale(1.1); }
        .pattern-option.correct { border-color:#4CAF50; background:#e8f5e9; }
        .pattern-option.wrong { border-color:#e53935; background:#ffebee; }

        .word-area { text-align:center; }
        .word-hint { font-size:2.5rem; margin-bottom:12px; }
        .word-letters { display:flex; gap:6px; justify-content:center; flex-wrap:wrap; margin-bottom:12px; }
        .word-letter { width:44px; height:44px; border-radius:8px; background:#f8f9fa; border:2px solid #e0e0e0; display:flex; align-items:center; justify-content:center; font-size:1.3rem; font-weight:700; color:#2c3e50; cursor:pointer; transition:all 0.2s ease; }
        .word-letter:hover { border-color:#667eea; }
        .word-letter.used { opacity:0.3; cursor:default; }
        .word-answer { display:flex; gap:4px; justify-content:center; margin-bottom:12px; min-height:44px; }
        .word-slot { width:44px; height:44px; border-radius:8px; border:2px dashed #ccc; display:flex; align-items:center; justify-content:center; font-size:1.3rem; font-weight:700; color:#667eea; background:#f8f9fa; }
        .word-slot.filled { border-style:solid; border-color:#667eea; background:#eef0ff; }

        .animal-area { text-align:center; }
        .animal-emoji { font-size:5rem; margin-bottom:12px; line-height:1; }
        .animal-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .animal-option { padding:12px 24px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; color:#2c3e50; transition:all 0.2s ease; }
        .animal-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .animal-option.correct { border-color:#4CAF50; background:#e8f5e9; color:#2e7d32; }
        .animal-option.wrong { border-color:#e53935; background:#ffebee; color:#c62828; }

        .math-area { text-align:center; }
        .math-example { font-size:3.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .math-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .math-option { width:70px; height:70px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1.6rem; font-weight:700; color:#2c3e50; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; }
        .math-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .math-option.correct { border-color:#4CAF50; background:#e8f5e9; color:#2e7d32; }
        .math-option.wrong { border-color:#e53935; background:#ffebee; color:#c62828; }

        .shadow-area { text-align:center; }
        .shadow-item { font-size:4rem; margin-bottom:12px; line-height:1; }
        .shadow-options { display:flex; gap:14px; justify-content:center; flex-wrap:wrap; }
        .shadow-option { width:90px; height:90px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.5rem; transition:all 0.2s ease; filter:brightness(0); }
        .shadow-option:hover { border-color:#FF7A45; transform:scale(1.05); }
        .shadow-option.correct { border-color:#4CAF50; background:#e8f5e9; filter:none; }
        .shadow-option.wrong { border-color:#e53935; background:#ffebee; }

        /* Дополнительные игры */
        .sort-area { text-align:center; }
        .sort-items { display:flex; gap:12px; justify-content:center; flex-wrap:wrap; margin-bottom:16px; }
        .sort-item { width:80px; height:80px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.5rem; transition:all 0.2s ease; }
        .sort-item:hover { border-color:#FF7A45; transform:scale(1.05); }
        .sort-item.used { opacity:0.3; }
        .sort-slots { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; }
        .sort-slot { width:80px; height:80px; border-radius:14px; border:2px dashed #ccc; display:flex; align-items:center; justify-content:center; font-size:2.5rem; background:#f8f9fa; }
        .sort-slot.filled { border-style:solid; border-color:#667eea; background:#eef0ff; }

        .hangman-area { text-align:center; }
        .hangman-word { font-size:2.5rem; font-weight:700; color:#2c3e50; letter-spacing:8px; margin-bottom:12px; }
        .hangman-figure { margin-bottom:12px; }
        .hangman-part { opacity:0; transition:opacity 0.3s; }
        .hangman-part.visible { opacity:1; color:#e53935; }
        .hangman-keyboard { display:flex; gap:4px; justify-content:center; flex-wrap:wrap; max-width:400px; margin:0 auto; }
        .hangman-key { width:36px; height:36px; border-radius:6px; border:1px solid #e0e0e0; background:#fff; cursor:pointer; font-size:0.9rem; font-weight:600; transition:all 0.2s; }
        .hangman-key:hover { border-color:#FF7A45; color:#FF7A45; }
        .hangman-key:disabled { opacity:0.3; cursor:default; }

        .btn-restart { display:inline-flex; align-items:center; gap:6px; padding:10px 24px; background:#FF7A45; color:#fff; border:none; border-radius:10px; font-size:0.95rem; font-weight:600; cursor:pointer; transition:all 0.2s ease; margin-top:14px; }
        .btn-restart:hover { background:#e6673a; transform:translateY(-2px); box-shadow:0 4px 15px rgba(255,122,69,0.3); }

        .win-message { text-align:center; padding:16px; background:linear-gradient(135deg,#e8f5e9,#c8e6c9); border-radius:14px; margin-top:16px; display:none; }
        .win-message.show { display:block; animation:bounceIn 0.5s ease; }
        .win-message .win-emoji { font-size:2.5rem; display:block; margin-bottom:6px; }
        .win-message .win-text { font-size:1.1rem; font-weight:700; color:#2e7d32; }

        @media (max-width:600px) {
            .game-container { padding:16px; }
            .memory-grid { grid-template-columns:repeat(4,1fr); gap:6px; }
            .memory-card { font-size:1.6rem; }
            .color-display { width:120px; height:120px; }
            .alphabet-letter, .shape-display, .animal-emoji { font-size:3.5rem; }
            .compare-numbers { font-size:2.5rem; }
            .compare-number { width:80px; height:80px; }
            .math-example { font-size:2.5rem; }
            .games-tab { padding:8px 12px; font-size:0.8rem; }
            .games-controls input { min-width:140px; }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="page-content">
        <div class="games-page">
            <div class="games-header">
                <div style="font-size:2.5rem;margin-bottom:6px;">🎮</div>
                <h1>Игровая зона</h1>
                <p>16 развивающих игр для детей — играйте и учитесь вместе с нами!</p>
            </div>

            <!-- Фильтры -->
            <div class="games-controls">
                <select id="themeFilter">
                    <option value="">🎯 Все тематики</option>
                    <option value="memory">🧠 Память</option>
                    <option value="math">🔢 Математика</option>
                    <option value="letters">🔤 Буквы и чтение</option>
                    <option value="logic">🧩 Логика</option>
                    <option value="colors">🎨 Цвета</option>
                    <option value="nature">🌍 Природа</option>
                    <option value="strategy">♟️ Стратегия</option>
                    <option value="fun">🎪 Развлечения</option>
                </select>
                <input type="text" id="gameSearch" placeholder="🔍 Поиск игр..." autocomplete="off">
            </div>
            <div class="games-count" id="gamesCount">Всего игр: 16</div>

            <!-- Вкладки -->
            <div class="games-tabs" id="gamesTabs">
                <button class="games-tab active" data-game="memory" data-theme="memory"><span class="tab-emoji">🧠</span>Найди пару</button>
                <button class="games-tab" data-game="color" data-theme="colors"><span class="tab-emoji">🎨</span>Угадай цвет</button>
                <button class="games-tab" data-game="count" data-theme="math"><span class="tab-emoji">🔢</span>Посчитай</button>
                <button class="games-tab" data-game="puzzle" data-theme="logic"><span class="tab-emoji">🧩</span>Собери картинку</button>
                <button class="games-tab" data-game="alphabet" data-theme="letters"><span class="tab-emoji">🔤</span>Алфавит</button>
                <button class="games-tab" data-game="shapes" data-theme="logic"><span class="tab-emoji">🔷</span>Фигуры</button>
                <button class="games-tab" data-game="compare" data-theme="math"><span class="tab-emoji">⚖️</span>Больше-меньше</button>
                <button class="games-tab" data-game="tictactoe" data-theme="strategy"><span class="tab-emoji">❌</span>Крестики-нолики</button>
                <button class="games-tab" data-game="oddone" data-theme="logic"><span class="tab-emoji">🔍</span>Найди лишнее</button>
                <button class="games-tab" data-game="pattern" data-theme="logic"><span class="tab-emoji">📊</span>Продолжи ряд</button>
                <button class="games-tab" data-game="word" data-theme="letters"><span class="tab-emoji">📝</span>Собери слово</button>
                <button class="games-tab" data-game="animal" data-theme="nature"><span class="tab-emoji">🐾</span>Угадай животное</button>
                <button class="games-tab" data-game="math" data-theme="math"><span class="tab-emoji">🧮</span>Математика</button>
                <button class="games-tab" data-game="shadow" data-theme="logic"><span class="tab-emoji">🌓</span>Найди тень</button>
                <button class="games-tab" data-game="sort" data-theme="logic"><span class="tab-emoji">📏</span>Сортировка</button>
                <button class="games-tab" data-game="hangman" data-theme="letters"><span class="tab-emoji">💀</span>Виселица</button>
            </div>

            <!-- ===== ИГРЫ ===== -->
            <?php
            $games = [
                'memory' => ['🧠 Найди пару', 'Найди все пары одинаковых картинок. Тренируй память!'],
                'color' => ['🎨 Угадай цвет', 'Посмотри на цвет и выбери правильное название!'],
                'count' => ['🔢 Посчитай', 'Сосчитай, сколько предметов на картинке!'],
                'puzzle' => ['🧩 Собери картинку', 'Переставляй кусочки, чтобы собрать картинку!'],
                'alphabet' => ['🔤 Алфавит', 'Посмотри на букву и выбери картинку!'],
                'shapes' => ['🔷 Фигуры', 'Угадай, как называется фигура!'],
                'compare' => ['⚖️ Больше-меньше', 'Сравни два числа и выбери правильный знак!'],
                'tictactoe' => ['❌ Крестики-нолики', 'Сыграй против компьютера!'],
                'oddone' => ['🔍 Найди лишнее', 'Среди предметов найди один лишний!'],
                'pattern' => ['📊 Продолжи ряд', 'Найди закономерность!'],
                'word' => ['📝 Собери слово', 'Переставь буквы, чтобы получилось слово!'],
                'animal' => ['🐾 Угадай животное', 'Угадай животное по эмодзи!'],
                'math' => ['🧮 Математика', 'Реши пример!'],
                'shadow' => ['🌓 Найди тень', 'Найди тень предмета!'],
                'sort' => ['📏 Сортировка', 'Расставь по размеру!'],
                'hangman' => ['💀 Виселица', 'Угадай слово по буквам!']
            ];

            $gameHtml = [
                'memory' => '<div class="game-stats"><div class="game-stat">Ходов: <strong id="memoryMoves">0</strong></div><div class="game-stat">Найдено: <strong id="memoryFound">0</strong>/8</div></div><div class="memory-grid" id="memoryGrid"></div><div class="win-message" id="memoryWin"><span class="win-emoji">🎉</span><span class="win-text">Поздравляем! Ты нашёл все пары за <span id="memoryFinalMoves">0</span> ходов!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'memory\')">🔄 Начать заново</button></div>',
                'color' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="colorScore">0</strong></div></div><div class="color-game-area"><div class="color-display" id="colorDisplay"></div><div class="color-options" id="colorOptions"></div></div><div class="win-message" id="colorWin"><span class="win-emoji">🌟</span><span class="win-text">Молодец! Счёт: <span id="colorFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'color\')">🔄 Сыграть ещё</button></div>',
                'count' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="countScore">0</strong></div></div><div class="count-game-area"><div class="count-items" id="countItems"></div><div class="count-options" id="countOptions"></div></div><div class="win-message" id="countWin"><span class="win-emoji">🎯</span><span class="win-text">Верно! Счёт: <span id="countFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'count\')">🔄 Сыграть ещё</button></div>',
                'puzzle' => '<div class="game-stats"><div class="game-stat">Ходов: <strong id="puzzleMoves">0</strong></div></div><div class="puzzle-area"><div class="puzzle-grid" id="puzzleGrid"></div></div><div class="win-message" id="puzzleWin"><span class="win-emoji">🧩</span><span class="win-text">Ура! Ты собрал картинку за <span id="puzzleFinalMoves">0</span> ходов!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'puzzle\')">🔄 Перемешать</button></div>',
                'alphabet' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="alphabetScore">0</strong></div></div><div class="alphabet-area"><div class="alphabet-letter" id="alphabetLetter">А</div><div class="alphabet-options" id="alphabetOptions"></div></div><div class="win-message" id="alphabetWin"><span class="win-emoji">🌟</span><span class="win-text">Отлично! Счёт: <span id="alphabetFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'alphabet\')">🔄 Сыграть ещё</button></div>',
                'shapes' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="shapesScore">0</strong></div></div><div class="shapes-area"><div class="shape-display" id="shapeDisplay">⬛</div><div class="shape-options" id="shapeOptions"></div></div><div class="win-message" id="shapesWin"><span class="win-emoji">⭐</span><span class="win-text">Правильно! Счёт: <span id="shapesFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'shapes\')">🔄 Сыграть ещё</button></div>',
                'compare' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="compareScore">0</strong></div></div><div class="compare-area"><div class="compare-numbers"><div class="compare-number" id="compareNum1">5</div><div class="compare-sign" id="compareSign">?</div><div class="compare-number" id="compareNum2">3</div></div><div class="compare-options" id="compareOptions"></div></div><div class="win-message" id="compareWin"><span class="win-emoji">🎯</span><span class="win-text">Верно! Счёт: <span id="compareFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'compare\')">🔄 Сыграть ещё</button></div>',
                'tictactoe' => '<div class="tictactoe-area"><div class="ttt-status" id="tttStatus">Твой ход (X)</div><div class="ttt-grid" id="tttGrid"></div></div><div class="win-message" id="tttWin"><span class="win-emoji">🏆</span><span class="win-text" id="tttWinText">Ты победил!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'tictactoe\')">🔄 Новая игра</button></div>',
                'oddone' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="oddScore">0</strong></div></div><div class="odd-area"><div class="odd-items" id="oddItems"></div></div><div class="win-message" id="oddWin"><span class="win-emoji">🎯</span><span class="win-text">Молодец! Счёт: <span id="oddFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'oddone\')">🔄 Сыграть ещё</button></div>',
                'pattern' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="patternScore">0</strong></div></div><div class="pattern-area"><div class="pattern-row" id="patternRow"></div><div class="pattern-options" id="patternOptions"></div></div><div class="win-message" id="patternWin"><span class="win-emoji">🧩</span><span class="win-text">Правильно! Счёт: <span id="patternFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'pattern\')">🔄 Сыграть ещё</button></div>',
                'word' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="wordScore">0</strong></div></div><div class="word-area"><div class="word-hint" id="wordHint">🍎</div><div class="word-answer" id="wordAnswer"></div><div class="word-letters" id="wordLetters"></div></div><div class="win-message" id="wordWin"><span class="win-emoji">📖</span><span class="win-text">Верно! Счёт: <span id="wordFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'word\')">🔄 Сыграть ещё</button></div>',
                'animal' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="animalScore">0</strong></div></div><div class="animal-area"><div class="animal-emoji" id="animalEmoji">🐶</div><div class="animal-options" id="animalOptions"></div></div><div class="win-message" id="animalWin"><span class="win-emoji">🌟</span><span class="win-text">Правильно! Счёт: <span id="animalFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'animal\')">🔄 Сыграть ещё</button></div>',
                'math' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="mathScore">0</strong></div></div><div class="math-area"><div class="math-example" id="mathExample">2 + 3 = ?</div><div class="math-options" id="mathOptions"></div></div><div class="win-message" id="mathWin"><span class="win-emoji">🏅</span><span class="win-text">Молодец! Счёт: <span id="mathFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'math\')">🔄 Сыграть ещё</button></div>',
                'shadow' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="shadowScore">0</strong></div></div><div class="shadow-area"><div class="shadow-item" id="shadowItem">🍎</div><div class="shadow-options" id="shadowOptions"></div></div><div class="win-message" id="shadowWin"><span class="win-emoji">🌟</span><span class="win-text">Правильно! Счёт: <span id="shadowFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'shadow\')">🔄 Сыграть ещё</button></div>',
                'sort' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="sortScore">0</strong></div></div><div class="sort-area"><div class="sort-items" id="sortItems"></div><div class="sort-slots" id="sortSlots"></div></div><div class="win-message" id="sortWin"><span class="win-emoji">📏</span><span class="win-text">Правильно! Счёт: <span id="sortFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'sort\')">🔄 Сыграть ещё</button></div>',
                'hangman' => '<div class="hangman-area"><div class="hangman-word" id="hangmanWord">_ _ _</div><div class="game-stats"><div class="game-stat">Ошибок: <strong id="hangmanWrong">0</strong>/<strong id="hangmanMaxWrong">6</strong></div></div><div class="hangman-figure" id="hangmanFigure"></div><div class="hangman-keyboard" id="hangmanKeyboard"></div><div class="win-message" id="hangmanWin"><span class="win-emoji">🎉</span><span class="win-text">Ты угадал слово!</span></div><div class="win-message" id="hangmanLose"><span class="win-emoji">💀</span><span class="win-text">Не повезло! Слово: <span id="hangmanLoseWord"></span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'hangman\')">🔄 Новая игра</button></div>'
            ];

            foreach ($games as $slug => $info):
                $title = $info[0];
                $desc = $info[1];
                $html = $gameHtml[$slug] ?? '<p style="text-align:center;color:#999;">Игра загружается...</p>';
            ?>
            <div class="game-container <?= $slug === 'memory' ? 'active' : '' ?>" id="game-<?= $slug ?>">
                <div class="game-header">
                    <h2><?= $title ?></h2>
                    <p><?= $desc ?></p>
                </div>
                <?= $html ?>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include 'footer.php'; ?>
    <script>document.documentElement.classList.remove('fouc');</script>

    <!-- Ядро игровой зоны -->
    <script src="/inc/games/games-core.js"></script>
    <!-- Игры -->
    <script src="/inc/games/game-memory.js"></script>
    <script src="/inc/games/game-color.js"></script>
    <script src="/inc/games/game-count.js"></script>
    <script src="/inc/games/game-puzzle.js"></script>
    <script src="/inc/games/game-alphabet.js"></script>
    <script src="/inc/games/game-shapes.js"></script>
    <script src="/inc/games/game-compare.js"></script>
    <script src="/inc/games/game-tictactoe.js"></script>
    <script src="/inc/games/game-oddone.js"></script>
    <script src="/inc/games/game-pattern.js"></script>
    <script src="/inc/games/game-word.js"></script>
    <script src="/inc/games/game-animal.js"></script>
    <script src="/inc/games/game-math.js"></script>
    <script src="/inc/games/game-shadow.js"></script>
    <script src="/inc/games/game-sort.js"></script>
    <script src="/inc/games/game-hangman.js"></script>
    <script>document.addEventListener('DOMContentLoaded', initAllGames);</script>
</body>
</html>