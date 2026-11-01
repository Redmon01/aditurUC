<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$user = Auth::user() ?? [];

$c = db_fetch_one(
    "SELECT
        (SELECT COUNT(*) FROM rating_lists WHERE enrollment_status = 'recommended') AS recommended,
        (SELECT COUNT(*) FROM orders WHERE is_deleted = 0 AND status = 'draft') AS drafts,
        (SELECT COUNT(*) FROM orders WHERE is_deleted = 0 AND status = 'signed') AS signed,
        (SELECT COUNT(*) FROM orders WHERE is_deleted = 0 AND status = 'published') AS published"
) ?? ['recommended' => 0, 'drafts' => 0, 'signed' => 0, 'published' => 0];

$left = '<nav class="sec-menu" aria-label="Меню секретаря">'
      . '<a class="admin-button sec-btn admin-button--active" href="index.php" aria-current="page">Личный кабинет</a>'
      . '<a class="admin-button sec-btn" href="orders.php">Приказы</a>'
      . '<a class="admin-button sec-btn" href="lists.php">Списки</a>'
      . '</nav>';
$right = '<nav class="sec-menu" aria-label="Действия">'
       . '<a class="admin-button sec-btn sec-btn--big admin-button--primary" href="distribution.php">Сформировать<br>список</a>'
       . '<a class="admin-button sec-btn sec-btn--big" href="order_create.php">Создать<br>приказ</a>'
       . '</nav>';

sec_head('Личный кабинет', $left);
?>
        <dl class="sec-dl">
            <dt>ФИО</dt><dd><?= h($user['full_name'] ?: $user['login']) ?></dd>
            <dt>Логин</dt><dd><?= h($user['login'] ?? '') ?></dd>
            <dt>Роль</dt><dd>Секретарь</dd>
            <?php if (!empty($user['email'])): ?><dt>Email</dt><dd><?= h($user['email']) ?></dd><?php endif; ?>
            <?php if (!empty($user['phone'])): ?><dt>Телефон</dt><dd><?= h($user['phone']) ?></dd><?php endif; ?>
        </dl>

        <div class="sec-counters">
            <a class="sec-counter" href="distribution.php"><b><?= (int)$c['recommended'] ?></b>рекомендовано к зачислению</a>
            <a class="sec-counter" href="orders.php?status=draft"><b><?= (int)$c['drafts'] ?></b>черновиков приказов</a>
            <a class="sec-counter" href="orders.php?status=signed"><b><?= (int)$c['signed'] ?></b>подписанных приказов</a>
            <a class="sec-counter" href="orders.php?status=published"><b><?= (int)$c['published'] ?></b>опубликовано</a>
        </div>

        <p class="sec-center"><a href="../profile.php">Настройки профиля</a></p>
<?php sec_foot($right);
