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

