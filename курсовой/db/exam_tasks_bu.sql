-- ============================================================================
-- Задания 1–3 КИМ 09.02.07-5-2027 (ДЭ БУ) в теме ИС «Абитуриент».
-- Выполнять ПОСЛЕ abiturient_db(2).sql (MariaDB 10.4+), один раз.
--
-- Соответствие предметной области КИМ → ИС «Абитуриент»:
--   спецификация изделия (материалы + операции с нормой)  → направление подготовки + вступительные
--                                                            испытания с коэффициентом (direction_exams)
--   контрагенты (Заказчики.json: поставщики/покупатели)    → контрагенты приёмной комиссии (counterparties);
--                                                            покупатели — плательщики контрактного обучения
--   полная стоимость заказа                                → итоговый конкурсный балл заявления
-- ============================================================================
USE abiturient_db;

-- ---------- Контрагенты: типы ----------
CREATE TABLE IF NOT EXISTS counterparty_types (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(30)  NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO counterparty_types (id, name) VALUES (1, 'Поставщик'), (2, 'Покупатель');

-- ---------- Контрагенты приёмной комиссии (сюда импортируется Заказчики.json как есть) ----------
-- Поставщики — организации, поставляющие товары и услуги приёмной комиссии;
-- Покупатели — организации-заказчики (плательщики) контрактного обучения.
CREATE TABLE IF NOT EXISTS counterparties (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    external_code CHAR(9)      NULL UNIQUE,      -- "id" из JSON ("000000001"): строка с ведущими нулями
    name          VARCHAR(200) NOT NULL,
    inn           VARCHAR(12)  NULL,             -- в файле бывает пустым
    address       VARCHAR(255) NULL,             -- в JSON ключ "addres"
    phone         VARCHAR(20)  NULL,
    type_id       INT UNSIGNED NOT NULL,
    CONSTRAINT fk_counterparties_type
        FOREIGN KEY (type_id) REFERENCES counterparty_types (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Кто оплачивает контрактное обучение по заявлению (необязательная ссылка, существующий код ИС не затрагивается)
ALTER TABLE applications
    ADD COLUMN IF NOT EXISTS payer_id INT UNSIGNED NULL;
ALTER TABLE applications
    ADD CONSTRAINT fk_applications_payer
        FOREIGN KEY (payer_id) REFERENCES counterparties (id) ON DELETE SET NULL;

-- ---------- Вступительные испытания направления (аналог спецификации) ----------
CREATE TABLE IF NOT EXISTS direction_exams (
    direction_id INT UNSIGNED  NOT NULL,
    exam_id      INT UNSIGNED  NOT NULL,
    coefficient  DECIMAL(4,2)  NOT NULL DEFAULT 1.00 CHECK (coefficient > 0),  -- вес испытания в конкурсном балле
    PRIMARY KEY (direction_id, exam_id),
    CONSTRAINT fk_direction_exams_direction FOREIGN KEY (direction_id) REFERENCES directions (id) ON DELETE CASCADE,
    CONSTRAINT fk_direction_exams_exam      FOREIGN KEY (exam_id)      REFERENCES exams (id)      ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ИТ-направления и физ-мат: математика, русский язык, информатика; экономика и менеджмент: математика, русский язык, обществознание
INSERT IGNORE INTO direction_exams (direction_id, exam_id, coefficient) VALUES
    (1,1,1.00),(1,2,1.00),(1,4,1.00),
    (2,1,1.00),(2,2,1.00),(2,4,1.00),
    (3,1,1.00),(3,2,1.00),(3,4,1.00),
    (4,1,1.00),(4,2,1.00),(4,4,1.00),
    (5,1,1.00),(5,2,1.00),(5,4,1.00),
    (6,1,1.00),(6,2,1.00),(6,5,1.00),
    (7,1,1.00),(7,2,1.00),(7,5,1.00),
    (8,1,1.00),(8,2,1.00),(8,4,1.00);
