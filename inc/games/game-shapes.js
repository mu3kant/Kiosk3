// inc/games/game-shapes.js — Геометрические фигуры
// Тематика: логика, формы

registerGame('shapes', {
    theme: 'logic',
    title: '🔷 Фигуры',
    desc: 'Угадай, как называется фигура!',
    init: initShapes,
    restart: restartShapes
});

const shapesData = {
    '⬛': 'Квадрат', '🔴': 'Круг', '🔺': 'Треугольник',
    '⬠': 'Пятиугольник', '🔶': 'Ромб', '▭': 'Прямоугольник',
    '⬡': 'Шестиугольник', '⭐': 'Звезда', '🔵': 'Овал',
    '🔷': 'Восьмиугольник'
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
        const r = allNames[Math.floor(Math.random() * allNames.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);

    const container = document.getElementById('shapeOptions');
    container.innerHTML = '';
    options.forEach(name => {
        const btn = document.createElement('button');
        btn.className = 'shape-option';
        btn.textContent = name;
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

function restartShapes() { initShapes(); }