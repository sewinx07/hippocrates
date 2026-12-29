<?php
declare(strict_types=1);

/**
 * MODULE 5 — Articles & sensibilisation.
 * Front Office : lecture des articles publiés et filtrage par catégorie.
 * Espace professionnel : rédaction / publication de ses propres articles.
 * Back Office : modération des articles et CRUD des catégories.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Security.php';
require_once __DIR__ . '/../models/CategoryModel.php';
require_once __DIR__ . '/../models/ArticleModel.php';

final class ArticleController
{
    /** Projection jointe réutilisée par toutes les lectures d'articles. */
    private const ARTICLE_SELECT = 'SELECT a.id, a.author_id, a.category_id, a.title, a.content, '
        . 'a.status, a.created_at, a.published_at, '
        . 'c.name AS category_name, u.username AS author_name '
        . 'FROM articles a '
        . 'JOIN categories c ON c.id = a.category_id '
        . 'JOIN users u ON u.id = a.author_id';

    private const STATUSES = ['draft', 'pending', 'published', 'rejected'];

    /* ================================================================
       Helpers privés (flash messages, redirections, CSRF, sécurité)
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

    private static function isAdmin(): bool
    {
        return ($_SESSION['role'] ?? '') === 'admin';
    }

    /** Un professionnel ne peut soumettre que brouillon / en attente. */
    private static function normalizeStatusForRole(string $status): string
    {
        if (!self::isAdmin() && !in_array($status, ['draft', 'pending'], true)) {
            return 'pending';
        }
        return $status;
    }

    private static function canManage(ArticleModel $article): bool
    {
        return self::isAdmin() || $article->getAuthorId() === Security::currentUserId();
    }

    /* ================================================================
       Requêtes de lecture pour les vues
       ================================================================ */

    /**
     * Articles publics (statut published uniquement), jointures catégorie/auteur.
     * @return array<int, ArticleModel>
     */
    public static function publishedArticles(?int $categoryId = null, string $keyword = ''): array
    {
        $sql = self::ARTICLE_SELECT . ' WHERE a.status = :status';
        $params = [':status' => 'published'];

        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND a.category_id = :category_id';
            $params[':category_id'] = $categoryId;
        }
        if ($keyword !== '') {
            // Deux marqueurs distincts : PDO en mode natif interdit leur réutilisation.
            $sql .= ' AND (a.title LIKE :keyword_title OR a.content LIKE :keyword_content)';
            $params[':keyword_title'] = '%' . $keyword . '%';
            $params[':keyword_content'] = '%' . $keyword . '%';
        }
        $sql .= ' ORDER BY a.published_at DESC, a.id DESC';

        $stmt = Database::getConnexion()->prepare($sql);
        $stmt->execute($params);

        $articles = [];
        foreach ($stmt->fetchAll() as $row) {
            $articles[] = ArticleModel::fromArray($row);
        }
        return $articles;
    }

    /**
     * Recherche dans les articles publiés (Front Office).
     * Le mot-clé est conservé en flash puis réinjecté dans la vue via $old.
     */
    public static function searchArticles(): void
    {
        Security::requireAuth();
        self::requireCsrf();

        $keyword = trim((string)($_POST['keyword'] ?? ''));
        if (mb_strlen($keyword) < 2 || mb_strlen($keyword) > 100) {
            self::failWith('mod5_articles', ['La recherche doit contenir entre 2 et 100 caractères.'], ['article_search' => '']);
        }

        $_SESSION['nexus_old'] = ['article_search' => $keyword];
        self::redirect('mod5_articles');
    }

    /** @return array<int, CategoryModel> */
    public static function allCategories(): array
    {
        $stmt = Database::getConnexion()->query('SELECT id, name, description FROM categories ORDER BY name ASC, id ASC');
        $categories = [];
        foreach ($stmt->fetchAll() as $row) {
            $categories[] = CategoryModel::fromArray($row);
        }
        return $categories;
    }

    /**
     * Lecteur public : seuls les articles publiés sont accessibles.
     * Pour la gestion (tous statuts), utiliser findManagedArticle().
     */
    public static function findArticle(int $id): ?ArticleModel
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare(
            self::ARTICLE_SELECT . ' WHERE a.id = :id AND a.status = :status LIMIT 1'
        );
        $stmt->execute([':id' => $id, ':status' => 'published']);
        $row = $stmt->fetch();

        return $row === false ? null : ArticleModel::fromArray($row);
    }

    /** @return array<int, ArticleModel> */
    public static function allArticles(): array
    {
        $stmt = Database::getConnexion()->prepare(
            self::ARTICLE_SELECT . ' ORDER BY a.created_at DESC, a.id DESC'
        );
        $stmt->execute();

        $articles = [];
        foreach ($stmt->fetchAll() as $row) {
            $articles[] = ArticleModel::fromArray($row);
        }
        return $articles;
    }

    public static function findCategory(int $id): ?CategoryModel
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare(
            'SELECT id, name, description FROM categories WHERE id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : CategoryModel::fromArray($row);
    }

    /** Lecture interne (modération) : tous les statuts, avec jointures. */
    private static function findManagedArticle(int $id): ?ArticleModel
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = Database::getConnexion()->prepare(self::ARTICLE_SELECT . ' WHERE a.id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : ArticleModel::fromArray($row);
    }

    /* ================================================================
       Validation serveur partagée
       ================================================================ */

    /**
     * @return array{0: array<int, string>, 1: int, 2: string} erreurs, categoryId, statut
     */
    private static function validateArticle(
        string $title,
        string $content,
        mixed $categoryRaw,
        string $status,
        PDO $pdo
    ): array {
        $errors = [];

        $titleLength = mb_strlen($title);
        if ($titleLength < 5 || $titleLength > 200) {
            $errors[] = 'Le titre doit contenir entre 5 et 200 caractères.';
        }
        if (mb_strlen($content) < 20) {
            $errors[] = 'Le contenu doit contenir au moins 20 caractères.';
        }

        $categoryId = is_numeric($categoryRaw) ? (int)$categoryRaw : 0;
        if ($categoryId <= 0) {
            $errors[] = 'Veuillez sélectionner une catégorie valide.';
        } else {
            $check = $pdo->prepare('SELECT id FROM categories WHERE id = :id LIMIT 1');
            $check->execute([':id' => $categoryId]);
            if ($check->fetch() === false) {
                $errors[] = 'La catégorie sélectionnée n\'existe pas.';
            }
        }

        if (!in_array($status, self::STATUSES, true)) {
            $errors[] = 'Statut invalide.';
        }

        return [$errors, $categoryId, $status];
    }

    /** @return array<int, string> */
    private static function validateCategory(string $name, string $description, PDO $pdo, ?int $excludeId = null): array
    {
        $errors = [];

        $nameLength = mb_strlen($name);
        if ($nameLength < 2 || $nameLength > 100) {
            $errors[] = 'Le nom de la catégorie doit contenir entre 2 et 100 caractères.';
        }
        if (mb_strlen($description) > 255) {
            $errors[] = 'La description ne peut pas dépasser 255 caractères.';
        }

        if ($errors === []) {
            if ($excludeId === null) {
                $check = $pdo->prepare('SELECT id FROM categories WHERE name = :name LIMIT 1');
                $check->execute([':name' => $name]);
            } else {
                $check = $pdo->prepare('SELECT id FROM categories WHERE name = :name AND id <> :id LIMIT 1');
                $check->execute([':name' => $name, ':id' => $excludeId]);
            }
            if ($check->fetch() !== false) {
                $errors[] = 'Ce nom de catégorie existe déjà.';
            }
        }

        return $errors;
    }

    /** Horodatage de publication : NOW() uniquement lors du premier passage à published. */
    private static function publishedAtExpression(bool $stamp): string
    {
        return $stamp ? 'NOW()' : 'published_at';
    }

    /* ================================================================
       CRUD — Articles (Espace pro & Back Office)
       ================================================================ */

    public static function articleCreate(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $title   = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $categoryRaw = $_POST['category_id'] ?? '';
        $status  = self::normalizeStatusForRole((string)($_POST['status'] ?? 'pending'));

        $old = [
            'title'       => $title,
            'content'     => $content,
            'category_id' => (string)$categoryRaw,
            'status'      => $status,
        ];

        $pdo = Database::getConnexion();
        [$errors, $categoryId, $status] = self::validateArticle($title, $content, $categoryRaw, $status, $pdo);
        if ($errors !== []) {
            self::failWith('mod5_manage', $errors, $old);
        }

        $publishedExpr = $status === 'published' ? 'NOW()' : 'NULL';
        $stmt = $pdo->prepare(
            'INSERT INTO articles (author_id, category_id, title, content, status, published_at) '
            . 'VALUES (:author, :category, :title, :content, :status, ' . $publishedExpr . ')'
        );
        $stmt->execute([
            ':author'   => Security::currentUserId(),
            ':category' => $categoryId,
            ':title'    => $title,
            ':content'  => $content,
            ':status'   => $status,
        ]);

        self::succeed('mod5_manage', 'Article créé avec succès.');
    }

    public static function articleUpdate(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $id      = (int)($_POST['id'] ?? 0);
        $title   = trim((string)($_POST['title'] ?? ''));
        $content = trim((string)($_POST['content'] ?? ''));
        $categoryRaw = $_POST['category_id'] ?? '';
        $status  = self::normalizeStatusForRole((string)($_POST['status'] ?? 'pending'));

        $old = [
            'id'          => $id,
            'title'       => $title,
            'content'     => $content,
            'category_id' => (string)$categoryRaw,
            'status'      => $status,
        ];

        $pdo = Database::getConnexion();
        $current = self::findManagedArticle($id);
        if ($current === null || !self::canManage($current)) {
            self::failWith('mod5_manage', ['Article introuvable ou modification non autorisée.']);
        }

        [$errors, $categoryId, $status] = self::validateArticle($title, $content, $categoryRaw, $status, $pdo);
        if ($errors !== []) {
            self::failWith('mod5_manage', $errors, $old);
        }

        $stamp = $status === 'published' && $current->getPublishedAt() === null;
        $publishedExpr = self::publishedAtExpression($stamp);
        $stmt = $pdo->prepare(
            'UPDATE articles SET category_id = :category, title = :title, content = :content, '
            . 'status = :status, published_at = ' . $publishedExpr . ' WHERE id = :id'
        );
        $stmt->execute([
            ':category' => $categoryId,
            ':title'    => $title,
            ':content'  => $content,
            ':status'   => $status,
            ':id'       => $id,
        ]);

        self::succeed('mod5_manage', 'Article mis à jour avec succès.');
    }

    public static function articleDelete(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $current = self::findManagedArticle($id);
        if ($current === null || !self::canManage($current)) {
            self::failWith('mod5_manage', ['Suppression impossible : article introuvable ou non autorisé.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM articles WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::succeed('mod5_manage', 'Article supprimé.');
    }

    public static function articleStatus(): void
    {
        Security::requireAnyRole('professionnel', 'admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        $status = self::normalizeStatusForRole((string)($_POST['status'] ?? ''));

        $current = self::findManagedArticle($id);
        if ($current === null || !self::canManage($current)) {
            self::failWith('mod5_manage', ['Changement de statut refusé : article introuvable ou non autorisé.']);
        }
        if (!in_array($status, self::STATUSES, true)) {
            self::failWith('mod5_manage', ['Statut invalide.']);
        }

        $stamp = $status === 'published' && $current->getPublishedAt() === null;
        $publishedExpr = self::publishedAtExpression($stamp);
        $stmt = Database::getConnexion()->prepare(
            'UPDATE articles SET status = :status, published_at = ' . $publishedExpr . ' WHERE id = :id'
        );
        $stmt->execute([':status' => $status, ':id' => $id]);

        self::succeed('mod5_manage', 'Statut de l\'article mis à jour.');
    }

    /* ================================================================
       CRUD — Catégories (Back Office, réservé aux administrateurs)
       ================================================================ */

    public static function categoryCreate(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $name        = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $old = ['name' => $name, 'description' => $description];

        $pdo = Database::getConnexion();
        $errors = self::validateCategory($name, $description, $pdo);
        if ($errors !== []) {
            self::failWith('mod5_manage', $errors, $old);
        }

        $stmt = $pdo->prepare('INSERT INTO categories (name, description) VALUES (:name, :description)');
        $stmt->execute([
            ':name'        => $name,
            ':description' => $description === '' ? null : $description,
        ]);

        self::succeed('mod5_manage', 'Catégorie créée avec succès.');
    }

    public static function categoryUpdate(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $id          = (int)($_POST['id'] ?? 0);
        $name        = trim((string)($_POST['name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $old = ['id' => $id, 'name' => $name, 'description' => $description];

        $pdo = Database::getConnexion();
        if (self::findCategory($id) === null) {
            self::failWith('mod5_manage', ['Catégorie introuvable.']);
        }

        $errors = self::validateCategory($name, $description, $pdo, $id);
        if ($errors !== []) {
            self::failWith('mod5_manage', $errors, $old);
        }

        $stmt = $pdo->prepare('UPDATE categories SET name = :name, description = :description WHERE id = :id');
        $stmt->execute([
            ':name'        => $name,
            ':description' => $description === '' ? null : $description,
            ':id'          => $id,
        ]);

        self::succeed('mod5_manage', 'Catégorie mise à jour.');
    }

    public static function categoryDelete(): void
    {
        Security::requireRole('admin');
        self::requireCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if (self::findCategory($id) === null) {
            self::failWith('mod5_manage', ['Catégorie introuvable.']);
        }

        $stmt = Database::getConnexion()->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);

        self::succeed('mod5_manage', 'Catégorie supprimée.');
    }
}
