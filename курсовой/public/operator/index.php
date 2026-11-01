<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

$user = Auth::user() ?? [];

$c = db_fetch_one(
    "SELECT
        (SELECT COUNT(*) FROM applications WHERE is_deleted = 0 AND status = 'submitted') AS to_check,
        (SELECT COUNT(*) FROM applications WHERE is_deleted = 0) AS total,
        (SELECT COUNT(*) FROM documents WHERE is_deleted = 0 AND status = 'pending') AS docs_pending,
        (SELECT COUNT(*) FROM applications WHERE is_deleted = 0 AND status = 'verified') AS verified"
) ?? ['to_check' => 0, 'total' => 0, 'docs_pending' => 0, 'verified' => 0];

op_head('Личный кабинет', 'cabinet', false);
?>
        <dl class="op-dl">
            <dt>ФИО</dt><dd><?= h($user['full_name'] ?: $user['login']) ?></dd>
            <dt>Логин</dt><dd><?= h($user['login'] ?? '') ?></dd>
            <dt>Роль</dt><dd>Оператор</dd>
            <?php if (!empty($user['email'])): ?><dt>Email</dt><dd><?= h($user['email']) ?></dd><?php endif; ?>
            <?php if (!empty($user['phone'])): ?><dt>Телефон</dt><dd><?= h($user['phone']) ?></dd><?php endif; ?>
        </dl>

        <div class="op-counters">
            <a class="op-counter" href="applications.php?status=submitted"><b><?= (int)$c['to_check'] ?></b>заявлений ждут проверки</a>
            <a class="op-counter" href="applications.php"><b><?= (int)$c['total'] ?></b>всего заявлений</a>
            <a class="op-counter" href="applications.php?status=verified"><b><?= (int)$c['verified'] ?></b>проверено</a>
            <span class="op-counter"><b><?= (int)$c['docs_pending'] ?></b>документов на проверке</span>
        </div>

        <p style="text-align:center"><a href="../profile.php">Настройки профиля</a></p>
<?php op_foot();
