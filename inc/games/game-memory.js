// inc/games/game-memory.js — Найди пару (Мемори)
// Тематика: память, внимательность

registerGame('memory', {
    theme: 'memory',
    title: '🧠 Найди пару',
    desc: 'Найди все пары одинаковых картинок. Тренируй память!',
    init: initMemory,
    restart: restartMemory
});

const memoryEmojis = ['🐶', '🐱', '🐼', '🦊', '🐸', '🐵', '🦄', '🐙'];
let memoryCards = [];
let memoryFlipped = [];
let memoryLocked = false;
let memoryMoves = 0;
let memoryFound = 0;

function initMemory() {
    memoryCards = [...memoryEmojis, ...memoryEmojis];
    shuffleArray(memoryCards);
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
        card.innerHTML = '<span class="card-back">?</span>';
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

function restartMemory() { initMemory(); }