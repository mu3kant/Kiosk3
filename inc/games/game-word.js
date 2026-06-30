// inc/games/game-word.js — Собери слово
// Тематика: буквы, чтение

registerGame('word', {
    theme: 'letters',
    title: '📝 Собери слово',
    desc: 'Переставь буквы, чтобы получилось правильное слово!',
    init: initWordGame,
    restart: restartWordGame
});

const wordData = [
    { word: 'МЯЧ', hint: '⚽' }, { word: 'ДОМ', hint: '🏠' },
    { word: 'КОТ', hint: '🐱' }, { word: 'СОК', hint: '🧃' },
    { word: 'ЛЕС', hint: '🌲' }, { word: 'НОС', hint: '👃' },
    { word: 'СЫР', hint: '🧀' }, { word: 'ШАР', hint: '🎈' },
    { word: 'МАК', hint: '🌸' }, { word: 'ЖУК', hint: '🐞' },
    { word: 'ПАР', hint: '🚂' }, { word: 'РОТ', hint: '👄' },
    { word: 'БАК', hint: '🪣' }, { word: 'ДУБ', hint: '🌳' },
    { word: 'КОТ', hint: '🐈' }
];

let wordScore = 0;
let wordCurrent = 0;
let wordSelected = [];

function initWordGame() {
    wordScore = 0;
    document.getElementById('wordScore').textContent = '0';
    document.getElementById('wordWin').classList.remove('show');
    nextWordRound();
}

function nextWordRound() {
    wordCurrent = Math.floor(Math.random() * wordData.length);
    const data = wordData[wordCurrent];
    document.getElementById('wordHint').textContent = data.hint;

    const letters = data.word.split('');
    shuffleArray(letters);
    wordSelected = [];

    const answerContainer = document.getElementById('wordAnswer');
    answerContainer.innerHTML = '';
    for (let i = 0; i < data.word.length; i++) {
        const slot = document.createElement('div');
        slot.className = 'word-slot';
        slot.dataset.index = i;
        slot.addEventListener('click', () => removeWordLetter(i));
        answerContainer.appendChild(slot);
    }

    const lettersContainer = document.getElementById('wordLetters');
    lettersContainer.innerHTML = '';
    letters.forEach((letter, index) => {
        const div = document.createElement('div');
        div.className = 'word-letter';
        div.textContent = letter;
        div.dataset.index = index;
        div.addEventListener('click', () => selectWordLetter(index, div));
        lettersContainer.appendChild(div);
    });
}

function selectWordLetter(index, el) {
    if (el.classList.contains('used')) return;
    const data = wordData[wordCurrent];
    if (wordSelected.length >= data.word.length) return;

    el.classList.add('used');
    wordSelected.push(index);

    const slots = document.querySelectorAll('#wordAnswer .word-slot');
    const pos = wordSelected.length - 1;
    const letters = document.querySelectorAll('#wordLetters .word-letter');
    slots[pos].textContent = letters[index].textContent;
    slots[pos].classList.add('filled');

    if (wordSelected.length === data.word.length) {
        const answer = wordSelected.map(i => letters[i].textContent).join('');
        if (answer === data.word) {
            wordScore++;
            document.getElementById('wordScore').textContent = wordScore;
            document.getElementById('wordFinalScore').textContent = wordScore;
            document.getElementById('wordWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('wordWin').classList.remove('show');
                nextWordRound();
            }, 1200);
        } else {
            setTimeout(() => {
                wordSelected.forEach(i => { letters[i].classList.remove('used'); });
                wordSelected = [];
                slots.forEach(s => { s.textContent = ''; s.classList.remove('filled'); });
            }, 600);
        }
    }
}

function removeWordLetter(index) {
    const slots = document.querySelectorAll('#wordAnswer .word-slot');
    if (!slots[index].classList.contains('filled')) return;
    const letter = slots[index].textContent;
    slots[index].textContent = '';
    slots[index].classList.remove('filled');
    const letters = document.querySelectorAll('#wordLetters .word-letter');
    for (let i = wordSelected.length - 1; i >= 0; i--) {
        if (letters[wordSelected[i]].textContent === letter && letters[wordSelected[i]].classList.contains('used')) {
            letters[wordSelected[i]].classList.remove('used');
            wordSelected.splice(i, 1);
            break;
        }
    }
}

function restartWordGame() { initWordGame(); }