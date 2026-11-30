-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1
-- Время создания: Ноя 30 2026 г., 12:11
-- Версия сервера: 10.4.32-MariaDB
-- Версия PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `abiturient_db`
--

-- --------------------------------------------------------

--
-- Структура таблицы `achievements`
--

CREATE TABLE `achievements` (
  `id` int(10) UNSIGNED NOT NULL,
  `applicant_id` int(10) UNSIGNED NOT NULL,
  `type` enum('gpa_medal','volunteer','gto','olympiad','essay','other') NOT NULL DEFAULT 'other',
  `description` varchar(500) NOT NULL,
  `points` decimal(3,1) NOT NULL DEFAULT 0.0,
  `document_ref` varchar(255) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `achievements`
--

INSERT INTO `achievements` (`id`, `applicant_id`, `type`, `description`, `points`, `document_ref`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 1, 'gpa_medal', 'Золотая медаль', 5.0, 'Медаль № 10234', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 1, 'gto', 'Знак ГТО (золото)', 2.0, '№ 55-123', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 2, 'olympiad', 'Победитель всерос. олимпиады по информатике', 10.0, 'ВОШ-2026-114', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 4, 'volunteer', 'Волонтёрство (150 часов)', 3.0, '№ 889', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, 4, 'essay', 'Итоговое сочинение «отлично»', 2.0, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, 6, 'gto', 'Знак ГТО (серебро)', 4.0, '№ 55-456', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(7, 8, 'gpa_medal', 'Золотая медаль', 5.0, 'Медаль № 10567', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `applicants`
--

CREATE TABLE `applicants` (
  `id` int(10) UNSIGNED NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `patronymic` varchar(100) DEFAULT NULL,
  `birth_date` date NOT NULL,
  `gender` enum('М','Ж') DEFAULT 'М',
  `passport_enc` varbinary(512) DEFAULT NULL,
  `passport_series` varchar(10) DEFAULT NULL,
  `passport_number` varchar(10) DEFAULT NULL,
  `snils_enc` varbinary(256) DEFAULT NULL,
  `snils` varchar(11) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `citizenship` varchar(50) DEFAULT 'РФ',
  `education_doc` varchar(100) DEFAULT NULL,
  `education_year` year(4) DEFAULT NULL,
  `gpa` decimal(4,2) DEFAULT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `applicants`
--

INSERT INTO `applicants` (`id`, `last_name`, `first_name`, `patronymic`, `birth_date`, `gender`, `passport_enc`, `passport_series`, `passport_number`, `snils_enc`, `snils`, `phone`, `email`, `address`, `citizenship`, `education_doc`, `education_year`, `gpa`, `user_id`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 'Иванов', 'Иван', 'Иванович', '2008-03-15', 'М', NULL, '4512', '345678', NULL, '12345678901', '+7 912 000-00-01', 'ivanov@example.com', 'Москва, ул. Ленина, 10-5', 'РФ', 'Аттестат', '2026', 4.80, 4, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 'Петрова', 'Анна', 'Сергеевна', '2008-07-22', 'Ж', NULL, '4513', '112233', NULL, '12345678902', '+7 912 000-00-02', 'petrova@example.com', 'Москва, пр. Мира, 25-114', 'РФ', 'Аттестат', '2026', 5.00, 5, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 'Сидоров', 'Пётр', 'Алексеевич', '2007-11-05', 'М', NULL, '4510', '998877', NULL, '12345678903', '+7 912 000-00-03', 'sidorov@example.com', 'Казань, ул. Гагарина, 3-21', 'РФ', 'Аттестат', '2025', 4.20, 6, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 'Кузнецова', 'Мария', 'Дмитриевна', '2008-01-30', 'Ж', NULL, '4514', '554433', NULL, '12345678904', '+7 912 000-00-04', 'kuznetsova@example.com', 'Москва, ул. Садовая, 7-1', 'РФ', 'Аттестат', '2026', 4.90, 7, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, 'Смирнов', 'Алексей', 'Олегович', '2008-05-12', 'М', NULL, '4515', '667788', NULL, '12345678905', '+7 912 000-00-05', 'smirnov@example.com', 'Тула, ул. Советская, 12-45', 'РФ', 'Аттестат', '2026', 3.90, 8, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, 'Васильева', 'Елена', 'Павловна', '2008-09-01', 'Ж', NULL, '4516', '332211', NULL, '12345678906', '+7 912 000-00-06', 'vasileva@example.com', 'Москва, ул. Полевая, 9-78', 'РФ', 'Аттестат', '2026', 4.60, 9, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(7, 'Орлов', 'Дмитрий', 'Максимович', '2007-12-19', 'М', NULL, '4517', '778899', NULL, '12345678907', '+7 912 000-00-07', 'orlov@example.com', 'Орёл, ул. Лесная, 1-12', 'РФ', 'Аттестат', '2025', 4.40, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(8, 'Николаева', 'София', 'Андреевна', '2008-02-14', 'Ж', NULL, '4518', '445566', NULL, '12345678908', '+7 912 000-00-08', 'nikolaeva@example.com', 'Москва, ул. Речная, 5-33', 'РФ', 'Аттестат', '2026', 4.70, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(9, '3333333333333', '3333333333333', '3333333333333', '2000-01-01', 'М', NULL, NULL, NULL, NULL, NULL, '3333333333333', '3333333333333@nn.rr', NULL, 'РФ', NULL, NULL, NULL, 10, 0, '2026-11-02 14:46:32', '2026-11-02 14:46:32');

-- --------------------------------------------------------

--
-- Структура таблицы `applications`
--

CREATE TABLE `applications` (
  `id` int(10) UNSIGNED NOT NULL,
  `applicant_id` int(10) UNSIGNED NOT NULL,
  `registration_number` varchar(20) NOT NULL,
  `status` enum('draft','submitted','verified','rejected','enrolled','withdrawn') NOT NULL DEFAULT 'draft',
  `education_basis` enum('Бюджет','Контракт') NOT NULL DEFAULT 'Бюджет',
  `submitted_at` datetime DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payer_id` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `applications`
--

INSERT INTO `applications` (`id`, `applicant_id`, `registration_number`, `status`, `education_basis`, `submitted_at`, `verified_at`, `verified_by`, `is_deleted`, `created_at`, `updated_at`, `payer_id`) VALUES
(1, 1, '2026-0001', 'verified', 'Бюджет', '2026-06-20 10:15:00', '2026-06-21 09:00:00', 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL),
(2, 2, '2026-0002', 'submitted', 'Бюджет', '2026-06-21 14:40:00', NULL, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL),
(3, 3, '2026-0003', 'submitted', 'Контракт', '2026-06-22 11:05:00', NULL, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL),
(4, 4, '2026-0004', 'verified', 'Бюджет', '2026-06-23 16:20:00', '2026-06-24 10:30:00', 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL),
(5, 5, '2026-0005', 'draft', 'Бюджет', NULL, NULL, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL),
(6, 6, '2026-0006', 'enrolled', 'Бюджет', '2026-06-24 09:00:00', '2026-06-25 12:00:00', 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL),
(7, 7, '2026-0007', 'rejected', 'Бюджет', '2026-06-25 15:45:00', '2026-06-26 09:15:00', 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL),
(8, 8, '2026-0008', 'submitted', 'Бюджет', '2026-06-26 13:10:00', NULL, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `application_directions`
--

CREATE TABLE `application_directions` (
  `id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `direction_id` int(10) UNSIGNED NOT NULL,
  `priority` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `application_directions`
--

INSERT INTO `application_directions` (`id`, `application_id`, `direction_id`, `priority`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 1, 3, 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 2, 1, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 2, 2, 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, 2, 4, 3, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, 3, 6, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(7, 4, 1, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(8, 4, 5, 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(9, 5, 3, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(10, 6, 2, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(11, 7, 8, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(12, 8, 1, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(13, 8, 3, 2, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `consents`
--

CREATE TABLE `consents` (
  `id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `direction_id` int(10) UNSIGNED NOT NULL,
  `status` enum('pending','submitted','withdrawn') NOT NULL DEFAULT 'pending',
  `submitted_at` datetime DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `consents`
--

INSERT INTO `consents` (`id`, `application_id`, `direction_id`, `status`, `submitted_at`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'submitted', '2026-07-10 12:00:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 2, 1, 'submitted', '2026-07-10 13:30:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 4, 1, 'submitted', '2026-07-11 09:20:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 6, 2, 'submitted', '2026-07-12 15:00:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, 3, 6, 'submitted', '2026-07-12 16:40:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, 8, 1, 'pending', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `counterparties`
--

CREATE TABLE `counterparties` (
  `id` int(10) UNSIGNED NOT NULL,
  `external_code` char(9) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `inn` varchar(12) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `type_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `counterparties`
--

INSERT INTO `counterparties` (`id`, `external_code`, `name`, `inn`, `address`, `phone`, `type_id`) VALUES
(1, '000000001', 'ООО \"Поставка\"', NULL, 'г.Пятигорск', '+79198634592', 1),
(2, '000000002', 'ООО \"Кинотеатр Квант\"', '26320045123', 'г. Железноводск, ул. Мира, 123', '+79884581555', 2),
(3, '000000008', 'ООО \"Новый JDTO\"', '26320045111', 'г. Железноводсу', '+79884581555', 2),
(4, '000000003', 'ООО \"Ромашка\"', '4140784214', 'г. Омск, ул. Строителей, 294', '+79882584546', 1),
(5, '000000009', 'ООО \"Ипподром\"', '5874045632', 'г. Уфа, ул. Набережная,  37', '+79627486389', 1),
(6, '000000010', 'ООО \"Ассоль\"', '2629011278', 'г. Калуга, ул. Пушкина, 94', '+79184572398', 2);

-- --------------------------------------------------------

--
-- Структура таблицы `counterparty_types`
--

CREATE TABLE `counterparty_types` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `counterparty_types`
--

INSERT INTO `counterparty_types` (`id`, `name`) VALUES
(2, 'Покупатель'),
(1, 'Поставщик');

-- --------------------------------------------------------

--
-- Структура таблицы `directions`
--

CREATE TABLE `directions` (
  `id` int(10) UNSIGNED NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(255) NOT NULL,
  `faculty` varchar(100) NOT NULL,
  `budget_places` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `contract_places` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `education_form` enum('Очная','Заочная','Очно-заочная') NOT NULL DEFAULT 'Очная',
  `education_level` enum('Бакалавриат','Специалитет','Магистратура','Аспирантура') NOT NULL DEFAULT 'Бакалавриат',
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `directions`
--

INSERT INTO `directions` (`id`, `code`, `name`, `faculty`, `budget_places`, `contract_places`, `education_form`, `education_level`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, '09.03.01', 'Информатика и вычислительная техника', 'Институт ИТ', 25, 10, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, '09.03.02', 'Информационные системы и технологии', 'Институт ИТ', 20, 15, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, '09.03.03', 'Прикладная информатика', 'Институт ИТ', 30, 10, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, '09.03.04', 'Программная инженерия', 'Институт ИТ', 25, 5, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, '10.03.01', 'Информационная безопасность', 'Институт кибербезопасности', 20, 10, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, '38.03.01', 'Экономика', 'Экономический факультет', 40, 20, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(7, '38.03.02', 'Менеджмент', 'Экономический факультет', 35, 15, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(8, '01.03.02', 'Прикладная математика и информатика', 'Физ-мат факультет', 30, 10, 'Очная', 'Бакалавриат', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `direction_exams`
--

CREATE TABLE `direction_exams` (
  `direction_id` int(10) UNSIGNED NOT NULL,
  `exam_id` int(10) UNSIGNED NOT NULL,
  `coefficient` decimal(4,2) NOT NULL DEFAULT 1.00 CHECK (`coefficient` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `direction_exams`
--

INSERT INTO `direction_exams` (`direction_id`, `exam_id`, `coefficient`) VALUES
(1, 1, 1.00),
(1, 2, 1.00),
(1, 4, 1.00),
(2, 1, 1.00),
(2, 2, 1.00),
(2, 4, 1.00),
(3, 1, 1.00),
(3, 2, 1.00),
(3, 4, 1.00),
(4, 1, 1.00),
(4, 2, 1.00),
(4, 4, 1.00),
(5, 1, 1.00),
(5, 2, 1.00),
(5, 4, 1.00),
(6, 1, 1.00),
(6, 2, 1.00),
(6, 5, 1.00),
(7, 1, 1.00),
(7, 2, 1.00),
(7, 5, 1.00),
(8, 1, 1.00),
(8, 2, 1.00),
(8, 4, 1.00);

-- --------------------------------------------------------

--
-- Структура таблицы `documents`
--

CREATE TABLE `documents` (
  `id` int(10) UNSIGNED NOT NULL,
  `applicant_id` int(10) UNSIGNED NOT NULL,
  `type` enum('passport','snils','attestat','diploma','medical','photo','other') NOT NULL DEFAULT 'other',
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` bigint(20) UNSIGNED DEFAULT 0,
  `mime_type` varchar(50) DEFAULT NULL,
  `status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `comment` text DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `documents`
--

INSERT INTO `documents` (`id`, `applicant_id`, `type`, `file_name`, `file_path`, `file_size`, `mime_type`, `status`, `comment`, `verified_by`, `verified_at`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 1, 'passport', 'passport_iv.pdf', 'uploads/documents/passport_iv.pdf', 245120, 'application/pdf', 'verified', NULL, 2, '2026-06-21 09:05:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 1, 'snils', 'snils_iv.pdf', 'uploads/documents/snils_iv.pdf', 118400, 'application/pdf', 'verified', NULL, 2, '2026-06-21 09:06:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 1, 'attestat', 'attestat_iv.pdf', 'uploads/documents/attestat_iv.pdf', 512300, 'application/pdf', 'verified', NULL, 2, '2026-06-21 09:08:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 1, 'photo', 'photo_iv.jpg', 'uploads/documents/photo_iv.jpg', 88120, 'image/jpeg', 'pending', NULL, NULL, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, 2, 'passport', 'passport_pa.pdf', 'uploads/documents/passport_pa.pdf', 240110, 'application/pdf', 'verified', NULL, 2, '2026-06-22 10:00:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, 2, 'attestat', 'attestat_pa.pdf', 'uploads/documents/attestat_pa.pdf', 498700, 'application/pdf', 'verified', NULL, 2, '2026-06-22 10:05:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(7, 3, 'passport', 'passport_sp.pdf', 'uploads/documents/passport_sp.pdf', 251900, 'application/pdf', 'verified', NULL, 2, '2026-06-23 09:30:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(8, 3, 'attestat', 'attestat_sp.pdf', 'uploads/documents/attestat_sp.pdf', 470200, 'application/pdf', 'rejected', 'Нечитаемый скан', 2, '2026-06-23 09:35:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(9, 4, 'passport', 'passport_km.pdf', 'uploads/documents/passport_km.pdf', 246800, 'application/pdf', 'verified', NULL, 2, '2026-06-24 10:35:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(10, 4, 'attestat', 'attestat_km.pdf', 'uploads/documents/attestat_km.pdf', 505400, 'application/pdf', 'verified', NULL, 2, '2026-06-24 10:38:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(11, 5, 'passport', 'passport_sa.pdf', 'uploads/documents/passport_sa.pdf', 238700, 'application/pdf', 'pending', NULL, NULL, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(12, 6, 'passport', 'passport_ve.pdf', 'uploads/documents/passport_ve.pdf', 244300, 'application/pdf', 'verified', NULL, 2, '2026-06-25 12:05:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(13, 6, 'attestat', 'attestat_ve.pdf', 'uploads/documents/attestat_ve.pdf', 495100, 'application/pdf', 'verified', NULL, 2, '2026-06-25 12:08:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(14, 8, 'passport', 'passport_ns.pdf', 'uploads/documents/passport_ns.pdf', 242600, 'application/pdf', 'verified', NULL, 2, '2026-06-27 10:00:00', 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(15, 8, 'attestat', 'attestat_ns.pdf', 'uploads/documents/attestat_ns.pdf', 501800, 'application/pdf', 'pending', NULL, NULL, NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `exams`
--

CREATE TABLE `exams` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('ЕГЭ','Внутренний','ДВИ','Олимпиада') NOT NULL DEFAULT 'ЕГЭ',
  `subject` varchar(100) DEFAULT NULL,
  `max_score` int(10) UNSIGNED NOT NULL DEFAULT 100,
  `min_score` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `exams`
--

INSERT INTO `exams` (`id`, `name`, `type`, `subject`, `max_score`, `min_score`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 'Математика (профиль)', 'ЕГЭ', 'Математика', 100, 39, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 'Русский язык', 'ЕГЭ', 'Русский язык', 100, 40, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 'Физика', 'ЕГЭ', 'Физика', 100, 39, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 'Информатика и ИКТ', 'ЕГЭ', 'Информатика', 100, 44, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, 'Обществознание', 'ЕГЭ', 'Обществознание', 100, 45, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, 'Математика (внутренний)', 'Внутренний', 'Математика', 100, 40, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(7, 'Физика (внутренний)', 'Внутренний', 'Физика', 100, 40, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `logs`
--

CREATE TABLE `logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `action` varchar(50) NOT NULL,
  `entity` varchar(50) NOT NULL,
  `entity_id` int(10) UNSIGNED DEFAULT NULL,
  `data_before` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_before`)),
  `data_after` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data_after`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `logs`
--

INSERT INTO `logs` (`id`, `user_id`, `action`, `entity`, `entity_id`, `data_before`, `data_after`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'login_success', 'users', 1, NULL, '{\"ip\":\"127.0.0.1\"}', '127.0.0.1', 'Mozilla/5.0', '2026-10-16 16:43:01'),
(2, 2, 'create', 'applicants', 1, NULL, '{\"last_name\":\"Иванов\"}', '127.0.0.1', 'Mozilla/5.0', '2026-10-16 16:43:01'),
(3, 2, 'update', 'applications', 1, '{\"status\":\"submitted\"}', '{\"status\":\"verified\"}', '127.0.0.1', 'Mozilla/5.0', '2026-10-16 16:43:01'),
(4, 2, 'update', 'documents', 8, '{\"status\":\"pending\"}', '{\"status\":\"rejected\"}', '127.0.0.1', 'Mozilla/5.0', '2026-10-16 16:43:01'),
(5, 3, 'create', 'orders', 1, NULL, '{\"order_number\":\"101-2026\"}', '127.0.0.1', 'Mozilla/5.0', '2026-10-16 16:43:01'),
(6, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:158.0) Gecko/20100101 Firefox/158.0', '2026-10-16 16:52:48'),
(7, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:158.0) Gecko/20100101 Firefox/158.0', '2026-10-16 16:53:21'),
(8, 2, 'login_success', 'users', 2, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:158.0) Gecko/20100101 Firefox/158.0', '2026-10-16 16:53:48'),
(9, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 12:43:43'),
(10, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 12:57:25'),
(11, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:22:18'),
(12, 2, 'login_failed', 'users', 2, '{\"login\":\"operator1\",\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:23:19'),
(13, 2, 'login_failed', 'users', 2, '{\"login\":\"operator1\",\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:23:50'),
(14, 1, 'login_failed', 'users', 1, '{\"login\":\"admin\",\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:24:58'),
(15, 1, 'login_failed', 'users', 1, '{\"login\":\"admin\",\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:25:37'),
(16, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:26:00'),
(17, 1, 'user_update', 'users', 2, '{\"role\":\"operator\",\"is_active\":1}', '{\"role\":\"operator\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:26:16'),
(18, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:26:22'),
(19, 2, 'login_success', 'users', 2, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:26:43'),
(20, 2, 'logout', 'users', 2, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-10-29 16:27:19'),
(21, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:14:42'),
(22, 1, 'user_update', 'users', 3, '{\"role\":\"secretary\",\"is_active\":1}', '{\"role\":\"secretary\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:14:59'),
(23, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:15:01'),
(24, 3, 'login_success', 'users', 3, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:15:09'),
(25, 3, 'distribution_run', 'rating_lists', NULL, NULL, '{\"participants\":3,\"recommended\":2,\"enrolled\":1,\"reserve\":0,\"not_enrolled\":0,\"excluded\":0,\"waiting\":3}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:16:25'),
(26, 3, 'logout', 'users', 3, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:16:55'),
(27, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:18:38'),
(28, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:18:47'),
(29, 3, 'login_success', 'users', 3, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:18:56'),
(30, 3, 'logout', 'users', 3, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:19:18'),
(31, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:50:16'),
(32, 1, 'user_update', 'users', 8, '{\"role\":\"applicant\",\"is_active\":1}', '{\"role\":\"applicant\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:50:30'),
(33, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:50:34'),
(34, 8, 'login_success', 'users', 8, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:50:42'),
(35, 1, 'login_failed', 'users', 1, '{\"login\":\"admin\",\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:52:28'),
(36, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:57:40'),
(37, 1, 'user_update', 'users', 8, '{\"role\":\"applicant\",\"is_active\":1}', '{\"role\":\"applicant\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:57:50'),
(38, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:57:54'),
(39, 8, 'login_success', 'users', 8, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-01 13:58:03'),
(40, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:30:50'),
(41, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:41:37'),
(42, 10, 'register', 'users', 10, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:46:32'),
(43, 10, 'create', 'applicants', 9, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:46:32'),
(44, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:49:58'),
(45, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:51:10'),
(46, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:54:02'),
(47, 1, 'user_update', 'users', 5, '{\"role\":\"applicant\",\"is_active\":1}', '{\"role\":\"applicant\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:54:26'),
(48, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:54:29'),
(49, 5, 'login_success', 'users', 5, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:54:41'),
(50, 5, 'logout', 'users', 5, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-02 14:54:43'),
(51, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-06 23:29:05'),
(52, 1, 'user_update', 'users', 9, '{\"role\":\"applicant\",\"is_active\":1}', '{\"role\":\"applicant\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-06 23:30:02'),
(53, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-06 23:30:05'),
(54, 9, 'login_success', 'users', 9, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-06 23:30:18'),
(55, 9, 'logout', 'users', 9, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-06 23:30:54'),
(56, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:36:55'),
(57, 1, 'user_update', 'users', 9, '{\"role\":\"applicant\",\"is_active\":1}', '{\"role\":\"applicant\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:37:20'),
(58, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:37:23'),
(59, 9, 'login_success', 'users', 9, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:37:37'),
(60, 9, 'logout', 'users', 9, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:37:40'),
(61, 9, 'login_failed', 'users', 9, '{\"login\":\"vasileva\",\"reason\":\"wrong_password\",\"attempt\":1,\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:37:52'),
(62, 9, 'login_failed', 'users', 9, '{\"login\":\"vasileva\",\"reason\":\"wrong_password\",\"attempt\":2,\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:37:57'),
(63, 9, 'account_blocked', 'users', 9, '{\"login\":\"vasileva\",\"reason\":\"wrong_password\",\"attempt\":3,\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:38:00'),
(64, 1, 'login_failed', 'users', 1, '{\"login\":\"admin\",\"reason\":\"wrong_role\",\"attempt\":1,\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:39:53'),
(65, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:159.0) Gecko/20100101 Firefox/159.0', '2026-11-07 11:40:19'),
(66, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-30 17:51:09'),
(67, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-30 17:51:29'),
(68, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-30 18:09:53'),
(69, 1, 'login_failed', 'users', 1, '{\"login\":\"admin\",\"reason\":\"wrong_password\",\"attempt\":1,\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-30 18:10:31'),
(70, 1, 'login_success', 'users', 1, '{\"ip\":\"::1\"}', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-30 18:10:39'),
(71, 1, 'user_update', 'users', 1, '{\"role\":\"admin\",\"is_active\":1}', '{\"role\":\"admin\",\"is_active\":1,\"password_reset\":true}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-30 18:11:02'),
(72, 1, 'logout', 'users', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:161.0) Gecko/20100101 Firefox/161.0', '2026-11-30 18:11:07');

-- --------------------------------------------------------

--
-- Структура таблицы `notes`
--

CREATE TABLE `notes` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(150) NOT NULL,
  `content` text NOT NULL,
  `id_user` int(10) UNSIGNED NOT NULL,
  `created_at` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `notes`
--

INSERT INTO `notes` (`id`, `title`, `content`, `id_user`, `created_at`) VALUES
(1, 'Конференция ИТ', 'Подготовить доклад', 4, '2027-03-15'),
(2, 'Экзамен', 'Повторить SQL', 4, '2027-03-18'),
(3, 'Документы', 'Сдать копию паспорта', 5, '2027-04-02'),
(4, 'Собеседование', 'Прийти к 10:00', 5, '2027-04-10'),
(5, 'Оплата', 'Проверить квитанцию', 4, '2027-04-21');

-- --------------------------------------------------------

--
-- Структура таблицы `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `direction_id` int(10) UNSIGNED NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `order_date` date NOT NULL,
  `order_type` enum('Зачисление','Отчисление') NOT NULL DEFAULT 'Зачисление',
  `education_basis` enum('Бюджет','Контракт') NOT NULL DEFAULT 'Бюджет',
  `file_path` varchar(500) DEFAULT NULL,
  `template_id` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('draft','signed','published','cancelled') NOT NULL DEFAULT 'draft',
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `orders`
--

INSERT INTO `orders` (`id`, `direction_id`, `order_number`, `order_date`, `order_type`, `education_basis`, `file_path`, `template_id`, `status`, `created_by`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 2, '101-2026', '2026-07-28', 'Зачисление', 'Бюджет', 'uploads/orders/101-2026.pdf', NULL, 'published', 3, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 1, '102-2026', '2026-08-01', 'Зачисление', 'Бюджет', NULL, NULL, 'draft', 3, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `order_items`
--

CREATE TABLE `order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `rating_lists`
--

CREATE TABLE `rating_lists` (
  `id` int(10) UNSIGNED NOT NULL,
  `direction_id` int(10) UNSIGNED NOT NULL,
  `applicant_id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `total_score` decimal(6,2) NOT NULL DEFAULT 0.00,
  `rank_position` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `education_basis` enum('Бюджет','Контракт') NOT NULL DEFAULT 'Бюджет',
  `enrollment_status` enum('recommended','enrolled','not_enrolled','reserve') NOT NULL DEFAULT 'recommended',
  `calculated_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `rating_lists`
--

INSERT INTO `rating_lists` (`id`, `direction_id`, `applicant_id`, `application_id`, `total_score`, `rank_position`, `education_basis`, `enrollment_status`, `calculated_at`) VALUES
(9, 1, 1, 1, 282.00, 1, 'Бюджет', 'recommended', '2026-11-01 13:16:25'),
(10, 1, 4, 4, 281.00, 2, 'Бюджет', 'recommended', '2026-11-01 13:16:25'),
(11, 2, 6, 6, 266.00, 1, 'Бюджет', 'enrolled', '2026-11-01 13:16:25');

-- --------------------------------------------------------

--
-- Структура таблицы `results`
--

CREATE TABLE `results` (
  `id` int(10) UNSIGNED NOT NULL,
  `applicant_id` int(10) UNSIGNED NOT NULL,
  `exam_id` int(10) UNSIGNED NOT NULL,
  `score` int(10) UNSIGNED NOT NULL,
  `exam_date` date DEFAULT NULL,
  `document_ref` varchar(255) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `results`
--

INSERT INTO `results` (`id`, `applicant_id`, `exam_id`, `score`, `exam_date`, `document_ref`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 88, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 1, 2, 92, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 1, 4, 95, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 2, 1, 95, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(5, 2, 2, 98, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(6, 2, 4, 90, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(7, 3, 1, 70, '2026-06-02', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(8, 3, 2, 80, '2026-06-02', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(9, 3, 3, 65, '2026-06-02', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(10, 4, 1, 90, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(11, 4, 2, 87, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(12, 4, 4, 99, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(13, 5, 1, 60, '2026-06-03', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(14, 5, 2, 74, '2026-06-03', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(15, 5, 3, 55, '2026-06-03', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(16, 6, 1, 84, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(17, 6, 2, 90, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(18, 6, 4, 88, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(19, 7, 1, 78, '2026-06-04', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(20, 7, 2, 85, '2026-06-04', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(21, 7, 5, 70, '2026-06-04', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(22, 8, 1, 92, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(23, 8, 2, 89, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(24, 8, 4, 85, '2026-06-01', NULL, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `templates`
--

CREATE TABLE `templates` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `type` enum('receipt','exam_sheet','rating_list','order','other') NOT NULL DEFAULT 'other',
  `content` longtext NOT NULL,
  `variables` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`variables`)),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `templates`
--

INSERT INTO `templates` (`id`, `name`, `type`, `content`, `variables`, `is_active`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 'Расписка о приёме документов', 'receipt', '<html><body><h1>Расписка №{{registration_number}}</h1><p>Приняты документы от: {{full_name}}</p><p>Дата: {{created_at}}</p><p>Документы: {{documents_list}}</p><p>Подпись оператора: ______</p></body></html>', '[\"registration_number\",\"full_name\",\"created_at\",\"documents_list\"]', 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(2, 'Экзаменационный лист', 'exam_sheet', '<html><body><h1>Экзаменационный лист</h1><p>{{full_name}}</p><p>Направление: {{direction_name}}</p><table border=\"1\"><tr><th>Предмет</th><th>Балл</th></tr>{{#results}}<tr><td>{{exam_name}}</td><td>{{score}}</td></tr>{{/results}}</table><p>Итого: {{total_score}}</p></body></html>', '[\"full_name\",\"direction_name\",\"results\",\"total_score\"]', 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(3, 'Конкурсный список', 'rating_list', '<html><body><h1>Конкурсный список</h1><p>{{direction_code}} {{direction_name}}</p><table border=\"1\"><tr><th>№</th><th>ФИО</th><th>Баллы</th><th>Согласие</th></tr>{{#applicants}}<tr><td>{{rank}}</td><td>{{full_name}}</td><td>{{total_score}}</td><td>{{consent}}</td></tr>{{/applicants}}</table></body></html>', '[\"direction_code\",\"direction_name\",\"applicants\"]', 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01'),
(4, 'Приказ о зачислении', 'order', '<html><body><h1>ПРИКАЗ №{{order_number}}</h1><p>О зачислении на {{direction_code}} {{direction_name}} от {{order_date}}</p><table border=\"1\"><tr><th>№</th><th>ФИО</th><th>Баллы</th></tr>{{#enrolled}}<tr><td>{{rank}}</td><td>{{full_name}}</td><td>{{total_score}}</td></tr>{{/enrolled}}</table><p>Ректор: ______</p></body></html>', '[\"order_number\",\"direction_code\",\"direction_name\",\"order_date\",\"enrolled\"]', 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:43:01');

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `login` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('applicant','operator','secretary','admin') NOT NULL DEFAULT 'operator',
  `full_name` varchar(150) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `totp_secret` varchar(64) DEFAULT NULL,
  `totp_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `failed_attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` datetime DEFAULT NULL,
  `password_changed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `is_deletable` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `login`, `password_hash`, `role`, `full_name`, `email`, `phone`, `totp_secret`, `totp_enabled`, `failed_attempts`, `locked_until`, `password_changed_at`, `is_deletable`, `is_active`, `is_deleted`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$argon2id$v=19$m=65536,t=4,p=1$c1dJSjRPQlB2bWhYM05kOA$YeLV5PbD5aqMOUS4ajYIXgpMnRLOd+vd67mnJUly+uw', 'admin', 'Администратор системы', 'admin@university.ru', NULL, NULL, 0, 0, NULL, '2026-11-30 18:11:02', 0, 1, 0, '2026-10-16 16:43:00', '2026-11-30 18:11:02'),
(2, 'operator1', '$argon2id$v=19$m=65536,t=4,p=1$clhScWFrYTc3Nng0TE85bA$i7rivn1Y3txQj3cbfh0D6bSPBtaZmkAsfvx1IBLLL1A', 'operator', 'Иванова Мария Петровна', 'ivanova@university.ru', NULL, NULL, 0, 0, NULL, '2026-10-29 16:26:16', 1, 1, 0, '2026-10-16 16:43:00', '2026-10-29 16:26:16'),
(3, 'secretary1', '$argon2id$v=19$m=65536,t=4,p=1$RDIyQWdXWWU4MHpPT28xaA$+pmJUDGwcQmDSlDbERQ7s4OaGdvDxwzFUhUeAaa5bLw', 'secretary', 'Петров Сергей Иванович', 'petrov@university.ru', NULL, NULL, 0, 0, NULL, '2026-11-01 13:14:59', 1, 1, 0, '2026-10-16 16:43:00', '2026-11-01 13:14:59'),
(4, 'ivanov', '$argon2id$v=19$m=65536,t=4,p=1$WE9FUEEyamh2dGI3eEdpZw$qrEBZiVwvn12V3mX23C5NrKWiSRMbJHhk/66vnU2yDs', 'applicant', 'Иванов Иван Иванович', 'ivanov@example.com', '+7 912 000-00-01', NULL, 0, 0, NULL, '2026-10-16 16:46:46', 1, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:46:46'),
(5, 'petrova', '$argon2id$v=19$m=65536,t=4,p=1$WnQuTm0wTHFveDNRSjQyLg$hnTCQqVxG48En+7LNRZ13XjJ5UMC5sbD+AiNnt0lYsM', 'applicant', 'Петрова Анна Сергеевна', 'petrova@example.com', '+7 912 000-00-02', NULL, 0, 0, NULL, '2026-11-02 14:54:26', 1, 1, 0, '2026-10-16 16:43:01', '2026-11-02 14:54:26'),
(6, 'sidorov', '$argon2id$v=19$m=65536,t=4,p=1$VEdiNGRoQlNnSVEvVG9taA$MBSHx8FkPfMtI8IoOAbaW2PYZJ+3Kac5WtbRdDKu9yQ', 'applicant', 'Сидоров Пётр Алексеевич', 'sidorov@example.com', '+7 912 000-00-03', NULL, 0, 0, NULL, '2026-10-16 16:46:46', 1, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:46:46'),
(7, 'kuznetsova', '$argon2id$v=19$m=65536,t=4,p=1$U1MvbTNFRVpzZEZMZGFPVA$hJHmFziG2jQ6eio+oR/sH5wGiGAvygAKCT9JYEX2m/Y', 'applicant', 'Кузнецова Мария Дмитриевна', 'kuznetsova@example.com', '+7 912 000-00-04', NULL, 0, 0, NULL, '2026-10-16 16:46:46', 1, 1, 0, '2026-10-16 16:43:01', '2026-10-16 16:46:46'),
(8, 'smirnov', '$argon2id$v=19$m=65536,t=4,p=1$NzhNZFBoM0x2ajRrQzljYw$KAjnnC6mHYKSfCkas2+h4nNn9ib/RlLQjCLxFE06GHU', 'applicant', 'Смирнов Алексей Олегович', 'smirnov@example.com', '+7 912 000-00-05', NULL, 0, 0, NULL, '2026-11-01 13:57:50', 1, 1, 0, '2026-10-16 16:43:01', '2026-11-01 13:57:50'),
(9, 'vasileva', '$argon2id$v=19$m=65536,t=4,p=1$RS5za3kxUy9IOTVtMWdvNA$O9GwfsJwHuloi68fC43VO0xH3nGUFlYhXY4c/lFKnTs', 'applicant', 'Васильева Елена Павловна', 'vasileva@example.com', '+7 912 000-00-06', NULL, 0, 3, '9999-12-31 23:59:59', '2026-11-07 11:37:20', 1, 1, 0, '2026-10-16 16:43:01', '2026-11-07 11:38:00'),
(10, 'GDUJC', '$argon2id$v=19$m=65536,t=4,p=1$RDF2WHFkWWVLbzZrTU1Ibw$JNJ1zLzGR18TlcMo8gS+56Io4bxW3775S7itFY/QQo0', 'applicant', '3333333333333 3333333333333 3333333333333', '3333333333333@nn.rr', '3333333333333', NULL, 0, 0, NULL, '2026-11-02 14:46:32', 1, 1, 0, '2026-11-02 14:46:32', '2026-11-02 14:46:32');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `applicant_id` (`applicant_id`);

--
-- Индексы таблицы `applicants`
--
ALTER TABLE `applicants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_applicants_user` (`user_id`);

--
-- Индексы таблицы `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `registration_number` (`registration_number`),
  ADD KEY `applicant_id` (`applicant_id`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `idx_applications_status` (`status`),
  ADD KEY `fk_applications_payer` (`payer_id`);

--
-- Индексы таблицы `application_directions`
--
ALTER TABLE `application_directions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_app_dir_priority` (`application_id`,`priority`),
  ADD KEY `direction_id` (`direction_id`);

--
-- Индексы таблицы `consents`
--
ALTER TABLE `consents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_consent_app_dir` (`application_id`,`direction_id`),
  ADD KEY `direction_id` (`direction_id`);

--
-- Индексы таблицы `counterparties`
--
ALTER TABLE `counterparties`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `external_code` (`external_code`),
  ADD KEY `fk_counterparties_type` (`type_id`);

--
-- Индексы таблицы `counterparty_types`
--
ALTER TABLE `counterparty_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Индексы таблицы `directions`
--
ALTER TABLE `directions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Индексы таблицы `direction_exams`
--
ALTER TABLE `direction_exams`
  ADD PRIMARY KEY (`direction_id`,`exam_id`),
  ADD KEY `fk_direction_exams_exam` (`exam_id`);

--
-- Индексы таблицы `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `applicant_id` (`applicant_id`),
  ADD KEY `verified_by` (`verified_by`),
  ADD KEY `idx_documents_status` (`status`);

--
-- Индексы таблицы `exams`
--
ALTER TABLE `exams`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_logs_entity` (`entity`,`entity_id`);

--
-- Индексы таблицы `notes`
--
ALTER TABLE `notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notes_ibfk_1` (`id_user`);

--
-- Индексы таблицы `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `direction_id` (`direction_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Индексы таблицы `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_order_app` (`order_id`,`application_id`),
  ADD KEY `application_id` (`application_id`);

--
-- Индексы таблицы `rating_lists`
--
ALTER TABLE `rating_lists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_rating_dir_app` (`direction_id`,`applicant_id`),
  ADD KEY `applicant_id` (`applicant_id`),
  ADD KEY `application_id` (`application_id`);

--
-- Индексы таблицы `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_applicant_exam` (`applicant_id`,`exam_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Индексы таблицы `templates`
--
ALTER TABLE `templates`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `login` (`login`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT для таблицы `applicants`
--
ALTER TABLE `applicants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT для таблицы `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `application_directions`
--
ALTER TABLE `application_directions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `consents`
--
ALTER TABLE `consents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `counterparties`
--
ALTER TABLE `counterparties`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `counterparty_types`
--
ALTER TABLE `counterparty_types`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `directions`
--
ALTER TABLE `directions`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT для таблицы `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT для таблицы `exams`
--
ALTER TABLE `exams`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT для таблицы `logs`
--
ALTER TABLE `logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=73;

--
-- AUTO_INCREMENT для таблицы `notes`
--
ALTER TABLE `notes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `rating_lists`
--
ALTER TABLE `rating_lists`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT для таблицы `results`
--
ALTER TABLE `results`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT для таблицы `templates`
--
ALTER TABLE `templates`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `achievements`
--
ALTER TABLE `achievements`
  ADD CONSTRAINT `achievements_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `applicants`
--
ALTER TABLE `applicants`
  ADD CONSTRAINT `applicants_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_applications_payer` FOREIGN KEY (`payer_id`) REFERENCES `counterparties` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `application_directions`
--
ALTER TABLE `application_directions`
  ADD CONSTRAINT `application_directions_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `application_directions_ibfk_2` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `consents`
--
ALTER TABLE `consents`
  ADD CONSTRAINT `consents_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `consents_ibfk_2` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `counterparties`
--
ALTER TABLE `counterparties`
  ADD CONSTRAINT `fk_counterparties_type` FOREIGN KEY (`type_id`) REFERENCES `counterparty_types` (`id`);

--
-- Ограничения внешнего ключа таблицы `direction_exams`
--
ALTER TABLE `direction_exams`
  ADD CONSTRAINT `fk_direction_exams_direction` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_direction_exams_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `notes`
--
ALTER TABLE `notes`
  ADD CONSTRAINT `notes_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ограничения внешнего ключа таблицы `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `rating_lists`
--
ALTER TABLE `rating_lists`
  ADD CONSTRAINT `rating_lists_ibfk_1` FOREIGN KEY (`direction_id`) REFERENCES `directions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rating_lists_ibfk_2` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rating_lists_ibfk_3` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
