// inc/games/game-compare.js — Больше-меньше
// Тематика: математика, сравнение

registerGame('compare', {
    theme: 'math',
    title: '⚖️ Больше-меньше',
    desc: 'Сравни два числа и выбери правильный знак!',
    init: initCompare,
    restart: restartCompare
});

let compareScore = 0;
let compareAnswer = '';

function initCompare() {
    compareScore = 0;
    document.getElementById('compareScore').textContent = '0';
    document.getElementById('compareWin').classList.remove('show');
    nextCompareRound();
}

function nextCompareRound() {
    const num1 = Math.floor(Math.random() * 9) + 1;
    const num2 = Math.floor(Math.random() * 9) + 1;
    document.getElementById('compareNum1').textContent = num1;
    document.getElementById('compareNum2').textContent = num2;
    document.getElementById('compareSign').textContent = '?';

    if (num1 > num2) compareAnswer = '>';
    else if (num1 < num2) compareAnswer = '<';
    else compareAnswer = '=';

    const container = document.getElementById('compareOptions');
    container.innerHTML = '';
    ['>', '<', '='].forEach(sign => {
        const btn = document.createElement('button');
        btn.className = 'compare-option';
        btn.textContent = sign;
        btn.addEventListener('click', () => checkCompareAnswer(sign, btn));
        container.appendChild(btn);
    });
}

function checkCompareAnswer(sign, btn) {
    if (sign === compareAnswer) {
        document.getElementById('compareSign').textContent = sign;
        compareScore++;
        document.getElementById('compareScore').textContent = compareScore;
        document.getElementById('compareFinalScore').textContent = compareScore;
        document.getElementById('compareWin').classList.add('show');
        setTimeout(() => {
            document.getElementById('compareWin').classList.remove('show');
            nextCompareRound();
        }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}

function restartCompare() { initCompare(); }