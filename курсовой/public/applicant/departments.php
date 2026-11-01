<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
ab_need_applicant();

$appId = (int)$applicant['id'];
$editable = !$application || in_array($application['status'], ['draft', 'submitted'], true);

// ===== Подать заявление / отозвать направление =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!ab_csrf_ok()) throw new RuntimeException('Сессия устарела, обновите страницу');
        $action = (string)($_POST['action'] ?? '');
        $dirId  = (int)($_POST['direction_id'] ?? 0);
        $dir = db_fetch_one('SELECT id, name FROM directions WHERE id = ? AND is_deleted = 0', [$dirId]);
        if (!$dir) throw new RuntimeException('Кафедра не найдена');
        if (!$editable) throw new RuntimeException('Заявление уже рассмотрено, изменить выбор нельзя');

        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($action === 'apply') {
                if (!$application) {
                    $basis = ($_POST['basis'] ?? '') === 'Контракт' ? 'Контракт' : 'Бюджет';
                    $next  = (int)(db_fetch_one('SELECT COALESCE(MAX(id),0)+1 AS n FROM applications')['n'] ?? 1);
                    $newId = db_execute(
                        "INSERT INTO applications (applicant_id, registration_number, status, education_basis, submitted_at)
                         VALUES (?, ?, 'submitted', ?, NOW())",
                        [$appId, sprintf('%s-%04d', date('Y'), $next), $basis]
                    );
                    $applicationId = (int)$newId;
                    Logger::write((int)$user['id'], 'create', 'applications', $applicationId);
                } else {
                    $applicationId = (int)$application['id'];
                    if ($application['status'] === 'draft') {
                        db_execute("UPDATE applications SET status = 'submitted', submitted_at = NOW() WHERE id = ?", [$applicationId]);
                    }
                }
                $cnt = (int)(db_fetch_one(
                    'SELECT COUNT(*) AS c FROM application_directions WHERE application_id = ? AND is_deleted = 0',
                    [$applicationId]
                )['c'] ?? 0);
                $exists = db_fetch_one(
                    'SELECT id, is_deleted FROM application_directions WHERE application_id = ? AND direction_id = ?',
                    [$applicationId, $dirId]
                );
                if ($exists && (int)$exists['is_deleted'] === 0) throw new RuntimeException('Вы уже подали заявление на эту кафедру');
                if ($cnt >= AB_MAX_DIRECTIONS) throw new RuntimeException('Можно выбрать не более ' . AB_MAX_DIRECTIONS . ' кафедр');
                if ($exists) {
                    db_execute('UPDATE application_directions SET is_deleted = 0, priority = ? WHERE id = ?', [$cnt + 1, $exists['id']]);
                } else {
                    db_execute(
                        'INSERT INTO application_directions (application_id, direction_id, priority) VALUES (?, ?, ?)',
                        [$applicationId, $dirId, $cnt + 1]
                    );
                }
                Logger::write((int)$user['id'], 'apply_direction', 'application_directions', $dirId);
                ab_flash('success', 'Заявление на кафедру подано');
            } elseif ($action === 'withdraw') {
                if (!$application) throw new RuntimeException('Заявление не найдено');
                db_execute(
                    'UPDATE application_directions SET is_deleted = 1 WHERE application_id = ? AND direction_id = ?',
                    [(int)$application['id'], $dirId]
                );
                // перенумеровать приоритеты
                $i = 1;
                foreach (db_fetch(
                    'SELECT id FROM application_directions WHERE application_id = ? AND is_deleted = 0 ORDER BY priority, id',
                    [(int)$application['id']]
                ) as $r) {
                    db_execute('UPDATE application_directions SET priority = ? WHERE id = ?', [$i++, $r['id']]);
                }
                Logger::write((int)$user['id'], 'withdraw_direction', 'application_directions', $dirId);
                ab_flash('success', 'Заявление на кафедру отозвано');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    } catch (Throwable $e) {
        ab_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось выполнить действие');
        if (!($e instanceof RuntimeException)) error_log('[applicant/departments] ' . $e->getMessage());
    }
    ab_redirect('departments.php' . (isset($_POST['direction_id']) ? '?d=' . (int)$_POST['direction_id'] : ''));
}

