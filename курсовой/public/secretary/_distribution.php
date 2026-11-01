<?php
declare(strict_types=1);

/**
 * Распределение абитуриентов по направлениям и пересчёт rating_lists.
 *
 * Правила:
 *  - участвуют заявления со статусом «проверено» (verified) и «зачислен» (enrolled);
 *  - сумма баллов = сумма результатов испытаний + баллы индивидуальных достижений;
 *  - абитуриент с результатом ниже минимального проходного балла испытания не участвует;
 *  - упорядочивание: сумма баллов ↓, средний балл аттестата ↓, регистрационный номер ↑;
 *  - каждый абитуриент попадает в первое по приоритету направление, где ещё есть место на его основе
 *    (бюджетные / контрактные места берутся из directions);
 *  - уже зачисленные (enrolled) сохраняют своё направление и занимают место;
 *  - ручные отметки «не зачислен» сохраняются и пропускаются при распределении;
 *  - не прошедшие по местам остаются в «резерве» по всем выбранным направлениям.
 *
 * @return array{participants:int,recommended:int,enrolled:int,reserve:int,not_enrolled:int,excluded:int,waiting:int}
 */
function sec_run_distribution(int $userId): array
{
    $apps = db_fetch(
        "SELECT a.id, a.applicant_id, a.status, a.education_basis, a.registration_number, ap.gpa
         FROM applications a JOIN applicants ap ON ap.id = a.applicant_id
         WHERE a.is_deleted = 0 AND ap.is_deleted = 0 AND a.status IN ('verified', 'enrolled')"
    );

    $sum = static function (string $sql): array {
        $out = [];
        foreach (db_fetch($sql) as $r) $out[(int)$r['k']] = (float)$r['s'];
        return $out;
    };
    $results = $sum('SELECT applicant_id AS k, SUM(score) AS s FROM results WHERE is_deleted = 0 GROUP BY applicant_id');
    $achieve = $sum('SELECT applicant_id AS k, SUM(points) AS s FROM achievements WHERE is_deleted = 0 GROUP BY applicant_id');

    $below = [];
    foreach (db_fetch('SELECT DISTINCT r.applicant_id AS k FROM results r JOIN exams e ON e.id = r.exam_id WHERE r.is_deleted = 0 AND r.score < e.min_score') as $r) {
        $below[(int)$r['k']] = true;
    }

    $prefs = [];   // application_id => [direction_id по приоритету]
    foreach (db_fetch('SELECT application_id, direction_id FROM application_directions WHERE is_deleted = 0 ORDER BY application_id, priority') as $r) {
        $prefs[(int)$r['application_id']][] = (int)$r['direction_id'];
    }

    $places = [];  // [direction_id]['Бюджет'|'Контракт'] => осталось мест
    foreach (db_fetch('SELECT id, budget_places, contract_places FROM directions WHERE is_deleted = 0') as $d) {
        $places[(int)$d['id']] = ['Бюджет' => (int)$d['budget_places'], 'Контракт' => (int)$d['contract_places']];
    }

    $keptEnrolled = [];  // application_id => direction_id
    $manualNo     = [];  // "app:dir" => true
    foreach (db_fetch("SELECT application_id, direction_id, enrollment_status FROM rating_lists WHERE enrollment_status IN ('enrolled', 'not_enrolled')") as $r) {
        if ($r['enrollment_status'] === 'enrolled') $keptEnrolled[(int)$r['application_id']] = (int)$r['direction_id'];
        else $manualNo[$r['application_id'] . ':' . $r['direction_id']] = true;
    }

    $cands = [];
    $excluded = 0;
    foreach ($apps as $a) {
        $apId = (int)$a['applicant_id'];
        if (isset($below[$apId]) && $a['status'] !== 'enrolled') { $excluded++; continue; }
        $a['score'] = ($results[$apId] ?? 0.0) + ($achieve[$apId] ?? 0.0);
        $cands[] = $a;
    }
    usort($cands, static fn($x, $y) =>
        [$y['score'], (float)$y['gpa'], $x['registration_number']] <=> [$x['score'], (float)$x['gpa'], $y['registration_number']]);
    // сравнение выше: по убыванию score и gpa, по возрастанию номера

    $rows = [];  // строки rating_lists
    $make = static fn(array $a, int $dir, string $status): array => [
        'direction_id' => $dir, 'applicant_id' => (int)$a['applicant_id'], 'application_id' => (int)$a['id'],
        'score' => round($a['score'], 2), 'basis' => (string)$a['education_basis'], 'status' => $status, 'gpa' => (float)$a['gpa'], 'reg' => $a['registration_number'],
    ];

    // 1) зачисленные занимают места
    foreach ($cands as $a) {
        $dir = $keptEnrolled[(int)$a['id']] ?? null;
        if ($dir !== null && isset($places[$dir])) {
            $places[$dir][$a['education_basis']] = max(0, $places[$dir][$a['education_basis']] - 1);
            $rows[] = $make($a, $dir, 'enrolled');
        }
    }
    // 2) остальные — по приоритетам
    foreach ($cands as $a) {
        $appId = (int)$a['id'];
        if (isset($keptEnrolled[$appId]) && isset($places[$keptEnrolled[$appId]])) continue;
        $assigned = null;
        foreach ($prefs[$appId] ?? [] as $dir) {
            if (!isset($places[$dir]) || isset($manualNo[$appId . ':' . $dir])) continue;
            if ($places[$dir][$a['education_basis']] > 0) {
                $places[$dir][$a['education_basis']]--;
                $assigned = $dir;
                break;
            }
        }
        if ($assigned !== null) {
            $rows[] = $make($a, $assigned, 'recommended');
            continue;
        }
        foreach ($prefs[$appId] ?? [] as $dir) {
            if (!isset($places[$dir])) continue;
            $rows[] = $make($a, $dir, isset($manualNo[$appId . ':' . $dir]) ? 'not_enrolled' : 'reserve');
        }
    }

    // 3) места в списках: сначала по основе/направлению, внутри — по баллам
    usort($rows, static fn($x, $y) =>
        [$x['direction_id'], $x['basis'], $y['score'], $y['gpa'], $x['reg']] <=> [$y['direction_id'], $y['basis'], $x['score'], $x['gpa'], $y['reg']]);
    $rank = [];
    foreach ($rows as &$r) {
        $k = $r['direction_id'] . '|' . $r['basis'];
        $rank[$k] = ($rank[$k] ?? 0) + 1;
        $r['rank'] = $rank[$k];
    }
    unset($r);

    $pdo = db();
    $pdo->beginTransaction();
    try {
        db_execute('DELETE FROM rating_lists');
        foreach ($rows as $r) {
            db_execute(
                'INSERT INTO rating_lists (direction_id, applicant_id, application_id, total_score, rank_position, education_basis, enrollment_status, calculated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
                [$r['direction_id'], $r['applicant_id'], $r['application_id'], $r['score'], $r['rank'], $r['basis'], $r['status']]
            );
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    $count = static fn(string $st): int => count(array_filter($rows, static fn($r) => $r['status'] === $st));
    $waiting = (int)(db_fetch_one("SELECT COUNT(*) AS c FROM applications WHERE is_deleted = 0 AND status = 'submitted'")['c'] ?? 0);
    $summary = [
        'participants' => count($cands), 'recommended' => $count('recommended'), 'enrolled' => $count('enrolled'),
        'reserve' => $count('reserve'), 'not_enrolled' => $count('not_enrolled'), 'excluded' => $excluded, 'waiting' => $waiting,
    ];
    Logger::write($userId, 'distribution_run', 'rating_lists', null, null, $summary);
    return $summary;
}
