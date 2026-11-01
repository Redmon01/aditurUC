<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
ab_need_applicant();

$appId = (int)$applicant['id'];
$state = 'none';          // none | pending | recommended | enrolled | rejected
$candidate = null;        // направление, на которое можно подтвердить согласие
$consent = null;

if ($application) {
    $aid = (int)$application['id'];
    $best = db_fetch_one(
        "SELECT rl.direction_id, rl.enrollment_status, d.name, d.code
         FROM rating_lists rl
         JOIN application_directions ad ON ad.direction_id = rl.direction_id AND ad.application_id = ? AND ad.is_deleted = 0
         JOIN directions d ON d.id = rl.direction_id
         WHERE rl.applicant_id = ? AND rl.enrollment_status IN ('enrolled','recommended')
         ORDER BY (rl.enrollment_status = 'enrolled') DESC, ad.priority LIMIT 1",
        [$aid, $appId]
    );
    $notEnrolled = db_fetch_one(
        "SELECT 1 AS x FROM rating_lists WHERE applicant_id = ? AND enrollment_status = 'not_enrolled' LIMIT 1", [$appId]
    );

    if ($application['status'] === 'enrolled' || ($best && $best['enrollment_status'] === 'enrolled')) $state = 'enrolled';
    elseif ($application['status'] === 'rejected' || ($notEnrolled && !$best)) $state = 'rejected';
    elseif ($best) $state = 'recommended';
    else $state = 'pending';

    $candidate = $best;
    $consent = db_fetch_one(
        "SELECT id, direction_id, status FROM consents WHERE application_id = ? AND status = 'submitted' AND is_deleted = 0 LIMIT 1", [$aid]
    );

    // ===== Подтверждение согласия =====
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        try {
            if (!ab_csrf_ok()) throw new RuntimeException('Сессия устарела, обновите страницу');
            if (!$candidate) throw new RuntimeException('Подтверждать пока нечего');
            if ($consent) throw new RuntimeException('Согласие уже подтверждено');
            $did = (int)$candidate['direction_id'];
            $row = db_fetch_one('SELECT id FROM consents WHERE application_id = ? AND direction_id = ? AND is_deleted = 0', [$aid, $did]);
            if ($row) {
                db_execute("UPDATE consents SET status = 'submitted', submitted_at = NOW() WHERE id = ?", [$row['id']]);
            } else {
                db_execute("INSERT INTO consents (application_id, direction_id, status, submitted_at) VALUES (?, ?, 'submitted', NOW())", [$aid, $did]);
            }
            Logger::write((int)$user['id'], 'consent_submit', 'consents', $did);
            ab_flash('success', 'Согласие на зачисление подтверждено');
        } catch (Throwable $e) {
            ab_flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Не удалось подтвердить');
            if (!($e instanceof RuntimeException)) error_log('[applicant/results] ' . $e->getMessage());
        }
        ab_redirect('results.php');
    }
}

// Комментарии приёмной комиссии: причины отклонения документов
$comments = db_fetch(
    "SELECT type, comment FROM documents WHERE applicant_id = ? AND is_deleted = 0 AND status = 'rejected' AND comment IS NOT NULL AND comment <> ''",
    [$appId]
);

ab_head('Результаты', 'ab-results');
echo ab_back();
?>
        <a class="o ab-btn ab-req" href="requirements.php">Скачать список<br>требований</a>

        <div class="o ab-panel ab-panel--main ab-result ab-result--<?= ab_h($state) ?>">
            <div class="ab-panel__body ab-result__body">
                <?php if ($state === 'enrolled'): ?>
                    <div class="ab-mark ab-mark--ok">✔</div>
                    <div class="ab-result__text"><b>Вы приняты</b><br>Вся информация придёт на почту</div>
                <?php elseif ($state === 'recommended'): ?>
                    <div class="ab-mark ab-mark--ok">✔</div>
                    <div class="ab-result__text"><b>Вы рекомендованы к зачислению</b><br><?= ab_h($candidate['code']) ?> · <?= ab_h($candidate['name']) ?><br>Подтвердите согласие справа</div>
                <?php elseif ($state === 'rejected'): ?>
                    <div class="ab-mark ab-mark--bad">✕</div>
                    <div class="ab-result__text"><b>К сожалению, вы не прошли по конкурсу</b><br>Подробности придут на почту</div>
                <?php elseif ($state === 'pending'): ?>
                    <div class="ab-mark ab-mark--wait">…</div>
                    <div class="ab-result__text"><b>Заявление на рассмотрении</b><br>Результат появится здесь и придёт на почту</div>
                <?php else: ?>
                    <div class="ab-mark ab-mark--wait">?</div>
                    <div class="ab-result__text"><b>Заявление не подано</b><br>Выберите кафедру в разделе «Кафедры»</div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($candidate && !$consent): ?>
            <form method="post">
                <?= ab_csrf_field() ?>
                <button type="submit" class="o ab-btn ab-btn--red ab-confirm"
                        onclick="return confirm('Подтвердить согласие на зачисление? Согласие подаётся только по одному направлению.')">Подтвердить</button>
            </form>
        <?php elseif ($consent): ?>
            <div class="o ab-confirm ab-confirm--done">Согласие подтверждено ✔</div>
        <?php endif; ?>

        <div class="o ab-comment">
            <b>Комментарий от приёмной комиссии</b>
            <?php if ($comments): foreach ($comments as $c): ?>
                <p><?= ab_h(AB_DOC_TYPES[$c['type']] ?? $c['type']) ?>: <?= ab_h($c['comment']) ?></p>
            <?php endforeach; else: ?>
                <p class="ab-muted">Комментариев нет.</p>
            <?php endif; ?>
        </div>
<?php ab_foot();
