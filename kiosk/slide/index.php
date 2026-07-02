<?php
/**
 * kiosk/slide/index.php — Слайд-шоу для киоска
 * 
 * При бездействии (по умолчанию 30 сек) показывает рекламные слайды
 * на весь экран. При клике в любую точку — переход в главное меню киоска.
 */

require_once __DIR__ . '/../../config/config.php';

// Получаем активные слайды
$slides = [];
try {
    $stmt = $pdo->query("SELECT id, image_url FROM kiosk_slides WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
    $slides = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('slide/index.php: ' . $e->getMessage());
}
?><!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<title>Киоск — Город Детства</title>
<link rel="stylesheet" href="/kiosk/slide/style.css">
</head>
<body class="slide-body">
    <div class="slide-container" id="slideContainer">
        <?php if (empty($slides)): ?>
            <div class="slide-empty">
                <div class="slide-empty-icon">🖼️</div>
                <div class="slide-empty-text">Слайды не добавлены</div>
                <div class="slide-empty-hint">Добавьте слайды в админ-панели → Киоск</div>
            </div>
        <?php else: ?>
            <?php foreach ($slides as $i => $slide): ?>
            <div class="slide-item <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" style="background-image: url('<?= htmlspecialchars($slide['image_url']) ?>');"></div>
            <?php endforeach; ?>
            <div class="slide-indicators" id="slideIndicators">
                <?php foreach ($slides as $i => $slide): ?>
                <span class="slide-dot <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>"></span>
                <?php endforeach; ?>
            </div>
            <div class="slide-timer" id="slideTimer">
                <div class="slide-timer-bar" id="slideTimerBar"></div>
            </div>
        <?php endif; ?>
    </div>

    <script>
    (function() {
        'use strict';

        const slides = document.querySelectorAll('.slide-item');
        const dots = document.querySelectorAll('.slide-dot');
        const timerBar = document.getElementById('slideTimerBar');
        const container = document.getElementById('slideContainer');
        
        if (!slides.length) return;

        let currentIndex = 0;
        const SLIDE_DURATION = 10000; // 10 секунд на слайд
        let timerStart = 0;
        let timerAnimId = null;
        let slideInterval = null;

        // Показываем слайд по индексу
        function showSlide(index) {
            slides.forEach((s, i) => {
                s.classList.toggle('active', i === index);
            });
            dots.forEach((d, i) => {
                d.classList.toggle('active', i === index);
            });
            currentIndex = index;
            resetTimer();
        }

        // Следующий слайд
        function nextSlide() {
            const next = (currentIndex + 1) % slides.length;
            showSlide(next);
        }

        // Сброс таймера
        function resetTimer() {
            if (timerAnimId) {
                cancelAnimationFrame(timerAnimId);
                timerAnimId = null;
            }
            if (timerBar) {
                timerBar.style.transition = 'none';
                timerBar.style.width = '0%';
                // Форсируем reflow
                void timerBar.offsetHeight;
                timerBar.style.transition = 'width ' + SLIDE_DURATION + 'ms linear';
                timerBar.style.width = '100%';
            }
            timerStart = performance.now();
        }

        // Запуск слайд-шоу
        function startSlideshow() {
            if (slideInterval) {
                clearInterval(slideInterval);
            }
            showSlide(0);
            slideInterval = setInterval(nextSlide, SLIDE_DURATION);
        }

        // Остановка слайд-шоу
        function stopSlideshow() {
            if (slideInterval) {
                clearInterval(slideInterval);
                slideInterval = null;
            }
            if (timerAnimId) {
                cancelAnimationFrame(timerAnimId);
                timerAnimId = null;
            }
        }

        // Клик в любую точку — переход в киоск
        container.addEventListener('click', function(e) {
            // Не реагируем на клик по индикаторам
            if (e.target.closest('.slide-indicators')) return;
            
            stopSlideshow();
            // Перенаправляем в главное меню киоска
            window.location.href = '/kiosk/index.php';
        });

        // Клик по индикатору — переключение слайда
        dots.forEach(dot => {
            dot.addEventListener('click', function(e) {
                e.stopPropagation();
                const index = parseInt(this.dataset.index);
                if (index !== currentIndex) {
                    showSlide(index);
                    // Перезапускаем интервал
                    if (slideInterval) {
                        clearInterval(slideInterval);
                        slideInterval = setInterval(nextSlide, SLIDE_DURATION);
                    }
                }
            });
        });

        // Запускаем
        startSlideshow();
    })();
    </script>
</body>
</html>