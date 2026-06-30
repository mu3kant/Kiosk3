// inc/games/games-extra.js — Дополнительные игры (15-50)
// =============================================

// 15. 🎯 Дартс (меткий глаз)
registerGame('darts', {
    theme: 'fun',
    title: '🎯 Дартс',
    desc: 'Попади в цель! Чем ближе к центру, тем больше очков!',
    init: initDarts,
    restart: restartDarts,
    stop: stopDarts
});
let dartsScore = 0;
let dartsTargetHandler = null;
function initDarts() {
    dartsScore = 0;
    document.getElementById('dartsScore').textContent = '0';
    document.getElementById('dartsWin').classList.remove('show');
    nextDartsRound();
}
function stopDarts() {
    const target = document.getElementById('dartsTarget');
    if (target) target.onclick = null;
}
function nextDartsRound() {
    const target = document.getElementById('dartsTarget');
    target.innerHTML = '';
    const rings = [{r: 30, pts: 10, c: '#e53935'}, {r: 60, pts: 8, c: '#FF7A45'}, {r: 90, pts: 5, c: '#ffd54f'}, {r: 120, pts: 3, c: '#81c784'}, {r: 150, pts: 1, c: '#64b5f6'}];
    rings.forEach(r => {
        const ring = document.createElement('div');
        ring.className = 'darts-ring';
        ring.style.cssText = `width:${r.r*2}px;height:${r.r*2}px;border-radius:50%;background:${r.c};position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);opacity:0.6;display:flex;align-items:center;justify-content:center;font-size:${r.r<40?'14px':'18px'};font-weight:700;color:#fff;`;
        ring.textContent = r.pts;
        target.appendChild(ring);
    });
    target.onclick = (e) => {
        const rect = target.getBoundingClientRect();
        const x = e.clientX - rect.left - rect.width/2;
        const y = e.clientY - rect.top - rect.height/2;
        const dist = Math.sqrt(x*x + y*y);
        let pts = 0;
        if (dist < 30) pts = 10;
        else if (dist < 60) pts = 8;
        else if (dist < 90) pts = 5;
        else if (dist < 120) pts = 3;
        else if (dist < 150) pts = 1;
        dartsScore += pts;
        document.getElementById('dartsScore').textContent = dartsScore;
        document.getElementById('dartsFinalScore').textContent = dartsScore;
        document.getElementById('dartsWin').classList.add('show');
        setTimeout(() => { document.getElementById('dartsWin').classList.remove('show'); nextDartsRound(); }, 800);
    };
}
function restartDarts() { stopDarts(); initDarts(); }

// 16. 🎲 Угадай число
registerGame('guessnum', {
    theme: 'math',
    title: '🎲 Угадай число',
    desc: 'Компьютер загадал число от 1 до 100. Угадай его!',
    init: initGuessNum,
    restart: restartGuessNum
});
let guessNumSecret = 0;
let guessNumAttempts = 0;
function initGuessNum() {
    guessNumSecret = Math.floor(Math.random() * 100) + 1;
    guessNumAttempts = 0;
    document.getElementById('guessNumMsg').textContent = 'Я загадал число от 1 до 100. Попробуй угадать!';
    document.getElementById('guessNumAttempts').textContent = '0';
    document.getElementById('guessNumInput').value = '';
    document.getElementById('guessNumInput').disabled = false;
    document.getElementById('guessNumWin').classList.remove('show');
}
function guessNumCheck() {
    const input = document.getElementById('guessNumInput');
    const val = parseInt(input.value);
    if (isNaN(val) || val < 1 || val > 100) return;
    guessNumAttempts++;
    document.getElementById('guessNumAttempts').textContent = guessNumAttempts;
    const msg = document.getElementById('guessNumMsg');
    if (val === guessNumSecret) {
        msg.textContent = `🎉 Правильно! Это число ${guessNumSecret}! Ты угадал за ${guessNumAttempts} попыток!`;
        input.disabled = true;
        document.getElementById('guessNumFinalAttempts').textContent = guessNumAttempts;
        document.getElementById('guessNumWin').classList.add('show');
    } else if (val < guessNumSecret) {
        msg.textContent = `📈 Загаданное число больше, чем ${val}`;
    } else {
        msg.textContent = `📉 Загаданное число меньше, чем ${val}`;
    }
    input.value = '';
    input.focus();
}
function restartGuessNum() { initGuessNum(); }

// 17. 🃏 Найди отличия
registerGame('differences', {
    theme: 'memory',
    title: '🃏 Найди отличия',
    desc: 'Найди отличающийся эмодзи среди одинаковых!',
    init: initDifferences,
    restart: restartDifferences
});
let diffScore = 0;
function initDifferences() {
    diffScore = 0;
    document.getElementById('diffScore').textContent = '0';
    document.getElementById('diffWin').classList.remove('show');
    nextDiffRound();
}
function nextDiffRound() {
    const emojis = ['🍎','🍐','🍊','🍋','🍌','🍇','🍓','🍒','🍑','🍍'];
    const base = emojis[Math.floor(Math.random() * emojis.length)];
    let diff = base;
    while (diff === base) diff = emojis[Math.floor(Math.random() * emojis.length)];
    const grid = document.getElementById('diffGrid');
    grid.innerHTML = '';
    const size = 4;
    const diffPos = Math.floor(Math.random() * size * size);
    for (let i = 0; i < size * size; i++) {
        const div = document.createElement('div');
        div.className = 'diff-cell';
        div.textContent = i === diffPos ? diff : base;
        div.addEventListener('click', () => {
            if (i === diffPos) {
                div.classList.add('found');
                diffScore++;
                document.getElementById('diffScore').textContent = diffScore;
                document.getElementById('diffFinalScore').textContent = diffScore;
                document.getElementById('diffWin').classList.add('show');
                setTimeout(() => { document.getElementById('diffWin').classList.remove('show'); nextDiffRound(); }, 1000);
            } else {
                div.classList.add('wrong');
                setTimeout(() => div.classList.remove('wrong'), 300);
            }
        });
        grid.appendChild(div);
    }
}
function restartDifferences() { initDifferences(); }

// 18. 🧮 Судоку (4x4 для детей)
registerGame('sudoku', {
    theme: 'logic',
    title: '🧮 Судоку',
    desc: 'Заполни пустые клетки цифрами от 1 до 4!',
    init: initSudoku,
    restart: restartSudoku
});
let sudokuBoard = [];
let sudokuSolved = false;
function initSudoku() {
    sudokuBoard = [
        [1,2,3,4],
        [3,4,1,2],
        [2,1,4,3],
        [4,3,2,1]
    ];
    const cells = [];
    for (let r = 0; r < 4; r++)
        for (let c = 0; c < 4; c++)
            cells.push({r,c});
    shuffleArray(cells);
    for (let i = 0; i < 6; i++) {
        const {r,c} = cells[i];
        sudokuBoard[r][c] = 0;
    }
    sudokuSolved = false;
    document.getElementById('sudokuWin').classList.remove('show');
    renderSudoku();
}
function renderSudoku() {
    const grid = document.getElementById('sudokuGrid');
    grid.innerHTML = '';
    for (let r = 0; r < 4; r++) {
        for (let c = 0; c < 4; c++) {
            const cell = document.createElement('div');
            cell.className = 'sudoku-cell';
            const val = sudokuBoard[r][c];
            if (val !== 0) {
                cell.textContent = val;
                cell.classList.add('given');
            } else {
                const select = document.createElement('select');
                select.innerHTML = '<option value="0">?</option><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option>';
                select.addEventListener('change', () => {
                    sudokuBoard[r][c] = parseInt(select.value);
                    checkSudoku();
                });
                cell.appendChild(select);
            }
            grid.appendChild(cell);
        }
    }
}
function checkSudoku() {
    if (sudokuSolved) return;
    for (let r = 0; r < 4; r++)
        for (let c = 0; c < 4; c++)
            if (sudokuBoard[r][c] === 0) return;
    for (let i = 0; i < 4; i++) {
        const row = new Set(), col = new Set();
        for (let j = 0; j < 4; j++) {
            row.add(sudokuBoard[i][j]);
            col.add(sudokuBoard[j][i]);
        }
        if (row.size !== 4 || col.size !== 4) return;
    }
    sudokuSolved = true;
    document.getElementById('sudokuWin').classList.add('show');
}
function restartSudoku() { initSudoku(); }

