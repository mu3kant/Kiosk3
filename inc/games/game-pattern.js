// inc/games/game-pattern.js — Продолжи ряд
// Тематика: логика, закономерности

registerGame('pattern', {
    theme: 'logic',
    title: '📊 Продолжи ряд',
    desc: 'Найди закономерность и выбери следующий элемент!',
    init: initPattern,
    restart: restartPattern
});

const patternSets = [
    { items: ['🔴', '🔵', '🔴', '🔵', '🔴'], answer: '🔵' },
    { items: ['🍎', '🍌', '🍎', '🍌', '🍎'], answer: '🍌' },
    { items: ['1', '2', '3', '1', '2'], answer: '3' },
    { items: ['⬆️', '➡️', '⬆️', '➡️', '⬆️'], answer: '➡️' },
    { items: ['🐱', '🐶', '🐱', '🐶', '🐱'], answer: '🐶' },
    { items: ['⭐', '⭐', '🌙', '⭐', '⭐'], answer: '🌙' },
    { items: ['A', 'B', 'C', 'A', 'B'], answer: 'C' },
    { items: ['🌸', '🌸', '🌺', '🌸', '🌸'], answer: '🌺' },
    { items: ['🔺', '🔺', '⬛', '🔺', '🔺'], answer: '⬛' },
    { items: ['🍕', '🍔', '🍕', '🍔', '🍕'], answer: '🍔' },
    { items: ['1', '1', '2', '2', '3'], answer: '3' },
    { items: ['🐥', '🐔', '🐥', '🐔', '🐥'], answer: '🐔' }
];

let patternScore = 0;
let patternCurrent = 0;

function initPattern() {
    patternScore = 0;
    document.getElementById('patternScore').textContent = '0';
    document.getElementById('patternWin').classList.remove('show');
    nextPatternRound();
}

function nextPatternRound() {
    patternCurrent = Math.floor(Math.random() * patternSets.length);
    const set = patternSets[patternCurrent];

    const container = document.getElementById('patternRow');
    container.innerHTML = '';
    set.items.forEach(item => {
        const div = document.createElement('div');
        div.className = 'pattern-item';
        div.textContent = item;
        container.appendChild(div);
    });
    const empty = document.createElement('div');
    empty.className = 'pattern-item empty';
    empty.textContent = '?';
    container.appendChild(empty);

    const allAnswers = patternSets.map(s => s.answer);
    const correct = set.answer;
    let options = [correct];
    while (options.length < 4) {
        const r = allAnswers[Math.floor(Math.random() * allAnswers.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);

    const optContainer = document.getElementById('patternOptions');
    optContainer.innerHTML = '';
    options.forEach(item => {
        const btn = document.createElement('button');
        btn.className = 'pattern-option';
        btn.textContent = item;
        btn.addEventListener('click', () => checkPatternAnswer(item, btn));
        optContainer.appendChild(btn);
    });
}

function checkPatternAnswer(item, btn) {
    const set = patternSets[patternCurrent];
    if (item === set.answer) {
        patternScore++;
        document.getElementById('patternScore').textContent = patternScore;
        document.getElementById('patternFinalScore').textContent = patternScore;
        document.getElementById('patternWin').classList.add('show');
        setTimeout(() => {
            document.getElementById('patternWin').classList.remove('show');
            nextPatternRound();
        }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}

function restartPattern() { initPattern(); }