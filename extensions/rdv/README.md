# Tache 4 — G.RV (Gestion des Rendez-vous)

Application PHP autonome (MVC) regroupant :

- **Rendez-vous (R.V)** : filtre, plats, raison, notes, date/heure de début, lieu.
- **Rappels** : R.V associé, filtre, date/heure du rappel, fréquence, statut.

Chaque entité est reliée à un utilisateur (`user_id`). Les listes utilisent une
jointure SQL : `rv JOIN user`, et `rappel JOIN rv JOIN user`.

## Prérequis

- PHP 8+ avec `pdo_mysql`
- MySQL 8+ ou MariaDB 10.4+ (clés étrangères, `CHECK`, `ENUM`)
- Apache (XAMPP/WAMP) ou `php -S`

## Installation

1. Copier le dossier `tache4_grv` dans `C:\xampp\htdocs\` (ou la racine web du serveur).
2. Démarrer Apache et MySQL.
3. Importer `database.sql` dans phpMyAdmin. Le script crée la base `grv_rdv_db`, les tables `user`, `rv`, `rappel` (ainsi que les tables médecins existantes) et les médecins de référence (aucun cabinet). Aucun compte utilisateur n'est créé. Il est idempotent et ne supprime aucune donnée existante.
4. Vérifier les identifiants PDO dans `config/database.php` :

```php
$dsn = 'mysql:host=localhost;dbname=grv_rdv_db;charset=utf8mb4';
self::$pdo = new PDO($dsn, 'root', '', [ /* ... */ ]);
```

5. Ouvrir `http://localhost/tache4_grv/index.php`.

## Comptes (authentification réelle)

