<?php
declare(strict_types=1);

// =====================================================================
// Hippocrates - Santé mentale : journal d'humeur et exercices d'activité.
// Controleur frontal unique (MVC simple).
// =====================================================================

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
session_name('HIPPO_MENTAL');
session_start();

$sessionLifetime = 1800;
if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity'] > $sessionLifetime)) {
    $_SESSION = [];
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; script-src 'self' 'unsafe-inline'");

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/Security.php';

if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$csrfToken       = Security::getCsrfToken();
$currentUsername = (string)($_SESSION['username'] ?? '');
$currentRole     = (string)($_SESSION['role'] ?? '');
$userId          = Security::currentUserId();
$pageTitle       = 'Hippocrates - Santé mentale';

// Flash messages (compat + toasts)
$errors  = $_SESSION['hippocrates_errors'] ?? [];
$old     = $_SESSION['hippocrates_old'] ?? [];
$success = $_SESSION['hippocrates_success'] ?? '';
$toasts  = Security::pullToasts();
unset($_SESSION['hippocrates_errors'], $_SESSION['hippocrates_old'], $_SESSION['hippocrates_success']);
if (!is_array($errors)) {
    $errors = [];
}
if (!is_array($old)) {
    $old = [];
}
// Convert legacy messages to toasts so the popup system shows them.
if ($success !== '') {
    $toasts[] = ['type' => 'success', 'title' => 'Succès', 'message' => (string)$success];
    $success = '';
}
foreach ($errors as $err) {
    $toasts[] = ['type' => 'error', 'title' => 'Erreur', 'message' => (string)$err];
}

$routeHandled = false;

$action = $_GET['action'] ?? 'home';
if (!is_string($action)) {
    $action = 'home';
}

if ($action === 'home') {
    if (Security::isAuthenticated()) {
        $destination = $currentRole === 'admin' ? 'mh_admin' : 'mh_front';
    } else {
        $destination = 'mh_login';
    }
    header('Location: index.php?action=' . $destination);
    exit;
}

foreach (glob(__DIR__ . '/routes/*.php') ?: [] as $routeFile) {
    require $routeFile;
    if ($routeHandled) {
        break;
    }
}

if (!$routeHandled) {
    http_response_code(404);
    $pageTitle = 'Page introuvable - Hippocrates';
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
        <link rel="stylesheet" href="views/layouts/hippocrates.css">
    </head>
    <body class="front">
        <main class="shell">
            <section class="card text-center" style="max-width:560px;margin:70px auto;">
                <div class="icon-badge" aria-hidden="true">?</div>
                <h1>Page introuvable</h1>
                <p class="muted">La ressource demandee n'existe pas dans cette application.</p>
                <a class="btn btn-primary" href="index.php">Retour a l'accueil</a>
            </section>
        </main>
    </body>
    </html>
    <?php
}
