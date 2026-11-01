<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

const PER_PAGE = 15;
$selfId = (int)$_SESSION['user_id'];

/** Возврат на карточку заявления или в список. */
function back_to(int $appId): never
{
    redirect($appId > 0 ? 'applications.php?id=' . $appId : 'applications.php');
}

// ===== Обработка POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appId  = (int)($_POST['app_id'] ?? 0);
    $action = (string)($_POST['_action'] ?? '');

    if (!csrf_check()) {
        flash('error', 'Сессия устарела, обновите страницу');
        back_to($appId);
    }

    try {
        $app = db_fetch_one(
            'SELECT a.*, ap.id AS ap_id FROM applications a JOIN applicants ap ON ap.id = a.applicant_id
             WHERE a.id = ? AND a.is_deleted = 0 AND ap.is_deleted = 0',
            [$appId]
        );
        if (!$app) {
            flash('error', 'Заявление не найдено');
            back_to(0);
        }

        if ($action === 'app_verify' || $action === 'app_reject') {
            $reason = trim((string)($_POST['reason'] ?? ''));
            if ($action === 'app_reject' && $reason === '') {
                flash('error', 'Укажите причину отклонения');
                back_to($appId);
            }
            $new = $action === 'app_verify' ? 'verified' : 'rejected';
            // Менять статус можно только у поданного заявления
            $n = db_execute(
                "UPDATE applications SET status = ?, verified_at = NOW(), verified_by = ? WHERE id = ? AND status = 'submitted'",
                [$new, $selfId, $appId]
            );
            if ((int)$n === 0) {
                flash('error', 'Проверить можно только поданное заявление');
            } else {
                Logger::write($selfId, $action, 'applications', $appId,
                    ['status' => 'submitted'], ['status' => $new, 'reason' => $reason !== '' ? $reason : null]);
                flash('ok', $new === 'verified' ? 'Заявление принято (проверено)' : 'Заявление отклонено');
            }
            back_to($appId);
        }

        if ($action === 'doc_verify' || $action === 'doc_reject') {
            $docId   = (int)($_POST['doc_id'] ?? 0);
            $comment = trim((string)($_POST['comment'] ?? ''));
            if ($action === 'doc_reject' && $comment === '') {
                flash('error', 'Укажите причину отклонения документа');
                back_to($appId);
            }
            if (mb_strlen($comment) > 500) {
                flash('error', 'Комментарий: не более 500 символов');
                back_to($appId);
            }
            $doc = db_fetch_one(
                'SELECT id, status, type FROM documents WHERE id = ? AND applicant_id = ? AND is_deleted = 0',
                [$docId, (int)$app['ap_id']]
            );
            if (!$doc) {
                flash('error', 'Документ не найден');
                back_to($appId);
            }
            $new = $action === 'doc_verify' ? 'verified' : 'rejected';
            db_execute(
                'UPDATE documents SET status = ?, comment = ?, verified_by = ?, verified_at = NOW() WHERE id = ?',
                [$new, $comment !== '' ? $comment : null, $selfId, $docId]
            );
            Logger::write($selfId, $action, 'documents', $docId,
                ['status' => $doc['status']], ['status' => $new, 'comment' => $comment !== '' ? $comment : null]);
            flash('ok', $new === 'verified' ? 'Документ подтверждён' : 'Документ отклонён');
            back_to($appId);
        }

        if ($action === 'applicant_update') {
            $phone   = trim((string)($_POST['phone'] ?? ''));
            $email   = trim((string)($_POST['email'] ?? ''));
            $address = trim((string)($_POST['address'] ?? ''));
            $gpa     = trim(str_replace(',', '.', (string)($_POST['gpa'] ?? '')));
            $errors  = [];
            if (mb_strlen($phone) > 20) $errors[] = 'Телефон: не более 20 символов';
            if ($phone !== '' && !preg_match('/^[0-9+()\-\s]{5,20}$/', $phone)) $errors[] = 'Телефон: допустимы цифры, +, -, скобки и пробелы';
            if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) $errors[] = 'Некорректный e-mail';
            if (mb_strlen($address) > 255) $errors[] = 'Адрес: не более 255 символов';
            if ($gpa !== '' && (!is_numeric($gpa) || (float)$gpa < 2 || (float)$gpa > 5)) $errors[] = 'Средний балл: число от 2 до 5';
            if ($errors) {
                flash('error', implode('. ', $errors));
                back_to($appId);
            }
            $before = db_fetch_one('SELECT phone, email, address, gpa FROM applicants WHERE id = ?', [(int)$app['ap_id']]);
            $after  = ['phone' => $phone ?: null, 'email' => $email ?: null, 'address' => $address ?: null, 'gpa' => $gpa !== '' ? round((float)$gpa, 2) : null];
            db_execute(
                'UPDATE applicants SET phone = ?, email = ?, address = ?, gpa = ? WHERE id = ?',
                [$after['phone'], $after['email'], $after['address'], $after['gpa'], (int)$app['ap_id']]
            );
            Logger::write($selfId, 'applicant_update', 'applicants', (int)$app['ap_id'], $before, $after);
            flash('ok', 'Данные абитуриента сохранены');
            back_to($appId);
        }

        flash('error', 'Неизвестное действие');
    } catch (Throwable $e) {
        error_log('[operator/applications] ' . $e->getMessage());
        flash('error', 'Не удалось выполнить операцию');
    }
    back_to($appId);
}

