SET NAMES utf8mb4;

ALTER TABLE users MODIFY role ENUM('student','staff','head','operator','lecturer') NOT NULL;

CREATE TABLE IF NOT EXISTS academic_terms (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    label VARCHAR(30) NOT NULL UNIQUE,
    max_credits TINYINT UNSIGNED NOT NULL DEFAULT 24,
    krs_opens_at DATETIME NULL,
    krs_closes_at DATETIME NULL,
    allow_leave BOOLEAN NOT NULL DEFAULT FALSE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO academic_terms (label, allow_leave)
VALUES ('2026/2027 Genap', TRUE), ('2027/2028 Ganjil', TRUE)
ON DUPLICATE KEY UPDATE label = academic_terms.label;

-- Keep the original semester values in leave_requests and add matching catalog entries.
INSERT INTO academic_terms (label)
SELECT DISTINCT semester FROM leave_requests WHERE semester <> ''
ON DUPLICATE KEY UPDATE label = academic_terms.label;

CREATE TABLE IF NOT EXISTS academic_courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    credits TINYINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS academic_classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    term_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    lecturer_id INT UNSIGNED NOT NULL,
    section VARCHAR(20) NOT NULL,
    weekday TINYINT UNSIGNED NOT NULL,
    starts_at TIME NOT NULL,
    ends_at TIME NOT NULL,
    room VARCHAR(40) NOT NULL,
    capacity SMALLINT UNSIGNED NOT NULL,
    UNIQUE (term_id, course_id, section),
    INDEX (term_id, weekday, starts_at),
    INDEX (lecturer_id, term_id),
    FOREIGN KEY (term_id) REFERENCES academic_terms(id),
    FOREIGN KEY (course_id) REFERENCES academic_courses(id),
    FOREIGN KEY (lecturer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS krs_plans (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    finalized_at DATETIME NULL,
    UNIQUE (student_id, term_id),
    INDEX (term_id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (term_id) REFERENCES academic_terms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS krs_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    grade_draft VARCHAR(2) NULL,
    grade_published VARCHAR(2) NULL,
    published_at DATETIME NULL,
    UNIQUE (plan_id, class_id),
    INDEX (class_id, plan_id),
    FOREIGN KEY (plan_id) REFERENCES krs_plans(id),
    FOREIGN KEY (class_id) REFERENCES academic_classes(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

