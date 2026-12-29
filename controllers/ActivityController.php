<?php
declare(strict_types=1);

/**
 * MODULE 2 — Activité physique (Front Office) et programmes sportifs (Espace pro).
 * Toutes les requêtes SQL sont regroupées ici : aucun modèle n'en contient.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/SportProgramModel.php';
require_once __DIR__ . '/../models/WorkoutSessionModel.php';

final class ActivityController
{
    /* ================================================================
       Helpers privés (flash messages, redirections, CSRF, validation)
       ================================================================ */

    private static function redirect(string $action): void
    {
        header('Location: index.php?action=' . $action);
        exit;
    }

    private static function failWith(string $action, array $errors, array $old = []): void
    {
        $_SESSION['nexus_errors'] = $errors;
        $_SESSION['nexus_old'] = $old;
        self::redirect($action);
    }

    private static function succeed(string $action, string $message): void
    {
        $_SESSION['nexus_success'] = $message;
        self::redirect($action);
    }

    private static function requireCsrf(): void
    {
        if (!Security::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Jeton CSRF invalide ou expiré.');
        }
    }

    private static function isValidDate(string $value): bool
    {
        if ($value === '') {
            return false;
        }
        $date = DateTime::createFromFormat('Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private static function isPositiveId(string $value): bool
    {
        return $value !== '' && ctype_digit($value) && (int)$value > 0;
    }

    private static function isLevel(string $value): bool
    {
        return in_array($value, ['beginner', 'intermediate', 'advanced'], true);
    }

    private static function userExists(int $userId): bool
    {
        $stmt = Database::getConnexion()->prepare('SELECT id FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        return $stmt->fetch() !== false;
    }

    /* ================================================================
       Requêtes de lecture pour les vues
       ================================================================ */

    /** @return array<int, WorkoutSessionModel> */
    public static function mySessions(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT * FROM workout_sessions WHERE user_id = :uid ORDER BY session_date DESC, id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $sessions = [];
        foreach ($stmt->fetchAll() as $row) {
            $sessions[] = WorkoutSessionModel::fromArray($row);
        }
        return $sessions;
    }

    /** @return array{total_minutes:int, total_calories:int, count:int} */
    public static function sessionTotals(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT COUNT(*) AS nb_sessions,
                    COALESCE(SUM(duration), 0) AS total_minutes,
                    COALESCE(SUM(calories_burned), 0) AS total_calories
             FROM workout_sessions WHERE user_id = :uid'
        );
        $stmt->execute([':uid' => $userId]);
        $row = $stmt->fetch() ?: [];

        return [
            'total_minutes'  => (int)($row['total_minutes'] ?? 0),
            'total_calories' => (int)($row['total_calories'] ?? 0),
            'count'          => (int)($row['nb_sessions'] ?? 0),
        ];
    }

    /** @return array<int, SportProgramModel> */
    public static function allPrograms(): array
    {
        $stmt = Database::getConnexion()->query('SELECT * FROM sport_programs ORDER BY id DESC');

        $programs = [];
        foreach ($stmt->fetchAll() as $row) {
            $programs[] = SportProgramModel::fromArray($row);
        }
        return $programs;
    }

    /** @return array<int, SportProgramModel> */
    public static function myPrograms(int $professionalId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT * FROM sport_programs WHERE professional_id = :pro ORDER BY id DESC'
        );
        $stmt->execute([':pro' => $professionalId]);

        $programs = [];
        foreach ($stmt->fetchAll() as $row) {
            $programs[] = SportProgramModel::fromArray($row);
        }
        return $programs;
    }

    public static function findSession(int $id, int $userId): ?WorkoutSessionModel
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT * FROM workout_sessions WHERE id = :id AND user_id = :uid LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : WorkoutSessionModel::fromArray($row);
    }

    public static function findProgram(int $id): ?SportProgramModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM sport_programs WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : SportProgramModel::fromArray($row);
    }

    /** @return array<int, UserModel> */
    public static function allUsers(): array
    {
        $stmt = Database::getConnexion()->query('SELECT * FROM users ORDER BY username ASC');

        $users = [];
        foreach ($stmt->fetchAll() as $row) {
            $users[] = UserModel::fromArray($row);
        }
        return $users;
    }

    /* ================================================================
       CRUD — Séances d'entraînement (Front Office)
       ================================================================ */

    public static function createSession(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $date     = trim((string)($_POST['session_date'] ?? ''));
        $duration = trim((string)($_POST['duration'] ?? ''));
        $calories = trim((string)($_POST['calories_burned'] ?? ''));
        $program  = trim((string)($_POST['program_id'] ?? ''));
        $note     = trim((string)($_POST['note'] ?? ''));
        $old      = [
            'session_date'    => $date,
            'duration'        => $duration,
            'calories_burned' => $calories,
            'program_id'      => $program,
            'note'            => $note,
        ];
        $errors   = [];

        if (!self::isValidDate($date)) {
            $errors[] = 'La date de la séance est invalide (format AAAA-MM-JJ).';
        }
        if (!self::isPositiveId($duration) || (int)$duration > 600) {
            $errors[] = 'La durée doit être comprise entre 1 et 600 minutes.';
        }
        if ($calories === '' || !ctype_digit($calories) || (int)$calories > 5000) {
            $errors[] = 'Les calories brûlées doivent être un entier compris entre 0 et 5000.';
        }
        if ($program !== '' && !self::isPositiveId($program)) {
            $errors[] = 'Le programme sélectionné est invalide.';
        }
        if (mb_strlen($note) > 255) {
            $errors[] = 'La note ne peut pas dépasser 255 caractères.';
        }

        $programId = $program === '' ? null : (int)$program;
        if ($errors === [] && $programId !== null && self::findProgram($programId) === null) {
            $errors[] = 'Le programme sélectionné n\'existe pas.';
        }
        if ($errors !== []) {
            self::failWith('mod2_activity', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO workout_sessions (user_id, program_id, session_date, duration, calories_burned, note)
             VALUES (:uid, :pid, :date, :duration, :calories, :note)'
        );
        $stmt->execute([
            ':uid'      => Security::currentUserId(),
            ':pid'      => $programId,
            ':date'     => $date,
            ':duration' => (int)$duration,
            ':calories' => (int)$calories,
            ':note'     => $note === '' ? null : $note,
        ]);

        self::succeed('mod2_activity', 'Séance d\'entraînement enregistrée avec succès.');
    }

    public static function updateSession(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id       = trim((string)($_POST['id'] ?? ''));
        $date     = trim((string)($_POST['session_date'] ?? ''));
        $duration = trim((string)($_POST['duration'] ?? ''));
        $calories = trim((string)($_POST['calories_burned'] ?? ''));
        $program  = trim((string)($_POST['program_id'] ?? ''));
        $note     = trim((string)($_POST['note'] ?? ''));
        $old      = [
            'id'              => $id,
            'session_date'    => $date,
            'duration'        => $duration,
            'calories_burned' => $calories,
            'program_id'      => $program,
            'note'            => $note,
        ];
        $errors   = [];

        if (!self::isPositiveId($id)) {
            $errors[] = 'Identifiant de séance invalide.';
        }
        if (!self::isValidDate($date)) {
            $errors[] = 'La date de la séance est invalide (format AAAA-MM-JJ).';
        }
        if (!self::isPositiveId($duration) || (int)$duration > 600) {
            $errors[] = 'La durée doit être comprise entre 1 et 600 minutes.';
        }
        if ($calories === '' || !ctype_digit($calories) || (int)$calories > 5000) {
            $errors[] = 'Les calories brûlées doivent être un entier compris entre 0 et 5000.';
        }
        if ($program !== '' && !self::isPositiveId($program)) {
            $errors[] = 'Le programme sélectionné est invalide.';
        }
        if (mb_strlen($note) > 255) {
            $errors[] = 'La note ne peut pas dépasser 255 caractères.';
        }

        $userId    = Security::currentUserId();
        $session   = self::isPositiveId($id) ? self::findSession((int)$id, $userId) : null;
        $programId = $program === '' ? null : (int)$program;

        if ($errors === [] && $session === null) {
            $errors[] = 'Séance introuvable ou non autorisée.';
        }
        if ($errors === [] && $programId !== null && self::findProgram($programId) === null) {
            $errors[] = 'Le programme sélectionné n\'existe pas.';
        }
        if ($errors !== []) {
            self::failWith('mod2_activity', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE workout_sessions
             SET program_id = :pid, session_date = :date, duration = :duration,
                 calories_burned = :calories, note = :note
             WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([
            ':pid'      => $programId,
            ':date'     => $date,
            ':duration' => (int)$duration,
            ':calories' => (int)$calories,
            ':note'     => $note === '' ? null : $note,
            ':id'       => (int)$id,
            ':uid'      => $userId,
        ]);

        self::succeed('mod2_activity', 'Séance mise à jour avec succès.');
    }

    public static function deleteSession(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id = trim((string)($_POST['id'] ?? ''));
        if (!self::isPositiveId($id)) {
            self::failWith('mod2_activity', ['Identifiant de séance invalide.']);
        }

        $stmt = Database::getConnexion()->prepare(
            'DELETE FROM workout_sessions WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([':id' => (int)$id, ':uid' => Security::currentUserId()]);

        self::succeed('mod2_activity', 'Séance supprimée.');
    }

    /* ================================================================
       CRUD — Programmes sportifs (Espace professionnel)
       ================================================================ */

    public static function createProgram(): void
    {
        Security::requireRole('professionnel');
        self::requireCsrf();

        $title     = trim((string)($_POST['title'] ?? ''));
        $level     = (string)($_POST['level'] ?? 'beginner');
        $objective = trim((string)($_POST['objective'] ?? ''));
        $details   = trim((string)($_POST['description'] ?? ''));
        $assigned  = trim((string)($_POST['assigned_user_id'] ?? ''));
        $old       = [
            'title'            => $title,
            'level'            => $level,
            'objective'        => $objective,
            'description'      => $details,
            'assigned_user_id' => $assigned,
        ];
        $errors    = [];

        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $errors[] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (!self::isLevel($level)) {
            $errors[] = 'Le niveau sélectionné est invalide.';
        }
        if (mb_strlen($objective) < 3 || mb_strlen($objective) > 255) {
            $errors[] = 'L\'objectif doit contenir entre 3 et 255 caractères.';
        }
        if (mb_strlen($details) > 1000) {
            $errors[] = 'La description ne peut pas dépasser 1000 caractères.';
        }
        if ($assigned !== '' && !self::isPositiveId($assigned)) {
            $errors[] = 'L\'utilisateur assigné est invalide.';
        }

        $assignedId = $assigned === '' ? null : (int)$assigned;
        if ($errors === [] && $assignedId !== null && !self::userExists($assignedId)) {
            $errors[] = 'L\'utilisateur assigné est introuvable.';
        }
        if ($errors !== []) {
            self::failWith('mod2_programs', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO sport_programs (professional_id, assigned_user_id, title, level, objective, description)
             VALUES (:pro, :uid, :title, :level, :objective, :description)'
        );
        $stmt->execute([
            ':pro'         => Security::currentUserId(),
            ':uid'         => $assignedId,
            ':title'       => $title,
            ':level'       => $level,
            ':objective'   => $objective,
            ':description' => $details === '' ? null : $details,
        ]);

        self::succeed('mod2_programs', 'Programme sportif créé avec succès.');
    }

    public static function updateProgram(): void
    {
        Security::requireRole('professionnel');
        self::requireCsrf();

        $id        = trim((string)($_POST['id'] ?? ''));
        $title     = trim((string)($_POST['title'] ?? ''));
        $level     = (string)($_POST['level'] ?? 'beginner');
        $objective = trim((string)($_POST['objective'] ?? ''));
        $details   = trim((string)($_POST['description'] ?? ''));
        $assigned  = trim((string)($_POST['assigned_user_id'] ?? ''));
        $old       = [
            'id'               => $id,
            'title'            => $title,
            'level'            => $level,
            'objective'        => $objective,
            'description'      => $details,
            'assigned_user_id' => $assigned,
        ];
        $errors    = [];

        if (!self::isPositiveId($id)) {
            $errors[] = 'Identifiant du programme invalide.';
        }
        if (mb_strlen($title) < 3 || mb_strlen($title) > 150) {
            $errors[] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (!self::isLevel($level)) {
            $errors[] = 'Le niveau sélectionné est invalide.';
        }
        if (mb_strlen($objective) < 3 || mb_strlen($objective) > 255) {
            $errors[] = 'L\'objectif doit contenir entre 3 et 255 caractères.';
        }
        if (mb_strlen($details) > 1000) {
            $errors[] = 'La description ne peut pas dépasser 1000 caractères.';
        }
        if ($assigned !== '' && !self::isPositiveId($assigned)) {
            $errors[] = 'L\'utilisateur assigné est invalide.';
        }

        $pro         = Security::currentUserId();
        $program     = self::isPositiveId($id) ? self::findProgram((int)$id) : null;
        $assignedId  = $assigned === '' ? null : (int)$assigned;

        if ($errors === [] && ($program === null || $program->getProfessionalId() !== $pro)) {
            $errors[] = 'Programme introuvable ou non autorisé.';
        }
        if ($errors === [] && $assignedId !== null && !self::userExists($assignedId)) {
            $errors[] = 'L\'utilisateur assigné est introuvable.';
        }
        if ($errors !== []) {
            self::failWith('mod2_programs', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE sport_programs
             SET assigned_user_id = :uid, title = :title, level = :level,
                 objective = :objective, description = :description
             WHERE id = :id AND professional_id = :pro'
        );
        $stmt->execute([
            ':uid'         => $assignedId,
            ':title'       => $title,
            ':level'       => $level,
            ':objective'   => $objective,
            ':description' => $details === '' ? null : $details,
            ':id'          => (int)$id,
            ':pro'         => $pro,
        ]);

        self::succeed('mod2_programs', 'Programme sportif mis à jour.');
    }

    public static function deleteProgram(): void
    {
        Security::requireRole('professionnel');
        self::requireCsrf();

        $id = trim((string)($_POST['id'] ?? ''));
        if (!self::isPositiveId($id)) {
            self::failWith('mod2_programs', ['Identifiant du programme invalide.']);
        }

        $program = self::findProgram((int)$id);
        if ($program === null || $program->getProfessionalId() !== Security::currentUserId()) {
            self::failWith('mod2_programs', ['Programme introuvable ou non autorisé.']);
        }

        $stmt = Database::getConnexion()->prepare(
            'DELETE FROM sport_programs WHERE id = :id AND professional_id = :pro'
        );
        $stmt->execute([':id' => (int)$id, ':pro' => Security::currentUserId()]);

        self::succeed('mod2_programs', 'Programme sportif supprimé.');
    }
}
