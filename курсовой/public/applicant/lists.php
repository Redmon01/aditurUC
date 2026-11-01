<?php
declare(strict_types=1);
require_once __DIR__ . '/_layout.php';
ab_need_applicant();

$appId = (int)$applicant['id'];

// Кафедры, на которые подано заявление
$myDirs = $application ? db_fetch(
    'SELECT d.id, d.code, d.name FROM application_directions ad JOIN directions d ON d.id = ad.direction_id
     WHERE ad.application_id = ? AND ad.is_deleted = 0 AND d.is_deleted = 0 ORDER BY ad.priority',
    [(int)$application['id']]
) : [];

$selId = (int)($_GET['d'] ?? ($myDirs[0]['id'] ?? 0));
$sel = null;
foreach ($myDirs as $d) if ((int)$d['id'] === $selId) $sel = $d;

$rows = [];
$my = null;
if ($sel) {
    $rows = db_fetch(
        'SELECT rl.applicant_id, rl.rank_position, rl.total_score, rl.education_basis, a.registration_number
         FROM rating_lists rl JOIN applications a ON a.id = rl.application_id
         WHERE rl.direction_id = ? AND rl.rank_position > 0
         ORDER BY rl.education_basis, rl.rank_position LIMIT 200',
        [(int)$sel['id']]
    );
    $my = ab_rank((int)$sel['id'], $appId);
}

ab_head('Списки');
echo ab_back();
?>
        <div class="o ab-panel ab-panel--main">
            <?php if ($myDirs): ?>
                <div class="ab-tabs">
                    <?php foreach ($myDirs as $d): ?>
                        <a class="ab-tab <?= (int)$d['id'] === $selId ? 'is-active' : '' ?>" href="?d=<?= (int)$d['id'] ?>"
                           title="<?= ab_h($d['name']) ?>"><?= ab_h($d['code']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="ab-panel__body ab-list ab-list--lists">
                <?php if (!$myDirs): ?>
                    <div class="ab-empty">Вы ещё не подали заявление ни на одну кафедру.<br>Сделайте это в разделе «Кафедры».</div>
                <?php elseif (!$rows): ?>
                    <div class="ab-empty">Конкурсный список по этой кафедре пока не сформирован.</div>
                <?php else: ?>
                    <table class="ab-table">
                        <thead><tr><th>№</th><th>Номер заявления</th><th>Основа</th><th>Балл</th></tr></thead>
                        <tbody>
                        <?php foreach ($rows as $r): $me = (int)$r['applicant_id'] === $appId; ?>
                            <tr class="<?= $me ? 'is-me' : '' ?>">
                                <td><?= (int)$r['rank_position'] ?></td>
                                <td><?= ab_h($r['registration_number']) ?><?= $me ? ' (вы)' : '' ?></td>
                                <td><?= ab_h($r['education_basis']) ?></td>
                                <td><?= ab_h(rtrim(rtrim(number_format((float)$r['total_score'], 2, '.', ''), '0'), '.')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <?php if ($my): ?>
                <div class="ab-score">балл<br><b><?= ab_h(rtrim(rtrim(number_format($my['score'], 2, '.', ''), '0'), '.')) ?></b></div>
            <?php endif; ?>
            <div class="ab-place">
                <?php if ($my): ?>Ваше место <?= $my['rank'] ?>/<?= $my['total'] ?>
                <?php elseif ($sel): ?>Вас пока нет в списке<?php else: ?>Ваше место —<?php endif; ?>
            </div>
        </div>
<?php ab_foot();