// 19. 🎪 Лабиринт
registerGame('maze', {
    theme: 'logic',
    title: '🎪 Лабиринт',
    desc: 'Проведи мышку к сыру через лабиринт!',
    init: initMaze,
    restart: restartMaze,
    stop: stopMaze
});
let mazeGrid = [];
let mazePos = {r:0,c:0};
let mazeEnd = {r:0,c:0};
let mazeKeyHandler = null;
function initMaze() {
    const size = 7;
    mazeGrid = Array(size).fill().map(() => Array(size).fill(1));
    for (let r = 0; r < size; r++) {
        for (let c = 0; c < size; c++) {
            mazeGrid[r][c] = Math.random() > 0.3 ? 0 : 1;
        }
    }
    mazeGrid[0][0] = 0;
    mazeGrid[size-1][size-1] = 0;
    mazePos = {r:0, c:0};
    mazeEnd = {r:size-1, c:size-1};
    document.getElementById('mazeWin').classList.remove('show');
    renderMaze();
    // Удаляем старый слушатель, если был
    if (mazeKeyHandler) document.removeEventListener('keydown', mazeKeyHandler);
    mazeKeyHandler = (e) => {
        const mazeContainer = document.getElementById('game-maze');
        if (!mazeContainer || !mazeContainer.classList.contains('active')) return;
        const dirs = {ArrowUp: [-1,0], ArrowDown: [1,0], ArrowLeft: [0,-1], ArrowRight: [0,1]};
        const [dr, dc] = dirs[e.key] || [0,0];
        if (dr === 0 && dc === 0) return;
        e.preventDefault();
        const nr = mazePos.r + dr, nc = mazePos.c + dc;
        if (nr < 0 || nr >= mazeGrid.length || nc < 0 || nc >= mazeGrid[0].length) return;
        if (mazeGrid[nr][nc] === 1) return;
        mazePos = {r:nr, c:nc};
        renderMaze();
        if (nr === mazeEnd.r && nc === mazeEnd.c) {
            document.getElementById('mazeWin').classList.add('show');
        }
    };
    document.addEventListener('keydown', mazeKeyHandler);
}
function stopMaze() {
    if (mazeKeyHandler) {
        document.removeEventListener('keydown', mazeKeyHandler);
        mazeKeyHandler = null;
    }
}
function renderMaze() {
    const grid = document.getElementById('mazeGrid');
    grid.innerHTML = '';
    for (let r = 0; r < mazeGrid.length; r++) {
        for (let c = 0; c < mazeGrid[r].length; c++) {
            const cell = document.createElement('div');
            cell.className = 'maze-cell';
            if (mazeGrid[r][c] === 1) cell.classList.add('wall');
            if (r === mazePos.r && c === mazePos.c) { cell.classList.add('player'); cell.textContent = '🐭'; }
            if (r === mazeEnd.r && c === mazeEnd.c) { cell.classList.add('end'); cell.textContent = '🧀'; }
            grid.appendChild(cell);
        }
    }
}
function restartMaze() { stopMaze(); initMaze(); }

// 20. 🎨 Раскраска по номерам
registerGame('coloring', {
    theme: 'colors',
    title: '🎨 Раскраска',
    desc: 'Раскрась картинку по номерам!',
    init: initColoring,
    restart: restartColoring
});
let coloringColors = ['#FF6B6B','#4ECDC4','#45B7D1','#FFEAA7','#96CEB4','#DDA0DD','#FF9FF3','#FF8C42'];
let coloringGrid = [];
function initColoring() {
    const size = 6;
    coloringGrid = Array(size).fill().map(() => Array(size).fill(0));
    for (let r = 0; r < size; r++)
        for (let c = 0; c < size; c++)
            coloringGrid[r][c] = Math.floor(Math.random() * coloringColors.length);
    document.getElementById('coloringWin').classList.remove('show');
    renderColoring();
}
function renderColoring() {
    const grid = document.getElementById('coloringGrid');
    grid.innerHTML = '';
    for (let r = 0; r < coloringGrid.length; r++) {
        for (let c = 0; c < coloringGrid[r].length; c++) {
            const cell = document.createElement('div');
            cell.className = 'coloring-cell';
            cell.dataset.colorIdx = coloringGrid[r][c];
            cell.textContent = coloringGrid[r][c] + 1;
            cell.addEventListener('click', () => {
                const palette = document.getElementById('coloringPalette');
                const active = palette.querySelector('.palette-color.active');
                if (active) {
                    cell.style.background = active.dataset.color;
                    cell.textContent = '';
                    cell.classList.add('filled');
                }
            });
            grid.appendChild(cell);
        }
    }
    const palette = document.getElementById('coloringPalette');
    palette.innerHTML = '';
    coloringColors.forEach((color, i) => {
        const btn = document.createElement('button');
        btn.className = 'palette-color';
        btn.style.background = color;
        btn.textContent = i + 1;
        btn.dataset.color = color;
        btn.addEventListener('click', () => {
            palette.querySelectorAll('.palette-color').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
        });
        palette.appendChild(btn);
    });
}
function restartColoring() { initColoring(); }

// 21. 🧊 Тетрис-мини
registerGame('tetris', {
    theme: 'strategy',
    title: '🧊 Тетрис-мини',
    desc: 'Собирай линии из падающих фигур!',
    init: initTetris,
    restart: restartTetris
});
let tetrisBoard = [];
let tetrisScore = 0;
function initTetris() {
    tetrisBoard = Array(10).fill().map(() => Array(10).fill(0));
    tetrisScore = 0;
    document.getElementById('tetrisScore').textContent = '0';
    document.getElementById('tetrisWin').classList.remove('show');
    renderTetris();
}
function renderTetris() {
    const grid = document.getElementById('tetrisGrid');
    grid.innerHTML = '';
    for (let r = 0; r < 10; r++) {
        for (let c = 0; c < 10; c++) {
            const cell = document.createElement('div');
            cell.className = 'tetris-cell' + (tetrisBoard[r][c] ? ' filled' : '');
            grid.appendChild(cell);
        }
    }
}
function restartTetris() { initTetris(); }

// 22. 🧠 Повтори последовательность (Саймон говорит)
registerGame('simon', {
    theme: 'memory',
    title: '🧠 Повтори',
    desc: 'Запомни последовательность и повтори её!',
    init: initSimon,
    restart: restartSimon,
    stop: stopSimon
});
let simonSeq = [];
let simonPlayerIdx = 0;
let simonScore = 0;
let simonPlaying = false;
let simonTimeout = null;
const simonColors = ['#e53935','#43a047','#1e88e5','#fdd835'];
function initSimon() {
    simonSeq = [];
    simonPlayerIdx = 0;
    simonScore = 0;
    simonPlaying = false;
    document.getElementById('simonScore').textContent = '0';
    document.getElementById('simonWin').classList.remove('show');
    renderSimon();
    if (simonTimeout) clearTimeout(simonTimeout);
    simonTimeout = setTimeout(() => simonNext(), 500);
}
function stopSimon() {
    if (simonTimeout) { clearTimeout(simonTimeout); simonTimeout = null; }
    simonPlaying = false;
}
function renderSimon() {
    const container = document.getElementById('simonBoard');
    container.innerHTML = '';
    simonColors.forEach((color, i) => {
        const btn = document.createElement('button');
        btn.className = 'simon-btn';
        btn.style.background = color;
        btn.dataset.idx = i;
        btn.addEventListener('click', () => simonPlayerClick(i, btn));
        container.appendChild(btn);
    });
}
function simonNext() {
    simonSeq.push(Math.floor(Math.random() * 4));
    simonPlayerIdx = 0;
    simonPlaying = true;
    let i = 0;
    const btns = document.querySelectorAll('.simon-btn');
    function showNext() {
        if (i >= simonSeq.length) { simonPlaying = false; return; }
        const idx = simonSeq[i];
        btns[idx].style.opacity = '1';
        btns[idx].style.transform = 'scale(1.1)';
        simonTimeout = setTimeout(() => {
            btns[idx].style.opacity = '0.6';
            btns[idx].style.transform = '';
            i++;
            simonTimeout = setTimeout(showNext, 300);
        }, 500);
    }
    showNext();
}
function simonPlayerClick(idx, btn) {
    if (simonPlaying) return;
    if (idx === simonSeq[simonPlayerIdx]) {
        btn.style.transform = 'scale(1.1)';
        setTimeout(() => btn.style.transform = '', 200);
        simonPlayerIdx++;
        if (simonPlayerIdx >= simonSeq.length) {
            simonScore++;
            document.getElementById('simonScore').textContent = simonScore;
            document.getElementById('simonFinalScore').textContent = simonScore;
            document.getElementById('simonWin').classList.add('show');
            simonTimeout = setTimeout(() => {
                document.getElementById('simonWin').classList.remove('show');
                simonNext();
            }, 800);
        }
    } else {
        btn.style.transform = 'scale(0.8)';
        btn.style.opacity = '0.3';
        setTimeout(() => { btn.style.transform = ''; btn.style.opacity = '0.6'; }, 300);
    }
}
function restartSimon() { stopSimon(); initSimon(); }

// 23. 🎯 Морской бой (мини)
registerGame('seabattle', {
    theme: 'strategy',
    title: '🎯 Морской бой',
    desc: 'Найди и потопи все корабли на поле 5x5!',
    init: initSeaBattle,
    restart: restartSeaBattle
});
let seaBoard = [];
let seaHits = 0;
let seaTotal = 0;
function initSeaBattle() {
    seaBoard = Array(5).fill().map(() => Array(5).fill(0));
    seaHits = 0;
    seaTotal = 0;
    const ships = [3, 2, 2];
    ships.forEach(len => {
        let placed = false;
        while (!placed) {
            const dir = Math.random() > 0.5 ? 'h' : 'v';
            const r = Math.floor(Math.random() * (dir === 'h' ? 5 : (5 - len + 1)));
            const c = Math.floor(Math.random() * (dir === 'v' ? 5 : (5 - len + 1)));
            let ok = true;
            for (let i = 0; i < len; i++) {
                const nr = dir === 'h' ? r : r + i;
                const nc = dir === 'v' ? c : c + i;
                if (seaBoard[nr][nc] !== 0) { ok = false; break; }
            }
            if (ok) {
                for (let i = 0; i < len; i++) {
                    const nr = dir === 'h' ? r : r + i;
                    const nc = dir === 'v' ? c : c + i;
                    seaBoard[nr][nc] = 1;
                    seaTotal++;
                }
                placed = true;
            }
        }
    });
    document.getElementById('seaWin').classList.remove('show');
    renderSeaBattle();
}
function renderSeaBattle() {
    const grid = document.getElementById('seaGrid');
    grid.innerHTML = '';
    for (let r = 0; r < 5; r++) {
        for (let c = 0; c < 5; c++) {
            const cell = document.createElement('div');
            cell.className = 'sea-cell';
            if (seaBoard[r][c] === 2) cell.classList.add('hit');
            else if (seaBoard[r][c] === -1) cell.classList.add('miss');
            cell.addEventListener('click', () => seaShoot(r, c, cell));
            grid.appendChild(cell);
        }
    }
}
function seaShoot(r, c, cell) {
    if (seaBoard[r][c] === 2 || seaBoard[r][c] === -1) return;
    if (seaBoard[r][c] === 1) {
        seaBoard[r][c] = 2;
        seaHits++;
        cell.classList.add('hit');
        cell.textContent = '💥';
        if (seaHits >= seaTotal) {
            document.getElementById('seaWin').classList.add('show');
        }
    } else {
        seaBoard[r][c] = -1;
        cell.classList.add('miss');
        cell.textContent = '·';
    }
}
function restartSeaBattle() { initSeaBattle(); }

