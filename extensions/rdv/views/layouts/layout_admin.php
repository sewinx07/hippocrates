<?php
declare(strict_types=1);

/**
 * Layout Admin (sidebar).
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
        <div class="sidebar-group">Administration</div>
        <a href="index.php?action=grv_admin_dashboard"<?= nav_active('grv_admin_dashboard') ?>><span class="sidebar-icon" aria-hidden="true">&#9632;</span> Tableau de bord</a>
        <a href="index.php?action=grv_admin"<?= nav_active('grv_admin') ?>><span class="sidebar-icon" aria-hidden="true">&#128197;</span> Rendez-vous</a>
        <a href="index.php?action=grv_admin_doctors"<?= nav_active('grv_admin_doctors') ?>><span class="sidebar-icon" aria-hidden="true">&#9764;</span> Medecins</a>
        <a href="index.php?action=grv_admin_accounts"<?= nav_active('grv_admin_accounts') ?>><span class="sidebar-icon" aria-hidden="true">&#9733;</span> Administrateurs</a>
        <a href="index.php?action=grv_admin_patients"<?= nav_active('grv_admin_patients') ?>><span class="sidebar-icon" aria-hidden="true">&#9786;</span> Patients</a>
        <a href="index.php?action=grv_admin_reminders"<?= nav_active('grv_admin_reminders') ?>><span class="sidebar-icon" aria-hidden="true">&#9200;</span> Rappels</a>
        <a href="index.php?action=grv_admin_locations"<?= nav_active('grv_admin_locations') ?>><span class="sidebar-icon" aria-hidden="true">&#9873;</span> Emplacements</a>
        <a href="index.php?action=grv_admin_stats"<?= nav_active('grv_admin_stats') ?>><span class="sidebar-icon" aria-hidden="true">&#9636;</span> Statistiques</a>
        <a href="index.php?action=grv_admin_settings"<?= nav_active('grv_admin_settings') ?>><span class="sidebar-icon" aria-hidden="true">&#9881;</span> Parametres</a>
        <div class="sidebar-group">Navigation</div>
        <a href="index.php?action=grv_dashboard"><span class="sidebar-icon" aria-hidden="true">&#8592;</span> Espace patient</a>
        <div class="sidebar-group">Compte</div>
        <div class="sidebar-logout-wrap">
            <form class="inline-form" method="post" action="index.php?action=grv_logout">
                <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                <button type="submit" class="btn btn-outline btn-sm btn-block">Deconnexion</button>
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
            </div>
        </header>
        <main id="main-content" class="page-content" tabindex="-1">
            <?= $content ?>
        </main>
        <footer class="content-footer">Hippocrates - Back Office</footer>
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
        form.addEventListener('submit', function () {
            if (form.getAttribute('data-submitting') === '1') { return; }
            form.setAttribute('data-submitting', '1');
            var buttons = form.querySelectorAll('button[type="submit"], input[type="submit"]');
            Array.prototype.forEach.call(buttons, function (btn) { btn.disabled = true; });
        });
    });
})();
</script>
</body>
</html>
