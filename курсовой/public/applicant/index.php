<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

ab_head('Главная');
?>
        <!-- Левое меню -->
        <a class="o ab-btn ab-btn--red ab-menu ab-menu--1" href="../profile.php">Личный кабинет</a>
        <a class="o ab-btn ab-menu ab-menu--2" href="lists.php">Списки</a>
        <a class="o ab-btn ab-menu ab-menu--3" href="documents.php">Документы</a>
        <a class="o ab-btn ab-menu ab-menu--4" href="results.php">Результаты</a>

        <!-- Центральная панель -->
        <div class="o ab-panel ab-panel--main ab-panel--home">
            <div class="ab-panel__body ab-home">
                <h1>Добро пожаловать!</h1>
                <p>Здесь вы подаёте заявление, загружаете документы и следите за своим местом в конкурсных списках.</p>
                <?php if ($application): ?>
                    <p class="ab-home__status">Ваше заявление № <b><?= ab_h($application['registration_number']) ?></b>:
                       <b><?= ab_h(AB_APP_STATUS[$application['status']] ?? $application['status']) ?></b></p>
                <?php else: ?>
                    <p class="ab-home__status">Вы ещё не подали заявление. Выберите кафедру справа.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Правая колонка -->
        <a class="o ab-btn ab-btn--red ab-side ab-side--1" href="excursion.php">Экскурсия<br>по ВУЗу</a>
        <a class="o ab-btn ab-side ab-side--2" href="departments.php">Кафедры</a>

        <!-- Подсказка для новичков -->
        <svg class="ab-hint-arrow" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            <path d="M8 92 C 40 96, 78 80, 80 50 S 76 12, 70 6 M70 6 L 66 22 M70 6 L 84 14"/>
        </svg>
        <div class="o ab-hint">Вы тут впервые?<br>пройдите Экскурсию</div>
<?php ab_foot();
