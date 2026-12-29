<?php
declare(strict_types=1);

/**
 * MODULE 3 — Nutrition : suivi quotidien des repas (Front Office) et
 * catalogue des aliments (Back Office).
 * Les gardes de sécurité sont appelées explicitement via Security:: car
 * ce contrôleur n'hérite pas de la classe Security.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/FoodModel.php';
require_once __DIR__ . '/../models/MealModel.php';

final class NutritionController
{
    private const MEAL_TYPES = ['breakfast', 'lunch', 'dinner', 'snack'];

    /* ================================================================
       Helpers privés (flash messages, redirections, CSRF, validations)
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

    /** @return array<int, string> */
    private static function mealErrors(string $mealDate, string $mealType, int $foodId, string $quantity): array
    {
        $errors = [];

        $parsedDate = DateTime::createFromFormat('Y-m-d', $mealDate);
        if ($mealDate === '' || $parsedDate === false || $parsedDate->format('Y-m-d') !== $mealDate) {
            $errors[] = 'La date du repas est invalide (format attendu : AAAA-MM-JJ).';
        }
        if (!in_array($mealType, self::MEAL_TYPES, true)) {
            $errors[] = 'Le type de repas est invalide.';
        }
        if ($foodId <= 0 || self::findFood($foodId) === null) {
            $errors[] = 'Veuillez choisir un aliment existant.';
        }
        if (!is_numeric($quantity) || (float)$quantity < 1 || (float)$quantity > 2000) {
            $errors[] = 'La quantité doit être un nombre compris entre 1 et 2000 grammes.';
        }

        return $errors;
    }

    /**
     * @param array{name:string, calories_per_100g:string, proteins:string, carbs:string, fats:string} $input
     * @return array<int, string>
     */
    private static function foodErrors(array $input, ?int $excludeId = null): array
    {
        $errors = [];
        $name = $input['name'];
        $length = mb_strlen($name);

        if ($length < 2 || $length > 150) {
            $errors[] = 'Le nom de l\'aliment doit contenir entre 2 et 150 caractères.';
        }

        $numericFields = [
            'calories_per_100g' => 'Les calories pour 100 g',
            'proteins'          => 'Les protéines',
            'carbs'             => 'Les glucides',
            'fats'              => 'Les lipides',
        ];
        foreach ($numericFields as $key => $label) {
            $value = $input[$key];
            if (!is_numeric($value) || (float)$value < 0) {
                $errors[] = $label . ' doivent être un nombre positif ou nul.';
            }
        }

        if ($errors === []) {
            $sql = 'SELECT id FROM foods WHERE name = :n' . ($excludeId === null ? '' : ' AND id <> :id') . ' LIMIT 1';
            $check = Database::getConnexion()->prepare($sql);
            $params = [':n' => $name];
            if ($excludeId !== null) {
                $params[':id'] = $excludeId;
            }
            $check->execute($params);
            if ($check->fetch() !== false) {
                $errors[] = 'Un aliment porte déjà ce nom.';
            }
        }

        return $errors;
    }

    /* ================================================================
       Requêtes de lecture pour les vues
       ================================================================ */

    /** @return array<int, MealModel> */
    public static function myMeals(int $userId): array
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT m.id, m.user_id, m.food_id, m.meal_date, m.meal_type, m.quantity, m.created_at,
                    f.name AS food_name, f.calories_per_100g, f.proteins, f.carbs, f.fats
             FROM meals m
             INNER JOIN foods f ON f.id = m.food_id
             WHERE m.user_id = :uid
             ORDER BY m.meal_date DESC, m.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $meals = [];
        foreach ($stmt->fetchAll() as $row) {
            $meals[] = MealModel::fromArray($row);
        }
        return $meals;
    }

    /** @return array{calories:float, proteins:float, carbs:float, fats:float, count:int} */
    public static function dailyTotals(int $userId, string $date = ''): array
    {
        if ($date === '') {
            $date = date('Y-m-d');
        }

        $totals = [
            'calories' => 0.0,
            'proteins' => 0.0,
            'carbs'    => 0.0,
            'fats'     => 0.0,
            'count'    => 0,
        ];

        foreach (self::myMeals($userId) as $meal) {
            if ($meal->getMealDate() !== $date) {
                continue;
            }
            $ratio = $meal->getQuantity() / 100;
            $totals['calories'] += $meal->getCalculatedCalories();
            $totals['proteins'] += $meal->getProteinsPer100g() * $ratio;
            $totals['carbs']    += $meal->getCarbsPer100g() * $ratio;
            $totals['fats']     += $meal->getFatsPer100g() * $ratio;
            $totals['count']++;
        }

        $totals['calories'] = round($totals['calories'], 1);
        $totals['proteins'] = round($totals['proteins'], 1);
        $totals['carbs']    = round($totals['carbs'], 1);
        $totals['fats']     = round($totals['fats'], 1);

        return $totals;
    }

    /** @return array<int, FoodModel> */
    public static function allFoods(): array
    {
        $stmt = Database::getConnexion()->query('SELECT * FROM foods ORDER BY name ASC');

        $foods = [];
        foreach ($stmt->fetchAll() as $row) {
            $foods[] = FoodModel::fromArray($row);
        }
        return $foods;
    }

    public static function findMeal(int $id, int $userId): ?MealModel
    {
        $stmt = Database::getConnexion()->prepare(
            'SELECT m.id, m.user_id, m.food_id, m.meal_date, m.meal_type, m.quantity, m.created_at,
                    f.name AS food_name, f.calories_per_100g, f.proteins, f.carbs, f.fats
             FROM meals m
             INNER JOIN foods f ON f.id = m.food_id
             WHERE m.id = :id AND m.user_id = :uid
             LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmt->fetch();

        return $row === false ? null : MealModel::fromArray($row);
    }

    public static function findFood(int $id): ?FoodModel
    {
        $stmt = Database::getConnexion()->prepare('SELECT * FROM foods WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : FoodModel::fromArray($row);
    }

    /* ================================================================
       CRUD — Repas quotidiens (Front Office)
       ================================================================ */

    public static function createMeal(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $mealDate = trim((string)($_POST['meal_date'] ?? ''));
        $mealType = (string)($_POST['meal_type'] ?? '');
        $foodId   = (int)($_POST['food_id'] ?? 0);
        $quantity = trim((string)($_POST['quantity'] ?? ''));

        $old = [
            'meal_date' => $mealDate,
            'meal_type' => $mealType,
            'food_id'   => $foodId,
            'quantity'  => $quantity,
        ];
        $errors = self::mealErrors($mealDate, $mealType, $foodId, $quantity);
        if ($errors !== []) {
            self::failWith('mod3_nutrition', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO meals (user_id, food_id, meal_date, meal_type, quantity)
             VALUES (:uid, :fid, :date, :type, :qty)'
        );
        $stmt->execute([
            ':uid'  => Security::currentUserId(),
            ':fid'  => $foodId,
            ':date' => $mealDate,
            ':type' => $mealType,
            ':qty'  => (float)$quantity,
        ]);

        self::succeed('mod3_nutrition', 'Repas ajouté avec succès.');
    }

    public static function updateMeal(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id       = (int)($_POST['id'] ?? 0);
        $mealDate = trim((string)($_POST['meal_date'] ?? ''));
        $mealType = (string)($_POST['meal_type'] ?? '');
        $foodId   = (int)($_POST['food_id'] ?? 0);
        $quantity = trim((string)($_POST['quantity'] ?? ''));

        $old = [
            'id'        => $id,
            'meal_date' => $mealDate,
            'meal_type' => $mealType,
            'food_id'   => $foodId,
            'quantity'  => $quantity,
        ];
        $errors = self::mealErrors($mealDate, $mealType, $foodId, $quantity);
        if ($id <= 0 || self::findMeal($id, Security::currentUserId()) === null) {
            $errors[] = 'Repas introuvable ou modification impossible.';
        }
        if ($errors !== []) {
            self::failWith('mod3_nutrition', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE meals SET food_id = :fid, meal_date = :date, meal_type = :type, quantity = :qty
             WHERE id = :id AND user_id = :uid'
        );
        $stmt->execute([
            ':fid'  => $foodId,
            ':date' => $mealDate,
            ':type' => $mealType,
            ':qty'  => (float)$quantity,
            ':id'   => $id,
            ':uid'  => Security::currentUserId(),
        ]);

        self::succeed('mod3_nutrition', 'Repas mis à jour avec succès.');
    }

    public static function deleteMeal(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0 || self::findMeal($id, Security::currentUserId()) === null) {
            self::failWith('mod3_nutrition', ['Repas introuvable ou suppression impossible.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM meals WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $id, ':uid' => Security::currentUserId()]);

        self::succeed('mod3_nutrition', 'Repas supprimé.');
    }

    /* ================================================================
       CRUD — Catalogue des aliments (Back Office, réservé aux admins)
       ================================================================ */

    public static function createFood(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $input = [
            'name'              => trim((string)($_POST['name'] ?? '')),
            'calories_per_100g' => trim((string)($_POST['calories_per_100g'] ?? '')),
            'proteins'          => trim((string)($_POST['proteins'] ?? '')),
            'carbs'             => trim((string)($_POST['carbs'] ?? '')),
            'fats'              => trim((string)($_POST['fats'] ?? '')),
        ];
        $errors = self::foodErrors($input);
        if ($errors !== []) {
            self::failWith('mod3_foods', $errors, $input);
        }

        $stmt = Database::getConnexion()->prepare(
            'INSERT INTO foods (name, calories_per_100g, proteins, carbs, fats)
             VALUES (:n, :cal, :pro, :carb, :fat)'
        );
        $stmt->execute([
            ':n'    => $input['name'],
            ':cal'  => (float)$input['calories_per_100g'],
            ':pro'  => (float)$input['proteins'],
            ':carb' => (float)$input['carbs'],
            ':fat'  => (float)$input['fats'],
        ]);

        self::succeed('mod3_foods', 'Aliment créé avec succès.');
    }

    public static function updateFood(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $input = [
            'name'              => trim((string)($_POST['name'] ?? '')),
            'calories_per_100g' => trim((string)($_POST['calories_per_100g'] ?? '')),
            'proteins'          => trim((string)($_POST['proteins'] ?? '')),
            'carbs'             => trim((string)($_POST['carbs'] ?? '')),
            'fats'              => trim((string)($_POST['fats'] ?? '')),
        ];
        $old = $input;
        $old['id'] = $id;

        $errors = self::foodErrors($input, $id > 0 ? $id : null);
        if ($id <= 0 || self::findFood($id) === null) {
            $errors[] = 'Aliment introuvable ou modification impossible.';
        }
        if ($errors !== []) {
            self::failWith('mod3_foods', $errors, $old);
        }

        $stmt = Database::getConnexion()->prepare(
            'UPDATE foods SET name = :n, calories_per_100g = :cal, proteins = :pro,
                              carbs = :carb, fats = :fat
             WHERE id = :id'
        );
        $stmt->execute([
            ':n'    => $input['name'],
            ':cal'  => (float)$input['calories_per_100g'],
            ':pro'  => (float)$input['proteins'],
            ':carb' => (float)$input['carbs'],
            ':fat'  => (float)$input['fats'],
            ':id'   => $id,
        ]);

        self::succeed('mod3_foods', 'Aliment mis à jour avec succès.');
    }

    public static function deleteFood(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0 || self::findFood($id) === null) {
            self::failWith('mod3_foods', ['Aliment introuvable ou suppression impossible.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM foods WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::succeed('mod3_foods', 'Aliment supprimé.');
    }
}