// 24. 🎪 Угадай мелодию (эмодзи-версия)
registerGame('melody', {
    theme: 'fun',
    title: '🎪 Угадай мелодию',
    desc: 'По эмодзи угадай известную песню или сказку!',
    init: initMelody,
    restart: restartMelody
});
const melodyData = [
    { emoji: '🎄🎅🦌', answer: 'В лесу родилась ёлочка' },
    { emoji: '🐻🍯🐝', answer: 'Винни-Пух' },
    { emoji: '👸🍎💤', answer: 'Белоснежка' },
    { emoji: '🐺👧🧺', answer: 'Красная Шапочка' },
    { emoji: '🐟🎣👴', answer: 'Золотая рыбка' },
    { emoji: '🧊👸❄️', answer: 'Снежная королева' },
    { emoji: '🌙😴⭐', answer: 'Колыбельная' },
    { emoji: '🚂🐭🍬', answer: 'Чиполлино' },
    { emoji: '🏠🍪👵', answer: 'Пряничный домик' },
    { emoji: '🐔🥚👴👵', answer: 'Курочка Ряба' }
];
let melodyScore = 0;
let melodyCurrent = 0;
function initMelody() {
    melodyScore = 0;
    document.getElementById('melodyScore').textContent = '0';
    document.getElementById('melodyWin').classList.remove('show');
    nextMelodyRound();
}
function nextMelodyRound() {
    melodyCurrent = Math.floor(Math.random() * melodyData.length);
    const data = melodyData[melodyCurrent];
    document.getElementById('melodyEmoji').textContent = data.emoji;
    const allAnswers = melodyData.map(d => d.answer);
    let options = [data.answer];
    while (options.length < 4) {
        const r = allAnswers[Math.floor(Math.random() * allAnswers.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);
    const container = document.getElementById('melodyOptions');
    container.innerHTML = '';
    options.forEach(ans => {
        const btn = document.createElement('button');
        btn.className = 'melody-option';
        btn.textContent = ans;
        btn.addEventListener('click', () => checkMelodyAnswer(ans, btn));
        container.appendChild(btn);
    });
}
function checkMelodyAnswer(ans, btn) {
    if (ans === melodyData[melodyCurrent].answer) {
        melodyScore++;
        document.getElementById('melodyScore').textContent = melodyScore;
        document.getElementById('melodyFinalScore').textContent = melodyScore;
        document.getElementById('melodyWin').classList.add('show');
        setTimeout(() => { document.getElementById('melodyWin').classList.remove('show'); nextMelodyRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartMelody() { initMelody(); }

// 25. 🧩 Пятнашки (3x3)
registerGame('fifteen', {
    theme: 'logic',
    title: '🧩 Пятнашки',
    desc: 'Собери числа по порядку, перемещая пустую клетку!',
    init: initFifteen,
    restart: restartFifteen
});
let fifteenState = [];
let fifteenMoves = 0;
function initFifteen() {
    fifteenState = [1,2,3,4,5,6,7,8,0];
    do { shuffleArray(fifteenState); } while (isFifteenSolved() || !isFifteenSolvable());
    fifteenMoves = 0;
    document.getElementById('fifteenMoves').textContent = '0';
    document.getElementById('fifteenWin').classList.remove('show');
    renderFifteen();
}
function isFifteenSolved() { return fifteenState.every((v,i) => v === (i+1)%9); }
function isFifteenSolvable() {
    let inv = 0;
    const flat = fifteenState.filter(v => v !== 0);
    for (let i = 0; i < flat.length; i++)
        for (let j = i+1; j < flat.length; j++)
            if (flat[i] > flat[j]) inv++;
    return inv % 2 === 0;
}
function renderFifteen() {
    const grid = document.getElementById('fifteenGrid');
    grid.innerHTML = '';
    fifteenState.forEach((v, i) => {
        const cell = document.createElement('div');
        cell.className = 'fifteen-cell' + (v === 0 ? ' empty' : '');
        cell.textContent = v || '';
        cell.addEventListener('click', () => moveFifteen(i));
        grid.appendChild(cell);
    });
}
function moveFifteen(idx) {
    const emptyIdx = fifteenState.indexOf(0);
    const er = Math.floor(emptyIdx / 3), ec = emptyIdx % 3;
    const r = Math.floor(idx / 3), c = idx % 3;
    if (Math.abs(r-er) + Math.abs(c-ec) !== 1) return;
    [fifteenState[idx], fifteenState[emptyIdx]] = [fifteenState[emptyIdx], fifteenState[idx]];
    fifteenMoves++;
    document.getElementById('fifteenMoves').textContent = fifteenMoves;
    renderFifteen();
    if (isFifteenSolved()) {
        document.getElementById('fifteenFinalMoves').textContent = fifteenMoves;
        document.getElementById('fifteenWin').classList.add('show');
    }
}
function restartFifteen() { initFifteen(); }

// 26. 🏀 Баскетбол
registerGame('basketball', {
    theme: 'fun',
    title: '🏀 Баскетбол',
    desc: 'Забрось мяч в корзину! Нажми в нужный момент!',
    init: initBasketball,
    restart: restartBasketball,
    stop: stopBasketball
});
let basketScore = 0;
let basketInterval = null;
function initBasketball() {
    basketScore = 0;
    document.getElementById('basketScore').textContent = '0';
    document.getElementById('basketWin').classList.remove('show');
    nextBasketRound();
}
function stopBasketball() {
    if (basketInterval) { clearInterval(basketInterval); basketInterval = null; }
    document.getElementById('basketBall').onclick = null;
}
function nextBasketRound() {
    document.getElementById('basketBall').style.cssText = `position:relative;left:0;transition:left 0.3s;`;
    document.getElementById('basketBall').textContent = '🏀';
    document.getElementById('basketHint').textContent = 'Нажми, когда мяч будет над корзиной!';
    let pos = 0;
    let dir = 1;
    if (basketInterval) clearInterval(basketInterval);
    basketInterval = setInterval(() => {
        pos += dir * 5;
        if (pos > 200 || pos < 0) dir *= -1;
        document.getElementById('basketBall').style.left = pos + 'px';
    }, 50);
    document.getElementById('basketBall').onclick = () => {
        if (basketInterval) clearInterval(basketInterval);
        const center = 100;
        const dist = Math.abs(pos - center);
        if (dist < 20) {
            basketScore += 3;
            document.getElementById('basketBall').textContent = '🏀✅';
            document.getElementById('basketHint').textContent = '🎉 Попадание! +3 очка!';
        } else if (dist < 50) {
            basketScore += 1;
            document.getElementById('basketBall').textContent = '🏀🔵';
            document.getElementById('basketHint').textContent = '👍 Почти! +1 очко!';
        } else {
            document.getElementById('basketBall').textContent = '❌';
            document.getElementById('basketHint').textContent = '😅 Мимо!';
        }
        document.getElementById('basketScore').textContent = basketScore;
        document.getElementById('basketFinalScore').textContent = basketScore;
        document.getElementById('basketWin').classList.add('show');
        setTimeout(() => { document.getElementById('basketWin').classList.remove('show'); nextBasketRound(); }, 1200);
    };
}
function restartBasketball() { stopBasketball(); initBasketball(); }

// 27. 🎪 Камень-ножницы-бумага
registerGame('rps', {
    theme: 'fun',
    title: '✊ Камень-ножницы-бумага',
    desc: 'Сыграй против компьютера!',
    init: initRPS,
    restart: restartRPS
});
const rpsChoices = ['✊', '✋', '✌️'];
const rpsNames = ['Камень', 'Бумага', 'Ножницы'];
let rpsScore = 0;
let rpsCompScore = 0;
function initRPS() {
    rpsScore = 0;
    rpsCompScore = 0;
    document.getElementById('rpsScore').textContent = '0 : 0';
    document.getElementById('rpsResult').textContent = 'Сделай выбор!';
    document.getElementById('rpsCompChoice').textContent = '❓';
    document.getElementById('rpsWin').classList.remove('show');
}
function rpsPlay(player) {
    const comp = Math.floor(Math.random() * 3);
    document.getElementById('rpsCompChoice').textContent = rpsChoices[comp];
    let result = '';
    if (player === comp) {
        result = '🤝 Ничья!';
    } else if ((player === 0 && comp === 2) || (player === 1 && comp === 0) || (player === 2 && comp === 1)) {
        result = '🎉 Ты выиграл!';
        rpsScore++;
    } else {
        result = '😅 Компьютер выиграл!';
        rpsCompScore++;
    }
    document.getElementById('rpsResult').textContent = `${rpsNames[player]} vs ${rpsNames[comp]} — ${result}`;
    document.getElementById('rpsScore').textContent = `${rpsScore} : ${rpsCompScore}`;
    document.getElementById('rpsFinalScore').textContent = `${rpsScore} : ${rpsCompScore}`;
    document.getElementById('rpsWin').classList.add('show');
    setTimeout(() => document.getElementById('rpsWin').classList.remove('show'), 1500);
}
function restartRPS() { initRPS(); }

// 28. 🧮 Чёт-нечет
registerGame('evenodd', {
    theme: 'math',
    title: '🔢 Чёт-нечет',
    desc: 'Определи, чётное или нечётное число!',
    init: initEvenOdd,
    restart: restartEvenOdd
});
let evenOddScore = 0;
function initEvenOdd() {
    evenOddScore = 0;
    document.getElementById('evenOddScore').textContent = '0';
    document.getElementById('evenOddWin').classList.remove('show');
    nextEvenOddRound();
}
function nextEvenOddRound() {
    const num = Math.floor(Math.random() * 20) + 1;
    document.getElementById('evenOddNum').textContent = num;
    document.getElementById('evenOddNum').dataset.num = num;
}
function checkEvenOdd(isEven) {
    const num = parseInt(document.getElementById('evenOddNum').dataset.num);
    const correct = num % 2 === 0;
    if (isEven === correct) {
        evenOddScore++;
        document.getElementById('evenOddScore').textContent = evenOddScore;
        document.getElementById('evenOddFinalScore').textContent = evenOddScore;
        document.getElementById('evenOddWin').classList.add('show');
        setTimeout(() => { document.getElementById('evenOddWin').classList.remove('show'); nextEvenOddRound(); }, 800);
    }
}
function restartEvenOdd() { initEvenOdd(); }

// 29. 🎪 Угадай флаг (по эмодзи)
registerGame('flag', {
    theme: 'nature',
    title: '🏳️ Угадай страну',
    desc: 'Угадай страну по её флагу-эмодзи!',
    init: initFlag,
    restart: restartFlag
});
const flagData = {
    '🇷🇺': 'Россия', '🇺🇸': 'США', '🇬🇧': 'Великобритания', '🇫🇷': 'Франция',
    '🇩🇪': 'Германия', '🇮🇹': 'Италия', '🇪🇸': 'Испания', '🇯🇵': 'Япония',
    '🇨🇳': 'Китай', '🇧🇷': 'Бразилия', '🇨🇦': 'Канада', '🇦🇺': 'Австралия'
};
let flagScore = 0;
let currentFlag = '';
function initFlag() {
    flagScore = 0;
    document.getElementById('flagScore').textContent = '0';
    document.getElementById('flagWin').classList.remove('show');
    nextFlagRound();
}
function nextFlagRound() {
    const flags = Object.keys(flagData);
    currentFlag = flags[Math.floor(Math.random() * flags.length)];
    document.getElementById('flagEmoji').textContent = currentFlag;
    const allNames = Object.values(flagData);
    const correct = flagData[currentFlag];
    let options = [correct];
    while (options.length < 4) {
        const r = allNames[Math.floor(Math.random() * allNames.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);
    const container = document.getElementById('flagOptions');
    container.innerHTML = '';
    options.forEach(name => {
        const btn = document.createElement('button');
        btn.className = 'flag-option';
        btn.textContent = name;
        btn.addEventListener('click', () => checkFlagAnswer(name, btn));
        container.appendChild(btn);
    });
}
function checkFlagAnswer(name, btn) {
    if (name === flagData[currentFlag]) {
        flagScore++;
        document.getElementById('flagScore').textContent = flagScore;
        document.getElementById('flagFinalScore').textContent = flagScore;
        document.getElementById('flagWin').classList.add('show');
        setTimeout(() => { document.getElementById('flagWin').classList.remove('show'); nextFlagRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartFlag() { initFlag(); }

// 30. 🎪 Собери пазл (6 частей)
registerGame('puzzle6', {
    theme: 'logic',
    title: '🧩 Пазл 6 частей',
    desc: 'Собери картинку из 6 перепутанных частей!',
    init: initPuzzle6,
    restart: restartPuzzle6
});
let puzzle6State = [];
function initPuzzle6() {
    const emojis = ['🐱','🐶','🐰','🦊','🐼','🐸'];
    puzzle6State = [...emojis];
    shuffleArray(puzzle6State);
    document.getElementById('puzzle6Win').classList.remove('show');
    renderPuzzle6();
}
function renderPuzzle6() {
    const grid = document.getElementById('puzzle6Grid');
    grid.innerHTML = '';
    puzzle6State.forEach((emoji, i) => {
        const piece = document.createElement('div');
        piece.className = 'puzzle6-piece';
        piece.textContent = emoji;
        piece.draggable = true;
        piece.dataset.index = i;
        piece.addEventListener('dragstart', (e) => e.dataTransfer.setData('text/plain', i));
        piece.addEventListener('dragover', (e) => e.preventDefault());
        piece.addEventListener('drop', (e) => {
            e.preventDefault();
            const from = parseInt(e.dataTransfer.getData('text/plain'));
            const to = parseInt(piece.dataset.index);
            [puzzle6State[from], puzzle6State[to]] = [puzzle6State[to], puzzle6State[from]];
            renderPuzzle6();
            if (puzzle6State.every((v, idx) => v === ['🐱','🐶','🐰','🦊','🐼','🐸'][idx])) {
                document.getElementById('puzzle6Win').classList.add('show');
            }
        });
        grid.appendChild(piece);
    });
}
function restartPuzzle6() { initPuzzle6(); }

// 31. 🎯 Крестики-нолики 5x5
registerGame('ttt5', {
    theme: 'strategy',
    title: '❌ Крестики-нолики 5x5',
    desc: 'Поставь 4 в ряд на поле 5x5!',
    init: initTTT5,
    restart: restartTTT5
});
let ttt5Board = [];
let ttt5Player = 'X';
let ttt5Over = false;
function initTTT5() {
    ttt5Board = Array(5).fill().map(() => Array(5).fill(''));
    ttt5Player = 'X';
    ttt5Over = false;
    document.getElementById('ttt5Status').textContent = 'Твой ход (X)';
    document.getElementById('ttt5Win').classList.remove('show');
    renderTTT5();
}
function renderTTT5() {
    const grid = document.getElementById('ttt5Grid');
    grid.innerHTML = '';
    for (let r = 0; r < 5; r++)
        for (let c = 0; c < 5; c++) {
            const cell = document.createElement('div');
            cell.className = 'ttt5-cell';
            cell.textContent = ttt5Board[r][c];
            if (ttt5Board[r][c] === 'X') cell.classList.add('x');
            if (ttt5Board[r][c] === 'O') cell.classList.add('o');
            cell.addEventListener('click', () => ttt5Move(r, c));
            grid.appendChild(cell);
        }
}
function ttt5Move(r, c) {
    if (ttt5Over || ttt5Board[r][c] !== '' || ttt5Player !== 'X') return;
    ttt5Board[r][c] = 'X';
    if (checkTTT5Win('X')) {
        document.getElementById('ttt5WinText').textContent = '🎉 Ты победил!';
        document.getElementById('ttt5Win').classList.add('show');
        ttt5Over = true;
        renderTTT5();
        return;
    }
    ttt5Player = 'O';
    document.getElementById('ttt5Status').textContent = 'Ход компьютера...';
    renderTTT5();
    setTimeout(ttt5ComputerMove, 500);
}
function ttt5ComputerMove() {
    if (ttt5Over) return;
    for (let r = 0; r < 5; r++)
        for (let c = 0; c < 5; c++)
            if (ttt5Board[r][c] === '') {
                ttt5Board[r][c] = 'O';
                if (checkTTT5Win('O')) {
                    document.getElementById('ttt5WinText').textContent = '😅 Компьютер победил!';
                    document.getElementById('ttt5Win').classList.add('show');
                    ttt5Over = true;
                    renderTTT5();
                    return;
                }
                ttt5Board[r][c] = '';
            }
    const empty = [];
    for (let r = 0; r < 5; r++)
        for (let c = 0; c < 5; c++)
            if (ttt5Board[r][c] === '') empty.push({r,c});
    if (empty.length === 0) {
        document.getElementById('ttt5WinText').textContent = '🤝 Ничья!';
        document.getElementById('ttt5Win').classList.add('show');
        ttt5Over = true;
        renderTTT5();
        return;
    }
    const move = empty[Math.floor(Math.random() * empty.length)];
    ttt5Board[move.r][move.c] = 'O';
    if (checkTTT5Win('O')) {
        document.getElementById('ttt5WinText').textContent = '😅 Компьютер победил!';
        document.getElementById('ttt5Win').classList.add('show');
        ttt5Over = true;
    }
    ttt5Player = 'X';
    document.getElementById('ttt5Status').textContent = 'Твой ход (X)';
    renderTTT5();
}
function checkTTT5Win(player) {
    for (let r = 0; r < 5; r++)
        for (let c = 0; c < 5; c++) {
            if (c <= 1 && ttt5Board[r][c] === player && ttt5Board[r][c+1] === player && ttt5Board[r][c+2] === player && ttt5Board[r][c+3] === player) return true;
            if (r <= 1 && ttt5Board[r][c] === player && ttt5Board[r+1][c] === player && ttt5Board[r+2][c] === player && ttt5Board[r+3][c] === player) return true;
            if (r <= 1 && c <= 1 && ttt5Board[r][c] === player && ttt5Board[r+1][c+1] === player && ttt5Board[r+2][c+2] === player && ttt5Board[r+3][c+3] === player) return true;
            if (r >= 3 && c <= 1 && ttt5Board[r][c] === player && ttt5Board[r-1][c+1] === player && ttt5Board[r-2][c+2] === player && ttt5Board[r-3][c+3] === player) return true;
        }
    return false;
}
function restartTTT5() { initTTT5(); }

// 32. 🎪 Скачки (угадай победителя)
registerGame('race', {
    theme: 'fun',
    title: '🏇 Скачки',
    desc: 'Сделай ставку на лошадку и смотри забег!',
    init: initRace,
    restart: restartRace,
    stop: stopRace
});
let raceScore = 0;
let raceInterval = null;
function initRace() {
    raceScore = 0;
    document.getElementById('raceScore').textContent = '0';
    document.getElementById('raceWin').classList.remove('show');
    document.getElementById('raceResult').textContent = 'Выбери лошадку!';
    const track = document.getElementById('raceTrack');
    track.innerHTML = '';
    const horses = ['🐎','🏇','🐴','🦄'];
    horses.forEach((h, i) => {
        const div = document.createElement('div');
        div.className = 'race-horse';
        div.textContent = h + ' Лошадь ' + (i+1);
        div.dataset.idx = i;
        div.addEventListener('click', () => startRace(i));
        track.appendChild(div);
    });
}
function stopRace() {
    if (raceInterval) { clearInterval(raceInterval); raceInterval = null; }
}
function startRace(choice) {
    const horses = document.querySelectorAll('.race-horse');
    horses.forEach(h => h.style.pointerEvents = 'none');
    const positions = [0,0,0,0];
    if (raceInterval) clearInterval(raceInterval);
    raceInterval = setInterval(() => {
        for (let i = 0; i < 4; i++) {
            positions[i] += Math.random() * 10;
            horses[i].style.transform = `translateX(${positions[i]}px)`;
        }
        const winner = positions.indexOf(Math.max(...positions));
        if (Math.max(...positions) > 300) {
            clearInterval(raceInterval);
            raceInterval = null;
            if (winner === choice) {
                raceScore += 10;
                document.getElementById('raceResult').textContent = `🎉 Твоя лошадь победила! +10 очков!`;
            } else {
                document.getElementById('raceResult').textContent = `😅 Победила лошадь ${winner+1}!`;
            }
            document.getElementById('raceScore').textContent = raceScore;
            document.getElementById('raceFinalScore').textContent = raceScore;
            document.getElementById('raceWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('raceWin').classList.remove('show');
                horses.forEach(h => { h.style.transform = ''; h.style.pointerEvents = ''; });
            }, 2000);
        }
    }, 100);
}
function restartRace() { stopRace(); initRace(); }

// 33. 🧮 Сложение в столбик
registerGame('addbig', {
    theme: 'math',
    title: '🧮 Сложение',
    desc: 'Сложи два двузначных числа!',
    init: initAddBig,
    restart: restartAddBig
});
let addBigScore = 0;
let addBigAnswer = 0;
function initAddBig() {
    addBigScore = 0;
    document.getElementById('addBigScore').textContent = '0';
    document.getElementById('addBigWin').classList.remove('show');
    nextAddBigRound();
}
function nextAddBigRound() {
    const a = Math.floor(Math.random() * 90) + 10;
    const b = Math.floor(Math.random() * 90) + 10;
    addBigAnswer = a + b;
    document.getElementById('addBigExample').textContent = `${a} + ${b} = ?`;
    let options = [addBigAnswer];
    while (options.length < 4) {
        const r = addBigAnswer + Math.floor(Math.random() * 20) - 10;
        if (!options.includes(r) && r > 0) options.push(r);
    }
    shuffleArray(options);
    const container = document.getElementById('addBigOptions');
    container.innerHTML = '';
    options.forEach(num => {
        const btn = document.createElement('button');
        btn.className = 'addbig-option';
        btn.textContent = num;
        btn.addEventListener('click', () => checkAddBig(num, btn));
        container.appendChild(btn);
    });
}
function checkAddBig(num, btn) {
    if (num === addBigAnswer) {
        addBigScore++;
        document.getElementById('addBigScore').textContent = addBigScore;
        document.getElementById('addBigFinalScore').textContent = addBigScore;
        document.getElementById('addBigWin').classList.add('show');
        setTimeout(() => { document.getElementById('addBigWin').classList.remove('show'); nextAddBigRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartAddBig() { initAddBig(); }

// 34. 🎪 Угадай профессию
registerGame('profession', {
    theme: 'fun',
    title: '👨‍🔧 Угадай профессию',
    desc: 'Угадай профессию по эмодзи!',
    init: initProfession,
    restart: restartProfession
});
const profData = {
    '👨‍⚕️💉': 'Врач', '👨‍🏫📚': 'Учитель', '👨‍🚒🔥': 'Пожарный',
    '👨‍✈️✈️': 'Пилот', '👨‍🍳🍳': 'Повар', '👨‍🔧🔧': 'Механик',
    '👨‍🎨🎨': 'Художник', '👨‍🔬🔬': 'Учёный', '👨‍🌾🌾': 'Фермер',
    '👨‍💻💻': 'Программист'
};
let profScore = 0;
let currentProf = '';
function initProfession() {
    profScore = 0;
    document.getElementById('profScore').textContent = '0';
    document.getElementById('profWin').classList.remove('show');
    nextProfRound();
}
function nextProfRound() {
    const keys = Object.keys(profData);
    currentProf = keys[Math.floor(Math.random() * keys.length)];
    document.getElementById('profEmoji').textContent = currentProf;
    const all = Object.values(profData);
    const correct = profData[currentProf];
    let options = [correct];
    while (options.length < 4) {
        const r = all[Math.floor(Math.random() * all.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);
    const container = document.getElementById('profOptions');
    container.innerHTML = '';
    options.forEach(name => {
        const btn = document.createElement('button');
        btn.className = 'prof-option';
        btn.textContent = name;
        btn.addEventListener('click', () => checkProfAnswer(name, btn));
        container.appendChild(btn);
    });
}
function checkProfAnswer(name, btn) {
    if (name === profData[currentProf]) {
        profScore++;
        document.getElementById('profScore').textContent = profScore;
        document.getElementById('profFinalScore').textContent = profScore;
        document.getElementById('profWin').classList.add('show');
        setTimeout(() => { document.getElementById('profWin').classList.remove('show'); nextProfRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartProfession() { initProfession(); }

// 35. 🧮 Таблица умножения
registerGame('multiply', {
    theme: 'math',
    title: '✖️ Таблица умножения',
    desc: 'Проверь знание таблицы умножения!',
    init: initMultiply,
    restart: restartMultiply
});
let multScore = 0;
let multAnswer = 0;
function initMultiply() {
    multScore = 0;
    document.getElementById('multScore').textContent = '0';
    document.getElementById('multWin').classList.remove('show');
    nextMultRound();
}
function nextMultRound() {
    const a = Math.floor(Math.random() * 9) + 2;
    const b = Math.floor(Math.random() * 9) + 2;
    multAnswer = a * b;
    document.getElementById('multExample').textContent = `${a} × ${b} = ?`;
    let options = [multAnswer];
    while (options.length < 4) {
        const r = multAnswer + Math.floor(Math.random() * 10) - 5;
        if (!options.includes(r) && r > 0) options.push(r);
    }
    shuffleArray(options);
    const container = document.getElementById('multOptions');
    container.innerHTML = '';
    options.forEach(num => {
        const btn = document.createElement('button');
        btn.className = 'mult-option';
        btn.textContent = num;
        btn.addEventListener('click', () => checkMultAnswer(num, btn));
        container.appendChild(btn);
    });
}
function checkMultAnswer(num, btn) {
    if (num === multAnswer) {
        multScore++;
        document.getElementById('multScore').textContent = multScore;
        document.getElementById('multFinalScore').textContent = multScore;
        document.getElementById('multWin').classList.add('show');
        setTimeout(() => { document.getElementById('multWin').classList.remove('show'); nextMultRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartMultiply() { initMultiply(); }

// 36. 🎪 Угадай время
registerGame('clock', {
    theme: 'logic',
    title: '🕐 Угадай время',
    desc: 'Посмотри на часы и скажи, сколько времени!',
    init: initClock,
    restart: restartClock
});
let clockScore = 0;
let clockAnswer = '';
function initClock() {
    clockScore = 0;
    document.getElementById('clockScore').textContent = '0';
    document.getElementById('clockWin').classList.remove('show');
    nextClockRound();
}
function nextClockRound() {
    const h = Math.floor(Math.random() * 12) + 1;
    const m = Math.floor(Math.random() * 4) * 15;
    clockAnswer = `${h}:${m === 0 ? '00' : m}`;
    document.getElementById('clockDisplay').textContent = `🕐 ${clockAnswer}`;
    const times = [];
    for (let i = 0; i < 4; i++) {
        const rh = Math.floor(Math.random() * 12) + 1;
        const rm = Math.floor(Math.random() * 4) * 15;
        times.push(`${rh}:${rm === 0 ? '00' : rm}`);
    }
    if (!times.includes(clockAnswer)) times[0] = clockAnswer;
    shuffleArray(times);
    const container = document.getElementById('clockOptions');
    container.innerHTML = '';
    times.forEach(t => {
        const btn = document.createElement('button');
        btn.className = 'clock-option';
        btn.textContent = t;
        btn.addEventListener('click', () => checkClockAnswer(t, btn));
        container.appendChild(btn);
    });
}
function checkClockAnswer(t, btn) {
    if (t === clockAnswer) {
        clockScore++;
        document.getElementById('clockScore').textContent = clockScore;
        document.getElementById('clockFinalScore').textContent = clockScore;
        document.getElementById('clockWin').classList.add('show');
        setTimeout(() => { document.getElementById('clockWin').classList.remove('show'); nextClockRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartClock() { initClock(); }

// 37. 🎪 Собери букет
registerGame('bouquet', {
    theme: 'nature',
    title: '💐 Собери букет',
    desc: 'Собери букет из 5 разных цветов!',
    init: initBouquet,
    restart: restartBouquet
});
const allFlowers = ['🌸','🌺','🌻','🌷','🌹','🌼','🌿','🌾'];
let bouquetCollected = [];
function initBouquet() {
    bouquetCollected = [];
    document.getElementById('bouquetCount').textContent = '0/5';
    document.getElementById('bouquetWin').classList.remove('show');
    renderBouquet();
}
function renderBouquet() {
    const garden = document.getElementById('bouquetGarden');
    garden.innerHTML = '';
    const flowers = [...allFlowers];
    shuffleArray(flowers);
    flowers.slice(0, 8).forEach(f => {
        const div = document.createElement('div');
        div.className = 'bouquet-flower';
        div.textContent = f;
        if (bouquetCollected.includes(f)) div.classList.add('collected');
        div.addEventListener('click', () => collectFlower(f, div));
        garden.appendChild(div);
    });
    const vase = document.getElementById('bouquetVase');
    vase.innerHTML = '🏺 ' + bouquetCollected.join(' ');
    document.getElementById('bouquetCount').textContent = `${bouquetCollected.length}/5`;
}
function collectFlower(f, el) {
    if (bouquetCollected.includes(f) || bouquetCollected.length >= 5) return;
    bouquetCollected.push(f);
    el.classList.add('collected');
    renderBouquet();
    if (bouquetCollected.length >= 5) {
        document.getElementById('bouquetWin').classList.add('show');
    }
}
function restartBouquet() { initBouquet(); }

// 38. 🎪 Найди клад
registerGame('treasure', {
    theme: 'fun',
    title: '💎 Найди клад',
    desc: 'Копай и ищи сокровища на поле 5x5!',
    init: initTreasure,
    restart: restartTreasure
});
let treasureBoard = [];
let treasureFound = 0;
function initTreasure() {
    treasureBoard = Array(5).fill().map(() => Array(5).fill(0));
    treasureFound = 0;
    for (let i = 0; i < 3; i++) {
        let r, c;
        do { r = Math.floor(Math.random() * 5); c = Math.floor(Math.random() * 5); } while (treasureBoard[r][c] !== 0);
        treasureBoard[r][c] = 1;
    }
    document.getElementById('treasureFound').textContent = '0/3';
    document.getElementById('treasureWin').classList.remove('show');
    renderTreasure();
}
function renderTreasure() {
    const grid = document.getElementById('treasureGrid');
    grid.innerHTML = '';
    for (let r = 0; r < 5; r++)
        for (let c = 0; c < 5; c++) {
            const cell = document.createElement('div');
            cell.className = 'treasure-cell';
            if (treasureBoard[r][c] === 2) { cell.classList.add('found'); cell.textContent = '💎'; }
            else if (treasureBoard[r][c] === -1) { cell.classList.add('empty'); cell.textContent = '·'; }
            cell.addEventListener('click', () => digTreasure(r, c, cell));
            grid.appendChild(cell);
        }
}
function digTreasure(r, c, cell) {
    if (treasureBoard[r][c] === 2 || treasureBoard[r][c] === -1) return;
    if (treasureBoard[r][c] === 1) {
        treasureBoard[r][c] = 2;
        treasureFound++;
        document.getElementById('treasureFound').textContent = `${treasureFound}/3`;
        if (treasureFound >= 3) {
            document.getElementById('treasureWin').classList.add('show');
        }
    } else {
        treasureBoard[r][c] = -1;
    }
    renderTreasure();
}
function restartTreasure() { initTreasure(); }

// 39. 🧮 Деление
registerGame('divide', {
    theme: 'math',
    title: '➗ Деление',
    desc: 'Реши пример на деление!',
    init: initDivide,
    restart: restartDivide
});
let divideScore = 0;
let divideAnswer = 0;
function initDivide() {
    divideScore = 0;
    document.getElementById('divideScore').textContent = '0';
    document.getElementById('divideWin').classList.remove('show');
    nextDivideRound();
}
function nextDivideRound() {
    const b = Math.floor(Math.random() * 9) + 2;
    const a = b * (Math.floor(Math.random() * 9) + 1);
    divideAnswer = a / b;
    document.getElementById('divideExample').textContent = `${a} ÷ ${b} = ?`;
    let options = [divideAnswer];
    while (options.length < 4) {
        const r = divideAnswer + Math.floor(Math.random() * 6) - 3;
        if (!options.includes(r) && r > 0) options.push(r);
    }
    shuffleArray(options);
    const container = document.getElementById('divideOptions');
    container.innerHTML = '';
    options.forEach(num => {
        const btn = document.createElement('button');
        btn.className = 'divide-option';
        btn.textContent = num;
        btn.addEventListener('click', () => checkDivideAnswer(num, btn));
        container.appendChild(btn);
    });
}
function checkDivideAnswer(num, btn) {
    if (num === divideAnswer) {
        divideScore++;
        document.getElementById('divideScore').textContent = divideScore;
        document.getElementById('divideFinalScore').textContent = divideScore;
        document.getElementById('divideWin').classList.add('show');
        setTimeout(() => { document.getElementById('divideWin').classList.remove('show'); nextDivideRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartDivide() { initDivide(); }

// 40. 🎪 Угадай эмоцию
registerGame('emotion', {
    theme: 'fun',
    title: '😊 Угадай эмоцию',
    desc: 'Угадай эмоцию по смайлику!',
    init: initEmotion,
    restart: restartEmotion
});
const emotionData = {
    '😊': 'Радость', '😢': 'Грусть', '😡': 'Злость', '😨': 'Страх',
    '😮': 'Удивление', '😍': 'Влюблённость', '😴': 'Сонливость', '🤔': 'Задумчивость',
    '😎': 'Крутость', '🥳': 'Веселье', '😰': 'Волнение', '🤗': 'Объятия'
};
let emotionScore = 0;
let currentEmotion = '';
function initEmotion() {
    emotionScore = 0;
    document.getElementById('emotionScore').textContent = '0';
    document.getElementById('emotionWin').classList.remove('show');
    nextEmotionRound();
}
function nextEmotionRound() {
    const keys = Object.keys(emotionData);
    currentEmotion = keys[Math.floor(Math.random() * keys.length)];
    document.getElementById('emotionEmoji').textContent = currentEmotion;
    const all = Object.values(emotionData);
    const correct = emotionData[currentEmotion];
    let options = [correct];
    while (options.length < 4) {
        const r = all[Math.floor(Math.random() * all.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);
    const container = document.getElementById('emotionOptions');
    container.innerHTML = '';
    options.forEach(name => {
        const btn = document.createElement('button');
        btn.className = 'emotion-option';
        btn.textContent = name;
        btn.addEventListener('click', () => checkEmotionAnswer(name, btn));
        container.appendChild(btn);
    });
}
function checkEmotionAnswer(name, btn) {
    if (name === emotionData[currentEmotion]) {
        emotionScore++;
        document.getElementById('emotionScore').textContent = emotionScore;
        document.getElementById('emotionFinalScore').textContent = emotionScore;
        document.getElementById('emotionWin').classList.add('show');
        setTimeout(() => { document.getElementById('emotionWin').classList.remove('show'); nextEmotionRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartEmotion() { initEmotion(); }

// 41. 🎪 Сортировка мусора
registerGame('recycle', {
    theme: 'nature',
    title: '♻️ Сортировка мусора',
    desc: 'Рассортируй мусор по правильным контейнерам!',
    init: initRecycle,
    restart: restartRecycle
});
const recycleItems = [
    { item: '📰', type: 'paper' }, { item: '📦', type: 'paper' },
    { item: '🥫', type: 'metal' }, { item: '🔩', type: 'metal' },
    { item: '🍾', type: 'glass' }, { item: '🥛', type: 'glass' },
    { item: '🍌', type: 'organic' }, { item: '🍎', type: 'organic' },
    { item: '🔋', type: 'hazard' }, { item: '💡', type: 'hazard' }
];
let recycleScore = 0;
let recycleCurrent = 0;
function initRecycle() {
    recycleScore = 0;
    document.getElementById('recycleScore').textContent = '0';
    document.getElementById('recycleWin').classList.remove('show');
    nextRecycleRound();
}
function nextRecycleRound() {
    recycleCurrent = Math.floor(Math.random() * recycleItems.length);
    const data = recycleItems[recycleCurrent];
    document.getElementById('recycleItem').textContent = data.item;
}
function recycleSort(type) {
    const data = recycleItems[recycleCurrent];
    if (type === data.type) {
        recycleScore++;
        document.getElementById('recycleScore').textContent = recycleScore;
        document.getElementById('recycleFinalScore').textContent = recycleScore;
        document.getElementById('recycleWin').classList.add('show');
        setTimeout(() => { document.getElementById('recycleWin').classList.remove('show'); nextRecycleRound(); }, 800);
    }
}
function restartRecycle() { initRecycle(); }

// 42. 🎪 Поймай бабочку
registerGame('butterfly', {
    theme: 'nature',
    title: '🦋 Поймай бабочку',
    desc: 'Лови бабочек, пока они летают!',
    init: initButterfly,
    restart: restartButterfly,
    stop: stopButterfly
});
let butterflyScore = 0;
let butterflyInterval = null;
function initButterfly() {
    butterflyScore = 0;
    document.getElementById('butterflyScore').textContent = '0';
    document.getElementById('butterflyWin').classList.remove('show');
    if (butterflyInterval) clearInterval(butterflyInterval);
    spawnButterfly();
    butterflyInterval = setInterval(spawnButterfly, 2000);
}
function stopButterfly() {
    if (butterflyInterval) { clearInterval(butterflyInterval); butterflyInterval = null; }
    document.querySelectorAll('.butterfly').forEach(b => b.remove());
}
function spawnButterfly() {
    const container = document.getElementById('butterflyArea');
    if (!container) return;
    const bf = document.createElement('div');
    bf.className = 'butterfly';
    bf.textContent = '🦋';
    bf.style.cssText = `position:absolute;left:${Math.random()*80+10}%;top:${Math.random()*80+10}%;font-size:2rem;cursor:pointer;transition:all 0.5s;`;
    bf.addEventListener('click', () => {
        butterflyScore++;
        document.getElementById('butterflyScore').textContent = butterflyScore;
        document.getElementById('butterflyFinalScore').textContent = butterflyScore;
        document.getElementById('butterflyWin').classList.add('show');
        setTimeout(() => document.getElementById('butterflyWin').classList.remove('show'), 500);
        bf.remove();
    });
    container.appendChild(bf);
    setTimeout(() => { if (bf.parentNode) bf.remove(); }, 1500);
}
function restartButterfly() { stopButterfly(); initButterfly(); }

// 43. 🎪 Снежки
registerGame('snowball', {
    theme: 'fun',
    title: '❄️ Снежки',
    desc: 'Кликни по снежку, чтобы попасть в цель!',
    init: initSnowball,
    restart: restartSnowball,
    stop: stopSnowball
});
let snowballScore = 0;
let snowballInterval = null;
function initSnowball() {
    snowballScore = 0;
    document.getElementById('snowballScore').textContent = '0';
    document.getElementById('snowballWin').classList.remove('show');
    if (snowballInterval) clearInterval(snowballInterval);
    snowballInterval = setInterval(spawnSnowball, 1500);
}
function stopSnowball() {
    if (snowballInterval) { clearInterval(snowballInterval); snowballInterval = null; }
    document.querySelectorAll('.snowball').forEach(b => b.remove());
}
function spawnSnowball() {
    const container = document.getElementById('snowballArea');
    if (!container) return;
    const sb = document.createElement('div');
    sb.className = 'snowball';
    sb.textContent = '⛄';
    sb.style.cssText = `position:absolute;left:${Math.random()*80+10}%;top:-30px;font-size:2rem;cursor:pointer;transition:top 3s linear;`;
    sb.addEventListener('click', () => {
        snowballScore++;
        document.getElementById('snowballScore').textContent = snowballScore;
        document.getElementById('snowballFinalScore').textContent = snowballScore;
        document.getElementById('snowballWin').classList.add('show');
        setTimeout(() => document.getElementById('snowballWin').classList.remove('show'), 500);
        sb.remove();
    });
    container.appendChild(sb);
    requestAnimationFrame(() => sb.style.top = '100%');
    setTimeout(() => { if (sb.parentNode) sb.remove(); }, 3000);
}
function restartSnowball() { stopSnowball(); initSnowball(); }

// 44. 🧮 Дроби
registerGame('fraction', {
    theme: 'math',
    title: '🍕 Дроби',
    desc: 'Угадай, какая часть пиццы закрашена!',
    init: initFraction,
    restart: restartFraction
});
let fractionScore = 0;
let fractionAnswer = '';
function initFraction() {
    fractionScore = 0;
    document.getElementById('fractionScore').textContent = '0';
    document.getElementById('fractionWin').classList.remove('show');
    nextFractionRound();
}
function nextFractionRound() {
    const total = [2,3,4,6,8][Math.floor(Math.random() * 5)];
    const part = Math.floor(Math.random() * (total - 1)) + 1;
    fractionAnswer = `${part}/${total}`;
    document.getElementById('fractionPizza').textContent = '🍕'.repeat(part) + '⬜'.repeat(total - part);
    const answers = [];
    for (let i = 0; i < 4; i++) {
        const p = Math.floor(Math.random() * 7) + 1;
        const t = [2,3,4,6,8][Math.floor(Math.random() * 5)];
        answers.push(`${p}/${t}`);
    }
    if (!answers.includes(fractionAnswer)) answers[0] = fractionAnswer;
    shuffleArray(answers);
    const container = document.getElementById('fractionOptions');
    container.innerHTML = '';
    answers.forEach(a => {
        const btn = document.createElement('button');
        btn.className = 'fraction-option';
        btn.textContent = a;
        btn.addEventListener('click', () => checkFractionAnswer(a, btn));
        container.appendChild(btn);
    });
}
function checkFractionAnswer(a, btn) {
    if (a === fractionAnswer) {
        fractionScore++;
        document.getElementById('fractionScore').textContent = fractionScore;
        document.getElementById('fractionFinalScore').textContent = fractionScore;
        document.getElementById('fractionWin').classList.add('show');
        setTimeout(() => { document.getElementById('fractionWin').classList.remove('show'); nextFractionRound(); }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}
function restartFraction() { initFraction(); }

// 45. 🎪 Мемори-звуки (эмодзи-версия)
registerGame('soundmemory', {
    theme: 'memory',
    title: '🔊 Звуковая память',
    desc: 'Запомни последовательность эмодзи и повтори!',
    init: initSoundMemory,
    restart: restartSoundMemory,
    stop: stopSoundMemory
});
let soundSeq = [];
let soundIdx = 0;
let soundScore = 0;
let soundPlaying = false;
let soundTimeout = null;
const soundEmojis = ['🔔','📯','🎺','🥁','🎵','🎶'];
function initSoundMemory() {
    soundSeq = [];
    soundIdx = 0;
    soundScore = 0;
    soundPlaying = false;
    document.getElementById('soundScore').textContent = '0';
    document.getElementById('soundWin').classList.remove('show');
    renderSoundBoard();
    if (soundTimeout) clearTimeout(soundTimeout);
    soundTimeout = setTimeout(soundNext, 500);
}
function stopSoundMemory() {
    if (soundTimeout) { clearTimeout(soundTimeout); soundTimeout = null; }
    soundPlaying = false;
}
function renderSoundBoard() {
    const container = document.getElementById('soundBoard');
    container.innerHTML = '';
    soundEmojis.forEach((emoji, i) => {
        const btn = document.createElement('button');
        btn.className = 'sound-btn';
        btn.textContent = emoji;
        btn.dataset.idx = i;
        btn.addEventListener('click', () => soundPlayerClick(i, btn));
        container.appendChild(btn);
    });
}
function soundNext() {
    soundSeq.push(Math.floor(Math.random() * soundEmojis.length));
    soundIdx = 0;
    soundPlaying = true;
    let i = 0;
    const btns = document.querySelectorAll('.sound-btn');
    function showNext() {
        if (i >= soundSeq.length) { soundPlaying = false; return; }
        const idx = soundSeq[i];
        btns[idx].style.transform = 'scale(1.3)';
        btns[idx].style.opacity = '1';
        soundTimeout = setTimeout(() => {
            btns[idx].style.transform = '';
            btns[idx].style.opacity = '0.6';
            i++;
            soundTimeout = setTimeout(showNext, 300);
        }, 400);
    }
    showNext();
}
function soundPlayerClick(idx, btn) {
    if (soundPlaying) return;
    if (idx === soundSeq[soundIdx]) {
        btn.style.transform = 'scale(1.2)';
        setTimeout(() => btn.style.transform = '', 200);
        soundIdx++;
        if (soundIdx >= soundSeq.length) {
            soundScore++;
            document.getElementById('soundScore').textContent = soundScore;
            document.getElementById('soundFinalScore').textContent = soundScore;
            document.getElementById('soundWin').classList.add('show');
            soundTimeout = setTimeout(() => {
                document.getElementById('soundWin').classList.remove('show');
                soundNext();
            }, 800);
        }
    }
}
function restartSoundMemory() { stopSoundMemory(); initSoundMemory(); }

// 46. 🎪 Собери робота
registerGame('robot', {
    theme: 'fun',
    title: '🤖 Собери робота',
    desc: 'Собери робота из деталей!',
    init: initRobot,
    restart: restartRobot
});
const robotParts = ['🤖','⚙️','🔧','🔩','💻','🦾'];
let robotCollected = [];
function initRobot() {
    robotCollected = [];
    document.getElementById('robotCount').textContent = '0/6';
    document.getElementById('robotWin').classList.remove('show');
    renderRobot();
}
function renderRobot() {
    const parts = document.getElementById('robotParts');
    parts.innerHTML = '';
    robotParts.forEach((p, i) => {
        const div = document.createElement('div');
        div.className = 'robot-part';
        div.textContent = p;
        if (robotCollected.includes(i)) div.classList.add('collected');
        div.addEventListener('click', () => {
            if (!robotCollected.includes(i)) {
                robotCollected.push(i);
                renderRobot();
                if (robotCollected.length >= 6) {
                    document.getElementById('robotWin').classList.add('show');
                }
            }
        });
        parts.appendChild(div);
    });
    document.getElementById('robotDisplay').textContent = robotCollected.length >= 6 ? '🤖' : '🔧';
    document.getElementById('robotCount').textContent = `${robotCollected.length}/6`;
}
function restartRobot() { initRobot(); }

// 47. 🧮 Сравнение дробей
registerGame('compfrac', {
    theme: 'math',
    title: '⚖️ Сравни дроби',
    desc: 'Сравни две дроби!',
    init: initCompFrac,
    restart: restartCompFrac
});
let compFracScore = 0;
let compFracAnswer = '';
function initCompFrac() {
    compFracScore = 0;
    document.getElementById('compFracScore').textContent = '0';
    document.getElementById('compFracWin').classList.remove('show');
    nextCompFracRound();
}
function nextCompFracRound() {
    const a1 = Math.floor(Math.random() * 5) + 1;
    const a2 = Math.floor(Math.random() * 5) + 1;
    const b1 = Math.floor(Math.random() * 5) + 1;
    const b2 = Math.floor(Math.random() * 5) + 1;
    document.getElementById('compFracA').textContent = `${a1}/${a2}`;
    document.getElementById('compFracB').textContent = `${b1}/${b2}`;
    const valA = a1 / a2, valB = b1 / b2;
    compFracAnswer = valA > valB ? '>' : valA < valB ? '<' : '=';
    document.getElementById('compFracSign').textContent = '?';
}
function checkCompFrac(sign) {
    if (sign === compFracAnswer) {
        document.getElementById('compFracSign').textContent = sign;
        compFracScore++;
        document.getElementById('compFracScore').textContent = compFracScore;
        document.getElementById('compFracFinalScore').textContent = compFracScore;
        document.getElementById('compFracWin').classList.add('show');
        setTimeout(() => { document.getElementById('compFracWin').classList.remove('show'); nextCompFracRound(); }, 1000);
    }
}
function restartCompFrac() { initCompFrac(); }

// 48. 🎪 Пинг-понг
registerGame('pingpong', {
    theme: 'fun',
    title: '🏓 Пинг-понг',
    desc: 'Отбивай мячик ракеткой!',
    init: initPingPong,
    restart: restartPingPong,
    stop: stopPingPong
});
let pingScore = 0;
let pingInterval = null;
let pingMouseHandler = null;
function initPingPong() {
    pingScore = 0;
    document.getElementById('pingScore').textContent = '0';
    document.getElementById('pingWin').classList.remove('show');
    const area = document.getElementById('pingArea');
    area.innerHTML = '<div id="pingBall" style="position:absolute;left:50%;top:10px;font-size:2rem;">🏓</div><div id="pingPaddle" style="position:absolute;bottom:10px;left:50%;width:60px;height:10px;background:#FF7A45;border-radius:5px;transform:translateX(-50%);"></div>';
    let bx = 150, by = 20, bdx = 3, bdy = 3;
    if (pingInterval) clearInterval(pingInterval);
    pingInterval = setInterval(() => {
        bx += bdx; by += bdy;
        const paddle = document.getElementById('pingPaddle');
        const ball = document.getElementById('pingBall');
        if (!paddle || !ball) return;
        const paddleLeft = parseInt(paddle.style.left) || 150;
        if (bx < 0 || bx > 300) bdx *= -1;
        if (by < 0) bdy *= -1;
        if (by > 280 && bx > paddleLeft - 30 && bx < paddleLeft + 30) {
            bdy *= -1;
            pingScore++;
            document.getElementById('pingScore').textContent = pingScore;
            document.getElementById('pingFinalScore').textContent = pingScore;
            document.getElementById('pingWin').classList.add('show');
            setTimeout(() => document.getElementById('pingWin').classList.remove('show'), 500);
        }
        if (by > 300) { bx = 150; by = 20; }
        ball.style.left = bx + 'px';
        ball.style.top = by + 'px';
    }, 30);
    if (pingMouseHandler) area.removeEventListener('mousemove', pingMouseHandler);
    pingMouseHandler = (e) => {
        const rect = area.getBoundingClientRect();
        const x = e.clientX - rect.left - 30;
        const paddle = document.getElementById('pingPaddle');
        if (paddle) paddle.style.left = Math.max(0, Math.min(240, x)) + 'px';
    };
    area.addEventListener('mousemove', pingMouseHandler);
}
function stopPingPong() {
    if (pingInterval) { clearInterval(pingInterval); pingInterval = null; }
    const area = document.getElementById('pingArea');
    if (pingMouseHandler && area) {
        area.removeEventListener('mousemove', pingMouseHandler);
        pingMouseHandler = null;
    }
}
function restartPingPong() { stopPingPong(); initPingPong(); }

// 49. 🎪 Собери урожай
registerGame('harvest', {
    theme: 'nature',
    title: '🌾 Собери урожай',
    desc: 'Собирай фрукты и овощи с поля!',
    init: initHarvest,
    restart: restartHarvest
});
const harvestItems = ['🍎','🍐','🍊','🍋','🍌','🍇','🍓','🍒','🍑','🍍','🥕','🥦'];
let harvestCollected = [];
function initHarvest() {
    harvestCollected = [];
    document.getElementById('harvestCount').textContent = '0/8';
    document.getElementById('harvestWin').classList.remove('show');
    renderHarvest();
}
function renderHarvest() {
    const field = document.getElementById('harvestField');
    field.innerHTML = '';
    const items = [...harvestItems];
    shuffleArray(items);
    items.slice(0, 8).forEach((item, i) => {
        const div = document.createElement('div');
        div.className = 'harvest-item';
        div.textContent = item;
        div.style.cssText = `position:absolute;left:${10 + (i%4)*22}%;top:${10 + Math.floor(i/4)*40}%;font-size:2.5rem;cursor:pointer;transition:all 0.3s;`;
        if (harvestCollected.includes(item)) div.style.opacity = '0.3';
        div.addEventListener('click', () => {
            if (!harvestCollected.includes(item)) {
                harvestCollected.push(item);
                renderHarvest();
                if (harvestCollected.length >= 8) {
                    document.getElementById('harvestWin').classList.add('show');
                }
            }
        });
        field.appendChild(div);
    });
    document.getElementById('harvestCount').textContent = `${harvestCollected.length}/8`;
}
function restartHarvest() { initHarvest(); }

// 50. 🎪 Викторина (общие знания)
registerGame('quiz', {
    theme: 'fun',
    title: '❓ Викторина',
    desc: 'Ответь на вопросы обо всём на свете!',
    init: initQuiz,
    restart: restartQuiz
});
const quizData = [
    { q: 'Сколько цветов в радуге?', options: ['5', '6', '7', '8'], answer: 2 },
    { q: 'Какая планета самая большая?', options: ['Марс', 'Юпитер', 'Сатурн', 'Венера'], answer: 1 },
    { q: 'Из чего делают бумагу?', options: ['Металл', 'Дерево', 'Пластик', 'Стекло'], answer: 1 },
    { q: 'Сколько дней в неделе?', options: ['5', '6', '7', '8'], answer: 2 },
    { q: 'Какое животное даёт молоко?', options: ['Курица', 'Корова', 'Собака', 'Кошка'], answer: 1 },
    { q: 'Что растёт на ёлке?', options: ['Яблоки', 'Шишки', 'Груши', 'Бананы'], answer: 1 },
    { q: 'Какого цвета снег?', options: ['Чёрный', 'Белый', 'Красный', 'Синий'], answer: 1 },
    { q: 'Кто живёт в дупле?', options: ['Рыба', 'Белка', 'Кит', 'Слон'], answer: 1 },
    { q: 'Чем пишут в школе?', options: ['Молотком', 'Ручкой', 'Ложкой', 'Расчёской'], answer: 1 },
    { q: 'Что светит днём?', options: ['Луна', 'Солнце', 'Звезда', 'Лампа'], answer: 1 }
];
let quizScore = 0;
let quizCurrent = 0;
function initQuiz() {
    quizScore = 0;
    quizCurrent = 0;
    document.getElementById('quizScore').textContent = '0/10';
    document.getElementById('quizWin').classList.remove('show');
    nextQuizRound();
}
function nextQuizRound() {
    if (quizCurrent >= quizData.length) {
        document.getElementById('quizFinalScore').textContent = `${quizScore}/${quizData.length}`;
        document.getElementById('quizWin').classList.add('show');
        return;
    }
    const data = quizData[quizCurrent];
    document.getElementById('quizQuestion').textContent = data.q;
    const container = document.getElementById('quizOptions');
    container.innerHTML = '';
    data.options.forEach((opt, i) => {
        const btn = document.createElement('button');
        btn.className = 'quiz-option';
        btn.textContent = opt;
        btn.addEventListener('click', () => checkQuizAnswer(i, btn));
        container.appendChild(btn);
    });
}
function checkQuizAnswer(idx, btn) {
    const data = quizData[quizCurrent];
    if (idx === data.answer) {
        quizScore++;
    }
    document.getElementById('quizScore').textContent = `${quizScore}/${quizData.length}`;
    quizCurrent++;
    setTimeout(nextQuizRound, 500);
}
function restartQuiz() { initQuiz(); }