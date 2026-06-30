// inc/games/game-sort.js — Сортировка по размеру
// Тематика: логика, размеры

registerGame('sort', {
    theme: 'logic',
    title: '📏 Сортировка',
    desc: 'Расставь предметы от самого маленького до самого большого!',
    init: initSortGame,
    restart: restartSortGame
});

const sortSets = [
    { items: ['🐁', '🐇', '🐕', '🐘'], order: [0,1,2,3] },
    { items: ['🍇', '🍎', '🍉', '🎃'], order: [0,1,2,3] },
    { items: ['📌', '✏️', '📏', '📚'], order: [0,1,2,3] },
    { items: ['⚪', '🔵', '🔴', '🟤'], order: [0,1,2,3] },
    { items: ['🐛', '🐸', '🐍', '🐊'], order: [0,1,2,3] },
    { items: ['🧸', '⚽', '🏀', '🌍'], order: [0,1,2,3] }
];

let sortScore = 0;
let sortCurrent = 0;
let sortSelected = [];

function initSortGame() {
    sortScore = 0;
    document.getElementById('sortScore').textContent = '0';
    document.getElementById('sortWin').classList.remove('show');
    nextSortRound();
}

function nextSortRound() {
    sortCurrent = Math.floor(Math.random() * sortSets.length);
    const set = sortSets[sortCurrent];
    sortSelected = [];

    const items = [...set.items];
    shuffleArray(items);

    const container = document.getElementById('sortItems');
    container.innerHTML = '';
    items.forEach((item, index) => {
        const div = document.createElement('div');
        div.className = 'sort-item';
        div.textContent = item;
        div.dataset.origIndex = set.items.indexOf(item);
        div.addEventListener('click', () => selectSortItem(index, div));
        container.appendChild(div);
    });

    const slots = document.getElementById('sortSlots');
    slots.innerHTML = '';
    for (let i = 0; i < set.items.length; i++) {
        const slot = document.createElement('div');
        slot.className = 'sort-slot';
        slot.dataset.index = i;
        slots.appendChild(slot);
    }
}

function selectSortItem(index, el) {
    if (el.classList.contains('used')) return;
    const set = sortSets[sortCurrent];
    if (sortSelected.length >= set.items.length) return;

    el.classList.add('used');
    sortSelected.push(parseInt(el.dataset.origIndex));

    const slots = document.querySelectorAll('#sortSlots .sort-slot');
    const pos = sortSelected.length - 1;
    slots[pos].textContent = el.textContent;
    slots[pos].classList.add('filled');

    if (sortSelected.length === set.items.length) {
        const correct = sortSelected.every((val, idx) => val === set.order[idx]);
        if (correct) {
            sortScore++;
            document.getElementById('sortScore').textContent = sortScore;
            document.getElementById('sortFinalScore').textContent = sortScore;
            document.getElementById('sortWin').classList.add('show');
            setTimeout(() => {
                document.getElementById('sortWin').classList.remove('show');
                nextSortRound();
            }, 1200);
        } else {
            setTimeout(() => {
                document.querySelectorAll('.sort-item').forEach(e => e.classList.remove('used'));
                sortSelected = [];
                slots.forEach(s => { s.textContent = ''; s.classList.remove('filled'); });
            }, 600);
        }
    }
}

function restartSortGame() { initSortGame(); }