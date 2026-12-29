# VitaCare — Module 5 : Articles & sensibilisation (version avancée)

PHP 8 · MVC sans framework · PDO/MySQL · sessions sécurisées · 100 % PHP (aucun JavaScript), aucune dépendance externe.

## Installation (XAMPP)
1. Copier ce dossier dans `htdocs/` (ex. `htdocs/articles-sensibilisation`).
2. Démarrer Apache + MySQL, puis importer `config/articles_sensibilisation.sql` dans phpMyAdmin.
   - Le script est réimportable : il recrée les tables du module et ajoute `users.phone` si elle manque.
3. Ouvrir `http://localhost/articles-sensibilisation/index.php`.

Comptes de démo (mot de passe `password123`) : `user1` (utilisateur), `pro1` / `pro2` (professionnels), `admin1` (administrateur).

## Fonctionnalités
| Espace | Fonctionnalités |
|---|---|
| **Front Office** (template vert, `assets/css/front.css`) | liste d'articles, **recherche** (titre + contenu), filtre par catégorie, tri (récents / plus lus), pagination, page détail, compteur de lectures, « À lire aussi », **favoris**, profil avec numéro de téléphone et **abonnement SMS** par catégorie |
| **Espace professionnel** | créer / modifier / supprimer ses articles, contenu + **image** (JPG/PNG/WebP, 2 Mo), brouillon ou envoi pour validation |
| **Back Office** (template sombre, `assets/css/admin.css`) | **tableau de bord statistiques** (statuts, articles par catégorie, par mois, top lus, top auteurs, SMS), modération (publier / rejeter / modifier / supprimer, filtres + recherche), CRUD catégories, **envoi de SMS** + journal |
| **SMS** | automatiques : article soumis → admins ; publié → auteur + abonnés de la catégorie ; rejeté → auteur. Manuels : tous / abonnés d'une catégorie / un numéro |

### SMS
Par défaut les SMS sont **simulés** et enregistrés dans le journal (Back Office > SMS), ce qui suffit pour la démonstration.
Pour envoyer de vrais SMS : copier `config/sms.local.example.php` en `config/sms.local.php` (ignoré par git) et renseigner les identifiants Twilio.

## Architecture MVC
```
index.php            routeur (?action=…) + sécurité de session + en-têtes
config/              database.php, helpers.php, sms.php, SQL
models/              toute la SQL (BaseModel, Article, Category, User, Favorite, Subscription, SmsLog)
controllers/         Auth, Article (front + pro), User (profil), Admin (back office) — aucune SQL
services/            SmsService, NotificationService, ImageUploader
views/frontoffice/   template utilisateur       views/backoffice/   template admin
views/partials/      pagination + champs de formulaire partagés
assets/              css/front.css, css/admin.css
uploads/             images téléversées (exécution PHP interdite)
```
Entités : **Article** ↔ **Catégorie** (1 catégorie → N articles), plus `favorites`, `subscriptions`, `sms_log`.

## Sécurité et validation
- Requêtes préparées PDO partout ; `LIKE` avec échappement des jokers `%` `_`.
- Mots de passe `password_hash`, sessions durcies (HttpOnly, SameSite, ID régénéré, expiration 30 min), jeton CSRF sur tous les POST, échappement XSS (`e()`), CSP, contrôle des rôles et du propriétaire.
- Upload : type vérifié sur le contenu du fichier, nom aléatoire, taille limitée.
- Validation 100 % **PHP** (serveur) sur tous les formulaires : connexion, article, catégorie, profil, SMS ; les erreurs s'affichent en haut du formulaire et les saisies sont conservées.
