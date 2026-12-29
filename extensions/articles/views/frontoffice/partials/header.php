<?php
$current = (string) ($_GET['action'] ?? 'articles');
$role = (string) ($_SESSION['role'] ?? '');
$navLink = function (string $action, string $label, array $alsoActive = []) use ($current): string {
    $active = $current === $action || in_array($current, $alsoActive, true);
    return '<a href="' . e(url_for($action)) . '"' . ($active ? ' class="active" aria-current="page"' : '') . '>' . e($label) . '</a>';
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'VitaCare') ?> — VitaCare</title>
    <link rel="stylesheet" href="assets/css/front.css">
</head>
<body class="front">
<header class="topbar">
    <div class="container topbar-inner">
        <a class="brand" href="<?= e(url_for('articles')) ?>"><span class="brand-mark">♥</span> VitaCare <small>Santé &amp; prévention</small></a>
        <?php if (!empty($_SESSION['user_id'])): ?>
        <nav class="main-nav" aria-label="Navigation principale">
            <?= $navLink('articles', 'Articles', ['article_details']) ?>
            <?= $navLink('favorites', 'Favoris') ?>
            <?php if (in_array($role, ['professionnel', 'admin'], true)): ?>
                <?= $navLink('my_articles', 'Mes articles', ['article_form', 'article_edit']) ?>
            <?php endif; ?>
            <?= $navLink('profile', 'Profil') ?>
            <?php if ($role === 'admin'): ?><a class="nav-admin" href="<?= e(url_for('admin_dashboard')) ?>">Back Office</a><?php endif; ?>
        </nav>
        <div class="user-box">
            <span class="user-name"><?= e($_SESSION['username'] ?? '') ?></span>
            <span class="role-badge"><?= e($role) ?></span>
            <a class="btn btn-small btn-ghost" href="<?= e(url_for('logout')) ?>">Déconnexion</a>
        </div>
        <?php endif; ?>
    </div>
</header>
<main class="container page">
<?php if (!empty($notice)): ?>
    <div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['text']) ?></div>
<?php endif; ?>
