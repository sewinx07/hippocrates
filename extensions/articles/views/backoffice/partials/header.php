<?php
$current = (string) ($_GET['action'] ?? 'admin_dashboard');
$nav = [
    'admin_dashboard'  => ['Tableau de bord', ['admin_dashboard']],
    'admin_articles'   => ['Articles', ['admin_articles', 'article_form', 'article_edit']],
    'admin_categories' => ['Catégories', ['admin_categories']],
    'admin_sms'        => ['SMS', ['admin_sms']],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Administration') ?> — VitaCare Admin</title>
    <link rel="stylesheet" href="assets/css/admin.css">
</head>
<body class="admin">
<aside class="sidebar">
    <div class="sidebar-brand">♥ VitaCare <small>Administration</small></div>
    <nav aria-label="Navigation administration">
        <?php foreach ($nav as $action => [$label, $actives]): ?>
            <a href="<?= e(url_for($action)) ?>"<?= in_array($current, $actives, true) ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
        <hr>
        <a href="<?= e(url_for('articles')) ?>">Voir le site ↗</a>
        <a href="<?= e(url_for('logout')) ?>">Déconnexion</a>
    </nav>
    <div class="sidebar-user"><?= e($_SESSION['username'] ?? '') ?> · admin</div>
</aside>
<div class="content">
    <header class="admin-top"><h1><?= e($pageTitle ?? '') ?></h1></header>
    <main class="admin-main">
    <?php if (!empty($notice)): ?>
        <div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['text']) ?></div>
    <?php endif; ?>
