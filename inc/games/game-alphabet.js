// inc/games/game-alphabet.js — Алфавит
// Тематика: буквы, чтение

registerGame('alphabet', {
    theme: 'letters',
    title: '🔤 Алфавит',
    desc: 'Посмотри на букву и выбери картинку, которая с неё начинается!',
    init: initAlphabet,
    restart: restartAlphabet
});

const alphabetData = {
    'А': '🍉', 'Б': '🐿️', 'В': '🐺', 'Г': '🍐', 'Д': '🏠',
    'Е': '🦔', 'Ё': '🎄', 'Ж': '🦒', 'З': '🐇', 'И': '🧵',
    'К': '🐄', 'Л': '🦁', 'М': '🐻', 'Н': '🦏', 'О': '🦅',
    'П': '🐧', 'Р': '🐟', 'С': '🐘', 'Т': '🐯', 'У': '🐌',
    'Ф': '🦉', 'Х': '🐹', 'Ц': '🐔', 'Ч': '🐢', 'Ш': '🍫',
    'Щ': '🦎', 'Э': '🦆', 'Ю': '🌀', 'Я': '🍎'
};

let alphabetScore = 0;
let currentAlphabetLetter = '';

function initAlphabet() {
    alphabetScore = 0;
    document.getElementById('alphabetScore').textContent = '0';
    document.getElementById('alphabetWin').classList.remove('show');
    nextAlphabetRound();
}

function nextAlphabetRound() {
    const letters = Object.keys(alphabetData);
    currentAlphabetLetter = letters[Math.floor(Math.random() * letters.length)];
    document.getElementById('alphabetLetter').textContent = currentAlphabetLetter;

    const allEmojis = Object.values(alphabetData);
    const correctEmoji = alphabetData[currentAlphabetLetter];
    let options = [correctEmoji];
    while (options.length < 4) {
        const r = allEmojis[Math.floor(Math.random() * allEmojis.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);

    const container = document.getElementById('alphabetOptions');
    container.innerHTML = '';
    options.forEach(emoji => {
        const btn = document.createElement('button');
        btn.className = 'alphabet-option';
        btn.textContent = emoji;
        btn.addEventListener('click', () => checkAlphabetAnswer(emoji, btn));
        container.appendChild(btn);
    });
}

function checkAlphabetAnswer(emoji, btn) {
    if (emoji === alphabetData[currentAlphabetLetter]) {
        alphabetScore++;
        document.getElementById('alphabetScore').textContent = alphabetScore;
        document.getElementById('alphabetFinalScore').textContent = alphabetScore;
        document.getElementById('alphabetWin').classList.add('show');
        setTimeout(() => {
            document.getElementById('alphabetWin').classList.remove('show');
            nextAlphabetRound();
        }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}

function restartAlphabet() { initAlphabet(); }