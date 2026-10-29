<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

const APP_STATUS     = ['draft' => 'Черновик', 'submitted' => 'Подано', 'verified' => 'Проверено', 'rejected' => 'Отклонено', 'enrolled' => 'Зачислен', 'withdrawn' => 'Отозвано'];
const DOC_STATUS     = ['pending' => 'На проверке', 'verified' => 'Проверен', 'rejected' => 'Отклонён'];
const CONSENT_STATUS = ['pending' => 'Ожидает', 'submitted' => 'Подано', 'withdrawn' => 'Отозвано'];
const USER_ROLES     = ['admin' => 'Администраторы', 'operator' => 'Операторы', 'secretary' => 'Секретари', 'applicant' => 'Абитуриенты'];

/** Группировка по столбцу: возвращает [метка => количество] в порядке $labels. */
function count_by(string $table, string $column, array $labels): array
{
    $found = [];
    foreach (db_fetch("SELECT $column AS k, COUNT(*) AS c FROM $table WHERE is_deleted = 0 GROUP BY $column") as $r) {
        $found[(string)$r['k']] = (int)$r['c'];
    }
    $out = [];
    foreach ($labels as $key => $label) $out[$label] = $found[$key] ?? 0;
    return $out;
}

function stat_block(string $title, array $data): void
{
    $total = array_sum($data);
    echo '<section class="admin-card"><h2>' . h($title) . '</h2><table class="admin-table admin-table--compact"><tbody>';
    foreach ($data as $label => $n) {
        echo '<tr><td>' . h($label) . '</td><td class="admin-num">' . $n . '</td><td class="admin-bar-cell">'
           . '<progress class="admin-bar" max="' . max(1, $total) . '" value="' . $n . '"></progress></td></tr>';
    }
    echo '<tr class="admin-table__total"><td>Всего</td><td class="admin-num">' . $total . '</td><td></td></tr></tbody></table></section>';
}

$totals = db_fetch_one(
    'SELECT (SELECT COUNT(*) FROM applicants WHERE is_deleted = 0) AS applicants,
            (SELECT COUNT(*) FROM applications WHERE is_deleted = 0) AS applications,
            (SELECT ROUND(AVG(gpa), 2) FROM applicants WHERE is_deleted = 0 AND gpa IS NOT NULL) AS avg_gpa,
            (SELECT COUNT(*) FROM users WHERE is_deleted = 0) AS users'
);

$basis = [];
foreach (db_fetch('SELECT education_basis AS k, COUNT(*) AS c FROM applications WHERE is_deleted = 0 GROUP BY education_basis') as $r) {
    $basis[(string)$r['k']] = (int)$r['c'];
}

$directions = db_fetch(
    'SELECT d.code, d.name, d.budget_places, d.contract_places,
            COUNT(DISTINCT ad.application_id) AS apps,
            COALESCE(SUM(ad.priority = 1), 0) AS first_priority
     FROM directions d
     LEFT JOIN application_directions ad ON ad.direction_id = d.id AND ad.is_deleted = 0
     WHERE d.is_deleted = 0
     GROUP BY d.id ORDER BY apps DESC, d.code'
);

$events = db_fetch(
    'SELECT l.action, l.entity, l.created_at, u.login
     FROM logs l LEFT JOIN users u ON u.id = l.user_id
     ORDER BY l.id DESC LIMIT 10'
);

admin_head('Аналитика');
?>
<div class="admin-stats">
    <div class="admin-stat"><span><?= (int)$totals['applicants'] ?></span>абитуриентов</div>
    <div class="admin-stat"><span><?= (int)$totals['applications'] ?></span>заявлений</div>
    <div class="admin-stat"><span><?= $totals['avg_gpa'] !== null ? h($totals['avg_gpa']) : '—' ?></span>средний балл аттестата</div>
    <div class="admin-stat"><span><?= (int)$totals['users'] ?></span>пользователей</div>
</div>

<div class="admin-grid">
    <?php
    stat_block('Заявления по статусам', count_by('applications', 'status', APP_STATUS));
    stat_block('Основа обучения', $basis);
    stat_block('Документы', count_by('documents', 'status', DOC_STATUS));
    stat_block('Согласия на зачисление', count_by('consents', 'status', CONSENT_STATUS));
    stat_block('Пользователи по ролям', count_by('users', 'role', USER_ROLES));
    ?>
</div>

<h2 class="admin-subtitle">Направления</h2>
<div class="admin-table-wrap">
<table class="admin-table">
    <thead><tr><th>Код</th><th>Направление</th><th>Мест (бюджет / контракт)</th><th>Заявлений</th><th>1-й приоритет</th><th>На место</th></tr></thead>
    <tbody>
    <?php if (!$directions): ?><tr><td colspan="6" class="admin-table__empty">Направлений нет</td></tr><?php endif; ?>
    <?php foreach ($directions as $d):
        $places = (int)$d['budget_places'] + (int)$d['contract_places']; ?>
        <tr>
            <td><?= h($d['code']) ?></td><td><?= h($d['name']) ?></td>
            <td><?= (int)$d['budget_places'] ?> / <?= (int)$d['contract_places'] ?></td>
            <td><?= (int)$d['apps'] ?></td><td><?= (int)$d['first_priority'] ?></td>
            <td><?= $places > 0 ? h(number_format((int)$d['apps'] / $places, 2, ',', '')) : '—' ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<h2 class="admin-subtitle">Последние события</h2>
<div class="admin-table-wrap">
<table class="admin-table admin-table--compact">
    <thead><tr><th>Время</th><th>Пользователь</th><th>Действие</th><th>Объект</th></tr></thead>
    <tbody>
    <?php if (!$events): ?><tr><td colspan="4" class="admin-table__empty">Журнал пуст</td></tr><?php endif; ?>
    <?php foreach ($events as $e): ?>
        <tr><td><?= h(date('d.m.Y H:i', strtotime((string)$e['created_at']))) ?></td><td><?= h($e['login'] ?? '—') ?></td><td><?= h($e['action']) ?></td><td><?= h($e['entity']) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php admin_foot();
