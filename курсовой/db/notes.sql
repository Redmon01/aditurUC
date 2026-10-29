-- Задание 5 КИМ БУ: таблица notes (Прил. 2). Выполнять ПОСЛЕ abiturient_db.sql.
USE abiturient_db;

CREATE TABLE IF NOT EXISTS notes (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    title      VARCHAR(150) NOT NULL,
    content    TEXT         NOT NULL,
    id_user    INT UNSIGNED NOT NULL,
    created_at DATE         NOT NULL,
    CONSTRAINT notes_ibfk_1 FOREIGN KEY (id_user) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Тестовые записи на существующих пользователях (4 = ivanov, 5 = petrova)
INSERT INTO notes (title, content, id_user, created_at) VALUES
    ('Конференция ИТ', 'Подготовить доклад',     4, '2027-03-15'),
    ('Экзамен',        'Повторить SQL',          4, '2027-03-18'),
    ('Документы',      'Сдать копию паспорта',   5, '2027-04-02'),
    ('Собеседование',  'Прийти к 10:00',         5, '2027-04-10'),
    ('Оплата',         'Проверить квитанцию',    4, '2027-04-21');
