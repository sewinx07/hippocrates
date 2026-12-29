<?php require __DIR__ . '/partials/header.php'; ?>
<div class="tabs">
    <a class="<?= $filters['status'] === '' ? 'active' : '' ?>" href="<?= e(url_for('admin_articles')) ?>">Tous <span><?= array_sum($statusCounts) ?></span></a>
    <?php foreach (ArticleModel::STATUSES as $s): ?>
        <a class="<?= $filters['status'] === $s ? 'active' : '' ?>" href="<?= e(url_for('admin_articles', ['status' => $s])) ?>"><?= e(status_label($s)) ?> <span><?= $statusCounts[$s] ?></span></a>
    <?php endforeach; ?>
</div>

<form class="filter-row" method="get" action="index.php">
    <input type="hidden" name="action" value="admin_articles">
    <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Rechercher (titre ou contenu)…" aria-label="Rechercher">
    <select name="category" aria-label="Catégorie">
        <option value="0">Toutes les catégories</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= $c->getId() ?>" <?= $filters['category'] === $c->getId() ? 'selected' : '' ?>><?= e($c->getName()) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" aria-label="Tri">
        <option value="recent" <?= $filters['sort'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
        <option value="popular" <?= $filters['sort'] === 'popular' ? 'selected' : '' ?>>Plus lus</option>
    </select>
    <button type="submit" class="btn btn-ghost">Filtrer</button>
    <a class="btn btn-primary" href="<?= e(url_for('article_form')) ?>">+ Nouvel article</a>
</form>

<p class="muted"><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?></p>
<?php if (!$articles): ?>
    <div class="empty">Aucun article.</div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Titre</th><th>Catégorie</th><th>Auteur</th><th>Statut</th><th>Lectures</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($articles as $a): ?>
        <tr>
            <td><a href="<?= e(url_for('article_details', ['id' => $a->getId()])) ?>"><?= e($a->getTitle()) ?></a></td>
            <td><?= e($a->getCategoryName()) ?></td>
            <td><?= e($a->getAuthorName()) ?></td>
            <td><span class="badge badge-<?= e($a->getStatus()) ?>"><?= e(status_label($a->getStatus())) ?></span></td>
            <td><?= $a->getViews() ?></td>
            <td><?= e(format_date($a->getCreatedAt())) ?></td>
            <td class="actions">
                <?php if ($a->getStatus() !== 'published'): ?>
                <form method="post" action="<?= e(url_for('admin_article_status')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_article" value="<?= $a->getId() ?>">
                    <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
                    <button name="status" value="published" class="btn btn-small btn-success">Publier</button>
                </form>
                <?php endif; ?>
                <?php if ($a->getStatus() !== 'rejected'): ?>
                <form method="post" action="<?= e(url_for('admin_article_status')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_article" value="<?= $a->getId() ?>">
                    <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
                    <button name="status" value="rejected" class="btn btn-small btn-warn">Rejeter</button>
                </form>
                <?php endif; ?>
                <a class="btn btn-small btn-ghost" href="<?= e(url_for('article_edit', ['id' => $a->getId()])) ?>">Modifier</a>
                <form method="post" action="<?= e(url_for('admin_article_delete')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_article" value="<?= $a->getId() ?>">
                    <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $pgAction = 'admin_articles'; $pgParams = filter_params($filters); require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
