// inc/games/game-count.js — Посчитай
// Тематика: счёт, математика

registerGame('count', {
    theme: 'math',
    title: '🔢 Посчитай',
    desc: 'Сосчитай, сколько предметов на картинке!',
    init: initCountGame,
    restart: restartCountGame
});

const countEmojis = ['🌟', '🍎', '🌈', '🎈', '🐥', '🌸', '⭐', '🍭', '🦋', '🎀', '🍕', '🚗', '📚', '⚽', '🎸'];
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
        const r = Math.floor(Math.random() * 8) + 2;
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);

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
        setTimeout(() => { btn.style.background = ''; btn.style.borderColor = ''; }, 400);
    }
}

function restartCountGame() { initCountGame(); }