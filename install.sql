-- ATTENTION : efface puis recrée les 4 bases de démonstration.
DROP DATABASE IF EXISTS nexus_db;
DROP DATABASE IF EXISTS grv_rdv_db;
DROP DATABASE IF EXISTS grv_mental_db;
DROP DATABASE IF EXISTS vitacare;

-- =====================================================================
-- Hippocrates — Plateforme web de suivi du bien-être et de mise en relation
--        avec les professionnels de santé
-- Projet Web Technologies — ESPRIT 2026-2027
-- Schéma complet : 12 tables (users + 11 tables de modules)
-- Tous les comptes de démonstration utilisent : Nexus2026!
-- =====================================================================

CREATE DATABASE IF NOT EXISTS nexus_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE nexus_db;

-- ---------------------------------------------------------------------
-- 01 — COMPTES (partagé, référence de tous les modules)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('user', 'professionnel', 'admin') NOT NULL DEFAULT 'user',
    status     ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_users_role (role),
    KEY idx_users_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 02 — MODULE 1 : PROFIL SANTÉ
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS health_profiles (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL UNIQUE,
    age           INT NULL,
    weight        DECIMAL(5,2) NULL,
    height        DECIMAL(5,2) NULL,
    medical_notes TEXT NULL,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_hp_user (user_id),
    CONSTRAINT fk_hp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 03 — MODULE 2 : PROGRAMMES SPORTIFS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sport_programs (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    professional_id INT NOT NULL,
    assigned_user_id INT NULL,
    title           VARCHAR(150) NOT NULL,
    level           ENUM('beginner', 'intermediate', 'advanced') NOT NULL DEFAULT 'beginner',
    objective       VARCHAR(255) NOT NULL,
    description     TEXT NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_sp_professional (professional_id),
    KEY idx_sp_patient (assigned_user_id),
    CONSTRAINT fk_sp_professional FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_sp_patient FOREIGN KEY (assigned_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 04 — MODULE 2 : SÉANCES D'ENTRAÎNEMENT
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS workout_sessions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    program_id      INT NULL,
    session_date    DATE NOT NULL,
    duration        INT NOT NULL,
    calories_burned INT NOT NULL DEFAULT 0,
    note            VARCHAR(255) NULL,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ws_user_date (user_id, session_date),
    KEY idx_ws_program (program_id),
    CONSTRAINT fk_ws_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_ws_program FOREIGN KEY (program_id) REFERENCES sport_programs(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 05 — MODULE 3 : CATALOGUE DES ALIMENTS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS foods (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(150) NOT NULL UNIQUE,
    calories_per_100g DECIMAL(7,2) NOT NULL,
    proteins          DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    carbs             DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    fats              DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    created_at        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_foods_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 06 — MODULE 3 : REPAS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS meals (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    food_id    INT NOT NULL,
    meal_date  DATE NOT NULL,
    meal_type  ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    quantity   DECIMAL(6,2) NOT NULL DEFAULT 100.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_meals_user_date (user_id, meal_date),
    KEY idx_meals_food (food_id),
    CONSTRAINT fk_meals_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_meals_food FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 07 — MODULE 4 : CRÉNEAUX DE CONSULTATION
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultation_slots (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    professional_id  INT NOT NULL,
    slot_date        DATETIME NOT NULL,
    duration         INT NOT NULL DEFAULT 30,
    status           ENUM('available', 'booked', 'closed') NOT NULL DEFAULT 'available',
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_slot_pro_date (professional_id, slot_date),
    KEY idx_slot_status (status),
    CONSTRAINT fk_slot_professional FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 08 — MODULE 4 : RENDEZ-VOUS
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS appointments (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    patient_id       INT NOT NULL,
    professional_id  INT NOT NULL,
    slot_id          INT NULL,
    appointment_date DATETIME NOT NULL,
    reason           VARCHAR(255) NOT NULL,
    status           ENUM('pending', 'confirmed', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    follow_up_notes  TEXT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_appt_patient_date (patient_id, appointment_date),
    KEY idx_appt_pro_date (professional_id, appointment_date),
    KEY idx_appt_status (status),
    KEY idx_appt_slot (slot_id),
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_appt_professional FOREIGN KEY (professional_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_appt_slot FOREIGN KEY (slot_id) REFERENCES consultation_slots(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 09 — MODULE 5 : CATÉGORIES D'ARTICLES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 10 — MODULE 5 : ARTICLES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS articles (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    author_id    INT NOT NULL,
    category_id  INT NOT NULL,
    title        VARCHAR(200) NOT NULL,
    content      TEXT NOT NULL,
    status       ENUM('draft', 'pending', 'published', 'rejected') NOT NULL DEFAULT 'pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    published_at TIMESTAMP NULL DEFAULT NULL,
    KEY idx_articles_status (status),
    KEY idx_articles_category (category_id),
    KEY idx_articles_author (author_id),
    CONSTRAINT fk_articles_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_articles_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 11 — MODULE 6 : EXERCICES DE RELAXATION
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS relaxation_exercises (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(150) NOT NULL,
    type        ENUM('breathing', 'meditation', 'stretching') NOT NULL DEFAULT 'breathing',
    duration    INT NOT NULL,
    description TEXT NOT NULL,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_exercises_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 12 — MODULE 6 : HUMEURS QUOTIDIENNES
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mood_entries (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT NOT NULL,
    exercise_id  INT NULL,
    entry_date   DATE NOT NULL,
    mood_level   TINYINT NOT NULL,
    stress_score TINYINT NOT NULL,
    note         TEXT NULL,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mood_user_date (user_id, entry_date),
    KEY idx_mood_exercise (exercise_id),
    CONSTRAINT fk_mood_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_mood_exercise FOREIGN KEY (exercise_id) REFERENCES relaxation_exercises(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- DONNÉES DE DÉMONSTRATION — mot de passe : Nexus2026!
-- =====================================================================

INSERT INTO users (id, username, email, password, role, status) VALUES
(1, 'admin',     'admin@nexus.com', '$2y$10$rNoWmz1lSc3RM/UFRP08nuGG05mPI5owdZVNFAfY9GdaaUKtKmJfa', 'admin',         'active'),
(2, 'dr_sophie', 'pro@nexus.com',   '$2y$10$rNoWmz1lSc3RM/UFRP08nuGG05mPI5owdZVNFAfY9GdaaUKtKmJfa', 'professionnel', 'active'),
(3, 'dr_karim',  'pro2@nexus.com',  '$2y$10$rNoWmz1lSc3RM/UFRP08nuGG05mPI5owdZVNFAfY9GdaaUKtKmJfa', 'professionnel', 'active'),
(4, 'sophie_m',  'user@nexus.com',  '$2y$10$rNoWmz1lSc3RM/UFRP08nuGG05mPI5owdZVNFAfY9GdaaUKtKmJfa', 'user',          'active'),
(5, 'karim_b',   'user2@nexus.com', '$2y$10$rNoWmz1lSc3RM/UFRP08nuGG05mPI5owdZVNFAfY9GdaaUKtKmJfa', 'user',          'active'),
(6, 'ines_t',    'user3@nexus.com', '$2y$10$rNoWmz1lSc3RM/UFRP08nuGG05mPI5owdZVNFAfY9GdaaUKtKmJfa', 'user',          'active');

INSERT INTO health_profiles (user_id, age, weight, height, medical_notes) VALUES
(4, 28, 62.50, 168.00, 'Aucun traitement en cours. Objectif : reprendre une activité régulière.'),
(5, 35, 78.20, 175.00, 'Suivi nutritionnel en cours.'),
(6, 24, 55.00, 162.00, 'Sensibilité au stress, accompagnement bien-être en cours.');

INSERT INTO sport_programs (id, professional_id, assigned_user_id, title, level, objective, description) VALUES
(1, 2, 4, 'Remise en forme douce', 'beginner', '3 séances par semaine, 30 minutes', 'Programme progressif de marche et de renforcement articulaire.'),
(2, 2, NULL, 'Renforcement cardiovasculaire', 'intermediate', 'Améliorer l''endurance', 'Circuit training adapté avec fractions de 5 minutes.'),
(3, 3, 6, 'Mobilité et posture', 'beginner', 'Réduire les tensions cervicales', 'Étirements guidés et exercices de respiration.');

INSERT INTO workout_sessions (user_id, program_id, session_date, duration, calories_burned, note) VALUES
(4, 1, '2026-11-10', 30, 180, 'Marche rapide'),
(4, 1, '2026-11-12', 35, 210, 'Séance complète'),
(5, 2, '2026-11-11', 45, 340, 'Circuit training'),
(6, 3, '2026-11-13', 20, 85, 'Étirements du matin');

INSERT INTO foods (id, name, calories_per_100g, proteins, carbs, fats) VALUES
(1, 'Flocons d''avoine', 389.00, 16.90, 66.30, 6.90),
(2, 'Banane', 89.00, 1.10, 22.80, 0.30),
(3, 'Blanc de poulet', 165.00, 31.00, 0.00, 3.60),
(4, 'Riz complet', 111.00, 2.60, 23.00, 0.90),
(5, 'Saumon', 208.00, 20.00, 0.00, 13.00),
(6, 'Brocoli', 34.00, 2.80, 6.60, 0.40),
(7, 'Yaourt nature', 59.00, 10.00, 4.70, 0.40),
(8, 'Amandes', 579.00, 21.20, 21.60, 49.90);

INSERT INTO meals (user_id, food_id, meal_date, meal_type, quantity) VALUES
(4, 1, '2026-11-16', 'breakfast', 60.00),
(4, 2, '2026-11-16', 'snack', 120.00),
(4, 3, '2026-11-16', 'lunch', 150.00),
(5, 4, '2026-11-16', 'lunch', 200.00),
(5, 5, '2026-11-16', 'dinner', 180.00),
(6, 7, '2026-11-16', 'breakfast', 150.00);

INSERT INTO consultation_slots (id, professional_id, slot_date, duration, status) VALUES
(1, 2, '2026-11-20 09:30:00', 30, 'booked'),
(2, 2, '2026-11-20 10:00:00', 30, 'available'),
(3, 2, '2026-11-21 11:00:00', 45, 'available'),
(4, 3, '2026-11-21 14:00:00', 30, 'booked'),
(5, 3, '2026-11-22 09:00:00', 30, 'available');

INSERT INTO appointments (id, patient_id, professional_id, slot_id, appointment_date, reason, status, follow_up_notes) VALUES
(1, 4, 2, 1, '2026-11-20 09:30:00', 'Bilan de suivi activité physique', 'confirmed', NULL),
(2, 5, 3, 4, '2026-11-21 14:00:00', 'Consultation nutrition', 'pending', NULL),
(3, 6, 2, NULL, '2026-11-18 11:15:00', 'Suivi bien-être mental', 'completed', 'Humeur stable, poursuivre les exercices de respiration.');

INSERT INTO categories (id, name, description) VALUES
(1, 'Nutrition', 'Conseils alimentaires et équilibre'),
(2, 'Activité physique', 'Bouger au quotidien'),
(3, 'Santé mentale', 'Gestion du stress et du sommeil'),
(4, 'Prévention', 'Dépistage et habitudes saines');

INSERT INTO articles (id, author_id, category_id, title, content, status, published_at) VALUES
(1, 2, 1, 'Construire une assiette équilibrée', 'Une assiette équilibrée associe des légumes, une source de protéines et des féculents complets. Variez les couleurs et adaptez les portions à votre niveau d''activité.', 'published', '2026-11-02 10:00:00'),
(2, 3, 2, 'La marche, un allié quotidien', 'Trente minutes de marche par jour contribuent à améliorer la circulation et le bien-être général. Commencez progressivement et restez régulier.', 'published', '2026-11-05 09:00:00'),
(3, 2, 3, 'Respirer pour mieux gérer le stress', 'La respiration abdominale lente aide à réduire la tension. Inspirez quatre secondes, retenez deux secondes puis expirez six secondes.', 'published', '2026-11-10 14:30:00'),
(4, 3, 4, 'Les bases d''un sommeil réparateur', 'Une heure de coucher régulière, une chambre sombre et une pause écran avant le coucher favorisent un sommeil de meilleure qualité.', 'pending', NULL);

INSERT INTO relaxation_exercises (id, title, type, duration, description) VALUES
(1, 'Respiration 4-7-8', 'breathing', 5, 'Inspirez 4 secondes, retenez 7 secondes, expirez 8 secondes. Répétez 4 cycles.'),
(2, 'Méditation corps entier', 'meditation', 10, 'Balayez mentalement chaque partie du corps en relâchant les tensions.'),
(3, 'Étirements cervicalux', 'stretching', 8, 'Mouvements lents de la nuque et des épaules pour libérer les tensions.');

INSERT INTO mood_entries (user_id, exercise_id, entry_date, mood_level, stress_score, note) VALUES
(4, 1, '2026-11-14', 8, 3, 'Bonne journée après la séance de marche.'),
(4, 2, '2026-11-15', 9, 2, 'Méditation très relaxante.'),
(6, 3, '2026-11-15', 6, 6, 'Stress en baisse grâce aux étirements.');

-- ---------------------------------------------------------------------
-- Rappel : promotion des rôles depuis phpMyAdmin (onglet SQL de users)
-- UPDATE users SET role = 'admin' WHERE email = 'user@nexus.com';
-- UPDATE users SET role = 'professionnel' WHERE email = 'user2@nexus.com';
-- Débloquer un compte : UPDATE users SET status = 'active' WHERE id = 4;
-- ---------------------------------------------------------------------

-- =====================================================================
-- Hippocrates - G.RV
-- Schema MySQL/MariaDB : utilisateurs, rendez-vous (rv), rappels (rappel)
-- =====================================================================
-- Ce script est idempotent : il ne supprime aucune table et n'ecrase
-- aucune donnee existante (CREATE TABLE IF NOT EXISTS / INSERT IGNORE).
-- Les colonnes (role, status, doctor_id, title, etc.) servent a
-- l'authentification et aux fonctionnalites de l'application.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `grv_rdv_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `grv_rdv_db`;

SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Utilisateurs
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `full_name` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin','doctor') NOT NULL DEFAULT 'user',
  `status` enum('active','blocked') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Medecins (fonctionnalite existante conservee)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `doctors` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `specialty` varchar(100) NOT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_user` (`user_id`),
  CONSTRAINT `fk_doctor_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `doctor_locations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `doctor_id` int(11) NOT NULL,
  `clinic_name` varchar(150) NOT NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL DEFAULT 'Tunis',
  `postal_code` varchar(20) NOT NULL DEFAULT '',
  `neighborhood` varchar(100) NOT NULL,
  `x` decimal(6,2) NOT NULL,
  `y` decimal(6,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_doctor_location` (`doctor_id`),
  KEY `idx_location_neighborhood` (`neighborhood`),
  CONSTRAINT `fk_location_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Rendez-vous (R.V)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rv` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `filtre` varchar(100) NOT NULL,
  `plats` varchar(255) DEFAULT NULL,
  `raison` varchar(255) NOT NULL,
  `notes` text DEFAULT NULL,
  `date_heure_debut` datetime NOT NULL,
  `lieu` varchar(255) NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_rv_user_start` (`user_id`, `date_heure_debut`),
  UNIQUE KEY `uq_rv_id_user` (`id`, `user_id`),
  KEY `idx_rv_start` (`date_heure_debut`),
  KEY `idx_rv_status` (`status`),
  KEY `fk_rv_doctor` (`doctor_id`),
  CONSTRAINT `fk_rv_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_rv_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_rv_filtre` CHECK (char_length(`filtre`) BETWEEN 1 AND 100),
  CONSTRAINT `chk_rv_raison` CHECK (char_length(`raison`) BETWEEN 3 AND 255),
  CONSTRAINT `chk_rv_lieu` CHECK (char_length(`lieu`) BETWEEN 2 AND 255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Rappels
--    La cle etrangere composite (rv_id, user_id) garantit au niveau SQL
--    qu'un rappel est toujours rattache au rendez-vous du meme utilisateur.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rappel` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `rv_id` int(11) NOT NULL,
  `filtre` varchar(100) NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `date_heure_rappel` datetime NOT NULL,
  `frequence` enum('Ponctuel','Quotidien','Hebdomadaire') NOT NULL DEFAULT 'Ponctuel',
  `statut` enum('Active','Désactivée') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_reminder_user` (`user_id`),
  KEY `idx_reminder_rv` (`rv_id`),
  KEY `idx_reminder_at` (`date_heure_rappel`),
  KEY `idx_rappel_rv_user` (`rv_id`, `user_id`),
  CONSTRAINT `fk_reminder_rv_user` FOREIGN KEY (`rv_id`, `user_id`) REFERENCES `rv` (`id`, `user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reminder_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_reminder_filtre` CHECK (char_length(`filtre`) BETWEEN 1 AND 100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 5. Donnees de reference (medecins et emplacements)
--    Aucun compte utilisateur n'est cree ici : les comptes reels sont
--    ceux de la table `user`. INSERT IGNORE : rien n'est ecrase.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO `doctors` (`id`, `user_id`, `name`, `specialty`, `phone`) VALUES
(1, NULL, 'Dr. Amira Ben Salah', 'Cardiologie', '+216 71 100 200'),
(2, NULL, 'Dr. Mohamed Trabelsi', 'Médecine générale', '+216 71 100 201'),
(3, NULL, 'Dr. Sana Gharbi', 'Pédiatrie', '+216 71 100 202'),
(4, NULL, 'Dr. Youssef Kacem', 'Dermatologie', '+216 71 100 203'),
(5, NULL, 'Dr. Ines Mejri', 'Gynécologie', '+216 71 100 204');


-- Carte de Tunisie : colonnes geographiques (relancable, MariaDB/XAMPP)
ALTER TABLE `doctor_locations`
  ADD COLUMN IF NOT EXISTS `governorate` varchar(50) NULL,
  ADD COLUMN IF NOT EXISTS `delegation` varchar(100) NULL,
  ADD COLUMN IF NOT EXISTS `phone` varchar(40) NULL,
  ADD COLUMN IF NOT EXISTS `latitude` decimal(9,6) NULL,
  ADD COLUMN IF NOT EXISTS `longitude` decimal(9,6) NULL,
  MODIFY `neighborhood` varchar(100) NOT NULL DEFAULT '',
  MODIFY `x` decimal(6,2) NULL,
  MODIFY `y` decimal(6,2) NULL,
  ADD INDEX IF NOT EXISTS `idx_location_governorate` (`governorate`);
-- Aucun cabinet de démonstration : saisie par l'Admin.


INSERT IGNORE INTO `user` (username,email,full_name,password,role,status) VALUES ('admin','admin@rdv.local','Demo admin','$2y$10$fZk39aToLt6zWI0BF8l64e6aPO/6ScLBtlLv2b6GRPG7aPwdzKXKW','admin','active');
INSERT IGNORE INTO `user` (username,email,full_name,password,role,status) VALUES ('user','user@rdv.local','Demo user','$2y$10$fZk39aToLt6zWI0BF8l64e6aPO/6ScLBtlLv2b6GRPG7aPwdzKXKW','user','active');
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

-- ============================================================================
-- VitaCare — Module 5 : Articles & sensibilisation (Étudiant 5) — version avancée
-- Entités liées par une jointure : Article <-> Catégorie
-- Fonctionnalités : consulter / rechercher · publier · modérer · statistiques · SMS · favoris
--
-- Import : phpMyAdmin > Importer (ou  mysql -u root < articles_sensibilisation.sql)
-- Ce script peut être réimporté à volonté : il recrée les tables du module (articles, catégories,
-- favoris, abonnements, SMS) et ajoute la colonne `phone` à `users` si elle manque.
-- Le champ `users.role` doit accepter 'user', 'professionnel' et 'admin'.
-- Comptes de démo (mot de passe : password123) : user1 / pro1 / pro2 / admin1
-- Les numéros de démo sont fictifs : les SMS sont SIMULÉS (voir config/sms.php).
-- ============================================================================
CREATE DATABASE IF NOT EXISTS vitacare CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE vitacare;

-- ---------- Remise à zéro des tables DE CE MODULE (anciennes versions incluses) ----------
-- Ordre imposé par les clés étrangères. La table partagée `users` n'est JAMAIS supprimée.
DROP TABLE IF EXISTS sms_log;
DROP TABLE IF EXISTS subscriptions;
DROP TABLE IF EXISTS favorites;
DROP TABLE IF EXISTS articles;
DROP TABLE IF EXISTS categories;

-- ---------- Table partagée (module Utilisateurs) ----------
CREATE TABLE IF NOT EXISTS users (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  username   VARCHAR(50)  NOT NULL UNIQUE,
  email      VARCHAR(150) NOT NULL UNIQUE,
  password   VARCHAR(255) NOT NULL,                       -- haché avec password_hash()
  role       ENUM('user', 'professionnel', 'admin') NOT NULL DEFAULT 'user',
  phone      VARCHAR(20)  NULL,                           -- format international +216XXXXXXXX
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Si `users` existait déjà (sans téléphone), on ajoute la colonne (XAMPP/MariaDB : IF NOT EXISTS accepté).
ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL;

-- ---------- Entité 1 : Catégorie ----------
CREATE TABLE IF NOT EXISTS categories (
  id_category INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------- Entité 2 : Article ----------
CREATE TABLE IF NOT EXISTS articles (
  id_article   INT AUTO_INCREMENT PRIMARY KEY,
  id_category  INT NOT NULL,                              -- 1 catégorie -> 0..N articles
  author_id    INT NOT NULL,                              -- 1 utilisateur -> 0..N articles
  title        VARCHAR(200) NOT NULL,
  content      TEXT NOT NULL,
  image        VARCHAR(100) NULL,                         -- nom du fichier dans uploads/
  status       ENUM('draft', 'pending', 'published', 'rejected') NOT NULL DEFAULT 'draft',
  views        INT NOT NULL DEFAULT 0,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_at TIMESTAMP NULL DEFAULT NULL,
  KEY idx_articles_status (status),
  KEY idx_articles_category (id_category),
  CONSTRAINT fk_articles_category FOREIGN KEY (id_category) REFERENCES categories(id_category) ON DELETE RESTRICT,
  CONSTRAINT fk_articles_author   FOREIGN KEY (author_id)   REFERENCES users(id)               ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Favoris : utilisateur <-> article (N..N) ----------
CREATE TABLE IF NOT EXISTS favorites (
  id_user    INT NOT NULL,
  id_article INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user, id_article),
  CONSTRAINT fk_fav_user    FOREIGN KEY (id_user)    REFERENCES users(id)               ON DELETE CASCADE,
  CONSTRAINT fk_fav_article FOREIGN KEY (id_article) REFERENCES articles(id_article)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Abonnements : utilisateur <-> catégorie (N..N), pour les SMS ----------
CREATE TABLE IF NOT EXISTS subscriptions (
  id_user     INT NOT NULL,
  id_category INT NOT NULL,
  PRIMARY KEY (id_user, id_category),
  CONSTRAINT fk_sub_user     FOREIGN KEY (id_user)     REFERENCES users(id)                ON DELETE CASCADE,
  CONSTRAINT fk_sub_category FOREIGN KEY (id_category) REFERENCES categories(id_category)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- Journal des SMS ----------
CREATE TABLE IF NOT EXISTS sms_log (
  id_sms     INT AUTO_INCREMENT PRIMARY KEY,
  id_user    INT NULL,
  phone      VARCHAR(25)  NOT NULL,
  message    VARCHAR(255) NOT NULL,
  driver     VARCHAR(20)  NOT NULL,                       -- log | twilio
  status     ENUM('simulated', 'sent', 'failed') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sms_user FOREIGN KEY (id_user) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------- Données de démo ----------
INSERT IGNORE INTO users (id, username, email, password, role, phone) VALUES
  (1, 'user1',  'user1@vitacare.tn',  '$2y$10$MFo0Mu7yuLA1/GuUgDyBc.aOrQcI6.Xs.fNZU0i3vEVKERGrRp/KS', 'user',          '+21620000001'),
  (2, 'pro1',   'pro1@vitacare.tn',   '$2y$10$MFo0Mu7yuLA1/GuUgDyBc.aOrQcI6.Xs.fNZU0i3vEVKERGrRp/KS', 'professionnel', '+21620000002'),
  (3, 'admin1', 'admin1@vitacare.tn', '$2y$10$MFo0Mu7yuLA1/GuUgDyBc.aOrQcI6.Xs.fNZU0i3vEVKERGrRp/KS', 'admin',         '+21620000003'),
  (4, 'pro2',   'pro2@vitacare.tn',   '$2y$10$MFo0Mu7yuLA1/GuUgDyBc.aOrQcI6.Xs.fNZU0i3vEVKERGrRp/KS', 'professionnel', '+21620000004');

INSERT IGNORE INTO categories (id_category, name, description) VALUES
  (1, 'Nutrition',          'Conseils pour une alimentation équilibrée'),
  (2, 'Activité physique',  'Bouger au quotidien en toute sécurité'),
  (3, 'Sommeil',            'Mieux dormir pour mieux vivre'),
  (4, 'Bien-être mental',   'Gérer le stress et les émotions'),
  (5, 'Prévention',         'Dépistage et gestes de prévention');

INSERT IGNORE INTO articles (id_article, id_category, author_id, title, content, status, views, created_at, published_at) VALUES
  (1, 1, 2, '5 habitudes pour mieux manger',
   'Manger équilibré ne demande pas de tout changer du jour au lendemain.\n\nCommencez par ajouter des légumes à chaque repas, privilégiez les céréales complètes, limitez les boissons sucrées et prenez le temps de mastiquer. Cinq petites habitudes tenues dans la durée valent mieux qu''un régime strict abandonné après une semaine.',
   'published', 128, NOW() - INTERVAL 150 DAY, NOW() - INTERVAL 149 DAY),
  (2, 3, 2, 'Les clés d''un sommeil réparateur',
   'Un adulte a besoin de sept à neuf heures de sommeil par nuit.\n\nCouchez-vous à heure fixe, éloignez les écrans une heure avant de dormir, gardez la chambre fraîche et sombre, et évitez la caféine en fin d''après-midi. Si les troubles persistent plus de trois semaines, parlez-en à un professionnel de santé.',
   'published', 212, NOW() - INTERVAL 120 DAY, NOW() - INTERVAL 119 DAY),
  (3, 2, 4, 'Bouger 30 minutes par jour',
   'Trente minutes d''activité modérée par jour réduisent le risque de maladies cardiovasculaires.\n\nMarche rapide, vélo, escaliers : tout compte. Fractionnez en trois séances de dix minutes si besoin, et augmentez progressivement l''intensité pour éviter les blessures.',
   'published', 95, NOW() - INTERVAL 100 DAY, NOW() - INTERVAL 99 DAY),
  (4, 4, 4, 'Gérer le stress par la respiration',
   'La respiration abdominale calme le système nerveux en quelques minutes.\n\nAsseyez-vous confortablement, inspirez par le nez pendant quatre secondes en gonflant le ventre, puis expirez lentement pendant six secondes. Répétez pendant cinq minutes, matin et soir.',
   'published', 160, NOW() - INTERVAL 80 DAY, NOW() - INTERVAL 79 DAY),
  (5, 5, 2, 'Pourquoi faire un bilan de santé annuel',
   'Un bilan annuel permet de détecter tôt une hypertension, un diabète ou un taux de cholestérol trop élevé, souvent sans symptômes au début.\n\nPrenez rendez-vous avec votre médecin traitant et apportez votre carnet de vaccination.',
   'pending', 0, NOW() - INTERVAL 5 DAY, NULL),
  (6, 1, 4, 'Hydratation : combien boire par jour ?',
   'On recommande environ un litre et demi d''eau par jour, davantage en cas de chaleur ou d''effort.\n\nLa couleur de l''urine est un bon indicateur : claire, vous êtes bien hydraté. Gardez une bouteille à portée de main.',
   'pending', 0, NOW() - INTERVAL 3 DAY, NULL),
  (7, 2, 2, 'Reprendre le sport après une pause',
   'Après plusieurs semaines d''arrêt, reprenez doucement : deux séances courtes par semaine, un échauffement soigné et des étirements.\n\nÉcoutez votre corps et ne cherchez pas à retrouver votre niveau précédent en une seule séance.',
   'pending', 0, NOW() - INTERVAL 2 DAY, NULL),
  (8, 4, 4, 'Article refusé (démonstration)',
   'Ce contenu a été refusé par la modération car il ne contenait pas de source fiable. Il sert à démontrer le statut « rejeté ».',
   'rejected', 0, NOW() - INTERVAL 20 DAY, NULL),
  (9, 3, 4, 'Sieste : amie ou ennemie ?',
   'Une sieste courte de vingt minutes améliore la vigilance sans perturber le sommeil de nuit.\n\nAu-delà de trente minutes, vous risquez de vous réveiller groggy et de retarder l''endormissement du soir.',
   'published', 54, NOW() - INTERVAL 60 DAY, NOW() - INTERVAL 59 DAY),
  (10, 5, 2, 'Les vaccins à ne pas oublier à l''âge adulte',
   'Le rappel contre le tétanos, la diphtérie et la poliomyélite est recommandé tous les dix ans.\n\nLa vaccination contre la grippe est conseillée chaque automne pour les personnes fragiles. Demandez conseil à votre médecin.',
   'published', 77, NOW() - INTERVAL 45 DAY, NOW() - INTERVAL 44 DAY),
  (11, 1, 2, 'Petit-déjeuner : l''indispensable ou un mythe ?',
   'Le petit-déjeuner n''est pas obligatoire pour tout le monde, mais il aide à éviter les fringales de fin de matinée.\n\nUn bon petit-déjeuner associe protéines, fibres et un fruit, avec peu de sucres ajoutés.',
   'published', 41, NOW() - INTERVAL 30 DAY, NOW() - INTERVAL 29 DAY),
  (12, 4, 2, 'Méditation de pleine conscience : par où commencer ?',
   'Cinq minutes par jour suffisent pour commencer.\n\nInstallez-vous au calme, portez votre attention sur le souffle et, quand votre esprit s''échappe, ramenez-le doucement sans vous juger.',
   'published', 33, NOW() - INTERVAL 15 DAY, NOW() - INTERVAL 14 DAY),
  (13, 2, 4, 'Marcher : le sport le plus simple',
   'Marcher dix mille pas par jour n''est pas un dogme, mais chaque pas supplémentaire compte.\n\nChoisissez des chaussures confortables et variez les parcours pour garder la motivation.',
   'published', 18, NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 6 DAY),
  (14, 3, 2, 'Brouillon : rythmes de sommeil des adolescents',
   'Brouillon en cours de rédaction. Les adolescents ont besoin de huit à dix heures de sommeil et leur horloge biologique se décale naturellement.',
   'draft', 0, NOW() - INTERVAL 1 DAY, NULL);

INSERT IGNORE INTO favorites (id_user, id_article) VALUES (1, 2), (1, 4), (1, 10);
INSERT IGNORE INTO subscriptions (id_user, id_category) VALUES (1, 1), (1, 3), (2, 5);

-- Numéros de démo pour les comptes de démo déjà existants.
UPDATE users SET phone = '+21620000001' WHERE id = 1 AND phone IS NULL;
UPDATE users SET phone = '+21620000002' WHERE id = 2 AND phone IS NULL;
UPDATE users SET phone = '+21620000003' WHERE id = 3 AND phone IS NULL;
UPDATE users SET phone = '+21620000004' WHERE id = 4 AND phone IS NULL;
