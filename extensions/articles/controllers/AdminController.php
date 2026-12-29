<?php
declare(strict_types=1);

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/ArticleModel.php';
require_once __DIR__ . '/../models/CategoryModel.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/SubscriptionModel.php';
require_once __DIR__ . '/../models/SmsLogModel.php';
require_once __DIR__ . '/../services/ImageUploader.php';
require_once __DIR__ . '/../services/SmsService.php';
require_once __DIR__ . '/../services/NotificationService.php';

/** Back Office (admin uniquement) : statistiques, modération, catégories, SMS. */
class AdminController extends BaseController
{
    private const PER_PAGE = 10;

    public function __construct()
    {
        parent::__construct();
        AuthController::requireRole('admin');
    }

    public function dashboard(): void
    {
        $statusCounts = ArticleModel::countByStatus();
        $this->render('backoffice/dashboard', [
            'statusCounts' => $statusCounts,
            'totalArticles' => array_sum($statusCounts),
            'totalViews'   => ArticleModel::totalViews(),
            'totalUsers'   => UserModel::countAll(),
            'totalSubs'    => SubscriptionModel::countAll(),
            'totalSms'     => SmsLogModel::countAll(),
            'byCategory'   => ArticleModel::countByCategory(),
            'monthly'      => ArticleModel::monthlyCounts(6),
            'topViewed'    => ArticleModel::topViewed(5),
            'topAuthors'   => ArticleModel::topAuthors(5),
            'pending'      => ArticleModel::search(['status' => 'pending'], 5, 0),
            'pageTitle'    => 'Tableau de bord',
        ]);
    }

    /* ---------------- Modération ---------------- */

