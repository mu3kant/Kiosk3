// inc/games/game-animal.js — Угадай животное
// Тематика: природа, животные

registerGame('animal', {
    theme: 'nature',
    title: '🐾 Угадай животное',
    desc: 'Посмотри на эмодзи и угадай, кто это!',
    init: initAnimalGame,
    restart: restartAnimalGame
});

const animalData = {
    '🐶': 'Собака', '🐱': 'Кошка', '🐼': 'Панда', '🦊': 'Лиса',
    '🐸': 'Лягушка', '🐵': 'Обезьяна', '🦄': 'Единорог', '🐙': 'Осьминог',
    '🐘': 'Слон', '🦒': 'Жираф', '🦁': 'Лев', '🐯': 'Тигр',
    '🐰': 'Заяц', '🐻': 'Медведь', '🐧': 'Пингвин', '🦉': 'Сова',
    '🐬': 'Дельфин', '🦈': 'Акула', '🦜': 'Попугай', '🐊': 'Крокодил',
    '🦍': 'Горилла', '🐪': 'Верблюд', '🦌': 'Олень', '🐿️': 'Белка'
};

let animalScore = 0;
let currentAnimal = '';

function initAnimalGame() {
    animalScore = 0;
    document.getElementById('animalScore').textContent = '0';
    document.getElementById('animalWin').classList.remove('show');
    nextAnimalRound();
}

function nextAnimalRound() {
    const animals = Object.keys(animalData);
    currentAnimal = animals[Math.floor(Math.random() * animals.length)];
    document.getElementById('animalEmoji').textContent = currentAnimal;

    const allNames = Object.values(animalData);
    const correctName = animalData[currentAnimal];
    let options = [correctName];
    while (options.length < 4) {
        const r = allNames[Math.floor(Math.random() * allNames.length)];
        if (!options.includes(r)) options.push(r);
    }
    shuffleArray(options);

    const container = document.getElementById('animalOptions');
    container.innerHTML = '';
    options.forEach(name => {
        const btn = document.createElement('button');
        btn.className = 'animal-option';
        btn.textContent = name;
        btn.addEventListener('click', () => checkAnimalAnswer(name, btn));
        container.appendChild(btn);
    });
}

function checkAnimalAnswer(name, btn) {
    if (name === animalData[currentAnimal]) {
        animalScore++;
        document.getElementById('animalScore').textContent = animalScore;
        document.getElementById('animalFinalScore').textContent = animalScore;
        document.getElementById('animalWin').classList.add('show');
        setTimeout(() => {
            document.getElementById('animalWin').classList.remove('show');
            nextAnimalRound();
        }, 1000);
    } else {
        btn.classList.add('wrong');
        setTimeout(() => btn.classList.remove('wrong'), 400);
    }
}

function restartAnimalGame() { initAnimalGame(); }