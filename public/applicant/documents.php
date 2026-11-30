<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
ab_need_applicant();

$appId = (int)$applicant['id'];
$uploadDir = dirname(__DIR__, 2) . '/uploads/documents';
const AB_ALLOWED_MIME = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];

// ===== Загрузка / удаление =====
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!ab_csrf_ok()) throw new RuntimeException('Сессия устарела, обновите страницу');
        $action = (string)($_POST['action'] ?? 'upload');

        if ($action === 'delete') {
            $doc = db_fetch_one(
                'SELECT id, status FROM documents WHERE id = ? AND applicant_id = ? AND is_deleted = 0',
                [(int)($_POST['doc_id'] ?? 0), $appId]
            );
            if (!$doc) throw new RuntimeException('Документ не найден');
            if ($doc['status'] === 'verified') throw new RuntimeException('Принятый документ удалить нельзя');
            db_execute('UPDATE documents SET is_deleted = 1 WHERE id = ?', [$doc['id']]);
            Logger::write((int)$user['id'], 'delete', 'documents', (int)$doc['id']);
            ab_flash('success', 'Документ удалён');
        } else {
            $type = (string)($_POST['type'] ?? 'other');
            if (!isset(AB_DOC_TYPES[$type])) throw new RuntimeException('Выберите тип документа');
            $f = $_FILES['file'] ?? null;
            if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Выберите файл');
            if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Ошибка загрузки файла');
            if ($f['size'] > AB_MAX_FILE_SIZE) throw new RuntimeException('Файл больше 5 МБ');

            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!isset(AB_ALLOWED_MIME[$mime])) throw new RuntimeException('Допустимы только PDF, JPG и PNG');

            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('Не удалось сохранить файл');
            }
            $stored = $appId . '_' . bin2hex(random_bytes(8)) . '.' . AB_ALLOWED_MIME[$mime];
            if (!move_uploaded_file($f['tmp_name'], $uploadDir . '/' . $stored)) throw new RuntimeException('Не удалось сохранить файл');

            $origName = mb_substr(preg_replace('/[^\p{L}\p{N}._ -]/u', '_', basename((string)$f['name'])), 0, 200);
            $id = db_execute(
                "INSERT INTO documents (applicant_id, type, file_name, file_path, file_size, mime_type, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'pending')",
                [$appId, $type, $origName, 'uploads/documents/' . $stored, (int)$f['size'], $mime]
            );
            Logger::write((int)$user['id'], 'create', 'documents', (int)$id);
            ab_flash('success', 'Документ добавлен и отправлен на проверку');
        }
    } catch (Throwable $e) {
        ab_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось выполнить действие');
        if (!($e instanceof RuntimeException)) error_log('[applicant/documents] ' . $e->getMessage());
    }
    ab_redirect('documents.php');
}

$docs = db_fetch(
    'SELECT id, type, file_name, status, comment, created_at FROM documents WHERE applicant_id = ? AND is_deleted = 0 ORDER BY id DESC',
    [$appId]
);

ab_head('Документы');
echo ab_back();
?>
        <div class="o ab-panel ab-panel--main">
            <div class="ab-panel__title">Мои документы</div>
            <div class="ab-panel__body ab-list ab-list--titled">
                <?php foreach ($docs as $d): ?>
                    <div class="ab-row ab-row--doc">
                        <div class="ab-row__name">
                            <a href="doc_download.php?id=<?= (int)$d['id'] ?>"><?= ab_h(AB_DOC_TYPES[$d['type']] ?? $d['type']) ?></a>
                            <small><?= ab_h($d['file_name']) ?></small>
                            <?php if ($d['status'] === 'rejected' && $d['comment']): ?><small class="ab-bad">Причина: <?= ab_h($d['comment']) ?></small><?php endif; ?>
                        </div>
                        <span class="ab-badge ab-badge--<?= ab_h($d['status']) ?>"><?= ab_h(AB_DOC_STATUS[$d['status']] ?? $d['status']) ?></span>
                        <?php if ($d['status'] !== 'verified'): ?>
                            <form method="post" class="ab-inline">
                                <?= ab_csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="doc_id" value="<?= (int)$d['id'] ?>">
                                <button type="submit" class="ab-x" title="Удалить" onclick="return confirm('Удалить документ?')">✕</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if (!$docs): ?><div class="ab-empty">Документов пока нет. Добавьте их справа.</div><?php endif; ?>
            </div>
        </div>

        <form method="post" enctype="multipart/form-data">
            <?= ab_csrf_field() ?>
            <input type="hidden" name="action" value="upload">
            <div class="o ab-panel ab-panel--side">
                <div class="ab-panel__body ab-upload">
                    <label>Тип документа
                        <select name="type" required>
                            <?php foreach (AB_DOC_TYPES as $k => $v): ?><option value="<?= ab_h($k) ?>"><?= ab_h($v) ?></option><?php endforeach; ?>
                        </select>
                    </label>
                    <label>Файл (PDF, JPG, PNG до 5 МБ)
                        <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                    </label>
                </div>
            </div>
            <button type="submit" class="o ab-btn ab-side-btn">Добавить</button>
        </form>
<?php ab_foot();