    public function articles(): void
    {
        $filters = [
            'status'   => in_array($_GET['status'] ?? '', ArticleModel::STATUSES, true) ? (string) $_GET['status'] : '',
            'q'        => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100),
            'category' => (int) ($_GET['category'] ?? 0),
            'sort'     => (($_GET['sort'] ?? '') === 'popular') ? 'popular' : 'recent',
        ];
        $total = ArticleModel::countFiltered($filters);
        $pg = $this->paginate($total, self::PER_PAGE);
        $this->render('backoffice/admin_articles', [
            'articles'     => ArticleModel::search($filters, self::PER_PAGE, $pg['offset']),
            'categories'   => CategoryModel::findAll(),
            'statusCounts' => ArticleModel::countByStatus(),
            'filters'      => $filters,
            'total'        => $total,
            'pg'           => $pg,
            'pageTitle'    => 'Modération des articles',
        ]);
    }

    public function changeStatus(): void
    {
        $this->requirePost();
        $this->requireCsrfOrDie();
        $status = (string) ($_POST['status'] ?? '');
        $article = ArticleModel::findById((int) ($_POST['id_article'] ?? 0));
        if ($article === null || !in_array($status, ['published', 'rejected', 'pending'], true)) {
            $this->redirect('admin_articles', ['notice' => 'not_found']);
        }
        $previous = $article->getStatus();
        ArticleModel::updateStatus($article->getId(), $status);
        $article->setStatus($status);
        (new NotificationService())->onStatusChange($article, $previous, $this->currentUserId());

        $back = $this->safeReturnUrl((string) ($_POST['return_url'] ?? ''), 'admin_articles');
        $notice = $status === 'published' ? 'article_published' : ($status === 'rejected' ? 'article_rejected' : 'article_updated');
        header('Location: ' . $back . (str_contains($back, '?') ? '&' : '?') . 'notice=' . $notice);
        exit;
    }

    public function deleteArticle(): void
    {
        $this->requirePost();
        $this->requireCsrfOrDie();
        $article = ArticleModel::findById((int) ($_POST['id_article'] ?? 0));
        if ($article !== null) {
            ArticleModel::deleteById($article->getId());
            ImageUploader::delete($article->getImage());
        }
        $this->redirect('admin_articles', ['notice' => 'article_deleted']);
    }

    /* ---------------- Catégories ---------------- */

    public function categories(array $errors = [], ?array $old = null): void
    {
        $editing = null;
        if ($old === null && !empty($_GET['edit'])) {
            $editing = CategoryModel::findById((int) $_GET['edit']);
        }
        $this->render('backoffice/admin_categories', [
            'categories' => CategoryModel::findAll(),
            'errors'     => $errors,
            'old'        => $old ?? ($editing ? ['id' => $editing->getId(), 'name' => $editing->getName(), 'description' => (string) $editing->getDescription()]
                                              : ['id' => 0, 'name' => '', 'description' => '']),
            'pageTitle'  => 'Catégories',
        ]);
    }

    public function saveCategory(): void
    {
        $this->requirePost();
        $this->requireCsrfOrDie();
        $id = (int) ($_POST['id_category'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        $errors = [];
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors[] = 'Le nom doit contenir entre 3 et 100 caractères.';
        } elseif (CategoryModel::nameExists($name, $id)) {
            $errors[] = 'Une catégorie porte déjà ce nom.';
        }
        if (mb_strlen($description) > 255) {
            $errors[] = 'La description ne doit pas dépasser 255 caractères.';
        }
        if ($errors) {
            $this->categories($errors, ['id' => $id, 'name' => $name, 'description' => $description]);
            return;
        }

        $category = new CategoryModel();
        $category->setId($id);
        $category->setName($name);
        $category->setDescription($description !== '' ? $description : null);
        if ($id > 0 && CategoryModel::findById($id) !== null) {
            $category->update();
        } else {
            $category->create();
        }
        $this->redirect('admin_categories', ['notice' => 'category_saved']);
    }

    public function deleteCategory(): void
    {
        $this->requirePost();
        $this->requireCsrfOrDie();
        $category = CategoryModel::findById((int) ($_POST['id_category'] ?? 0));
        if ($category === null) {
            $this->redirect('admin_categories', ['notice' => 'not_found']);
        }
        if ($category->getItemCount() > 0) {
            $this->redirect('admin_categories', ['notice' => 'category_in_use']);
        }
        CategoryModel::deleteById($category->getId());
        $this->redirect('admin_categories', ['notice' => 'category_deleted']);
    }

    /* ---------------- SMS ---------------- */

    public function sms(array $errors = [], array $old = []): void
    {
        $sms = new SmsService();
        $this->render('backoffice/admin_sms', [
            'driver'     => $sms->getDriver(),
            'logs'       => SmsLogModel::findRecent(30),
            'categories' => CategoryModel::findAll(),
            'errors'     => $errors,
            'old'        => $old + ['target' => 'all', 'category' => 0, 'phone' => '', 'message' => ''],
            'pageTitle'  => 'SMS',
        ]);
    }

    public function sendSms(): void
    {
        $this->requirePost();
        $this->requireCsrfOrDie();
        $target = (string) ($_POST['target'] ?? 'all');
        $categoryId = (int) ($_POST['category'] ?? 0);
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        $old = ['target' => $target, 'category' => $categoryId, 'phone' => $phone, 'message' => $message];

        $errors = [];
        if (mb_strlen($message) < 5 || mb_strlen($message) > 160) {
            $errors[] = 'Le message doit contenir entre 5 et 160 caractères.';
        }
        if (!in_array($target, ['all', 'category', 'single'], true)) {
            $errors[] = 'Destinataires invalides.';
        }
        if ($target === 'category' && CategoryModel::findById($categoryId) === null) {
            $errors[] = 'Choisissez une catégorie.';
        }
        if ($target === 'single' && SmsService::normalizePhone($phone) === null) {
            $errors[] = 'Numéro de téléphone invalide.';
        }
        if ($errors) {
            $this->sms($errors, $old);
            return;
        }

        $service = new SmsService();
        if ($target === 'single') {
            $recipients = [['id' => 0, 'phone' => $phone]];
        } elseif ($target === 'category') {
            $recipients = SubscriptionModel::subscribersWithPhone($categoryId);
        } else {
            $recipients = UserModel::findAllWithPhone();
        }
        if (!$recipients) {
            $this->redirect('admin_sms', ['notice' => 'sms_none']);
        }
        foreach ($recipients as &$recipient) {
            $recipient['id'] = $recipient['id'] ?: null;
        }
        unset($recipient);
        $service->sendMany($recipients, $message);
        $this->redirect('admin_sms', ['notice' => 'sms_sent']);
    }
}
