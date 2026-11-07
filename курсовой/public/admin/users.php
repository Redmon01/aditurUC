<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';

const ROLES = [
    'admin'     => 'Администратор',
    'operator'  => 'Оператор',
    'secretary' => 'Секретарь',
    'applicant' => 'Абитуриент',
];

$selfId = (int)$_SESSION['user_id'];
$errors = [];
$form   = null;   // состояние формы при ошибке валидации

// ===== Обработка POST =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        flash('error', 'Сессия устарела, обновите страницу');
        redirect('users.php');
    }
    $action = (string)($_POST['_action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);

    try {
        if ($action === 'create' || $action === 'update') {
            $login    = trim((string)($_POST['login'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $role     = (string)($_POST['role'] ?? '');
            $fullName = trim((string)($_POST['full_name'] ?? ''));
            $email    = trim((string)($_POST['email'] ?? ''));
            $phone    = trim((string)($_POST['phone'] ?? ''));
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            $current = null;
            if ($action === 'update') {
                $current = db_fetch_one('SELECT * FROM users WHERE id = ? AND is_deleted = 0', [$id]);
                if (!$current) {
                    flash('error', 'Пользователь не найден');
                    redirect('users.php');
                }
                $login = $current['login'];                 // логин не меняется
                if ($id === $selfId) { $role = 'admin'; $isActive = 1; }   // нельзя лишить себя прав
            }

            if ($action === 'create' && !preg_match('/^[A-Za-z0-9_.\-]{3,50}$/', $login)) {
                $errors[] = 'Логин: 3–50 символов, латиница, цифры, «_», «.», «-»';
            }
            if (($action === 'create' || $password !== '') && mb_strlen($password) < 6) {
                $errors[] = 'Пароль должен быть не короче 6 символов';
            }
            if (!isset(ROLES[$role])) $errors[] = 'Выберите роль';
            if (mb_strlen($fullName) > 150) $errors[] = 'ФИО: не более 150 символов';
            if (mb_strlen($phone) > 20) $errors[] = 'Телефон: не более 20 символов';
            if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
                $errors[] = 'Некорректный e-mail';
            }
            if (!$errors && $action === 'create'
                && db_fetch_one('SELECT id FROM users WHERE login = ? LIMIT 1', [$login])) {
                $errors[] = 'Пользователь с логином «' . $login . '» уже существует. Укажите другой логин.';
            }
            if (!$errors && $email !== ''
                && db_fetch_one('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1', [$email, $id])) {
                $errors[] = 'Такой e-mail уже используется';
            }
            // последний активный администратор
            if (!$errors && $current && $current['role'] === 'admin' && ($role !== 'admin' || !$isActive)) {
                $others = db_fetch_one(
                    "SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND is_active = 1 AND is_deleted = 0 AND id <> ?",
                    [$id]
                );
                if ((int)$others['c'] < 1) $errors[] = 'Нельзя отключить последнего администратора';
            }

            if (!$errors) {
                $fullName = $fullName !== '' ? $fullName : null;
                $email    = $email    !== '' ? $email    : null;
                $phone    = $phone    !== '' ? $phone    : null;

                if ($action === 'create') {
                    $newId = (int)db_execute(
                        'INSERT INTO users (login, password_hash, role, full_name, email, phone) VALUES (?, ?, ?, ?, ?, ?)',
                        [$login, Auth::hash($password), $role, $fullName, $email, $phone]
                    );
                    Logger::write($selfId, 'user_create', 'users', $newId, null, ['login' => $login, 'role' => $role]);
                    flash('ok', 'Пользователь «' . $login . '» создан');
                } else {
                    db_execute(
                        'UPDATE users SET role = ?, full_name = ?, email = ?, phone = ?, is_active = ? WHERE id = ?',
                        [$role, $fullName, $email, $phone, $isActive, $id]
                    );
                    if ($password !== '') {
                        db_execute(
                            'UPDATE users SET password_hash = ?, password_changed_at = NOW(), failed_attempts = 0, locked_until = NULL WHERE id = ?',
                            [Auth::hash($password), $id]
                        );
                    }
                    Logger::write($selfId, 'user_update', 'users', $id,
                        ['role' => $current['role'], 'is_active' => (int)$current['is_active']],
                        ['role' => $role, 'is_active' => $isActive, 'password_reset' => $password !== '']
                    );
                    flash('ok', 'Данные пользователя сохранены');
                }
                redirect('users.php');
            }

            // ошибка — остаёмся на форме с введёнными данными
            $form = [
                'mode' => $action === 'create' ? 'create' : 'edit',
                'id' => $id, 'login' => $login, 'role' => $role, 'full_name' => $fullName,
                'email' => $email, 'phone' => $phone, 'is_active' => $isActive,
            ];
        } elseif ($action === 'unlock') {
            db_execute('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?', [$id]);
            Logger::write($selfId, 'user_unlock', 'users', $id);
            flash('ok', 'Учётная запись разблокирована');
            redirect('users.php');
        } elseif ($action === 'delete') {
            $target = db_fetch_one('SELECT id, login, is_deletable FROM users WHERE id = ? AND is_deleted = 0', [$id]);
            if (!$target) {
                flash('error', 'Пользователь не найден');
            } elseif ($id === $selfId || !(int)$target['is_deletable']) {
                flash('error', 'Эту учётную запись удалить нельзя');
            } else {
                db_execute('UPDATE users SET is_deleted = 1, is_active = 0 WHERE id = ?', [$id]);
                Logger::write($selfId, 'user_delete', 'users', $id, ['login' => $target['login']]);
                flash('ok', 'Пользователь «' . $target['login'] . '» удалён');
            }
            redirect('users.php');
        }
    } catch (Throwable $e) {
        error_log('[admin/users] ' . $e->getMessage());
        flash('error', 'Не удалось выполнить операцию');
        redirect('users.php');
    }
}

// ===== Форма из GET (?add=1 / ?edit=ID) =====
if ($form === null) {
    if (isset($_GET['add'])) {
        $form = ['mode' => 'create', 'id' => 0, 'login' => '', 'role' => 'operator', 'full_name' => '',
                 'email' => '', 'phone' => '', 'is_active' => 1];
    } elseif (isset($_GET['edit'])) {
        $u = db_fetch_one('SELECT * FROM users WHERE id = ? AND is_deleted = 0', [(int)$_GET['edit']]);
        if ($u) {
            $form = ['mode' => 'edit', 'id' => (int)$u['id'], 'login' => $u['login'], 'role' => $u['role'],
                     'full_name' => (string)$u['full_name'], 'email' => (string)$u['email'],
                     'phone' => (string)$u['phone'], 'is_active' => (int)$u['is_active']];
        }
    }
}

// ===== Список =====
$q       = trim((string)($_GET['q'] ?? ''));
$roleF   = (string)($_GET['role'] ?? '');
$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 15;

$where  = ['is_deleted = 0'];
$params = [];
if ($q !== '') {
    $where[] = '(login LIKE ? OR full_name LIKE ? OR email LIKE ?)';
    $like = '%' . addcslashes($q, '%_\\') . '%';
    array_push($params, $like, $like, $like);
}
if (isset(ROLES[$roleF])) {
    $where[]  = 'role = ?';
    $params[] = $roleF;
}
$whereSql = implode(' AND ', $where);
$total  = (int)db_fetch_one("SELECT COUNT(*) AS c FROM users WHERE $whereSql", $params)['c'];
$offset = ($page - 1) * $perPage;
$rows   = db_fetch(
    "SELECT id, login, role, full_name, email, phone, is_active, is_deletable, locked_until
     FROM users WHERE $whereSql ORDER BY id LIMIT $perPage OFFSET $offset",
    $params
);

admin_head('Пользователи');
?>
<?php if ($form): ?>
<?php foreach ($errors as $err): ?><div class="admin-flash admin-flash--error"><?= h($err) ?></div><?php endforeach; ?>
<form class="admin-form" method="post" action="users.php">
    <?= csrf_field() ?>
    <input type="hidden" name="_action" value="<?= $form['mode'] === 'create' ? 'create' : 'update' ?>">
    <?php if ($form['mode'] === 'edit'): ?><input type="hidden" name="id" value="<?= (int)$form['id'] ?>"><?php endif; ?>
    <label class="admin-field">Логин
        <input type="text" name="login" value="<?= h($form['login']) ?>" maxlength="50" <?= $form['mode'] === 'edit' ? 'readonly' : 'required' ?>>
    </label>
    <label class="admin-field"><?= $form['mode'] === 'edit' ? 'Новый пароль (если нужно сменить)' : 'Пароль' ?>
        <input type="password" name="password" minlength="6" autocomplete="new-password" <?= $form['mode'] === 'create' ? 'required' : '' ?>>
    </label>
    <label class="admin-field">Роль
        <select name="role" <?= ($form['mode'] === 'edit' && (int)$form['id'] === $selfId) ? 'disabled' : '' ?>>
            <?php foreach (ROLES as $key => $label): ?>
                <option value="<?= h($key) ?>" <?= $form['role'] === $key ? 'selected' : '' ?>><?= h($label) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="admin-field">ФИО
        <input type="text" name="full_name" value="<?= h($form['full_name']) ?>" maxlength="150">
    </label>
    <label class="admin-field">E-mail
        <input type="email" name="email" value="<?= h($form['email']) ?>" maxlength="100">
    </label>
    <label class="admin-field">Телефон
        <input type="text" name="phone" value="<?= h($form['phone']) ?>" maxlength="20">
    </label>
    <?php if ($form['mode'] === 'edit' && (int)$form['id'] !== $selfId): ?>
    <label class="admin-field admin-field--check">
        <input type="checkbox" name="is_active" value="1" <?= $form['is_active'] ? 'checked' : '' ?>> Учётная запись активна
    </label>
    <?php endif; ?>
    <div class="admin-actions">
        <button class="admin-button admin-button--inline" type="submit">Сохранить</button>
        <a class="admin-button admin-button--inline" href="users.php">Отмена</a>
    </div>
</form>
<?php else: ?>
<form class="admin-toolbar" method="get" action="users.php">
    <input type="search" name="q" value="<?= h($q) ?>" placeholder="Логин, ФИО или e-mail">
    <select name="role">
        <option value="">Все роли</option>
        <?php foreach (ROLES as $key => $label): ?>
            <option value="<?= h($key) ?>" <?= $roleF === $key ? 'selected' : '' ?>><?= h($label) ?></option>
        <?php endforeach; ?>
    </select>
    <button class="admin-button admin-button--inline" type="submit">Найти</button>
    <a class="admin-button admin-button--inline admin-button--primary" href="users.php?add=1">Добавить пользователя</a>
</form>

<div class="admin-table-wrap">
<table class="admin-table">
    <thead><tr><th>ID</th><th>Логин</th><th>ФИО</th><th>Роль</th><th>E-mail</th><th>Статус</th><th>Действия</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?>
        <tr><td colspan="7" class="admin-table__empty">Пользователи не найдены</td></tr>
    <?php endif; ?>
    <?php foreach ($rows as $r):
        $locked = $r['locked_until'] !== null && strtotime((string)$r['locked_until']) > time();
        ?>
        <tr>
            <td><?= (int)$r['id'] ?></td>
            <td><?= h($r['login']) ?></td>
            <td><?= h($r['full_name']) ?></td>
            <td><?= h(ROLES[$r['role']] ?? $r['role']) ?></td>
            <td><?= h($r['email']) ?></td>
            <td>
                <?php if ($locked): ?><span class="admin-badge admin-badge--warn">Заблокирован</span>
                <?php elseif (!(int)$r['is_active']): ?><span class="admin-badge admin-badge--off">Отключён</span>
                <?php else: ?><span class="admin-badge admin-badge--ok">Активен</span><?php endif; ?>
            </td>
            <td class="admin-table__actions">
                <a class="admin-button admin-button--small" href="users.php?edit=<?= (int)$r['id'] ?>">Изменить</a>
                <?php if ($locked): ?>
                <form method="post" action="users.php">
                    <?= csrf_field() ?><input type="hidden" name="_action" value="unlock"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="admin-button admin-button--small" type="submit">Разблокировать</button>
                </form>
                <?php endif; ?>
                <?php if ((int)$r['is_deletable'] && (int)$r['id'] !== $selfId): ?>
                <form method="post" action="users.php">
                    <?= csrf_field() ?><input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button class="admin-button admin-button--small" type="submit" data-confirm="Удалить пользователя «<?= h($r['login']) ?>»?">Удалить</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php admin_pager($total, $perPage, $page, array_filter(['q' => $q, 'role' => $roleF], fn($v) => $v !== '')); ?>
<?php endif; ?>
<?php admin_foot();
