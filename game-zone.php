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
        // Перемешиваем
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
                // Совпадение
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
                // Не совпало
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

        // Выбираем 4 варианта ответа (включая правильный)
        const allNames = Object.values(colorNames);
        const correctName = colorNames[currentColor];
        let options = [correctName];
        while (options.length < 4) {
            const randomName = allNames[Math.floor(Math.random() * allNames.length)];
            if (!options.includes(randomName)) options.push(randomName);
        }
        // Перемешиваем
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
        currentCount = Math.floor(Math.random() * 5) + 3; // 3-7 предметов
        const emoji = countEmojis[Math.floor(Math.random() * countEmojis.length)];

        const container = document.getElementById('countItems');
        container.innerHTML = '';
        for (let i = 0; i < currentCount; i++) {
            const span = document.createElement('span');
            span.className = 'count-item';
            span.textContent = emoji;
            container.appendChild(span);
        }

        // Варианты ответов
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
        // Перемешиваем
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

        // Проверяем соседство с пустой клеткой
        const emptyRow = Math.floor(puzzleEmptyIndex / 3);
        const emptyCol = puzzleEmptyIndex % 3;
        const row = Math.floor(index / 3);
        const col = index % 3;

        const isAdjacent = (Math.abs(row - emptyRow) + Math.abs(col - emptyCol)) === 1;
        if (!isAdjacent) return;

        // Меняем местами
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
    });
    </script>
</body>
</html>