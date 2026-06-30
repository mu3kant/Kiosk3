// inc/games/game-oddone.js — Найди лишнее
// Тематика: логика, внимательность

registerGame('oddone', {
    theme: 'logic',
    title: '🔍 Найди лишнее',
    desc: 'Среди предметов найди один лишний!',
    init: initOddOne,
    restart: restartOddOne
});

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
    { items: ['🎸', '🎺', '🥁', '🛏️'], correct: 3 },
    { items: ['👗', '👕', '👖', '🍩'], correct: 3 },
    { items: ['🚁', '✈️', '🚀', '🐌'], correct: 3 }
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

function restartOddOne() { initOddOne(); }