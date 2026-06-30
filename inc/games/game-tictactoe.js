// inc/games/game-tictactoe.js — Крестики-нолики
// Тематика: логика, стратегия

registerGame('tictactoe', {
    theme: 'strategy',
    title: '❌ Крестики-нолики',
    desc: 'Сыграй против компьютера! Поставь три в ряд!',
    init: initTicTacToe,
    restart: restartTicTacToe
});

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
    let bestScore = -Infinity;
    let bestMove = -1;
    for (let i = 0; i < 9; i++) {
        if (tttBoard[i] === '') {
            tttBoard[i] = 'O';
            let score = tttMinimax(tttBoard, 0, false);
            tttBoard[i] = '';
            if (score > bestScore) { bestScore = score; bestMove = i; }
        }
    }
    if (bestMove === -1) {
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
    const wins = [[0,1,2],[3,4,5],[6,7,8],[0,3,6],[1,4,7],[2,5,8],[0,4,8],[2,4,6]];
    return wins.some(combo => combo.every(i => tttBoard[i] === player));
}

function restartTicTacToe() { initTicTacToe(); }