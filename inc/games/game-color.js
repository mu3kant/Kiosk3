// inc/games/game-color.js — Угадай цвет
// Тематика: цвета, логика

registerGame('color', {
    theme: 'colors',
    title: '🎨 Угадай цвет',
    desc: 'Посмотри на цвет и выбери правильное название!',
    init: initColorGame,
    restart: restartColorGame
});

const colorNames = {
    '#FF6B6B': 'Красный', '#4ECDC4': 'Бирюзовый', '#45B7D1': 'Голубой',
    '#96CEB4': 'Зелёный', '#FFEAA7': 'Жёлтый', '#DDA0DD': 'Фиолетовый',
    '#FF9FF3': 'Розовый', '#FF8C42': 'Оранжевый', '#A8E6CF': 'Мятный',
    '#D4A5A5': 'Коричневый'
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
        const r = allNames[Math.floor(Math.random() * allNames.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);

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
    if (name === colorNames[currentColor]) {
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
        setTimeout(() => { btn.style.transform = ''; btn.style.opacity = ''; }, 300);
    }
}

function restartColorGame() { initColorGame(); }