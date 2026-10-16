-- Схема приёмной кампании. Применять только после проверки владельцем БД.
-- Существующую таблицу users не изменяем: applicant_id ссылается на users(id).

CREATE TABLE IF NOT EXISTS directions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(32) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    places INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS applications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT UNSIGNED NOT NULL,
    status ENUM('draft','submitted','under_review','accepted','rejected','enrolled') NOT NULL DEFAULT 'draft',
    submitted_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_applications_user FOREIGN KEY (applicant_id) REFERENCES users(id),
    INDEX idx_applications_applicant (applicant_id),
    INDEX idx_applications_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS application_directions (
    application_id INT UNSIGNED NOT NULL,
    direction_id INT UNSIGNED NOT NULL,
    priority TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (application_id, direction_id),
    UNIQUE KEY uq_application_priority (application_id, priority),
    CONSTRAINT fk_ad_application FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_ad_direction FOREIGN KEY (direction_id) REFERENCES directions(id),
    CONSTRAINT chk_ad_priority CHECK (priority BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS applicant_documents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT UNSIGNED NOT NULL,
    document_type ENUM('passport','snils','certificate','photo') NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INT UNSIGNED NOT NULL,
    verification_status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
    verification_comment TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_documents_user FOREIGN KEY (applicant_id) REFERENCES users(id),
    INDEX idx_documents_applicant (applicant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS exam_results (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT UNSIGNED NOT NULL,
    subject VARCHAR(100) NOT NULL,
    score TINYINT UNSIGNED NOT NULL,
    result_type ENUM('use','internal') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_results_user FOREIGN KEY (applicant_id) REFERENCES users(id),
    UNIQUE KEY uq_result (applicant_id, subject, result_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS consents (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    applicant_id INT UNSIGNED NOT NULL,
    direction_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_consent_applicant (applicant_id),
    CONSTRAINT fk_consents_user FOREIGN KEY (applicant_id) REFERENCES users(id),
    CONSTRAINT fk_consents_direction FOREIGN KEY (direction_id) REFERENCES directions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
