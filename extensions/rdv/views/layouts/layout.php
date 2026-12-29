<?php
declare(strict_types=1);

/**
 * Layout Patient (sidebar) - also used by login page.
 * Variables: $pageTitle, $content, $currentUsername, $currentRole, $csrfToken, $toasts.
 */
$pageTitle       = $pageTitle ?? 'Hippocrates';
$content         = $content ?? '';
$currentUsername = $currentUsername ?? '';
$currentRole     = $currentRole ?? '';
$toasts          = $toasts ?? [];
$roleLabel       = $currentRole === 'doctor' ? 'Médecin' : ($currentRole === 'admin' ? 'Administrateur' : 'Patient');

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
        $current = (($action ?? '') === 'locate_doctor') ? 'grv_map' : ($action ?? '');
        return ($current === $name) ? ' aria-current="page" class="active"' : '';
    }
}

$loggedIn = !empty($_SESSION['user_id']);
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
<body class="front">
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

<?php if (!$loggedIn): ?>
<header class="front-header">
    <div class="shell">
        <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">H</span><span>Hippocrates</span></a>
        <nav class="front-nav" aria-label="Navigation principale">
            <a href="index.php?action=grv_login"<?= nav_active('grv_login') ?>>Connexion</a>
        </nav>
    </div>
</header>
<main id="main-content" class="shell front-main" tabindex="-1">
    <?= $content ?>
</main>
<footer class="front-footer">
    <div class="shell"><strong>Hippocrates</strong> - Plateforme de rendez-vous et rappels medicaux.</div>
</footer>
<?php else: ?>
<div class="dashboard">
    <aside id="patient-sidebar" class="sidebar">
        <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">H</span> Hippocrates</a>
        <?php if ($currentRole === 'doctor'): ?>
            <div class="sidebar-group">Espace médecin</div>
            <a href="index.php?action=grv_doctor_dashboard"<?= nav_active('grv_doctor_dashboard') ?>><span class="sidebar-icon" aria-hidden="true">&#9632;</span> Tableau de bord</a>
            <a href="index.php?action=grv_doctor_appointments"<?= nav_active('grv_doctor_appointments') ?>><span class="sidebar-icon" aria-hidden="true">&#9776;</span> Mes rendez-vous</a>
            <a href="index.php?action=grv_map"<?= nav_active('grv_map') ?>><span class="sidebar-icon" aria-hidden="true">&#9873;</span> Carte medecins</a>
            <a href="index.php?action=grv_profile"<?= nav_active('grv_profile') ?>><span class="sidebar-icon" aria-hidden="true">&#9679;</span> Profil</a>
        <?php else: ?>
            <div class="sidebar-group">Espace patient</div>
            <a href="index.php?action=grv_dashboard"<?= nav_active('grv_dashboard') ?>><span class="sidebar-icon" aria-hidden="true">&#9632;</span> Tableau de bord</a>
            <a href="index.php?action=grv_chart"<?= nav_active('grv_chart') ?>><span class="sidebar-icon" aria-hidden="true">&#9636;</span> Graphique</a>
            <a href="index.php?action=grv_calendar"<?= nav_active('grv_calendar') ?>><span class="sidebar-icon" aria-hidden="true">&#128197;</span> Calendrier</a>
            <a href="index.php?action=grv_front"<?= nav_active('grv_front') ?>><span class="sidebar-icon" aria-hidden="true">&#9776;</span> Rendez-vous</a>
            <a href="index.php?action=grv_reminders"<?= nav_active('grv_reminders') ?>><span class="sidebar-icon" aria-hidden="true">&#9200;</span> Rappels</a>
            <a href="index.php?action=grv_map"<?= nav_active('grv_map') ?>><span class="sidebar-icon" aria-hidden="true">&#9873;</span> Carte medecins</a>
            <a href="index.php?action=grv_profile"<?= nav_active('grv_profile') ?>><span class="sidebar-icon" aria-hidden="true">&#9679;</span> Profil</a>
            <?php if ($currentRole === 'admin'): ?>
                <div class="sidebar-group">Administration</div>
                <a href="index.php?action=grv_admin_dashboard"><span class="sidebar-icon" aria-hidden="true">&#9881;</span> Back Office</a>
            <?php endif; ?>
        <?php endif; ?>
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
                <button type="button" class="nav-toggle" data-nav-toggle aria-controls="patient-sidebar" aria-expanded="false" aria-label="Afficher ou masquer le menu">
                    <span class="nav-toggle-icon" aria-hidden="true">&#9776;</span>
                </button>
                <h1><?= h($pageTitle) ?></h1>
            </div>
            <div class="user-chip">
                <span class="avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($displayName, 0, 1))) ?></span>
                <span class="user-meta">
                    <strong><?= h($displayName) ?></strong><br>
                    <span class="muted"><?= h($roleLabel) ?></span>
                </span>
            </div>
        </header>
        <main id="main-content" class="page-content" tabindex="-1">
            <?= $content ?>
        </main>
        <footer class="content-footer">Hippocrates - Espace <?= h(mb_strtolower($roleLabel)) ?></footer>
    </div>
</div>
<?php endif; ?>

<script>
(function () {
    // Mobile sidebar/nav toggle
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

    // Toasts: close button + auto dismiss after 4s
    var toasts = document.querySelectorAll('[data-toast]');
    Array.prototype.forEach.call(toasts, function (toast, index) {
        var btn = toast.querySelector('[data-toast-close]');
        function closeToast() {
            if (toast.parentNode) { toast.parentNode.removeChild(toast); }
        }
        if (btn) { btn.addEventListener('click', closeToast); }
        setTimeout(closeToast, 4000 + (index * 300));
    });

    // Prevent double submit on forms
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
