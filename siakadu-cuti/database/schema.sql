SET NAMES utf8mb4;
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL,
    role ENUM('student','staff','head','operator') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL UNIQUE,
    npm VARCHAR(25) NOT NULL UNIQUE,
    academic_status ENUM('active','leave') NOT NULL DEFAULT 'active',
    has_arrears BOOLEAN NOT NULL DEFAULT FALSE,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE leave_requests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    semester VARCHAR(30) NOT NULL,
    reason VARCHAR(1500) NOT NULL,
    status ENUM('pending_review','pending_head','approved','staff_rejected','head_rejected','completed') NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sk_archived_at DATETIME NULL,
    academic_updated_at DATETIME NULL,
    UNIQUE (student_id, semester),
    INDEX (status, created_at),
    FOREIGN KEY (student_id) REFERENCES students(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_files (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    kind ENUM('form','payment','decree') NOT NULL,
    storage_name VARCHAR(80) NOT NULL,
    display_name VARCHAR(140) NOT NULL,
    size_bytes INT UNSIGNED NOT NULL,
    UNIQUE (request_id, kind),
    FOREIGN KEY (request_id) REFERENCES leave_requests(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE request_history (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    actor_id INT UNSIGNED NOT NULL,
    event VARCHAR(40) NOT NULL,
    note VARCHAR(1500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (request_id, id),
    FOREIGN KEY (request_id) REFERENCES leave_requests(id),
    FOREIGN KEY (actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
