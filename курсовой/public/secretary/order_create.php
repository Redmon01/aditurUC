<?php
declare(strict_types=1);
// Макет secretary_com: создание приказа о зачислении.
require_once __DIR__ . '/_layout.php';

$selfId     = (int)$_SESSION['user_id'];
$directions = db_fetch('SELECT id, code, name, education_form FROM directions WHERE is_deleted = 0 ORDER BY code, id');
$dirMap     = [];
foreach ($directions as $d) $dirMap[(int)$d['id']] = $d;
$templates  = db_fetch("SELECT id, name, variables FROM templates WHERE type = 'order' AND is_active = 1 AND is_deleted = 0 ORDER BY id");
$tplMap     = [];
foreach ($templates as $t) $tplMap[(int)$t['id']] = $t;

// Следующий номер приказа вида «NNN-ГГГГ»
function next_order_number(): string
{
    $max = 100;
    foreach (db_fetch('SELECT order_number FROM orders') as $r) {
        if (preg_match('/^(\d+)-' . date('Y') . '$/', (string)$r['order_number'], $m)) $max = max($max, (int)$m[1]);
    }
    return ($max + 1) . '-' . date('Y');
}

// Значения формы (из POST или GET при перезагрузке выбора направления)
$src     = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$dirId   = (int)($src['direction'] ?? 0);
if (!isset($dirMap[$dirId])) $dirId = 0;
$basis   = in_array($src['basis'] ?? '', BASES, true) ? (string)$src['basis'] : 'Бюджет';
$tplId   = (int)($src['template'] ?? 0);
if (!isset($tplMap[$tplId])) $tplId = $templates ? (int)$templates[0]['id'] : 0;
$number  = trim((string)($src['order_number'] ?? ''));
$date    = (string)($src['order_date'] ?? date('Y-m-d'));
$checked = array_map('intval', (array)($src['applications'] ?? []));

// ===== Создание =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    if (!csrf_check()) $errors[] = 'Сессия устарела, обновите страницу';
    if ($number === '' || mb_strlen($number) > 50) $errors[] = 'Номер приказа: от 1 до 50 символов';
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dt || $dt->format('Y-m-d') !== $date) $errors[] = 'Укажите корректную дату издания';
    if (!$dirId) $errors[] = 'Выберите направление подготовки';
    if (!$tplId) $errors[] = 'Выберите шаблон приказа';
    if (!$errors && db_fetch_one('SELECT id FROM orders WHERE order_number = ?', [$number])) $errors[] = 'Приказ с таким номером уже существует';

    // Только рекомендованные на это направление и основу и ещё не включённые в действующие приказы
    $valid = [];
    if (!$errors) {
        $in = $checked ? implode(',', array_fill(0, count($checked), '?')) : '0';
        $valid = array_map('intval', array_column(db_fetch(
            "SELECT rl.application_id FROM rating_lists rl
             WHERE rl.direction_id = ? AND rl.education_basis = ? AND rl.enrollment_status = 'recommended' AND rl.application_id IN ($in)
               AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                               WHERE oi.application_id = rl.application_id AND o.is_deleted = 0 AND o.status <> 'cancelled' AND o.order_type = 'Зачисление')",
            array_merge([$dirId, $basis], $checked)
        ), 'application_id'));
        if (!$valid) $errors[] = 'Отметьте хотя бы одного рекомендованного абитуриента';
        elseif (count($valid) !== count(array_unique($checked))) $errors[] = 'Часть выбранных абитуриентов уже недоступна для приказа — список обновлён';
    }

    if (!$errors) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $orderId = (int)db_execute(
                "INSERT INTO orders (direction_id, order_number, order_date, order_type, education_basis, status, created_by, template_id)
                 VALUES (?, ?, ?, 'Зачисление', ?, 'draft', ?, ?)",
                [$dirId, $number, $date, $basis, $selfId, $tplId]
            );
            foreach ($valid as $appId) {
                db_execute('INSERT INTO order_items (order_id, application_id) VALUES (?, ?)', [$orderId, $appId]);
            }
            $pdo->commit();
            Logger::write($selfId, 'order_create', 'orders', $orderId, null, [
                'order_number' => $number, 'direction_id' => $dirId, 'basis' => $basis, 'applicants' => count($valid),
            ]);
            flash('ok', 'Приказ № ' . $number . ' создан (черновик)');
            redirect('order.php?id=' . $orderId);
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('[secretary/order_create] ' . $e->getMessage());
            $errors[] = 'Не удалось создать приказ (проверьте, что выполнен db/secretary.sql)';
        }
    }
    flash('error', implode('. ', $errors));
}
if ($number === '') $number = next_order_number();

// Доступные абитуриенты
$cands = [];
if ($dirId) {
    $cands = db_fetch(
        "SELECT rl.application_id, rl.rank_position, rl.total_score, ap.last_name, ap.first_name, ap.patronymic,
                (SELECT COUNT(*) FROM documents dc WHERE dc.applicant_id = rl.applicant_id AND dc.is_deleted = 0) AS docs,
                (SELECT COUNT(*) FROM documents dc WHERE dc.applicant_id = rl.applicant_id AND dc.is_deleted = 0 AND dc.status <> 'verified') AS docs_bad
         FROM rating_lists rl JOIN applicants ap ON ap.id = rl.applicant_id
         WHERE rl.direction_id = ? AND rl.education_basis = ? AND rl.enrollment_status = 'recommended'
           AND NOT EXISTS (SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                           WHERE oi.application_id = rl.application_id AND o.is_deleted = 0 AND o.status <> 'cancelled' AND o.order_type = 'Зачисление')
         ORDER BY rl.rank_position, rl.id",
        [$dirId, $basis]
    );
}

