// inc/games/game-math.js — Математика
// Тематика: математика

registerGame('math', {
    theme: 'math',
    title: '🧮 Математика',
    desc: 'Реши пример и выбери правильный ответ!',
    init: initMathGame,
    restart: restartMathGame
});

let mathScore = 0;
let mathAnswer = 0;

function initMathGame() {
    mathScore = 0;
    document.getElementById('mathScore').textContent = '0';
    document.getElementById('mathWin').classList.remove('show');
    nextMathRound();
}

function nextMathRound() {
    const ops = ['+', '-'];
    const op = ops[Math.floor(Math.random() * ops.length)];
    let num1, num2;
    if (op === '+') {
        num1 = Math.floor(Math.random() * 9) + 1;
        num2 = Math.floor(Math.random() * 9) + 1;
        mathAnswer = num1 + num2;
    } else {
        num1 = Math.floor(Math.random() * 9) + 2;
        num2 = Math.floor(Math.random() * (num1 - 1)) + 1;
        mathAnswer = num1 - num2;
    }
    document.getElementById('mathExample').textContent = `${num1} ${op} ${num2} = ?`;

    let options = [mathAnswer];
    while (options.length < 4) {
        const r = Math.floor(Math.random() * 17) + 1;
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);

    const container = document.getElementById('mathOptions');
    container.innerHTML = '';
    options.forEach(num => {
        const btn = document.createElement('button');
        btn.className = 'math-option';
        btn.textContent = num;
        btn.addEventListener('click', () => checkMathAnswer(num, btn));
        container.appendChild(btn);
    });
}

function checkMathAnswer(num, btn) {
    if (num === mathAnswer) {
        mathScore++;
        document.getElementById('mathScore').textContent = mathScore;
        document.getElementById('mathFinalScore').textContent = mathScore;
        document.getElementById('mathWin').classList.add('show');
        setTimeout(() => {
            document.getElementById('mathWin').classList.remove('show');
            nextMathRound();
        }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}

function restartMathGame() { initMathGame(); }