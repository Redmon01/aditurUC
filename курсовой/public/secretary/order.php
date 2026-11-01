<?php
declare(strict_types=1);
// Макет secretary_rec_com: просмотр приказа (документ по шаблону) и смена его статуса.
require_once __DIR__ . '/_layout.php';

$selfId = (int)$_SESSION['user_id'];
$id     = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$order = db_fetch_one(
    'SELECT o.*, d.code, d.name AS dname, d.education_form, u.full_name AS creator
     FROM orders o JOIN directions d ON d.id = o.direction_id LEFT JOIN users u ON u.id = o.created_by
     WHERE o.id = ? AND o.is_deleted = 0',
    [$id]
);
if (!$order) {
    flash('error', 'Приказ не найден');
    redirect('orders.php');
}
$self = 'order.php?id=' . $id;

$itemIds = array_map('intval', array_column(db_fetch('SELECT application_id FROM order_items WHERE order_id = ?', [$id]), 'application_id'));

// ===== Смена статуса =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash('error', 'Сессия устарела, обновите страницу');
        redirect($self);
    }
    $action = (string)($_POST['_action'] ?? '');
    $status = (string)$order['status'];
    $dirId  = (int)$order['direction_id'];
    $basis  = (string)$order['education_basis'];
    $in     = $itemIds ? implode(',', array_fill(0, count($itemIds), '?')) : '0';

    try {
        if ($action === 'sign' && $status === 'draft') {
            db_execute("UPDATE orders SET status = 'signed' WHERE id = ? AND status = 'draft'", [$id]);
            Logger::write($selfId, 'order_sign', 'orders', $id, ['status' => 'draft'], ['status' => 'signed']);
            flash('ok', 'Приказ подписан');
        } elseif ($action === 'publish' && $status === 'signed') {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($itemIds) {
                    db_execute("UPDATE rating_lists SET enrollment_status = 'enrolled' WHERE direction_id = ? AND education_basis = ? AND application_id IN ($in)",
                        array_merge([$dirId, $basis], $itemIds));
                    db_execute("UPDATE rating_lists SET enrollment_status = 'not_enrolled' WHERE direction_id <> ? AND enrollment_status <> 'enrolled' AND application_id IN ($in)",
                        array_merge([$dirId], $itemIds));
                    db_execute("UPDATE applications SET status = 'enrolled' WHERE status = 'verified' AND id IN ($in)", $itemIds);
                }
                db_execute("UPDATE orders SET status = 'published' WHERE id = ? AND status = 'signed'", [$id]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            Logger::write($selfId, 'order_publish', 'orders', $id, ['status' => 'signed'], ['status' => 'published', 'enrolled' => count($itemIds)]);
            flash('ok', 'Приказ опубликован, абитуриенты зачислены: ' . count($itemIds));
        } elseif ($action === 'cancel' && in_array($status, ['draft', 'signed', 'published'], true)) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                if ($status === 'published' && $itemIds) {
                    db_execute("UPDATE rating_lists SET enrollment_status = 'recommended' WHERE direction_id = ? AND education_basis = ? AND enrollment_status = 'enrolled' AND application_id IN ($in)",
                        array_merge([$dirId, $basis], $itemIds));
                    db_execute("UPDATE applications SET status = 'verified' WHERE status = 'enrolled' AND id IN ($in)", $itemIds);
                }
                db_execute("UPDATE orders SET status = 'cancelled' WHERE id = ?", [$id]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            Logger::write($selfId, 'order_cancel', 'orders', $id, ['status' => $status], ['status' => 'cancelled']);
            flash('ok', $status === 'published'
                ? 'Приказ отменён, зачисление снято. Запустите распределение, чтобы обновить списки.'
                : 'Приказ отменён');
        } elseif ($action === 'delete' && $status === 'draft') {
            db_execute("DELETE FROM orders WHERE id = ? AND status = 'draft'", [$id]);
            Logger::write($selfId, 'order_delete', 'orders', $id, ['order_number' => $order['order_number']]);
            flash('ok', 'Черновик приказа удалён');
            redirect('orders.php');
        } else {
            flash('error', 'Действие недоступно для текущего статуса приказа');
        }
    } catch (Throwable $e) {
        error_log('[secretary/order] ' . $e->getMessage());
        flash('error', 'Не удалось выполнить операцию');
    }
    redirect($self);
}

// ===== Документ по шаблону =====
$tpl = null;
if (!empty($order['template_id'])) {
    $tpl = db_fetch_one("SELECT id, name, content FROM templates WHERE id = ? AND is_deleted = 0", [(int)$order['template_id']]);
}
if (!$tpl) {
    $tpl = db_fetch_one("SELECT id, name, content FROM templates WHERE type = 'order' AND is_active = 1 AND is_deleted = 0 ORDER BY id LIMIT 1");
}