$left  = sec_back();
$left .= '<div class="sec-box sec-box--list"><div class="sec-box__title">Рекомендованные абитуриенты</div>';
if (!$dirId) {
    $left .= '<p class="sec-muted">Выберите направление.</p>';
} elseif (!$cands) {
    $left .= '<p class="sec-muted">Нет рекомендованных абитуриентов. Запустите распределение или все уже включены в приказы.</p>';
} else {
    $left .= '<ul class="sec-people">';
    foreach ($cands as $c) {
        $ok = (int)$c['docs'] > 0 && (int)$c['docs_bad'] === 0;
        $left .= '<li><label><input type="checkbox" form="order-form" name="applications[]" value="' . (int)$c['application_id'] . '"'
               . (in_array((int)$c['application_id'], $checked, true) ? ' checked' : '') . '> '
               . '<span class="sec-people__name">' . h(fio($c)) . '<small>' . (int)$c['rank_position'] . ' место · ' . h(score_fmt($c['total_score'])) . ' б.</small></span>'
               . '<span class="sec-mark ' . ($ok ? 'sec-mark--ok' : 'sec-mark--warn') . '" title="' . ($ok ? 'Документы проверены' : 'Документы проверены не полностью') . '">' . ($ok ? '✓' : '?') . '</span>'
               . '</label></li>';
    }
    $left .= '</ul>';
}
$left .= '</div>';
if ($cands) $left .= '<button type="button" class="admin-button sec-btn" id="pick-all">Выбрать всех рекомендованных</button>';

$right  = '<div class="sec-box"><div class="sec-box__title">Выбрать шаблон</div><ul class="sec-pick sec-pick--radio" id="tpl-list">';
foreach ($templates as $t) {
    $right .= '<li><label><input type="radio" form="order-form" name="template" value="' . (int)$t['id'] . '"'
            . ($tplId === (int)$t['id'] ? ' checked' : '') . ' data-vars="' . h(json_encode(Template::variables($t['variables']), JSON_UNESCAPED_UNICODE)) . '"> ' . h($t['name']) . '</label></li>';
}
if (!$templates) $right .= '<li class="sec-muted">Шаблонов приказа нет</li>';
$right .= '</ul></div><div class="sec-box"><div class="sec-box__title">Список для полей</div><ul class="sec-chips" id="tpl-vars"></ul></div>';

sec_head('Создать приказ', $left, true);
?>
        <form method="post" id="order-form" class="sec-form" autocomplete="off">
            <?= csrf_field() ?>
            <label class="sec-field">Номер приказа
                <input type="text" name="order_number" maxlength="50" required value="<?= h($number) ?>"></label>
            <label class="sec-field">Дата издания приказа
                <input type="date" name="order_date" required value="<?= h($date) ?>"></label>
            <label class="sec-field">Направление подготовки
                <select name="direction" id="f-direction" required>
                    <option value="">— выберите —</option>
                    <?php foreach ($directions as $d): ?>
                        <option value="<?= (int)$d['id'] ?>" data-form="<?= h($d['education_form']) ?>"<?= (int)$d['id'] === $dirId ? ' selected' : '' ?>><?= h($d['code'] . ' ' . $d['name']) ?></option>
                    <?php endforeach; ?>
                </select></label>
            <label class="sec-field">Форма обучения
                <input type="text" id="f-form" readonly value="<?= $dirId ? h($dirMap[$dirId]['education_form']) : '' ?>" placeholder="определяется направлением"></label>
            <label class="sec-field">Основа обучения
                <select name="basis" id="f-basis"><?php foreach (BASES as $b): ?><option<?= $b === $basis ? ' selected' : '' ?>><?= h($b) ?></option><?php endforeach; ?></select></label>
            <div class="sec-actions"><button class="admin-button sec-btn sec-btn--big" type="submit">Создать приказ</button></div>
        </form>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // правая колонка выводится после этого скрипта, поэтому ждём полной загрузки DOM
    var form = document.getElementById('order-form');
    var dir = document.getElementById('f-direction'), basis = document.getElementById('f-basis'), formEl = document.getElementById('f-form');
    function reload() {
        // перезагружаем страницу, сохраняя введённое, чтобы подтянуть рекомендованных
        var p = new URLSearchParams();
        ['order_number', 'order_date', 'direction', 'basis'].forEach(function (n) { if (form.elements[n]) p.set(n, form.elements[n].value); });
        var t = document.querySelector('input[name=template]:checked'); if (t) p.set('template', t.value);
        window.location.search = p.toString();
    }
    dir.addEventListener('change', reload);
    basis.addEventListener('change', reload);
    var all = document.getElementById('pick-all');
    if (all) all.addEventListener('click', function () {
        document.querySelectorAll('input[name="applications[]"]').forEach(function (c) { c.checked = true; });
    });
    function showVars() {
        var box = document.getElementById('tpl-vars'), t = document.querySelector('input[name=template]:checked'), vars = [];
        try { vars = JSON.parse(t ? t.getAttribute('data-vars') : '[]'); } catch (e) {}
        box.innerHTML = '';
        vars.forEach(function (v) { var li = document.createElement('li'); li.textContent = '{{' + v + '}}'; box.appendChild(li); });
    }
    document.querySelectorAll('input[name=template]').forEach(function (r) { r.addEventListener('change', showVars); });
    showVars();
});
</script>
<?php sec_foot($right);
