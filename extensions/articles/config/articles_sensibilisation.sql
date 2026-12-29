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
