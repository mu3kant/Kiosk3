<?php
session_start();
// game-zone.php — интерактивные развивающие игры для детей
?><!DOCTYPE html>
<html lang="ru" class="fouc">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Игровая зона — 50 развивающих игр для детей — Город Детства</title>
    <link rel="stylesheet" href="css/style.css">
    <style>html.fouc body { opacity: 0; }</style>
    <style>
        .games-page { max-width: 1100px; margin: 0 auto; padding: 20px; }
        .games-header { text-align: center; margin-bottom: 24px; }
        .games-header h1 { font-size: 2rem; color: #2c3e50; margin: 0 0 8px; }
        .games-header p { color: #888; font-size: 1.05rem; margin: 0; }

        /* Фильтры */
        .games-controls { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; margin-bottom: 24px; }
        .games-controls select, .games-controls input {
            padding: 10px 16px; border-radius: 12px; border: 2px solid #e0e0e0;
            background: #fff; font-size: 0.95rem; color: #333; outline: none;
            transition: border-color 0.2s;
        }
        .games-controls select:focus, .games-controls input:focus { border-color: #FF7A45; }
        .games-controls input { min-width: 200px; }
        .games-count { text-align: center; color: #888; font-size: 0.9rem; margin-bottom: 16px; }

        /* Вкладки */
        .games-tabs { display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; margin-bottom: 28px; }
        .games-tab {
            padding: 10px 18px; border-radius: 10px; border: 2px solid #e0e0e0;
            background: #fff; cursor: pointer; font-weight: 600; font-size: 0.9rem;
            transition: all 0.25s ease; color: #555;
        }
        .games-tab:hover { border-color: #FF7A45; color: #FF7A45; }
        .games-tab.active { background: #FF7A45; border-color: #FF7A45; color: #fff; box-shadow: 0 4px 15px rgba(255,122,69,0.3); }
        .games-tab .tab-emoji { margin-right: 4px; }

        /* Контейнер игры */
        .game-container { display: none; background: #fff; border-radius: 24px; box-shadow: 0 8px 30px rgba(0,0,0,0.08); padding: 28px; min-height: 380px; }
        .game-container.active { display: block; }
        .game-header { text-align: center; margin-bottom: 20px; }
        .game-header h2 { font-size: 1.4rem; color: #2c3e50; margin: 0 0 4px; }
        .game-header p { color: #888; font-size: 0.9rem; margin: 0; }
        .game-stats { display: flex; justify-content: center; gap: 20px; margin-bottom: 16px; flex-wrap: wrap; }
        .game-stat { background: #f8f9fa; padding: 6px 16px; border-radius: 10px; font-size: 0.9rem; color: #555; }
        .game-stat strong { color: #2c3e50; }

        /* ===== ИГРЫ ===== */
        .memory-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 10px; max-width: 460px; margin: 0 auto; }
        .memory-card { aspect-ratio:1; border-radius:14px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.2rem; background:linear-gradient(135deg,#667eea,#764ba2); transition:all 0.3s ease; border:3px solid transparent; user-select:none; }
        .memory-card:hover { transform:scale(1.03); }
        .memory-card.flipped { background:#fff; border-color:#667eea; }
        .memory-card.matched { background:#e8f5e9; border-color:#4CAF50; cursor:default; opacity:0.7; transform:scale(0.95); }
        .memory-card .card-back { color:#fff; font-size:1.6rem; }

        .color-game-area { text-align:center; }
        .color-display { width:160px; height:160px; border-radius:20px; margin:0 auto 20px; box-shadow:0 8px 25px rgba(0,0,0,0.15); transition:background 0.5s ease; }
        .color-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .color-option { width:70px; height:70px; border-radius:14px; border:3px solid transparent; cursor:pointer; transition:all 0.2s ease; }
        .color-option:hover { transform:scale(1.1); }

        .count-game-area { text-align:center; }
        .count-items { display:flex; flex-wrap:wrap; gap:14px; justify-content:center; font-size:2.5rem; margin-bottom:20px; min-height:80px; padding:16px; background:#f8f9fa; border-radius:14px; }
        .count-item { animation:bounceIn 0.3s ease; }
        @keyframes bounceIn { 0%{transform:scale(0)} 50%{transform:scale(1.2)} 100%{transform:scale(1)} }
        .count-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .count-option { width:60px; height:60px; border-radius:14px; border:2px solid #e0e0e0; background:#fff; font-size:1.3rem; font-weight:700; color:#2c3e50; cursor:pointer; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; }
        .count-option:hover { border-color:#FF7A45; color:#FF7A45; }

        .puzzle-area { text-align:center; }
        .puzzle-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:4px; max-width:260px; margin:0 auto 16px; background:#f0f0f0; padding:4px; border-radius:10px; }
        .puzzle-piece { aspect-ratio:1; border-radius:6px; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.2rem; background:#fff; transition:all 0.2s ease; border:2px solid #e0e0e0; user-select:none; }
        .puzzle-piece:hover { border-color:#FF7A45; transform:scale(1.02); }
        .puzzle-piece.empty { background:transparent; border-color:transparent; cursor:default; }
        .puzzle-piece.correct { border-color:#4CAF50; background:#e8f5e9; }

        .alphabet-area { text-align:center; }
        .alphabet-letter { font-size:5rem; font-weight:800; color:#667eea; margin-bottom:16px; line-height:1; text-shadow:0 4px 15px rgba(102,126,234,0.3); }
        .alphabet-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .alphabet-option { width:90px; height:90px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; font-size:2.2rem; }
        .alphabet-option:hover { border-color:#667eea; transform:scale(1.1); }
        .alphabet-option.correct { border-color:#4CAF50; background:#e8f5e9; }
        .alphabet-option.wrong { border-color:#e53935; background:#ffebee; }

        .shapes-area { text-align:center; }
        .shape-display { font-size:5rem; margin-bottom:16px; line-height:1; }
        .shape-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .shape-option { padding:12px 24px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; color:#2c3e50; transition:all 0.2s ease; }
        .shape-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .shape-option.correct { border-color:#4CAF50; background:#e8f5e9; color:#2e7d32; }
        .shape-option.wrong { border-color:#e53935; background:#ffebee; color:#c62828; }

        .compare-area { text-align:center; }
        .compare-numbers { display:flex; align-items:center; justify-content:center; gap:16px; font-size:3.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .compare-number { width:100px; height:100px; display:flex; align-items:center; justify-content:center; background:#f8f9fa; border-radius:16px; }
        .compare-sign { font-size:2.5rem; color:#FF7A45; width:50px; text-align:center; }
        .compare-options { display:flex; gap:14px; justify-content:center; }
        .compare-option { width:70px; height:70px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:2.2rem; font-weight:700; color:#2c3e50; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; }
        .compare-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .compare-option.correct { border-color:#4CAF50; background:#e8f5e9; }
        .compare-option.wrong { border-color:#e53935; background:#ffebee; }

        .ttt-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:6px; max-width:260px; margin:0 auto 16px; }
        .ttt-cell { aspect-ratio:1; border-radius:10px; background:#f8f9fa; border:2px solid #e0e0e0; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:3rem; font-weight:700; transition:all 0.2s ease; user-select:none; }
        .ttt-cell:hover { border-color:#FF7A45; }
        .ttt-cell.x { color:#667eea; }
        .ttt-cell.o { color:#FF7A45; }
        .ttt-status { font-size:1.1rem; font-weight:600; color:#2c3e50; margin-bottom:10px; text-align:center; }

        .odd-area { text-align:center; }
        .odd-items { display:flex; gap:14px; justify-content:center; flex-wrap:wrap; margin-bottom:16px; }
        .odd-item { width:90px; height:90px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.5rem; transition:all 0.2s ease; }
        .odd-item:hover { border-color:#FF7A45; transform:scale(1.05); }
        .odd-item.selected { border-color:#4CAF50; background:#e8f5e9; }
        .odd-item.wrong { border-color:#e53935; background:#ffebee; }

        .pattern-area { text-align:center; }
        .pattern-row { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-bottom:16px; }
        .pattern-item { width:60px; height:60px; border-radius:10px; background:#f8f9fa; border:2px solid #e0e0e0; display:flex; align-items:center; justify-content:center; font-size:1.8rem; }
        .pattern-item.empty { border:2px dashed #FF7A45; background:#fff8f5; }
        .pattern-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .pattern-option { width:60px; height:60px; border-radius:10px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:1.8rem; transition:all 0.2s ease; }
        .pattern-option:hover { border-color:#FF7A45; transform:scale(1.1); }
        .pattern-option.correct { border-color:#4CAF50; background:#e8f5e9; }
        .pattern-option.wrong { border-color:#e53935; background:#ffebee; }

        .word-area { text-align:center; }
        .word-hint { font-size:2.5rem; margin-bottom:12px; }
        .word-letters { display:flex; gap:6px; justify-content:center; flex-wrap:wrap; margin-bottom:12px; }
        .word-letter { width:44px; height:44px; border-radius:8px; background:#f8f9fa; border:2px solid #e0e0e0; display:flex; align-items:center; justify-content:center; font-size:1.3rem; font-weight:700; color:#2c3e50; cursor:pointer; transition:all 0.2s ease; }
        .word-letter:hover { border-color:#667eea; }
        .word-letter.used { opacity:0.3; cursor:default; }
        .word-answer { display:flex; gap:4px; justify-content:center; margin-bottom:12px; min-height:44px; }
        .word-slot { width:44px; height:44px; border-radius:8px; border:2px dashed #ccc; display:flex; align-items:center; justify-content:center; font-size:1.3rem; font-weight:700; color:#667eea; background:#f8f9fa; }
        .word-slot.filled { border-style:solid; border-color:#667eea; background:#eef0ff; }

        .animal-area { text-align:center; }
        .animal-emoji { font-size:5rem; margin-bottom:12px; line-height:1; }
        .animal-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .animal-option { padding:12px 24px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; color:#2c3e50; transition:all 0.2s ease; }
        .animal-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .animal-option.correct { border-color:#4CAF50; background:#e8f5e9; color:#2e7d32; }
        .animal-option.wrong { border-color:#e53935; background:#ffebee; color:#c62828; }

        .math-area { text-align:center; }
        .math-example { font-size:3.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .math-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .math-option { width:70px; height:70px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1.6rem; font-weight:700; color:#2c3e50; transition:all 0.2s ease; display:flex; align-items:center; justify-content:center; }
        .math-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .math-option.correct { border-color:#4CAF50; background:#e8f5e9; color:#2e7d32; }
        .math-option.wrong { border-color:#e53935; background:#ffebee; color:#c62828; }

        .shadow-area { text-align:center; }
        .shadow-item { font-size:4rem; margin-bottom:12px; line-height:1; }
        .shadow-options { display:flex; gap:14px; justify-content:center; flex-wrap:wrap; }
        .shadow-option { width:90px; height:90px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.5rem; transition:all 0.2s ease; filter:brightness(0); }
        .shadow-option:hover { border-color:#FF7A45; transform:scale(1.05); }
        .shadow-option.correct { border-color:#4CAF50; background:#e8f5e9; filter:none; }
        .shadow-option.wrong { border-color:#e53935; background:#ffebee; }

        /* Дополнительные игры */
        .sort-area { text-align:center; }
        .sort-items { display:flex; gap:12px; justify-content:center; flex-wrap:wrap; margin-bottom:16px; }
        .sort-item { width:80px; height:80px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2.5rem; transition:all 0.2s ease; }
        .sort-item:hover { border-color:#FF7A45; transform:scale(1.05); }
        .sort-item.used { opacity:0.3; }
        .sort-slots { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; }
        .sort-slot { width:80px; height:80px; border-radius:14px; border:2px dashed #ccc; display:flex; align-items:center; justify-content:center; font-size:2.5rem; background:#f8f9fa; }
        .sort-slot.filled { border-style:solid; border-color:#667eea; background:#eef0ff; }

        .hangman-area { text-align:center; }
        .hangman-word { font-size:2.5rem; font-weight:700; color:#2c3e50; letter-spacing:8px; margin-bottom:12px; }
        .hangman-figure { margin-bottom:12px; }
        .hangman-part { opacity:0; transition:opacity 0.3s; }
        .hangman-part.visible { opacity:1; color:#e53935; }
        .hangman-keyboard { display:flex; gap:4px; justify-content:center; flex-wrap:wrap; max-width:400px; margin:0 auto; }
        .hangman-key { width:36px; height:36px; border-radius:6px; border:1px solid #e0e0e0; background:#fff; cursor:pointer; font-size:0.9rem; font-weight:600; transition:all 0.2s; }
        .hangman-key:hover { border-color:#FF7A45; color:#FF7A45; }
        .hangman-key:disabled { opacity:0.3; cursor:default; }

        .darts-area { text-align:center; }
        .darts-target { width:300px; height:300px; border-radius:50%; background:#f0f0f0; margin:0 auto; position:relative; cursor:crosshair; }

        .guessnum-area { text-align:center; }
        .guessnum-input { width:80px; padding:10px; font-size:1.5rem; text-align:center; border:2px solid #e0e0e0; border-radius:10px; outline:none; }
        .guessnum-input:focus { border-color:#FF7A45; }
        .guessnum-btn { padding:10px 24px; background:#FF7A45; color:#fff; border:none; border-radius:10px; cursor:pointer; font-weight:600; margin-left:8px; }

        .diff-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:8px; max-width:360px; margin:0 auto; }
        .diff-cell { aspect-ratio:1; border-radius:12px; border:2px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2rem; transition:all 0.2s; }
        .diff-cell:hover { border-color:#FF7A45; }
        .diff-cell.found { border-color:#4CAF50; background:#e8f5e9; }
        .diff-cell.wrong { border-color:#e53935; background:#ffebee; }

        .sudoku-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:4px; max-width:280px; margin:0 auto; }
        .sudoku-cell { aspect-ratio:1; border-radius:6px; border:2px solid #e0e0e0; display:flex; align-items:center; justify-content:center; font-size:1.5rem; font-weight:700; background:#fff; }
        .sudoku-cell.given { background:#f0f0f0; color:#333; }
        .sudoku-cell select { width:100%; height:100%; border:none; text-align:center; font-size:1.3rem; font-weight:700; background:transparent; outline:none; cursor:pointer; }

        .maze-grid { display:grid; gap:2px; max-width:350px; margin:0 auto; background:#f0f0f0; padding:2px; border-radius:8px; }
        .maze-cell { aspect-ratio:1; border-radius:4px; display:flex; align-items:center; justify-content:center; font-size:1.2rem; background:#fff; }
        .maze-cell.wall { background:#333; }
        .maze-cell.player { background:#e8f5e9; }
        .maze-cell.end { background:#fff8e1; }

        .coloring-area { text-align:center; }
        .coloring-grid { display:grid; grid-template-columns:repeat(6,1fr); gap:3px; max-width:360px; margin:0 auto 16px; }
        .coloring-cell { aspect-ratio:1; border-radius:6px; border:2px solid #e0e0e0; display:flex; align-items:center; justify-content:center; font-size:0.9rem; font-weight:700; cursor:pointer; transition:all 0.2s; background:#fff; }
        .coloring-cell.filled { border-color:#333; }
        .coloring-palette { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; }
        .palette-color { width:50px; height:50px; border-radius:10px; border:3px solid transparent; cursor:pointer; display:flex; align-items:center; justify-content:center; font-weight:700; color:#fff; text-shadow:0 1px 2px rgba(0,0,0,0.5); transition:all 0.2s; }
        .palette-color.active { border-color:#333; transform:scale(1.1); }

        .tetris-grid { display:grid; grid-template-columns:repeat(10,1fr); gap:1px; max-width:250px; margin:0 auto; background:#f0f0f0; padding:1px; border-radius:4px; }
        .tetris-cell { aspect-ratio:1; border-radius:2px; background:#fff; }
        .tetris-cell.filled { background:#667eea; }

        .simon-board { display:grid; grid-template-columns:repeat(2,1fr); gap:10px; max-width:260px; margin:0 auto; }
        .simon-btn { aspect-ratio:1; border-radius:16px; border:4px solid #333; cursor:pointer; opacity:0.6; transition:all 0.2s; }
        .simon-btn:active { transform:scale(0.95); }

        .sea-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:4px; max-width:300px; margin:0 auto; }
        .sea-cell { aspect-ratio:1; border-radius:8px; border:2px solid #e0e0e0; background:#e3f2fd; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:1.2rem; transition:all 0.2s; }
        .sea-cell:hover { border-color:#FF7A45; }
        .sea-cell.hit { background:#e8f5e9; border-color:#4CAF50; }
        .sea-cell.miss { background:#f5f5f5; border-color:#ccc; color:#999; }

        .melody-area { text-align:center; }
        .melody-emoji { font-size:3rem; margin-bottom:12px; }
        .melody-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .melody-option { padding:10px 20px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:0.95rem; font-weight:600; color:#2c3e50; transition:all 0.2s; }
        .melody-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .melody-option.wrong { border-color:#e53935; background:#ffebee; }

        .fifteen-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:4px; max-width:240px; margin:0 auto; }
        .fifteen-cell { aspect-ratio:1; border-radius:10px; border:2px solid #e0e0e0; background:#fff; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:2rem; font-weight:700; color:#2c3e50; transition:all 0.2s; }
        .fifteen-cell:hover { border-color:#FF7A45; }
        .fifteen-cell.empty { background:transparent; border-color:transparent; cursor:default; }

        .basket-area { text-align:center; position:relative; height:250px; }
        .basket-ball { font-size:3rem; cursor:pointer; position:relative; }
        .basket-hoop { font-size:3rem; position:absolute; right:50px; top:20px; }

        .rps-area { text-align:center; }
        .rps-choices { display:flex; gap:16px; justify-content:center; margin-bottom:12px; }
        .rps-choice { width:80px; height:80px; border-radius:16px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:2.5rem; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
        .rps-choice:hover { border-color:#FF7A45; transform:scale(1.1); }
        .rps-comp { font-size:3rem; margin-bottom:8px; }
        .rps-result { font-size:1.1rem; font-weight:600; color:#2c3e50; }

        .evenodd-area { text-align:center; }
        .evenodd-num { font-size:4rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .evenodd-btns { display:flex; gap:16px; justify-content:center; }
        .evenodd-btn { padding:14px 32px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1.2rem; font-weight:700; transition:all 0.2s; }
        .evenodd-btn:hover { border-color:#FF7A45; color:#FF7A45; }

        .flag-area { text-align:center; }
        .flag-emoji { font-size:4rem; margin-bottom:12px; }
        .flag-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .flag-option { padding:10px 20px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:0.95rem; font-weight:600; transition:all 0.2s; }
        .flag-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .flag-option.wrong { border-color:#e53935; background:#ffebee; }

        .puzzle6-grid { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; max-width:360px; margin:0 auto; }
        .puzzle6-piece { width:80px; height:80px; border-radius:12px; border:2px solid #e0e0e0; background:#fff; cursor:grab; display:flex; align-items:center; justify-content:center; font-size:2.5rem; transition:all 0.2s; }
        .puzzle6-piece:active { cursor:grabbing; }

        .ttt5-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:4px; max-width:300px; margin:0 auto; }
        .ttt5-cell { aspect-ratio:1; border-radius:8px; border:2px solid #e0e0e0; background:#f8f9fa; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:1.8rem; font-weight:700; transition:all 0.2s; }
        .ttt5-cell:hover { border-color:#FF7A45; }
        .ttt5-cell.x { color:#667eea; }
        .ttt5-cell.o { color:#FF7A45; }

        .race-area { text-align:center; }
        .race-horse { padding:10px 20px; margin:4px; border-radius:10px; border:2px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1.2rem; transition:all 0.2s; display:inline-block; }
        .race-horse:hover { border-color:#FF7A45; }

        .addbig-area { text-align:center; }
        .addbig-example { font-size:2.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .addbig-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .addbig-option { width:80px; height:80px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1.5rem; font-weight:700; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
        .addbig-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .addbig-option.wrong { border-color:#e53935; background:#ffebee; }

        .prof-area { text-align:center; }
        .prof-emoji { font-size:3rem; margin-bottom:12px; }
        .prof-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .prof-option { padding:10px 20px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:0.95rem; font-weight:600; transition:all 0.2s; }
        .prof-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .prof-option.wrong { border-color:#e53935; background:#ffebee; }

        .mult-area { text-align:center; }
        .mult-example { font-size:2.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .mult-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .mult-option { width:80px; height:80px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1.5rem; font-weight:700; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
        .mult-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .mult-option.wrong { border-color:#e53935; background:#ffebee; }

        .clock-area { text-align:center; }
        .clock-display { font-size:3rem; margin-bottom:12px; }
        .clock-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .clock-option { padding:10px 20px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; transition:all 0.2s; }
        .clock-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .clock-option.wrong { border-color:#e53935; background:#ffebee; }

        .bouquet-area { text-align:center; }
        .bouquet-garden { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-bottom:12px; }
        .bouquet-flower { font-size:2.5rem; cursor:pointer; transition:all 0.2s; }
        .bouquet-flower:hover { transform:scale(1.2); }
        .bouquet-flower.collected { opacity:0.3; }
        .bouquet-vase { font-size:2rem; margin-top:12px; }

        .treasure-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:4px; max-width:300px; margin:0 auto; }
        .treasure-cell { aspect-ratio:1; border-radius:8px; border:2px solid #e0e0e0; background:#e3f2fd; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:1.5rem; transition:all 0.2s; }
        .treasure-cell:hover { border-color:#FF7A45; }
        .treasure-cell.found { background:#e8f5e9; border-color:#4CAF50; }
        .treasure-cell.empty { background:#f5f5f5; color:#ccc; }

        .divide-area { text-align:center; }
        .divide-example { font-size:2.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .divide-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .divide-option { width:80px; height:80px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1.5rem; font-weight:700; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
        .divide-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .divide-option.wrong { border-color:#e53935; background:#ffebee; }

        .emotion-area { text-align:center; }
        .emotion-emoji { font-size:4rem; margin-bottom:12px; }
        .emotion-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .emotion-option { padding:10px 20px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:0.95rem; font-weight:600; transition:all 0.2s; }
        .emotion-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .emotion-option.wrong { border-color:#e53935; background:#ffebee; }

        .recycle-area { text-align:center; }
        .recycle-item { font-size:4rem; margin-bottom:16px; }
        .recycle-bins { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .recycle-bin { padding:12px 20px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; transition:all 0.2s; }
        .recycle-bin:hover { border-color:#FF7A45; color:#FF7A45; }

        .butterfly-area { position:relative; height:300px; background:linear-gradient(180deg,#e3f2fd,#fff); border-radius:16px; overflow:hidden; }

        .snowball-area { position:relative; height:300px; background:linear-gradient(180deg,#e3f2fd,#fff); border-radius:16px; overflow:hidden; }

        .fraction-area { text-align:center; }
        .fraction-pizza { font-size:2.5rem; margin-bottom:12px; }
        .fraction-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .fraction-option { padding:10px 20px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; transition:all 0.2s; }
        .fraction-option:hover { border-color:#FF7A45; color:#FF7A45; }
        .fraction-option.wrong { border-color:#e53935; background:#ffebee; }

        .sound-board { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; max-width:300px; margin:0 auto; }
        .sound-btn { aspect-ratio:1; border-radius:16px; border:4px solid #e0e0e0; background:#fff; cursor:pointer; font-size:2.5rem; opacity:0.6; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
        .sound-btn:hover { border-color:#FF7A45; }

        .robot-area { text-align:center; }
        .robot-parts { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; margin-bottom:12px; }
        .robot-part { font-size:2.5rem; cursor:pointer; transition:all 0.2s; }
        .robot-part:hover { transform:scale(1.2); }
        .robot-part.collected { opacity:0.3; }
        .robot-display { font-size:4rem; margin-top:12px; }

        .compfrac-area { text-align:center; }
        .compfrac-numbers { display:flex; align-items:center; justify-content:center; gap:16px; font-size:2.5rem; font-weight:800; color:#2c3e50; margin-bottom:16px; }
        .compfrac-sign { font-size:2rem; color:#FF7A45; width:40px; text-align:center; }
        .compfrac-btns { display:flex; gap:14px; justify-content:center; }
        .compfrac-btn { width:60px; height:60px; border-radius:14px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:2rem; font-weight:700; transition:all 0.2s; display:flex; align-items:center; justify-content:center; }
        .compfrac-btn:hover { border-color:#FF7A45; color:#FF7A45; }

        .ping-area { position:relative; height:320px; background:#e3f2fd; border-radius:16px; overflow:hidden; cursor:none; }

        .harvest-area { position:relative; height:300px; background:linear-gradient(180deg,#e8f5e9,#fff); border-radius:16px; overflow:hidden; }

        .quiz-area { text-align:center; }
        .quiz-question { font-size:1.2rem; font-weight:600; color:#2c3e50; margin-bottom:16px; }
        .quiz-options { display:flex; gap:10px; justify-content:center; flex-wrap:wrap; }
        .quiz-option { padding:12px 24px; border-radius:12px; border:3px solid #e0e0e0; background:#fff; cursor:pointer; font-size:1rem; font-weight:600; transition:all 0.2s; }
        .quiz-option:hover { border-color:#FF7A45; color:#FF7A45; }

        .btn-restart { display:inline-flex; align-items:center; gap:6px; padding:10px 24px; background:#FF7A45; color:#fff; border:none; border-radius:10px; font-size:0.95rem; font-weight:600; cursor:pointer; transition:all 0.2s ease; margin-top:14px; }
        .btn-restart:hover { background:#e6673a; transform:translateY(-2px); box-shadow:0 4px 15px rgba(255,122,69,0.3); }

        .win-message { text-align:center; padding:16px; background:linear-gradient(135deg,#e8f5e9,#c8e6c9); border-radius:14px; margin-top:16px; display:none; }
        .win-message.show { display:block; animation:bounceIn 0.5s ease; }
        .win-message .win-emoji { font-size:2.5rem; display:block; margin-bottom:6px; }
        .win-message .win-text { font-size:1.1rem; font-weight:700; color:#2e7d32; }

        @media (max-width:600px) {
            .game-container { padding:16px; }
            .memory-grid { grid-template-columns:repeat(4,1fr); gap:6px; }
            .memory-card { font-size:1.6rem; }
            .color-display { width:120px; height:120px; }
            .alphabet-letter, .shape-display, .animal-emoji { font-size:3.5rem; }
            .compare-numbers { font-size:2.5rem; }
            .compare-number { width:80px; height:80px; }
            .math-example { font-size:2.5rem; }
            .games-tab { padding:8px 12px; font-size:0.8rem; }
            .games-controls input { min-width:140px; }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>

    <main class="page-content">
        <div class="games-page">
            <div class="games-header">
                <div style="font-size:2.5rem;margin-bottom:6px;">🎮</div>
                <h1>Игровая зона</h1>
                <p>50 развивающих игр для детей — играйте и учитесь вместе с нами!</p>
            </div>

            <!-- Фильтры -->
            <div class="games-controls">
                <select id="themeFilter">
                    <option value="">🎯 Все тематики</option>
                    <option value="memory">🧠 Память</option>
                    <option value="math">🔢 Математика</option>
                    <option value="letters">🔤 Буквы и чтение</option>
                    <option value="logic">🧩 Логика</option>
                    <option value="colors">🎨 Цвета</option>
                    <option value="nature">🌍 Природа</option>
                    <option value="strategy">♟️ Стратегия</option>
                    <option value="fun">🎪 Развлечения</option>
                </select>
                <input type="text" id="gameSearch" placeholder="🔍 Поиск игр..." autocomplete="off">
            </div>
            <div class="games-count" id="gamesCount">Всего игр: 50</div>

            <!-- Вкладки -->
            <div class="games-tabs" id="gamesTabs">
                <button class="games-tab active" data-game="memory" data-theme="memory"><span class="tab-emoji">🧠</span>Найди пару</button>
                <button class="games-tab" data-game="color" data-theme="colors"><span class="tab-emoji">🎨</span>Угадай цвет</button>
                <button class="games-tab" data-game="count" data-theme="math"><span class="tab-emoji">🔢</span>Посчитай</button>
                <button class="games-tab" data-game="puzzle" data-theme="logic"><span class="tab-emoji">🧩</span>Собери картинку</button>
                <button class="games-tab" data-game="alphabet" data-theme="letters"><span class="tab-emoji">🔤</span>Алфавит</button>
                <button class="games-tab" data-game="shapes" data-theme="logic"><span class="tab-emoji">🔷</span>Фигуры</button>
                <button class="games-tab" data-game="compare" data-theme="math"><span class="tab-emoji">⚖️</span>Больше-меньше</button>
                <button class="games-tab" data-game="tictactoe" data-theme="strategy"><span class="tab-emoji">❌</span>Крестики-нолики</button>
                <button class="games-tab" data-game="oddone" data-theme="logic"><span class="tab-emoji">🔍</span>Найди лишнее</button>
                <button class="games-tab" data-game="pattern" data-theme="logic"><span class="tab-emoji">📊</span>Продолжи ряд</button>
                <button class="games-tab" data-game="word" data-theme="letters"><span class="tab-emoji">📝</span>Собери слово</button>
                <button class="games-tab" data-game="animal" data-theme="nature"><span class="tab-emoji">🐾</span>Угадай животное</button>
                <button class="games-tab" data-game="math" data-theme="math"><span class="tab-emoji">🧮</span>Математика</button>
                <button class="games-tab" data-game="shadow" data-theme="logic"><span class="tab-emoji">🌓</span>Найди тень</button>
                <button class="games-tab" data-game="sort" data-theme="logic"><span class="tab-emoji">📏</span>Сортировка</button>
                <button class="games-tab" data-game="hangman" data-theme="letters"><span class="tab-emoji">💀</span>Виселица</button>
                <button class="games-tab" data-game="darts" data-theme="fun"><span class="tab-emoji">🎯</span>Дартс</button>
                <button class="games-tab" data-game="guessnum" data-theme="math"><span class="tab-emoji">🎲</span>Угадай число</button>
                <button class="games-tab" data-game="differences" data-theme="memory"><span class="tab-emoji">🃏</span>Найди отличия</button>
                <button class="games-tab" data-game="sudoku" data-theme="logic"><span class="tab-emoji">🧮</span>Судоку</button>
                <button class="games-tab" data-game="maze" data-theme="logic"><span class="tab-emoji">🎪</span>Лабиринт</button>
                <button class="games-tab" data-game="coloring" data-theme="colors"><span class="tab-emoji">🎨</span>Раскраска</button>
                <button class="games-tab" data-game="tetris" data-theme="strategy"><span class="tab-emoji">🧊</span>Тетрис</button>
                <button class="games-tab" data-game="simon" data-theme="memory"><span class="tab-emoji">🧠</span>Повтори</button>
                <button class="games-tab" data-game="seabattle" data-theme="strategy"><span class="tab-emoji">🎯</span>Морской бой</button>
                <button class="games-tab" data-game="melody" data-theme="fun"><span class="tab-emoji">🎪</span>Угадай мелодию</button>
                <button class="games-tab" data-game="fifteen" data-theme="logic"><span class="tab-emoji">🧩</span>Пятнашки</button>
                <button class="games-tab" data-game="basketball" data-theme="fun"><span class="tab-emoji">🏀</span>Баскетбол</button>
                <button class="games-tab" data-game="rps" data-theme="fun"><span class="tab-emoji">✊</span>Камень-ножницы</button>
                <button class="games-tab" data-game="evenodd" data-theme="math"><span class="tab-emoji">🔢</span>Чёт-нечет</button>
                <button class="games-tab" data-game="flag" data-theme="nature"><span class="tab-emoji">🏳️</span>Угадай страну</button>
                <button class="games-tab" data-game="puzzle6" data-theme="logic"><span class="tab-emoji">🧩</span>Пазл 6</button>
                <button class="games-tab" data-game="ttt5" data-theme="strategy"><span class="tab-emoji">❌</span>Крестики 5x5</button>
                <button class="games-tab" data-game="race" data-theme="fun"><span class="tab-emoji">🏇</span>Скачки</button>
                <button class="games-tab" data-game="addbig" data-theme="math"><span class="tab-emoji">🧮</span>Сложение</button>
                <button class="games-tab" data-game="profession" data-theme="fun"><span class="tab-emoji">👨‍🔧</span>Профессии</button>
                <button class="games-tab" data-game="multiply" data-theme="math"><span class="tab-emoji">✖️</span>Умножение</button>
                <button class="games-tab" data-game="clock" data-theme="logic"><span class="tab-emoji">🕐</span>Время</button>
                <button class="games-tab" data-game="bouquet" data-theme="nature"><span class="tab-emoji">💐</span>Букет</button>
                <button class="games-tab" data-game="treasure" data-theme="fun"><span class="tab-emoji">💎</span>Клад</button>
                <button class="games-tab" data-game="divide" data-theme="math"><span class="tab-emoji">➗</span>Деление</button>
                <button class="games-tab" data-game="emotion" data-theme="fun"><span class="tab-emoji">😊</span>Эмоции</button>
                <button class="games-tab" data-game="recycle" data-theme="nature"><span class="tab-emoji">♻️</span>Сортировка</button>
                <button class="games-tab" data-game="butterfly" data-theme="nature"><span class="tab-emoji">🦋</span>Бабочки</button>
                <button class="games-tab" data-game="snowball" data-theme="fun"><span class="tab-emoji">❄️</span>Снежки</button>
                <button class="games-tab" data-game="fraction" data-theme="math"><span class="tab-emoji">🍕</span>Дроби</button>
                <button class="games-tab" data-game="soundmemory" data-theme="memory"><span class="tab-emoji">🔊</span>Звуковая память</button>
                <button class="games-tab" data-game="robot" data-theme="fun"><span class="tab-emoji">🤖</span>Робот</button>
                <button class="games-tab" data-game="compfrac" data-theme="math"><span class="tab-emoji">⚖️</span>Сравни дроби</button>
                <button class="games-tab" data-game="pingpong" data-theme="fun"><span class="tab-emoji">🏓</span>Пинг-понг</button>
                <button class="games-tab" data-game="harvest" data-theme="nature"><span class="tab-emoji">🌾</span>Урожай</button>
                <button class="games-tab" data-game="quiz" data-theme="fun"><span class="tab-emoji">❓</span>Викторина</button>
            </div>

            <!-- ===== ИГРЫ ===== -->
            <?php
            $games = [
                'memory' => ['🧠 Найди пару', 'Найди все пары одинаковых картинок. Тренируй память!'],
                'color' => ['🎨 Угадай цвет', 'Посмотри на цвет и выбери правильное название!'],
                'count' => ['🔢 Посчитай', 'Сосчитай, сколько предметов на картинке!'],
                'puzzle' => ['🧩 Собери картинку', 'Переставляй кусочки, чтобы собрать картинку!'],
                'alphabet' => ['🔤 Алфавит', 'Посмотри на букву и выбери картинку!'],
                'shapes' => ['🔷 Фигуры', 'Угадай, как называется фигура!'],
                'compare' => ['⚖️ Больше-меньше', 'Сравни два числа и выбери правильный знак!'],
                'tictactoe' => ['❌ Крестики-нолики', 'Сыграй против компьютера!'],
                'oddone' => ['🔍 Найди лишнее', 'Среди предметов найди один лишний!'],
                'pattern' => ['📊 Продолжи ряд', 'Найди з��кономерность!'],
                'word' => ['📝 Собери слово', 'Переставь буквы, чтобы получилось слово!'],
                'animal' => ['🐾 Угадай животное', 'Угадай животное по эмодзи!'],
                'math' => ['🧮 Математика', 'Реши пример!'],
                'shadow' => ['🌓 Найди тень', 'Найди тень предмета!'],
                'sort' => ['📏 Сортировка', 'Расставь по размеру!'],
                'hangman' => ['💀 Виселица', 'Угадай слово по буквам!'],
                'darts' => ['🎯 Дартс', 'Попади в цель!'],
                'guessnum' => ['🎲 Угадай число', 'Угадай число от 1 до 100!'],
                'differences' => ['🃏 Найди отличия', 'Найди отличающийся эмодзи!'],
                'sudoku' => ['🧮 Судоку', 'Заполни клетки цифрами 1-4!'],
                'maze' => ['🎪 Лабиринт', 'Проведи мышку к сыру!'],
                'coloring' => ['🎨 Раскраска', 'Раскрась по номерам!'],
                'tetris' => ['🧊 Тетрис', 'Собирай линии!'],
                'simon' => ['🧠 Повтори', 'Запомни и повтори последовательность!'],
                'seabattle' => ['🎯 Морской бой', 'Найди и потопи корабли!'],
                'melody' => ['🎪 Угадай мелодию', 'Угадай песню по эмодзи!'],
                'fifteen' => ['🧩 Пятнашки', 'Собери числа по порядку!'],
                'basketball' => ['🏀 Баскетбол', 'Забрось мяч в корзину!'],
                'rps' => ['✊ Камень-ножницы', 'Сыграй против компьютера!'],
                'evenodd' => ['🔢 Чёт-нечет', 'Определи, чётное или нечётное!'],
                'flag' => ['🏳️ Угадай страну', 'Угадай страну по флагу!'],
                'puzzle6' => ['🧩 Пазл 6', 'Собери картинку из 6 частей!'],
                'ttt5' => ['❌ Крестики 5x5', 'Поставь 4 в ряд на поле 5x5!'],
                'race' => ['🏇 Скачки', 'Сделай ставку на лошадку!'],
                'addbig' => ['🧮 Сложение', 'Сложи два двузначных числа!'],
                'profession' => ['👨‍🔧 Профессии', 'Угадай профессию по эмодзи!'],
                'multiply' => ['✖️ Умножение', 'Проверь таблицу умножения!'],
                'clock' => ['🕐 Время', 'Угадай время на часах!'],
                'bouquet' => ['💐 Букет', 'Собери букет из цветов!'],
                'treasure' => ['💎 Клад', 'Найди сокровища на поле!'],
                'divide' => ['➗ Деление', 'Реши пример на деление!'],
                'emotion' => ['😊 Эмоции', 'Угадай эмоцию по смайлику!'],
                'recycle' => ['♻️ Сортировка', 'Рассортируй мусор!'],
                'butterfly' => ['🦋 Бабочки', 'Лови бабочек!'],
                'snowball' => ['❄️ Снежки', 'Попади в снежок!'],
                'fraction' => ['🍕 Дроби', 'Угадай часть пиццы!'],
                'soundmemory' => ['🔊 Звуковая память', 'Запомни последовательность!'],
                'robot' => ['🤖 Робот', 'Собери робота из деталей!'],
                'compfrac' => ['⚖️ Сравни дроби', 'Сравни две дроби!'],
                'pingpong' => ['🏓 Пинг-понг', 'Отбивай мячик!'],
                'harvest' => ['🌾 Урожай', 'Собери урожай с поля!'],
                'quiz' => ['❓ Викторина', 'Ответь на вопросы!']
            ];

            $gameHtml = [
                'memory' => '<div class="game-stats"><div class="game-stat">Ходов: <strong id="memoryMoves">0</strong></div><div class="game-stat">Найдено: <strong id="memoryFound">0</strong>/8</div></div><div class="memory-grid" id="memoryGrid"></div><div class="win-message" id="memoryWin"><span class="win-emoji">🎉</span><span class="win-text">Поздравляем! Ты нашёл все пары за <span id="memoryFinalMoves">0</span> ходов!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'memory\')">🔄 Начать заново</button></div>',
                'color' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="colorScore">0</strong></div></div><div class="color-game-area"><div class="color-display" id="colorDisplay"></div><div class="color-options" id="colorOptions"></div></div><div class="win-message" id="colorWin"><span class="win-emoji">🌟</span><span class="win-text">Молодец! Счёт: <span id="colorFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'color\')">🔄 Сыграть ещё</button></div>',
                'count' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="countScore">0</strong></div></div><div class="count-game-area"><div class="count-items" id="countItems"></div><div class="count-options" id="countOptions"></div></div><div class="win-message" id="countWin"><span class="win-emoji">🎯</span><span class="win-text">Верно! Счёт: <span id="countFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'count\')">🔄 Сыграть ещё</button></div>',
                'puzzle' => '<div class="game-stats"><div class="game-stat">Ходов: <strong id="puzzleMoves">0</strong></div></div><div class="puzzle-area"><div class="puzzle-grid" id="puzzleGrid"></div></div><div class="win-message" id="puzzleWin"><span class="win-emoji">🧩</span><span class="win-text">Ура! Ты собрал картинку за <span id="puzzleFinalMoves">0</span> ходов!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'puzzle\')">🔄 Перемешать</button></div>',
                'alphabet' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="alphabetScore">0</strong></div></div><div class="alphabet-area"><div class="alphabet-letter" id="alphabetLetter">А</div><div class="alphabet-options" id="alphabetOptions"></div></div><div class="win-message" id="alphabetWin"><span class="win-emoji">🌟</span><span class="win-text">Отлично! Счёт: <span id="alphabetFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'alphabet\')">🔄 Сыграть ещё</button></div>',
                'shapes' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="shapesScore">0</strong></div></div><div class="shapes-area"><div class="shape-display" id="shapeDisplay">⬛</div><div class="shape-options" id="shapeOptions"></div></div><div class="win-message" id="shapesWin"><span class="win-emoji">⭐</span><span class="win-text">Правильно! Счёт: <span id="shapesFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'shapes\')">🔄 Сыграть ещё</button></div>',
                'compare' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="compareScore">0</strong></div></div><div class="compare-area"><div class="compare-numbers"><div class="compare-number" id="compareNum1">5</div><div class="compare-sign" id="compareSign">?</div><div class="compare-number" id="compareNum2">3</div></div><div class="compare-options" id="compareOptions"></div></div><div class="win-message" id="compareWin"><span class="win-emoji">🎯</span><span class="win-text">Верно! Счёт: <span id="compareFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'compare\')">🔄 Сыграть ещё</button></div>',
                'tictactoe' => '<div class="tictactoe-area"><div class="ttt-status" id="tttStatus">Твой ход (X)</div><div class="ttt-grid" id="tttGrid"></div></div><div class="win-message" id="tttWin"><span class="win-emoji">🏆</span><span class="win-text" id="tttWinText">Ты победил!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'tictactoe\')">🔄 Новая игра</button></div>',
                'oddone' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="oddScore">0</strong></div></div><div class="odd-area"><div class="odd-items" id="oddItems"></div></div><div class="win-message" id="oddWin"><span class="win-emoji">🎯</span><span class="win-text">Молодец! Счёт: <span id="oddFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'oddone\')">🔄 Сыграть ещё</button></div>',
                'pattern' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="patternScore">0</strong></div></div><div class="pattern-area"><div class="pattern-row" id="patternRow"></div><div class="pattern-options" id="patternOptions"></div></div><div class="win-message" id="patternWin"><span class="win-emoji">🧩</span><span class="win-text">Правильно! Счёт: <span id="patternFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'pattern\')">🔄 Сыграть ещё</button></div>',
                'word' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="wordScore">0</strong></div></div><div class="word-area"><div class="word-hint" id="wordHint">🍎</div><div class="word-answer" id="wordAnswer"></div><div class="word-letters" id="wordLetters"></div></div><div class="win-message" id="wordWin"><span class="win-emoji">📖</span><span class="win-text">Верно! Счёт: <span id="wordFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'word\')">🔄 Сыграть ещё</button></div>',
                'animal' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="animalScore">0</strong></div></div><div class="animal-area"><div class="animal-emoji" id="animalEmoji">🐶</div><div class="animal-options" id="animalOptions"></div></div><div class="win-message" id="animalWin"><span class="win-emoji">🌟</span><span class="win-text">Правильно! Счёт: <span id="animalFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'animal\')">🔄 Сыграть ещё</button></div>',
                'math' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="mathScore">0</strong></div></div><div class="math-area"><div class="math-example" id="mathExample">2 + 3 = ?</div><div class="math-options" id="mathOptions"></div></div><div class="win-message" id="mathWin"><span class="win-emoji">🏅</span><span class="win-text">Молодец! Счёт: <span id="mathFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'math\')">🔄 Сыграть ещё</button></div>',
                'shadow' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="shadowScore">0</strong></div></div><div class="shadow-area"><div class="shadow-item" id="shadowItem">🍎</div><div class="shadow-options" id="shadowOptions"></div></div><div class="win-message" id="shadowWin"><span class="win-emoji">🌟</span><span class="win-text">Правильно! Счёт: <span id="shadowFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'shadow\')">🔄 Сыграть ещё</button></div>',
                'sort' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="sortScore">0</strong></div></div><div class="sort-area"><div class="sort-items" id="sortItems"></div><div class="sort-slots" id="sortSlots"></div></div><div class="win-message" id="sortWin"><span class="win-emoji">📏</span><span class="win-text">Правильно! Счёт: <span id="sortFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'sort\')">🔄 Сыграть ещё</button></div>',
                'hangman' => '<div class="hangman-area"><div class="hangman-word" id="hangmanWord">_ _ _</div><div class="game-stats"><div class="game-stat">Ошибок: <strong id="hangmanWrong">0</strong>/<strong id="hangmanMaxWrong">6</strong></div></div><div class="hangman-figure" id="hangmanFigure"></div><div class="hangman-keyboard" id="hangmanKeyboard"></div><div class="win-message" id="hangmanWin"><span class="win-emoji">🎉</span><span class="win-text">Ты угадал слово!</span></div><div class="win-message" id="hangmanLose"><span class="win-emoji">💀</span><span class="win-text">Не повезло! Слово: <span id="hangmanLoseWord"></span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'hangman\')">🔄 Новая игра</button></div>',
                'darts' => '<div class="game-stats"><div class="game-stat">Очки: <strong id="dartsScore">0</strong></div></div><div class="darts-area"><div class="darts-target" id="dartsTarget"></div></div><div class="win-message" id="dartsWin"><span class="win-emoji">🎯</span><span class="win-text">Очки: <span id="dartsFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'darts\')">🔄 Сыграть ещё</button></div>',
                'guessnum' => '<div class="guessnum-area"><p id="guessNumMsg">Я загадал число от 1 до 100. Попробуй угадать!</p><div class="game-stats"><div class="game-stat">Попыток: <strong id="guessNumAttempts">0</strong></div></div><input type="number" class="guessnum-input" id="guessNumInput" min="1" max="100"><button class="guessnum-btn" onclick="guessNumCheck()">Проверить</button></div><div class="win-message" id="guessNumWin"><span class="win-emoji">🎉</span><span class="win-text">Угадал за <span id="guessNumFinalAttempts">0</span> попыток!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'guessnum\')">🔄 Новая игра</button></div>',
                'differences' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="diffScore">0</strong></div></div><div class="diff-grid" id="diffGrid"></div><div class="win-message" id="diffWin"><span class="win-emoji">🎯</span><span class="win-text">Нашёл! Счёт: <span id="diffFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'differences\')">🔄 Сыграть ещё</button></div>',
                'sudoku' => '<div class="sudoku-grid" id="sudokuGrid"></div><div class="win-message" id="sudokuWin"><span class="win-emoji">🧩</span><span class="win-text">Судоку решено!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'sudoku\')">🔄 Новая игра</button></div>',
                'maze' => '<p style="text-align:center;color:#888;font-size:0.9rem;">Используй стрелки на клавиатуре для управления 🐭</p><div class="maze-grid" id="mazeGrid" style="grid-template-columns:repeat(7,1fr)"></div><div class="win-message" id="mazeWin"><span class="win-emoji">🧀</span><span class="win-text">Мышка добралась до сыра!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'maze\')">🔄 Новый лабиринт</button></div>',
                'coloring' => '<div class="coloring-area"><div class="coloring-grid" id="coloringGrid"></div><div class="coloring-palette" id="coloringPalette"></div></div><div class="win-message" id="coloringWin"><span class="win-emoji">🎨</span><span class="win-text">Раскраска готова!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'coloring\')">🔄 Новая раскраска</button></div>',
                'tetris' => '<div class="game-stats"><div class="game-stat">Очки: <strong id="tetrisScore">0</strong></div></div><div class="tetris-grid" id="tetrisGrid"></div><div class="win-message" id="tetrisWin"><span class="win-emoji">🧊</span><span class="win-text">Тетрис!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'tetris\')">🔄 Новая игра</button></div>',
                'simon' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="simonScore">0</strong></div></div><div class="simon-board" id="simonBoard"></div><div class="win-message" id="simonWin"><span class="win-emoji">🧠</span><span class="win-text">Счёт: <span id="simonFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'simon\')">🔄 Новая игра</button></div>',
                'seabattle' => '<div class="sea-grid" id="seaGrid"></div><div class="win-message" id="seaWin"><span class="win-emoji">🎯</span><span class="win-text">Все корабли потоплены!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'seabattle\')">🔄 Новая игра</button></div>',
                'melody' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="melodyScore">0</strong></div></div><div class="melody-area"><div class="melody-emoji" id="melodyEmoji"></div><div class="melody-options" id="melodyOptions"></div></div><div class="win-message" id="melodyWin"><span class="win-emoji">🎵</span><span class="win-text">Правильно! Счёт: <span id="melodyFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'melody\')">🔄 Сыграть ещё</button></div>',
                'fifteen' => '<div class="game-stats"><div class="game-stat">Ходов: <strong id="fifteenMoves">0</strong></div></div><div class="fifteen-grid" id="fifteenGrid"></div><div class="win-message" id="fifteenWin"><span class="win-emoji">🧩</span><span class="win-text">Собрано за <span id="fifteenFinalMoves">0</span> ходов!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'fifteen\')">🔄 Перемешать</button></div>',
                'basketball' => '<div class="game-stats"><div class="game-stat">Очки: <strong id="basketScore">0</strong></div></div><div class="basket-area"><div class="basket-hoop">🏀</div><div class="basket-ball" id="basketBall">🏀</div><p id="basketHint">Нажми, когда мяч будет над корзиной!</p></div><div class="win-message" id="basketWin"><span class="win-emoji">🏀</span><span class="win-text">Очки: <span id="basketFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'basketball\')">🔄 Сыграть ещё</button></div>',
                'rps' => '<div class="rps-area"><div class="rps-comp">Компьютер: <span id="rpsCompChoice">❓</span></div><div class="game-stats"><div class="game-stat">Счёт: <strong id="rpsScore">0 : 0</strong></div></div><p class="rps-result" id="rpsResult">Сделай выбор!</p><div class="rps-choices"><button class="rps-choice" onclick="rpsPlay(0)">✊</button><button class="rps-choice" onclick="rpsPlay(1)">✋</button><button class="rps-choice" onclick="rpsPlay(2)">✌️</button></div></div><div class="win-message" id="rpsWin"><span class="win-emoji">🎮</span><span class="win-text">Счёт: <span id="rpsFinalScore">0 : 0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'rps\')">🔄 Новая игра</button></div>',
                'evenodd' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="evenOddScore">0</strong></div></div><div class="evenodd-area"><div class="evenodd-num" id="evenOddNum">5</div><div class="evenodd-btns"><button class="evenodd-btn" onclick="checkEvenOdd(true)">Чётное</button><button class="evenodd-btn" onclick="checkEvenOdd(false)">Нечётное</button></div></div><div class="win-message" id="evenOddWin"><span class="win-emoji">🎯</span><span class="win-text">Верно! Счёт: <span id="evenOddFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'evenodd\')">🔄 Сыграть ещё</button></div>',
                'flag' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="flagScore">0</strong></div></div><div class="flag-area"><div class="flag-emoji" id="flagEmoji">🇷🇺</div><div class="flag-options" id="flagOptions"></div></div><div class="win-message" id="flagWin"><span class="win-emoji">🏳️</span><span class="win-text">Правильно! Счёт: <span id="flagFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'flag\')">🔄 Сыграть ещё</button></div>',
                'puzzle6' => '<div class="puzzle6-grid" id="puzzle6Grid"></div><div class="win-message" id="puzzle6Win"><span class="win-emoji">🧩</span><span class="win-text">Пазл собран!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'puzzle6\')">🔄 Перемешать</button></div>',
                'ttt5' => '<div class="ttt-status" id="ttt5Status">Твой ход (X)</div><div class="ttt5-grid" id="ttt5Grid"></div><div class="win-message" id="ttt5Win"><span class="win-emoji">🏆</span><span class="win-text" id="ttt5WinText">Ты победил!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'ttt5\')">🔄 Новая игра</button></div>',
                'race' => '<div class="game-stats"><div class="game-stat">Очки: <strong id="raceScore">0</strong></div></div><div class="race-area"><p id="raceResult">Выбери лошадку!</p><div id="raceTrack"></div></div><div class="win-message" id="raceWin"><span class="win-emoji">🏇</span><span class="win-text">Очки: <span id="raceFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'race\')">🔄 Новая игра</button></div>',
                'addbig' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="addBigScore">0</strong></div></div><div class="addbig-area"><div class="addbig-example" id="addBigExample">25 + 38 = ?</div><div class="addbig-options" id="addBigOptions"></div></div><div class="win-message" id="addBigWin"><span class="win-emoji">🧮</span><span class="win-text">Верно! Счёт: <span id="addBigFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'addbig\')">🔄 Сыграть ещё</button></div>',
                'profession' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="profScore">0</strong></div></div><div class="prof-area"><div class="prof-emoji" id="profEmoji">👨‍⚕️</div><div class="prof-options" id="profOptions"></div></div><div class="win-message" id="profWin"><span class="win-emoji">👨‍🔧</span><span class="win-text">Правильно! Счёт: <span id="profFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'profession\')">🔄 Сыграть ещё</button></div>',
                'multiply' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="multScore">0</strong></div></div><div class="mult-area"><div class="mult-example" id="multExample">3 × 4 = ?</div><div class="mult-options" id="multOptions"></div></div><div class="win-message" id="multWin"><span class="win-emoji">✖️</span><span class="win-text">Верно! Счёт: <span id="multFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'multiply\')">🔄 Сыграть ещё</button></div>',
                'clock' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="clockScore">0</strong></div></div><div class="clock-area"><div class="clock-display" id="clockDisplay">🕐 3:00</div><div class="clock-options" id="clockOptions"></div></div><div class="win-message" id="clockWin"><span class="win-emoji">🕐</span><span class="win-text">Правильно! Счёт: <span id="clockFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'clock\')">🔄 Сыграть ещё</button></div>',
                'bouquet' => '<div class="game-stats"><div class="game-stat">Цветов: <strong id="bouquetCount">0/5</strong></div></div><div class="bouquet-area"><div class="bouquet-garden" id="bouquetGarden"></div><div class="bouquet-vase" id="bouquetVase">🏺</div></div><div class="win-message" id="bouquetWin"><span class="win-emoji">💐</span><span class="win-text">Букет собран!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'bouquet\')">🔄 Новый букет</button></div>',
                'treasure' => '<div class="game-stats"><div class="game-stat">Найдено: <strong id="treasureFound">0/3</strong></div></div><div class="treasure-grid" id="treasureGrid"></div><div class="win-message" id="treasureWin"><span class="win-emoji">💎</span><span class="win-text">Все сокровища найдены!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'treasure\')">🔄 Новая игра</button></div>',
                'divide' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="divideScore">0</strong></div></div><div class="divide-area"><div class="divide-example" id="divideExample">12 ÷ 3 = ?</div><div class="divide-options" id="divideOptions"></div></div><div class="win-message" id="divideWin"><span class="win-emoji">➗</span><span class="win-text">Верно! Счёт: <span id="divideFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'divide\')">🔄 Сыграть ещё</button></div>',
                'emotion' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="emotionScore">0</strong></div></div><div class="emotion-area"><div class="emotion-emoji" id="emotionEmoji">😊</div><div class="emotion-options" id="emotionOptions"></div></div><div class="win-message" id="emotionWin"><span class="win-emoji">😊</span><span class="win-text">Правильно! Счёт: <span id="emotionFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'emotion\')">🔄 Сыграть ещё</button></div>',
                'recycle' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="recycleScore">0</strong></div></div><div class="recycle-area"><div class="recycle-item" id="recycleItem">📰</div><div class="recycle-bins"><button class="recycle-bin" onclick="recycleSort(\'paper\')">📄 Бумага</button><button class="recycle-bin" onclick="recycleSort(\'metal\')">🥫 Металл</button><button class="recycle-bin" onclick="recycleSort(\'glass\')">🍾 Стекло</button><button class="recycle-bin" onclick="recycleSort(\'organic\')">🍌 Органика</button><button class="recycle-bin" onclick="recycleSort(\'hazard\')">⚠️ Опасные</button></div></div><div class="win-message" id="recycleWin"><span class="win-emoji">♻️</span><span class="win-text">Правильно! Счёт: <span id="recycleFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'recycle\')">🔄 Сыграть ещё</button></div>',
                'butterfly' => '<div class="game-stats"><div class="game-stat">Поймано: <strong id="butterflyScore">0</strong></div></div><div class="butterfly-area" id="butterflyArea"></div><div class="win-message" id="butterflyWin"><span class="win-emoji">🦋</span><span class="win-text">Поймано: <span id="butterflyFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'butterfly\')">🔄 Новая игра</button></div>',
                'snowball' => '<div class="game-stats"><div class="game-stat">Попаданий: <strong id="snowballScore">0</strong></div></div><div class="snowball-area" id="snowballArea"></div><div class="win-message" id="snowballWin"><span class="win-emoji">❄️</span><span class="win-text">Попаданий: <span id="snowballFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'snowball\')">🔄 Новая игра</button></div>',
                'fraction' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="fractionScore">0</strong></div></div><div class="fraction-area"><div class="fraction-pizza" id="fractionPizza">🍕🍕⬜⬜</div><div class="fraction-options" id="fractionOptions"></div></div><div class="win-message" id="fractionWin"><span class="win-emoji">🍕</span><span class="win-text">Верно! Счёт: <span id="fractionFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'fraction\')">🔄 Сыграть ещё</button></div>',
                'soundmemory' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="soundScore">0</strong></div></div><div class="sound-board" id="soundBoard"></div><div class="win-message" id="soundWin"><span class="win-emoji">🔊</span><span class="win-text">Счёт: <span id="soundFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'soundmemory\')">🔄 Новая игра</button></div>',
                'robot' => '<div class="game-stats"><div class="game-stat">Деталей: <strong id="robotCount">0/6</strong></div></div><div class="robot-area"><div class="robot-parts" id="robotParts"></div><div class="robot-display" id="robotDisplay">🔧</div></div><div class="win-message" id="robotWin"><span class="win-emoji">🤖</span><span class="win-text">Робот собран!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'robot\')">🔄 Новый робот</button></div>',
                'compfrac' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="compFracScore">0</strong></div></div><div class="compfrac-area"><div class="compfrac-numbers"><span id="compFracA">1/2</span><span class="compfrac-sign" id="compFracSign">?</span><span id="compFracB">1/3</span></div><div class="compfrac-btns"><button class="compfrac-btn" onclick="checkCompFrac(\'>\')">&gt;</button><button class="compfrac-btn" onclick="checkCompFrac(\'=\')">=</button><button class="compfrac-btn" onclick="checkCompFrac(\'<\')">&lt;</button></div></div><div class="win-message" id="compFracWin"><span class="win-emoji">⚖️</span><span class="win-text">Верно! Счёт: <span id="compFracFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'compfrac\')">🔄 Сыграть ещё</button></div>',
                'pingpong' => '<div class="game-stats"><div class="game-stat">Очки: <strong id="pingScore">0</strong></div></div><div class="ping-area" id="pingArea"></div><div class="win-message" id="pingWin"><span class="win-emoji">🏓</span><span class="win-text">Очки: <span id="pingFinalScore">0</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'pingpong\')">🔄 Новая игра</button></div>',
                'harvest' => '<div class="game-stats"><div class="game-stat">Собрано: <strong id="harvestCount">0/8</strong></div></div><div class="harvest-area" id="harvestField"></div><div class="win-message" id="harvestWin"><span class="win-emoji">🌾</span><span class="win-text">Урожай собран!</span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'harvest\')">🔄 Новый урожай</button></div>',
                'quiz' => '<div class="game-stats"><div class="game-stat">Счёт: <strong id="quizScore">0/10</strong></div></div><div class="quiz-area"><div class="quiz-question" id="quizQuestion"></div><div class="quiz-options" id="quizOptions"></div></div><div class="win-message" id="quizWin"><span class="win-emoji">❓</span><span class="win-text">Викторина завершена! Счёт: <span id="quizFinalScore">0/10</span></span></div><div style="text-align:center;margin-top:12px;"><button class="btn-restart" onclick="restartGame(\'quiz\')">🔄 Новая викторина</button></div>'
            ];

            foreach ($games as $slug => $info):
                $title = $info[0];
                $desc = $info[1];
                $html = $gameHtml[$slug] ?? '<p style="text-align:center;color:#999;">Игра загружается...</p>';
            ?>
            <div class="game-container <?= $slug === 'memory' ? 'active' : '' ?>" id="game-<?= $slug ?>">
                <div class="game-header">
                    <h2><?= $title ?></h2>
                    <p><?= $desc ?></p>
                </div>
                <?= $html ?>
            </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include 'footer.php'; ?>
    <script>document.documentElement.classList.remove('fouc');</script>

    <!-- Ядро игровой зоны -->
    <script src="/inc/games/games-core.js"></script>
    <!-- Игры -->
    <script src="/inc/games/game-memory.js"></script>
    <script src="/inc/games/game-color.js"></script>
    <script src="/inc/games/game-count.js"></script>
    <script src="/inc/games/game-puzzle.js"></script>
    <script src="/inc/games/game-alphabet.js"></script>
    <script src="/inc/games/game-shapes.js"></script>
    <script src="/inc/games/game-compare.js"></script>
    <script src="/inc/games/game-tictactoe.js"></script>
    <script src="/inc/games/game-oddone.js"></script>
    <script src="/inc/games/game-pattern.js"></script>
    <script src="/inc/games/game-word.js"></script>
    <script src="/inc/games/game-animal.js"></script>
    <script src="/inc/games/game-math.js"></script>
    <script src="/inc/games/game-shadow.js"></script>
    <script src="/inc/games/game-sort.js"></script>
    <script src="/inc/games/game-hangman.js"></script>
    <script src="/inc/games/games-extra.js"></script>
    <script>document.addEventListener('DOMContentLoaded', initAllGames);</script>
</body>
</html>