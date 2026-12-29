<?php require __DIR__ . '/partials/header.php'; ?>
<div class="page-head">
    <h1 class="page-title">Mes articles <small><?= $total ?></small></h1>
    <a class="btn btn-primary" href="<?= e(url_for('article_form')) ?>">+ Nouvel article</a>
</div>
<form class="filter-row" method="get" action="index.php">
    <input type="hidden" name="action" value="my_articles">
    <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Rechercher dans mes articles…" aria-label="Rechercher">
    <select name="status" aria-label="Statut">
        <option value="">Tous les statuts</option>
        <?php foreach (ArticleModel::STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e(status_label($s)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-ghost">Filtrer</button>
</form>
<?php if (!$articles): ?>
    <div class="empty">Aucun article pour le moment.</div>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Titre</th><th>Catégorie</th><th>Statut</th><th>Lectures</th><th>Créé le</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach ($articles as $a): ?>
        <tr>
            <td><a href="<?= e(url_for('article_details', ['id' => $a->getId()])) ?>"><?= e($a->getTitle()) ?></a></td>
            <td><?= e($a->getCategoryName()) ?></td>
            <td><span class="badge badge-<?= e($a->getStatus()) ?>"><?= e(status_label($a->getStatus())) ?></span></td>
            <td><?= $a->getViews() ?></td>
            <td><?= e(format_date($a->getCreatedAt())) ?></td>
            <td class="actions">
                <a class="btn btn-small btn-ghost" href="<?= e(url_for('article_edit', ['id' => $a->getId()])) ?>">Modifier</a>
                <form method="post" action="<?= e(url_for('article_delete')) ?>">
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
<?php $pgAction = 'my_articles'; $pgParams = filter_params($filters); require __DIR__ . '/../partials/pagination.php'; ?>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