$enrolled = [];
if ($itemIds) {
    $enrolled = order_applicants((int)$order['direction_id'], (string)$order['education_basis'], $itemIds);
} elseif ($order['status'] === 'published') {
    // приказы, созданные до появления состава: берём зачисленных на это направление и основу
    foreach (db_fetch(
        "SELECT rl.rank_position, rl.total_score, ap.last_name, ap.first_name, ap.patronymic
         FROM rating_lists rl JOIN applicants ap ON ap.id = rl.applicant_id
         WHERE rl.direction_id = ? AND rl.education_basis = ? AND rl.enrollment_status = 'enrolled' ORDER BY rl.rank_position",
        [(int)$order['direction_id'], (string)$order['education_basis']]
    ) as $r) {
        $enrolled[] = ['rank' => (int)$r['rank_position'], 'full_name' => fio($r), 'total_score' => score_fmt($r['total_score'])];
    }
}
$html = $tpl ? Template::render((string)$tpl['content'], [
    'order_number' => $order['order_number'], 'order_date' => date('d.m.Y', (int)strtotime((string)$order['order_date'])),
    'direction_code' => $order['code'], 'direction_name' => $order['dname'], 'education_basis' => $order['education_basis'],
    'education_form' => $order['education_form'], 'order_type' => $order['order_type'], 'enrolled' => $enrolled,
]) : '';

if (isset($_GET['raw'])) {
    while (ob_get_level() > 0) ob_end_clean();
    header('Content-Type: text/html; charset=UTF-8');
    header("Content-Security-Policy: sandbox; default-src 'none'; style-src 'unsafe-inline'; img-src data:");
    header('X-Content-Type-Options: nosniff');
    if (isset($_GET['download'])) {
        header('Content-Disposition: attachment; filename="order_' . preg_replace('/[^\w.-]/', '_', (string)$order['order_number']) . '.html"');
    }
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><title>Приказ ' . h($order['order_number']) . '</title></head>', $html, '</html>';
    exit;
}

$status = (string)$order['status'];
$btn = static function (string $action, string $label, string $extra = '', string $confirm = ''): string {
    return '<form method="post" class="sec-inline">' . csrf_field() . '<input type="hidden" name="id" value="' . (int)$_GET['id'] . '">'
         . '<input type="hidden" name="_action" value="' . h($action) . '">'
         . '<button class="admin-button sec-btn sec-btn--big ' . $extra . '" type="submit"' . ($confirm !== '' ? ' data-confirm="' . h($confirm) . '"' : '') . '>' . $label . '</button></form>';
};
$right = '';
if ($status === 'draft')  $right .= $btn('sign', 'Подписать', 'admin-button--primary', 'Подписать приказ?') . $btn('delete', 'Удалить<br>черновик', '', 'Удалить черновик приказа?');
if ($status === 'signed') $right .= $btn('publish', 'Опубликовать', 'admin-button--primary', 'Опубликовать приказ и зачислить абитуриентов?');
if (in_array($status, ['draft', 'signed', 'published'], true)) {
    $right .= $btn('cancel', 'Отменить<br>приказ', '', $status === 'published' ? 'Отменить опубликованный приказ? Зачисление будет снято.' : 'Отменить приказ?');
}
if ($html !== '') {
    $right .= '<a class="admin-button sec-btn sec-btn--big" href="?id=' . $id . '&amp;raw=1&amp;download=1">Скачать</a>'
            . '<a class="admin-button sec-btn sec-btn--big" href="?id=' . $id . '&amp;raw=1" target="_blank" rel="noopener">Печать</a>';
}

sec_head('Приказ № ' . $order['order_number'], sec_back('orders.php'));
?>
        <dl class="sec-dl">
            <dt>Тип</dt><dd><?= h($order['order_type']) ?></dd>
            <dt>Статус</dt><dd><?= badge($status, ORDER_STATUS) ?></dd>
            <dt>Дата издания</dt><dd><?= h($order['order_date']) ?></dd>
            <dt>Направление</dt><dd><?= h($order['code'] . ' ' . $order['dname']) ?></dd>
            <dt>Форма и основа</dt><dd><?= h($order['education_form']) ?>, <?= h($order['education_basis']) ?></dd>
            <dt>Абитуриентов</dt><dd><?= count($enrolled) ?></dd>
            <?php if ($order['creator']): ?><dt>Создал</dt><dd><?= h($order['creator']) ?></dd><?php endif; ?>
            <dt>Шаблон</dt><dd><?= $tpl ? h($tpl['name']) : '—' ?></dd>
        </dl>
        <?php if ($html !== ''): ?>
            <iframe class="sec-doc" sandbox srcdoc="<?= h($html) ?>" title="Приказ"></iframe>
        <?php else: ?>
            <p class="sec-muted">Шаблон приказа не найден — добавьте шаблон типа «order» в таблицу templates.</p>
        <?php endif; ?>
<?php sec_foot($right);