// ===== Карточка заявления =====
$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $app = db_fetch_one(
        'SELECT a.*, ap.id AS ap_id, ap.last_name, ap.first_name, ap.patronymic, ap.birth_date, ap.gender, ap.phone, ap.email,
                ap.address, ap.citizenship, ap.education_doc, ap.education_year, ap.gpa, u.full_name AS verifier
         FROM applications a
         JOIN applicants ap ON ap.id = a.applicant_id
         LEFT JOIN users u ON u.id = a.verified_by
         WHERE a.id = ? AND a.is_deleted = 0 AND ap.is_deleted = 0',
        [$id]
    );
    if (!$app) {
        flash('error', 'Заявление не найдено');
        redirect('applications.php');
    }
    $apId = (int)$app['ap_id'];

    $dirs = db_fetch(
        'SELECT ad.priority, d.code, d.name, d.faculty, d.education_form, d.education_level
         FROM application_directions ad JOIN directions d ON d.id = ad.direction_id
         WHERE ad.application_id = ? AND ad.is_deleted = 0 ORDER BY ad.priority',
        [$id]
    );
    $docs = db_fetch(
        'SELECT id, type, file_name, file_size, status, comment, verified_at FROM documents
         WHERE applicant_id = ? AND is_deleted = 0 ORDER BY id',
        [$apId]
    );
    $exams = db_fetch(
        'SELECT e.name, e.subject, e.min_score, e.max_score, r.score, r.exam_date
         FROM results r JOIN exams e ON e.id = r.exam_id
         WHERE r.applicant_id = ? AND r.is_deleted = 0 ORDER BY r.exam_date, r.id',
        [$apId]
    );
    $consents = db_fetch(
        'SELECT c.status, c.submitted_at, d.code, d.name FROM consents c JOIN directions d ON d.id = c.direction_id
         WHERE c.application_id = ? AND c.is_deleted = 0 ORDER BY c.id',
        [$id]
    );

    $fio = trim($app['last_name'] . ' ' . $app['first_name'] . ' ' . ($app['patronymic'] ?? ''));
    op_head('Заявление ' . $app['registration_number'], 'applications');
    ?>
        <p><a href="applications.php">← К списку заявлений</a></p>

        <dl class="op-dl">
            <dt>Абитуриент</dt><dd><?= h($fio) ?></dd>
            <dt>Статус</dt><dd><?= badge($app['status'], APP_STATUS) ?></dd>
            <dt>Основа обучения</dt><dd><?= h($app['education_basis']) ?></dd>
            <dt>Подано</dt><dd><?= h($app['submitted_at'] ?? '—') ?></dd>
            <?php if ($app['verified_at']): ?>
                <dt>Проверено</dt><dd><?= h($app['verified_at']) ?><?= $app['verifier'] ? ', ' . h($app['verifier']) : '' ?></dd>
            <?php endif; ?>
            <dt>Дата рождения</dt><dd><?= h($app['birth_date']) ?>, <?= h($app['gender']) ?></dd>
            <dt>Гражданство</dt><dd><?= h($app['citizenship']) ?></dd>
            <dt>Образование</dt><dd><?= h(trim(($app['education_doc'] ?? '') . ' ' . ($app['education_year'] ?? ''))) ?: '—' ?>, ср. балл: <?= $app['gpa'] !== null ? h($app['gpa']) : '—' ?></dd>
        </dl>

        <?php if ($app['status'] === 'submitted'): ?>
            <div class="op-actions">
                <form method="post" class="op-inline">
                    <?= csrf_field() ?><input type="hidden" name="app_id" value="<?= $id ?>"><input type="hidden" name="_action" value="app_verify">
                    <button class="admin-button admin-button--inline admin-button--primary" type="submit" data-confirm="Принять заявление как проверенное?">Принять заявление</button>
                </form>
                <form method="post" class="op-inline">
                    <?= csrf_field() ?><input type="hidden" name="app_id" value="<?= $id ?>"><input type="hidden" name="_action" value="app_reject">
                    <input type="text" name="reason" placeholder="Причина отклонения" maxlength="200" required>
                    <button class="admin-button admin-button--inline op-reject" type="submit" data-confirm="Отклонить заявление?">Отклонить</button>
                </form>
            </div>
        <?php endif; ?>

        <h2>Направления</h2>
        <div class="admin-table-wrap"><table class="admin-table admin-table--compact">
            <thead><tr><th>Приоритет</th><th>Код</th><th>Направление</th><th>Факультет</th><th>Форма</th></tr></thead>
            <tbody>
            <?php if (!$dirs): ?><tr><td colspan="5" class="admin-table__empty">Направления не выбраны</td></tr><?php endif; ?>
            <?php foreach ($dirs as $d): ?>
                <tr><td><?= (int)$d['priority'] ?></td><td><?= h($d['code']) ?></td><td><?= h($d['name']) ?></td>
                    <td><?= h($d['faculty']) ?></td><td><?= h($d['education_form']) ?>, <?= h($d['education_level']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <h2>Документы</h2>
        <div class="admin-table-wrap"><table class="admin-table admin-table--compact">
            <thead><tr><th>Тип</th><th>Файл</th><th>Статус</th><th>Комментарий</th><th>Проверка</th></tr></thead>
            <tbody>
            <?php if (!$docs): ?><tr><td colspan="5" class="admin-table__empty">Документы не загружены</td></tr><?php endif; ?>
            <?php foreach ($docs as $doc): ?>
                <tr>
                    <td><?= h(DOC_TYPES[$doc['type']] ?? $doc['type']) ?></td>
                    <td><?= h($doc['file_name']) ?> <span class="op-muted">(<?= h(number_format((int)$doc['file_size'] / 1024, 0, ',', ' ')) ?> КБ)</span></td>
                    <td><?= badge($doc['status'], DOC_STATUS) ?></td>
                    <td><?= h($doc['comment'] ?? '') ?></td>
                    <td>
                        <form method="post" class="op-inline">
                            <?= csrf_field() ?><input type="hidden" name="app_id" value="<?= $id ?>"><input type="hidden" name="doc_id" value="<?= (int)$doc['id'] ?>">
                            <input type="text" name="comment" placeholder="Комментарий" maxlength="500" value="">
                            <button class="admin-button admin-button--small" type="submit" name="_action" value="doc_verify">Подтвердить</button>
                            <button class="admin-button admin-button--small op-reject" type="submit" name="_action" value="doc_reject">Отклонить</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <h2>Результаты испытаний</h2>
        <div class="admin-table-wrap"><table class="admin-table admin-table--compact">
            <thead><tr><th>Испытание</th><th>Предмет</th><th class="num">Балл</th><th class="num">Мин.</th><th>Дата</th></tr></thead>
            <tbody>
            <?php if (!$exams): ?><tr><td colspan="5" class="admin-table__empty">Результатов нет</td></tr><?php endif; ?>
            <?php foreach ($exams as $e): $low = (int)$e['score'] < (int)$e['min_score']; ?>
                <tr><td><?= h($e['name']) ?></td><td><?= h($e['subject']) ?></td>
                    <td class="admin-num"><?= (int)$e['score'] ?><?= $low ? ' ⚠' : '' ?></td><td class="admin-num"><?= (int)$e['min_score'] ?></td><td><?= h($e['exam_date'] ?? '') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <h2>Согласия на зачисление</h2>
        <div class="admin-table-wrap"><table class="admin-table admin-table--compact">
            <thead><tr><th>Направление</th><th>Статус</th><th>Дата подачи</th></tr></thead>
            <tbody>
            <?php if (!$consents): ?><tr><td colspan="3" class="admin-table__empty">Согласий нет</td></tr><?php endif; ?>
            <?php foreach ($consents as $cs): ?>
                <tr><td><?= h($cs['code'] . ' ' . $cs['name']) ?></td><td><?= badge($cs['status'], CONSENT_STATUS) ?></td><td><?= h($cs['submitted_at'] ?? '—') ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>

        <h2>Контактные данные</h2>
        <form method="post" class="admin-form">
            <?= csrf_field() ?><input type="hidden" name="app_id" value="<?= $id ?>"><input type="hidden" name="_action" value="applicant_update">
            <label class="admin-field">Телефон<input type="text" name="phone" maxlength="20" value="<?= h($app['phone'] ?? '') ?>"></label>
            <label class="admin-field">E-mail<input type="email" name="email" maxlength="100" value="<?= h($app['email'] ?? '') ?>"></label>
            <label class="admin-field">Адрес<input type="text" name="address" maxlength="255" value="<?= h($app['address'] ?? '') ?>"></label>
            <label class="admin-field">Средний балл аттестата<input type="text" name="gpa" inputmode="decimal" value="<?= h($app['gpa'] ?? '') ?>"></label>
            <div class="admin-actions"><button class="admin-button admin-button--inline" type="submit">Сохранить</button></div>
        </form>
    <?php
    op_foot();
    exit;
}