La connexion lit la table `user` (e-mail **ou** nom d'utilisateur, mot de passe vérifié avec `password_verify()`).
Les patients s’inscrivent via « Créer un compte ». Créez le premier administrateur en SQL (ci-dessous) ; les suivants depuis Admin → Administrateurs.

1. Générer le hash : `php -r "echo password_hash('VotreMotDePasse', PASSWORD_DEFAULT);"`
2. Insérer le compte (rôles : `user`, `doctor`, `admin` ; statut `active` pour pouvoir se connecter, `blocked` pour refuser l'accès) :

```sql
INSERT INTO `user` (username, email, full_name, password, role, status)
VALUES ('mon_admin', 'admin@exemple.tn', 'Mon Admin', '<hash>', 'admin', 'active');
```

Redirection après connexion : `user` → tableau de bord patient, `doctor` → espace médecin, `admin` → back-office.

## Structure MVC

```
index.php                  Contrôleur frontal
config/database.php        Singleton PDO
config/Security.php        Rôles + CSRF
models/                    UserModel, AppointmentModel (RV), ReminderModel (Rappel), DoctorModel, DoctorLocationModel
controllers/               AuthController, GrvController
routes/                    auth_routes.php, grv_routes.php
views/layouts/             layout.php (FO), layout_admin.php (BO), CSS
views/grv/                 Vues FO et BO des deux entités
database.sql               Schéma + médecins et emplacements de référence
```

## Règles métier

- La date de début d'un **nouveau R.V** ne peut pas être dans le passé.
  En modification, un R.V historique peut être conservé tel quel ; toute
  nouvelle date doit rester future.
- **Aucun doublon** `(user_id, date_heure_debut)` : vérification PHP + clé unique SQL.
- Le rappel doit être **strictement antérieur** au début du R.V associé.
- Fréquence autorisée : `Ponctuel`, `Quotidien`, `Hebdomadaire`.
- Statut autorisé : `Active`, `Désactivée`.
- L'utilisateur d'un rappel est **déduit du R.V** : aucune incohérence possible.
  Une clé étrangère composite `(rv_id, user_id)` garantit également cette
  cohérence au niveau SQL.
- Suppression d'un R.V : ses rappels sont supprimés en cascade (`ON DELETE CASCADE`),
  et l'interface affiche le nombre de rappels concernés avant confirmation.
- Suppression d'un utilisateur **bloquée** tant qu'il possède des R.V ou des rappels
  (`ON DELETE RESTRICT`).

## Sécurité

- Sessions sécurisées, expiration après 30 minutes.
- CSRF sur chaque formulaire POST.
- PDO avec requêtes préparées et paramètres nommés uniquement.
- Échappement de toutes les sorties avec `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- Aucune requête SQL dans les vues.
- Contrôle de propriété en Front Office : un utilisateur ne peut modifier que
  ses propres R.V et rappels (clause `AND user_id = :uid`).
- Contrôle par rôle côté serveur (pas seulement dans l'interface) :
  - `user` (patient) : peut gerer ses propres R.V et rappels ;
  - `doctor` (medecin) : espace en lecture seule, voit uniquement les R.V dont
    `appointments.doctor_id` correspond a sa fiche `doctors` (liee par
    `doctors.user_id`) ; aucune creation/modification/suppression de R.V, aucun
    acces aux actions patient ni au back-office patients ;
  - `admin` : conserve les permissions du back-office (tous les R.V, rappels,
    medecins, patients).
- Le bouton « Supprimer le RDV » du back-office supprime le rendez-vous
  (et ses rappels en cascade), jamais le patient.

## Validation

Toute la validation des saisies est faite **uniquement en PHP** (`config/Validator.php`, appelé par
`AuthController` et `GrvController`). Les formulaires HTML n'ont aucun attribut de validation
(`required`, `pattern`, `minlength`, `maxlength`, `min`, `max`, `type="email"`) et aucun JavaScript ne valide ni ne bloque l'envoi.

Pour chaque formulaire : réception → `trim()` → contrôle de chaque champ → erreurs par champ
(`$_SESSION['hippocrates_field_errors']`, affichées sous le champ avec `fe('champ')`) → retour au
formulaire avec les valeurs saisies (mots de passe jamais conservés) → sinon requête PDO préparée.

## Remarques sur les champs

- `filtre` : catégorie ou tag du R.V / du rappel (texte libre, obligatoire, 1 à 100 caractères).
- `plats` : préférence alimentaire liée au R.V (texte libre, optionnel, 255 caractères max).
- `rappel.date_heure_rappel` : date/heure de déclenchement du rappel ; pour une
  fréquence quotidienne ou hebdomadaire, elle sert de première occurrence.

## Correspondance des noms

Les tables et colonnes demandées par la spécification sont utilisées telles quelles :

- `user` : `id`, `username`, `email`, `full_name`, `phone`, `password`
  (les colonnes `role`, `status` et `created_at` sont conservées pour
  l'authentification et la gestion des rôles déjà en place) ;
- `rv` : `id`, `user_id`, `filtre`, `plats`, `raison`, `notes`,
  `date_heure_debut`, `lieu` (les colonnes `doctor_id`, `status` et
  `created_at` sont conservées pour l'espace médecin et le suivi existants) ;
- `rappel` : `id`, `user_id`, `rv_id`, `filtre`, `date_heure_rappel`,
  `frequence`, `statut` (les colonnes `title`, `description` et `created_at`
  sont conservées pour l'interface existante).

## Carte interactive de Tunisie
- Installation existante : sauvegarder la base, puis importer `migration_carte.sql` (MariaDB/XAMPP).
- Nouvelle installation : importer `database.sql`.
- Les anciens cabinets apparaissent « À compléter » : les modifier pour saisir gouvernorat et GPS.
- Frontières : https://github.com/mtimet/tnacmaps (`geojson/governorates.geojson`), simplifiées ; licence non indiquée dans le dépôt.
- Leaflet 1.9.4 est inclus dans `assets/leaflet`. Le fond de plan vient de tile.openstreetmap.org (Internet requis ; usage soumis à la politique de tuiles OSM).
