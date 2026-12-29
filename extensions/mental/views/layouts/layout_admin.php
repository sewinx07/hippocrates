<?php
declare(strict_types=1);

/**
 * Layout Admin (sidebar) — Santé mentale.
 * Variables: $pageTitle, $content, $currentUsername, $currentRole, $csrfToken, $toasts.
 */
$pageTitle       = $pageTitle ?? 'Administration - Hippocrates';
$content         = $content ?? '';
$currentUsername = $currentUsername ?? '';
$currentRole     = $currentRole ?? '';
$toasts          = $toasts ?? [];

if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('nav_active')) {
    function nav_active(string $name): string
    {
        global $action;
        return (($action ?? '') === $name) ? ' aria-current="page" class="active"' : '';
    }
}
$displayName = $currentUsername;
if (!empty($_SESSION['full_name'])) {
    $displayName = (string)$_SESSION['full_name'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <link rel="stylesheet" href="views/layouts/hippocrates.css">
</head>
<body class="admin">
<a class="skip-link" href="#main-content">Aller au contenu principal</a>

<?php if (!empty($toasts)): ?>
<div class="toast-wrap" id="toast-wrap" aria-live="polite" aria-label="Notifications">
    <?php foreach ($toasts as $i => $toast): ?>
        <div class="toast <?= h($toast['type'] ?? 'info') ?>" data-toast>
            <div class="toast-head">
                <div class="toast-title"><?= h($toast['title'] ?? 'Notification') ?></div>
                <button type="button" class="toast-close" data-toast-close aria-label="Fermer">&times;</button>
            </div>
            <p class="toast-msg"><?= h($toast['message'] ?? '') ?></p>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="dashboard">
    <aside id="admin-sidebar" class="sidebar">
        <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">H</span> Hippocrates</a>
        <div class="sidebar-group">Santé mentale</div>
        <a href="index.php?action=mh_admin"<?= nav_active('mh_admin') ?>><span class="sidebar-icon" aria-hidden="true">&#128203;</span> Journal d'humeur</a>
        <a href="index.php?action=mh_admin_exercises"<?= nav_active('mh_admin_exercises') ?>><span class="sidebar-icon" aria-hidden="true">&#127939;</span> Exercices d'activité</a>
        <div class="sidebar-group">Navigation</div>
        <a href="index.php?action=mh_front"><span class="sidebar-icon" aria-hidden="true">&#8592;</span> Espace patient</a>
        <div class="sidebar-group">Compte</div>
        <div class="sidebar-logout-wrap">
            <form class="inline-form" method="post" action="index.php?action=mh_logout">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <button type="submit" class="btn btn-outline btn-sm btn-block">Déconnexion</button>
            </form>
        </div>
    </aside>

    <div class="content-area">
        <header class="topbar">
            <div class="topbar-heading">
                <button type="button" class="nav-toggle" data-nav-toggle aria-controls="admin-sidebar" aria-expanded="false" aria-label="Afficher ou masquer le menu">
                    <span class="nav-toggle-icon" aria-hidden="true">&#9776;</span>
                </button>
                <h1><?= h($pageTitle) ?></h1>
            </div>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($displayName, 0, 1))) ?></span>
                <span class="user-meta">
                    <strong><?= h($displayName) ?></strong><br>
                    <span class="role-pill admin">Administrateur</span>
                </span>
                <form class="inline-form" method="post" action="index.php?action=mh_logout">
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <button type="submit" class="btn btn-outline btn-sm">Déconnexion</button>
                </form>
            </div>
        </header>
        <main id="main-content" class="page-content" tabindex="-1">
            <?= $content ?>
        </main>
        <footer class="content-footer">Hippocrates - Santé mentale - Back Office</footer>
    </div>
</div>

<script>
(function () {
    var toggle = document.querySelector('[data-nav-toggle]');
    var target = toggle ? document.getElementById(toggle.getAttribute('aria-controls')) : null;
    if (toggle && target) {
        toggle.addEventListener('click', function () {
            var open = !target.classList.contains('is-open');
            target.classList.toggle('is-open', open);
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        target.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('a') : null;
            if (link && window.matchMedia('(max-width: 860px)').matches) {
                target.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    var toasts = document.querySelectorAll('[data-toast]');
    Array.prototype.forEach.call(toasts, function (toast, index) {
        var btn = toast.querySelector('[data-toast-close]');
        function closeToast() {
            if (toast.parentNode) { toast.parentNode.removeChild(toast); }
        }
        if (btn) { btn.addEventListener('click', closeToast); }
        setTimeout(closeToast, 4000 + (index * 300));
    });

    var forms = document.querySelectorAll('form');
    Array.prototype.forEach.call(forms, function (form) {
        form.addEventListener('submit', function (event) {
            if (event.defaultPrevented) { return; }
            if (form.getAttribute('data-submitting') === '1') {
                event.preventDefault();
                return;
            }
            form.setAttribute('data-submitting', '1');
            var buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            Array.prototype.forEach.call(buttons, function (btn) { btn.disabled = true; });
        });
    });
})();
</script>
<?php require __DIR__ . '/notifications.php'; ?>
</body>
</html>