// ===== Список заявлений =====
$q       = trim((string)($_GET['q'] ?? ''));
$statusF = (string)($_GET['status'] ?? '');
$basisF  = (string)($_GET['basis'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));

$where  = ['a.is_deleted = 0', 'ap.is_deleted = 0'];
$params = [];
if ($q !== '') {
    $where[] = "(a.registration_number LIKE ? OR CONCAT_WS(' ', ap.last_name, ap.first_name, ap.patronymic) LIKE ?)";
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like);
}
if (isset(APP_STATUS[$statusF])) {
    $where[]  = 'a.status = ?';
    $params[] = $statusF;
}
if (in_array($basisF, ['Бюджет', 'Контракт'], true)) {
    $where[]  = 'a.education_basis = ?';
    $params[] = $basisF;
}
$whereSql = implode(' AND ', $where);

$total  = (int)db_fetch_one("SELECT COUNT(*) AS c FROM applications a JOIN applicants ap ON ap.id = a.applicant_id WHERE $whereSql", $params)['c'];
$offset = ($page - 1) * PER_PAGE;
$rows   = db_fetch(
    "SELECT a.id, a.registration_number, a.status, a.education_basis, a.submitted_at,
            ap.last_name, ap.first_name, ap.patronymic,
            (SELECT COUNT(*) FROM application_directions ad WHERE ad.application_id = a.id AND ad.is_deleted = 0) AS dirs
     FROM applications a JOIN applicants ap ON ap.id = a.applicant_id
     WHERE $whereSql ORDER BY (a.status = 'submitted') DESC, a.id DESC
     LIMIT " . PER_PAGE . " OFFSET $offset",
    $params
);

