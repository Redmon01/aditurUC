<?php
declare(strict_types=1);
// Список приказов.
require_once __DIR__ . '/_layout.php';

const PER_PAGE = 15;

$statusF = (string)($_GET['status'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));

$where  = ['o.is_deleted = 0'];
$params = [];
if (isset(ORDER_STATUS[$statusF])) {
    $where[]  = 'o.status = ?';
    $params[] = $statusF;
} else {
    $statusF = '';
}
$whereSql = implode(' AND ', $where);

$total  = (int)db_fetch_one("SELECT COUNT(*) AS c FROM orders o WHERE $whereSql", $params)['c'];
$offset = ($page - 1) * PER_PAGE;
$rows   = db_fetch(
    "SELECT o.id, o.order_number, o.order_date, o.order_type, o.education_basis, o.status, d.code, d.name AS dname,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS cnt
     FROM orders o JOIN directions d ON d.id = o.direction_id
     WHERE $whereSql ORDER BY o.order_date DESC, o.id DESC LIMIT " . PER_PAGE . " OFFSET $offset",
    $params
);

$left  = sec_back();
$right = '<a class="admin-button sec-btn sec-btn--big admin-button--primary" href="order_create.php">Создать<br>приказ</a>';

sec_head('Приказы', $left);
?>
        <form method="get" class="sec-filter">
            <select name="status" aria-label="Статус приказа" onchange="this.form.submit()">
                <option value="">Все статусы</option>
                <?php foreach (ORDER_STATUS as $k => $label): ?><option value="<?= h($k) ?>"<?= $k === $statusF ? ' selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
            </select>
            <noscript><button class="admin-button admin-button--inline" type="submit">Показать</button></noscript>
        </form>

        <div class="admin-table-wrap"><table class="admin-table">
            <thead><tr><th>№ приказа</th><th>Дата</th><th>Направление</th><th>Основа</th><th>Статус</th><th class="num">Абитур.</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="7" class="admin-table__empty">Приказов нет</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['order_number']) ?></td>
                    <td><?= h($r['order_date']) ?></td>
                    <td><?= h($r['code']) ?> <span class="sec-muted"><?= h($r['dname']) ?></span></td>
                    <td><?= h($r['education_basis']) ?></td>
                    <td><?= badge($r['status'], ORDER_STATUS) ?></td>
                    <td class="admin-num"><?= (int)$r['cnt'] ?></td>
                    <td><a class="admin-button admin-button--small" href="order.php?id=<?= (int)$r['id'] ?>">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="admin-note">Всего: <?= $total ?></p>
        <?php sec_pager($total, PER_PAGE, $page, array_filter(['status' => $statusF], static fn($v) => $v !== '')); ?>
<?php sec_foot($right);