// ===== Данные =====
$directions = db_fetch('SELECT * FROM directions WHERE is_deleted = 0 ORDER BY faculty, name');
$applied = [];
if ($application) {
    foreach (db_fetch(
        'SELECT direction_id, priority FROM application_directions WHERE application_id = ? AND is_deleted = 0',
        [(int)$application['id']]
    ) as $r) $applied[(int)$r['direction_id']] = (int)$r['priority'];
}
$selId = (int)($_GET['d'] ?? 0);
$sel = null;
foreach ($directions as $d) if ((int)$d['id'] === $selId) $sel = $d;

ab_head('Кафедры');
echo ab_back();
?>
        <!-- Список кафедр -->
        <div class="o ab-panel ab-panel--main">
            <div class="ab-panel__body ab-list">
                <?php foreach ($directions as $d): $id = (int)$d['id']; ?>
                    <a class="ab-row <?= $id === $selId ? 'is-selected' : '' ?>" href="?d=<?= $id ?>">
                        <span class="ab-row__name"><?= ab_h($d['code']) ?> · <?= ab_h($d['name']) ?></span>
                        <?php if (isset($applied[$id])): ?><span class="ab-check" title="Заявление подано">✔</span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
                <?php if (!$directions): ?><div class="ab-empty">Кафедры пока не добавлены.</div><?php endif; ?>
            </div>
        </div>

        <!-- Описание выбранной кафедры -->
        <div class="o ab-panel ab-panel--side">
            <div class="ab-panel__body ab-info">
                <?php if ($sel): ?>
                    <b><?= ab_h($sel['name']) ?></b>
                    <dl>
                        <dt>Код</dt><dd><?= ab_h($sel['code']) ?></dd>
                        <dt>Факультет</dt><dd><?= ab_h($sel['faculty']) ?></dd>
                        <dt>Уровень</dt><dd><?= ab_h($sel['education_level']) ?>, <?= ab_h(mb_strtolower((string)$sel['education_form'])) ?></dd>
                        <dt>Места</dt><dd>бюджет — <?= (int)$sel['budget_places'] ?>, контракт — <?= (int)$sel['contract_places'] ?></dd>
                    </dl>
                    <?php if (isset($applied[(int)$sel['id']])): ?>
                        <p class="ab-note">Приоритет: <?= $applied[(int)$sel['id']] ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="ab-empty">Выберите кафедру из списка слева.<br>Можно подать заявление максимум на <?= AB_MAX_DIRECTIONS ?>.</div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($sel && $editable): ?>
            <form method="post" action="?d=<?= (int)$sel['id'] ?>">
                <?= ab_csrf_field() ?>
                <input type="hidden" name="direction_id" value="<?= (int)$sel['id'] ?>">
                <?php if (isset($applied[(int)$sel['id']])): ?>
                    <input type="hidden" name="action" value="withdraw">
                    <button type="submit" class="o ab-btn ab-side-btn" onclick="return confirm('Отозвать заявление на эту кафедру?')">Отозвать заявление</button>
                <?php else: ?>
                    <input type="hidden" name="action" value="apply">
                    <?php if (!$application): ?>
                        <select name="basis" class="o ab-select" aria-label="Основа обучения">
                            <option value="Бюджет">Бюджет</option>
                            <option value="Контракт">Контракт</option>
                        </select>
                    <?php endif; ?>
                    <button type="submit" class="o ab-btn ab-side-btn">Подать заявление</button>
                <?php endif; ?>
            </form>
        <?php elseif ($sel && !$editable): ?>
            <div class="o ab-side-note">Заявление уже рассмотрено — выбор кафедр закрыт.</div>
        <?php endif; ?>
<?php ab_foot();