op_head('Заявления', 'applications');
?>
        <form method="get" class="op-filter">
            <input type="search" name="q" placeholder="Номер или ФИО" value="<?= h($q) ?>">
            <select name="status" aria-label="Статус">
                <option value="">Все статусы</option>
                <?php foreach (APP_STATUS as $k => $label): ?>
                    <option value="<?= h($k) ?>"<?= $k === $statusF ? ' selected' : '' ?>><?= h($label) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="basis" aria-label="Основа обучения">
                <option value="">Любая основа</option>
                <?php foreach (['Бюджет', 'Контракт'] as $b): ?>
                    <option<?= $b === $basisF ? ' selected' : '' ?>><?= h($b) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="admin-button admin-button--inline" type="submit">Найти</button>
            <?php if ($q !== '' || $statusF !== '' || $basisF !== ''): ?><a class="admin-button admin-button--inline" href="applications.php">Сбросить</a><?php endif; ?>
        </form>

        <div class="admin-table-wrap"><table class="admin-table op-table">
            <thead><tr><th>№</th><th>Абитуриент</th><th>Основа</th><th>Статус</th><th>Подано</th><th class="num">Напр.</th><th></th></tr></thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="7" class="admin-table__empty">Заявления не найдены</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h($r['registration_number']) ?></td>
                    <td><?= h(trim($r['last_name'] . ' ' . $r['first_name'] . ' ' . ($r['patronymic'] ?? ''))) ?></td>
                    <td><?= h($r['education_basis']) ?></td>
                    <td><?= badge($r['status'], APP_STATUS) ?></td>
                    <td><?= h($r['submitted_at'] ?? '—') ?></td>
                    <td class="admin-num"><?= (int)$r['dirs'] ?></td>
                    <td><a class="admin-button admin-button--small" href="applications.php?id=<?= (int)$r['id'] ?>">Открыть</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <p class="admin-note">Найдено: <?= $total ?></p>
        <?php op_pager($total, PER_PAGE, $page, array_filter(['q' => $q, 'status' => $statusF, 'basis' => $basisF], static fn($v) => $v !== '')); ?>
<?php op_foot();
