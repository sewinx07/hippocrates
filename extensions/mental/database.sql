-- =====================================================================
-- Hippocrates - Santé mentale
-- Journal d'humeur + exercices d'activité + notifications
-- Base autonome : grv_mental_db
-- Mot de passe de tous les comptes de démonstration : Hippocrates2026!
-- =====================================================================

CREATE DATABASE IF NOT EXISTS grv_mental_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE grv_mental_db;

-- Réinstallation propre.
DROP TABLE IF EXISTS activity_exercises;
DROP TABLE IF EXISTS mood_entries;
DROP TABLE IF EXISTS grv_notifications;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- 01 - UTILISATEURS
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    full_name  VARCHAR(100) NULL,
    phone      VARCHAR(40)  NULL,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status     ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 02 - NOTIFICATIONS (journal d'activité)
-- ---------------------------------------------------------------------
CREATE TABLE grv_notifications (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    user_id        INT NOT NULL,
    actor_id       INT NULL,
    actor_username VARCHAR(50) NOT NULL DEFAULT '',
    action_type    ENUM('create', 'update', 'delete') NOT NULL,
    entity_type    VARCHAR(30) NOT NULL,
    entity_id      INT NULL,
    message        VARCHAR(255) NOT NULL,
    is_read        TINYINT(1) NOT NULL DEFAULT 0,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_grv_notif_user (user_id, is_read),
    KEY idx_grv_notif_created (created_at),
    CONSTRAINT fk_grv_notif_recipient FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_grv_notif_actor FOREIGN KEY (actor_id)
        REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT chk_grv_notif_read CHECK (is_read IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 03 - SANTE MENTALE : JOURNAL D'HUMEUR
-- ---------------------------------------------------------------------
CREATE TABLE mood_entries (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    user_id           INT NOT NULL,
    entry_datetime    DATETIME NOT NULL,
    entry_date        DATE GENERATED ALWAYS AS (DATE(entry_datetime)) STORED,
    mood_level        TINYINT NOT NULL,
    factor_sleep      TINYINT(1) NOT NULL DEFAULT 0,
    factor_work       TINYINT(1) NOT NULL DEFAULT 0,
    factor_relations  TINYINT(1) NOT NULL DEFAULT 0,
    factor_sport      TINYINT(1) NOT NULL DEFAULT 0,
    factor_motivation TINYINT(1) NOT NULL DEFAULT 0,
    note              TEXT NULL,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_mood_user_day (user_id, entry_date),
    KEY idx_mood_user_datetime (user_id, entry_datetime),
    CONSTRAINT fk_mood_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_mood_level CHECK (mood_level BETWEEN 1 AND 10),
    CONSTRAINT chk_factor_sleep CHECK (factor_sleep IN (0, 1)),
    CONSTRAINT chk_factor_work CHECK (factor_work IN (0, 1)),
    CONSTRAINT chk_factor_relations CHECK (factor_relations IN (0, 1)),
    CONSTRAINT chk_factor_sport CHECK (factor_sport IN (0, 1)),
    CONSTRAINT chk_factor_motivation CHECK (factor_motivation IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 04 - SANTE MENTALE : EXERCICES D'ACTIVITE
-- ---------------------------------------------------------------------
CREATE TABLE activity_exercises (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    title         VARCHAR(150) NOT NULL,
    activity_type ENUM('walking', 'running', 'swimming', 'cycling', 'yoga', 'strength', 'other')
                  NOT NULL DEFAULT 'other',
    duration      INT NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_exercise_user (user_id),
    KEY idx_exercise_type (activity_type),
    CONSTRAINT fk_exercise_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_exercise_duration CHECK (duration BETWEEN 1 AND 600)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DONNEES DE DEMONSTRATION
-- =====================================================================

INSERT INTO users (id, username, email, full_name, phone, password, role, status) VALUES
(1, 'admin',    'admin@grv.local', 'Administrateur', '+216 71 000 000', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'admin', 'active'),
(2, 'sophie_m', 'user@grv.local',  'Sophie Martin',  '+216 71 111 111', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active'),
(3, 'karim_b',  'user2@grv.local', 'Karim Ben Ali',  '+216 71 222 222', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active'),
(4, 'ines_t',   'user3@grv.local', 'Ines Trabelsi',  '+216 71 333 333', '$2y$10$54WHiBIJzA/YaFqDdUpa7ezr2g5OfUeUixTL4gmD4xSmAgFK1kj2.', 'user',  'active');

INSERT INTO mood_entries
    (user_id, entry_datetime, mood_level, factor_sleep, factor_work, factor_relations, factor_sport, factor_motivation, note)
VALUES
(2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '20:30:00'), 8, 1, 0, 0, 1, 1, 'Bonne journée après une marche.'),
(2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '21:00:00'), 6, 0, 1, 1, 0, 1, 'Journée chargée au travail, mais discussion utile.'),
(3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '19:15:00'), 7, 1, 1, 0, 0, 0, 'Sommeil correct, pression professionnelle.'),
(4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '08:00:00'), 9, 0, 0, 0, 1, 1, 'Natation matinale très motivante.');

INSERT INTO activity_exercises (user_id, title, activity_type, duration) VALUES
(2, 'Marche au parc',      'walking',  45),
(2, 'Yoga du soir',        'yoga',     30),
(3, 'Course matinale',     'running',  30),
(4, 'Natation détente',    'swimming', 60),
(2, 'Renforcement doux',   'strength', 25);
