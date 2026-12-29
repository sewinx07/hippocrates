# Hippocrates — Santé mentale

Application PHP autonome (MVC) regroupant :

- **Journal d'humeur** : date/heure, niveau 1 à 10, facteurs Sommeil / Travail / Relations / Sport / Motivation, note.
- **Exercices d'activité** : titre, type d'activité, durée en minutes.
- **Notifications** : popups en haut à droite signalant les créations / modifications / suppressions.

Chaque entité est reliée à un utilisateur (`user_id`), et les listes utilisent une jointure SQL avec `users` pour afficher le nom de l'utilisateur.

## Prérequis

- PHP 8+ avec `pdo_mysql`
- MySQL 8+ ou MariaDB 10.4+ (colonne générée + contraintes `CHECK`)
- Apache (XAMPP/WAMP) ou `php -S`

## Installation

1. Placer le dossier dans `C:\xampp\htdocs\` (ou la racine web du serveur).
2. Démarrer Apache et MySQL.
3. Importer `database.sql` dans phpMyAdmin. Le script crée la base `grv_mental_db`, les 4 tables (`users`, `grv_notifications`, `mood_entries`, `activity_exercises`) et les données de démonstration.
4. Vérifier les identifiants PDO dans `config/database.php` :

```php
$dsn = 'mysql:host=localhost;dbname=grv_mental_db;charset=utf8mb4';
self::$pdo = new PDO($dsn, 'root', '', [ /* ... */ ]);
```

5. Ouvrir `http://localhost/0712/index.php`.

## Comptes de démonstration

Mot de passe commun : `Hippocrates2026!`

| Rôle | E-mail | Nom d'utilisateur | Accès |
|---|---|---|---|
| Administrateur | `admin@grv.local` | `admin` | Back Office (toutes les données) |
| Utilisateur | `user@grv.local` | `sophie_m` | Front Office (ses données) |
| Utilisateur | `user2@grv.local` | `karim_b` | Front Office (ses données) |
| Utilisateur | `user3@grv.local` | `ines_t` | Front Office (ses données) |

## Structure MVC

```
index.php                  Contrôleur frontal
config/database.php        Singleton PDO
config/Security.php        Rôles + CSRF + toasts
models/                    UserModel, MoodEntryModel, ActivityExerciseModel, NotificationModel
controllers/               AuthController, MentalHealthController, NotificationController
routes/                    auth_routes.php, mental_health_routes.php
views/layouts/             layout.php (FO), layout_admin.php (BO), notifications.php, hippocrates.css
views/auth/                login.php
views/mental_health/       Vues FO et BO (journal d'humeur et exercices)
database.sql               Schéma + données de démonstration
```

## Règles métier

- Niveau d'humeur entre **1 et 10** (PHP + contrainte SQL).
- Date/heure de l'entrée **jamais dans le futur**.
- **Une seule entrée d'humeur par utilisateur et par jour** (vérification PHP + clé unique SQL).
- Durée d'un exercice : **entier positif de 1 à 600 minutes**.
- Type d'activité limité à : marche, course, natation, vélo, yoga, musculation, autre.
- Suppression d'un utilisateur **bloquée** tant qu'il possède des entrées ou des exercices (`ON DELETE RESTRICT`).
- Suppression d'une entrée ou d'un exercice : définitive, sans impact sur l'utilisateur.
