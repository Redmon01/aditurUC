<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

ab_head('Экскурсия по ВУЗу', 'ab-excursion');
?>
        <!-- Красная волнистая линия (прорисовывается первой) -->
        <svg class="ex-line" viewBox="0 0 160 90" preserveAspectRatio="none" aria-hidden="true">
            <path pathLength="1" d="M 20.8 47.7 C 33.6 45 46.4 50.4 65.6 47.7 S 91.2 45 107.2 47.7 S 131.2 49.5 145.6 45.45"/>
        </svg>

        <!-- Шаги: --i задаёт очередь появления -->
        <div class="ex-num  ex-num--1"  style="--i:0">1</div>
        <div class="ex-card ex-card--1" style="--i:0">Подай заявку<br>на кафедру</div>

        <div class="ex-num  ex-num--2"  style="--i:1">2</div>
        <div class="ex-card ex-card--2" style="--i:1">Зайди в документы<br>и добавь их</div>

        <div class="ex-num  ex-num--3"  style="--i:2">3</div>
        <div class="ex-card ex-card--3 ex-card--small" style="--i:2">И жди результат<br>в разделе «Результаты»</div>

        <div class="ex-num  ex-num--4"  style="--i:3">4</div>
        <div class="ex-card ex-card--4 ex-card--small" style="--i:3">Не забудь подтвердить,<br>иначе ничего не произойдёт</div>

        <a href="index.php" class="o ab-btn ab-btn--red ex-back">Вернуться</a>
<?php ab_foot();
