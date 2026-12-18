SET NAMES utf8mb4;
CREATE TABLE academic_curricula (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(24) NOT NULL UNIQUE,
    title VARCHAR(120) NOT NULL,
    source_url VARCHAR(255) NOT NULL,
    target_credits SMALLINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE curriculum_courses (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    curriculum_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    official_code VARCHAR(24) NULL,
    semester_number TINYINT UNSIGNED NULL,
    category ENUM('core','lab','concentration','elective','field','final') NOT NULL,
    track VARCHAR(60) NOT NULL DEFAULT '',
    schedule_note VARCHAR(120) NULL,
    UNIQUE (curriculum_id, course_id, category, track),
    FOREIGN KEY (curriculum_id) REFERENCES academic_curricula(id),
    FOREIGN KEY (course_id) REFERENCES academic_courses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE curriculum_requirements (
    curriculum_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    prior_course_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (curriculum_id, course_id, prior_course_id),
    FOREIGN KEY (curriculum_id) REFERENCES academic_curricula(id),
    FOREIGN KEY (course_id) REFERENCES academic_courses(id),
    FOREIGN KEY (prior_course_id) REFERENCES academic_courses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE student_academic_profiles (
    student_id INT UNSIGNED PRIMARY KEY,
    curriculum_id INT UNSIGNED NOT NULL,
    entry_year SMALLINT UNSIGNED NOT NULL,
    current_term_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (curriculum_id) REFERENCES academic_curricula(id),
    FOREIGN KEY (current_term_id) REFERENCES academic_terms(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE academic_advisors (
    student_id INT UNSIGNED NOT NULL,
    term_id INT UNSIGNED NOT NULL,
    lecturer_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (student_id, term_id),
    INDEX (lecturer_id, term_id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (term_id) REFERENCES academic_terms(id),
    FOREIGN KEY (lecturer_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE krs_plans ADD COLUMN review_status ENUM('draft','submitted','revision','approved') NOT NULL DEFAULT 'draft';
UPDATE krs_plans SET review_status = 'approved' WHERE finalized_at IS NOT NULL;

CREATE TABLE krs_decisions (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    plan_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    event ENUM('submitted','revision','approved') NOT NULL,
    note VARCHAR(1500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (plan_id, id),
    FOREIGN KEY (plan_id) REFERENCES krs_plans(id),
    FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

