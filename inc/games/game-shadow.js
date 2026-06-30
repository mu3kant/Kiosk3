// inc/games/game-shadow.js — Найди тень
// Тематика: внимательность, логика

registerGame('shadow', {
    theme: 'logic',
    title: '🌓 Найди тень',
    desc: 'Посмотри на предмет и найди его тень!',
    init: initShadowGame,
    restart: restartShadowGame
});

const shadowData = [
    { item: '🍎', shadows: ['🍎', '🍐', '🍊', '🍋'] },
    { item: '🐶', shadows: ['🐶', '🐱', '🐰', '🐼'] },
    { item: '🚗', shadows: ['🚗', '🚌', '🚲', '✈️'] },
    { item: '🌸', shadows: ['🌸', '🌻', '🌷', '🌺'] },
    { item: '⭐', shadows: ['⭐', '🌙', '☀️', '🌈'] },
    { item: '🎈', shadows: ['🎈', '🎁', '🎀', '🎪'] },
    { item: '🍕', shadows: ['🍕', '🍔', '🌭', '🍩'] },
    { item: '📚', shadows: ['📚', '✏️', '🎒', '📱'] },
    { item: '⚽', shadows: ['⚽', '🏀', '🎾', '🏈'] },
    { item: '🎸', shadows: ['🎸', '🎺', '🥁', '🎹'] },
    { item: '👟', shadows: ['👟', '👠', '👢', '👞'] },
    { item: '🐘', shadows: ['🐘', '🦒', '🦁', '🐯'] }
];

let shadowScore = 0;
let shadowCurrent = 0;

function initShadowGame() {
    shadowScore = 0;
    document.getElementById('shadowScore').textContent = '0';
    document.getElementById('shadowWin').classList.remove('show');
    nextShadowRound();
}

function nextShadowRound() {
    shadowCurrent = Math.floor(Math.random() * shadowData.length);
    const data = shadowData[shadowCurrent];
    document.getElementById('shadowItem').textContent = data.item;

    const options = [...data.shadows];
    shuffleArray(options);

    const container = document.getElementById('shadowOptions');
    container.innerHTML = '';
    options.forEach(emoji => {
        const btn = document.createElement('button');
        btn.className = 'shadow-option';
        btn.textContent = emoji;
        btn.addEventListener('click', () => checkShadowAnswer(emoji, btn));
        container.appendChild(btn);
    });
}

function checkShadowAnswer(emoji, btn) {
    const data = shadowData[shadowCurrent];
    if (emoji === data.item) {
        btn.classList.add('correct');
        shadowScore++;
        document.getElementById('shadowScore').textContent = shadowScore;
        document.getElementById('shadowFinalScore').textContent = shadowScore;
        document.getElementById('shadowWin').classList.add('show');
        setTimeout(() => {
            document.getElementById('shadowWin').classList.remove('show');
            nextShadowRound();
        }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}

function restartShadowGame() { initShadowGame(); }