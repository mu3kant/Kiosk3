// inc/games/game-puzzle.js — Собери картинку (Пазл 3x3)
// Тематика: логика, пространственное мышление

registerGame('puzzle', {
    theme: 'logic',
    title: '🧩 Собери картинку',
    desc: 'Переставляй кусочки, чтобы собрать картинку!',
    init: initPuzzle,
    restart: restartPuzzle
});

const puzzleEmojis = ['🐱', '🐶', '🐰', '🦊', '🐼', '🐸', '🐵', '🦄', ''];
let puzzleState = [];
let puzzleMoves = 0;
let puzzleEmptyIndex = 8;

function initPuzzle() {
    puzzleState = [...puzzleEmojis];
    do {
        shuffleArray(puzzleState);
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
    if (Math.abs(row - emptyRow) + Math.abs(col - emptyCol) !== 1) return;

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

function restartPuzzle() { initPuzzle(); }