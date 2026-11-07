-- ============================================================================
-- Задание 3: запрос, вычисляющий полный (итоговый конкурсный) балл заявления.
-- Балл = Σ (результат испытания × коэффициент испытания в направлении)   — «материалы по норме расхода»
--      + Σ баллов индивидуальных достижений абитуриента                  — «технологические операции»,
-- по каждому направлению, выбранному в заявлении. По одному испытанию берётся лучший результат
-- (пересдачи не задваивают балл). Удалённые записи (is_deleted) не учитываются.
-- Последний столбец сверяет расчёт с готовым рейтингом (rating_lists), если он сформирован.
-- ============================================================================
USE abiturient_db;

SELECT a.registration_number                                      AS registration_number,
       CONCAT_WS(' ', ap.last_name, ap.first_name, ap.patronymic) AS applicant_full_name,
       d.code                                                     AS direction_code,
       d.name                                                     AS direction_name,
       a.education_basis                                          AS education_basis,
       ad.priority                                                AS priority,
       ROUND(COALESCE(ex.exam_points, 0), 2)                      AS exam_points,
       ROUND(COALESCE(ac.achievement_points, 0), 2)               AS achievement_points,
       ROUND(COALESCE(ex.exam_points, 0) + COALESCE(ac.achievement_points, 0), 2) AS total_score,
       rl.total_score                                             AS rating_list_score
FROM applications a
JOIN applicants ap             ON ap.id = a.applicant_id
JOIN application_directions ad ON ad.application_id = a.id AND ad.is_deleted = 0
JOIN directions d              ON d.id = ad.direction_id
-- испытания направления: лучший результат по каждому × коэффициент
LEFT JOIN (SELECT best.applicant_id, de.direction_id,
                  SUM(best.best_score * de.coefficient) AS exam_points
           FROM (SELECT applicant_id, exam_id, MAX(score) AS best_score
                 FROM results
                 WHERE is_deleted = 0
                 GROUP BY applicant_id, exam_id) best
           JOIN direction_exams de ON de.exam_id = best.exam_id
           GROUP BY best.applicant_id, de.direction_id) ex
       ON ex.applicant_id = ap.id AND ex.direction_id = d.id
-- индивидуальные достижения абитуриента
LEFT JOIN (SELECT applicant_id, SUM(points) AS achievement_points
           FROM achievements
           WHERE is_deleted = 0
           GROUP BY applicant_id) ac
       ON ac.applicant_id = ap.id
LEFT JOIN rating_lists rl      ON rl.application_id = a.id AND rl.direction_id = d.id
WHERE a.is_deleted = 0 AND ap.is_deleted = 0
ORDER BY d.code, total_score DESC, a.registration_number;
