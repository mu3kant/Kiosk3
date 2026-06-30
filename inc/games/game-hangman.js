// inc/games/game-hangman.js — Виселица (угадай слово)
// Тематика: буквы, чтение

registerGame('hangman', {
    theme: 'letters',
    title: '💀 Виселица',
    desc: 'Угадай слово по буквам, пока человечка не повесили!',
    init: initHangman,
    restart: restartHangman
});

const hangmanWords = ['МЯЧ', 'ДОМ', 'КОТ', 'СОК', 'ЛЕС', 'НОС', 'СЫР', 'ШАР', 'МАК', 'ЖУК', 'ПАР', 'РОТ', 'ДУБ', 'ЗОНТ', 'БАНТ', 'ВОЛК', 'ЛИСА', 'МИШКА', 'КУКЛА', 'КНИГА'];
let hangmanWord = '';
let hangmanGuessed = [];
let hangmanWrong = 0;
const hangmanMaxWrong = 6;

function initHangman() {
    hangmanWord = hangmanWords[Math.floor(Math.random() * hangmanWords.length)];
    hangmanGuessed = hangmanWord.split('').map(() => false);
    hangmanWrong = 0;
    document.getElementById('hangmanWord').textContent = hangmanWord.split('').map((_, i) => hangmanGuessed[i] ? hangmanWord[i] : '_').join(' ');
    document.getElementById('hangmanWrong').textContent = '0';
    document.getElementById('hangmanMaxWrong').textContent = String(hangmanMaxWrong);
    document.getElementById('hangmanWin').classList.remove('show');
    document.getElementById('hangmanLose').classList.remove('show');
    renderHangmanKeyboard();
    renderHangmanFigure();
}

function renderHangmanKeyboard() {
    const container = document.getElementById('hangmanKeyboard');
    container.innerHTML = '';
    'АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ'.split('').forEach(letter => {
        const btn = document.createElement('button');
        btn.className = 'hangman-key';
        btn.textContent = letter;
        btn.addEventListener('click', () => hangmanGuess(letter, btn));
        container.appendChild(btn);
    });
}

function renderHangmanFigure() {
    const parts = ['голова', 'тело', 'левая рука', 'правая рука', 'левая нога', 'правая нога'];
    const container = document.getElementById('hangmanFigure');
    container.innerHTML = '<div class="hangman-stand">⎯⎯⎯⎯</div>';
    for (let i = 0; i < hangmanMaxWrong; i++) {
        const div = document.createElement('div');
        div.className = 'hangman-part' + (i < hangmanWrong ? ' visible' : '');
        div.textContent = parts[i] || 'часть';
        container.appendChild(div);
    }
}

function hangmanGuess(letter, btn) {
    if (btn.disabled || hangmanWrong >= hangmanMaxWrong) return;
    btn.disabled = true;

    let found = false;
    for (let i = 0; i < hangmanWord.length; i++) {
        if (hangmanWord[i] === letter) {
            hangmanGuessed[i] = true;
            found = true;
        }
    }

    if (!found) {
        hangmanWrong++;
        document.getElementById('hangmanWrong').textContent = String(hangmanWrong);
        renderHangmanFigure();
    }

    document.getElementById('hangmanWord').textContent = hangmanWord.split('').map((ch, i) => hangmanGuessed[i] ? ch : '_').join(' ');

    if (hangmanGuessed.every(g => g)) {
        document.getElementById('hangmanWin').classList.add('show');
    } else if (hangmanWrong >= hangmanMaxWrong) {
        document.getElementById('hangmanLoseWord').textContent = hangmanWord;
        document.getElementById('hangmanLose').classList.add('show');
    }
}

function restartHangman() { initHangman(); }