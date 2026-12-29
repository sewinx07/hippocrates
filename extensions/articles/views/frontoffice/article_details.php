<?php require __DIR__ . '/partials/header.php'; ?>
<p><a href="<?= e(url_for('articles')) ?>">&laquo; Retour aux articles</a></p>
<article class="article-full">
    <?php if ($article->getStatus() !== 'published'): ?>
        <div class="alert alert-warning">Aperçu — cet article est <strong><?= e(mb_strtolower(status_label($article->getStatus()))) ?></strong> et n'est pas visible du public.</div>
    <?php endif; ?>
    <div class="card-meta">
        <a class="chip" href="<?= e(url_for('articles', ['category' => $article->getCategoryId()])) ?>"><?= e($article->getCategoryName()) ?></a>
        <span class="muted"><?= e(format_date($article->getPublishedAt() ?? $article->getCreatedAt())) ?> · par <?= e($article->getAuthorName()) ?> · <?= $article->getViews() ?> lecture<?= $article->getViews() > 1 ? 's' : '' ?></span>
    </div>
    <h1><?= e($article->getTitle()) ?></h1>
    <?php if ($article->getImage()): ?>
        <img class="article-cover" src="uploads/<?= e($article->getImage()) ?>" alt="">
    <?php endif; ?>
    <div class="article-content"><?= nl2br(e($article->getContent())) ?></div>
    <?php if ($article->getStatus() === 'published'): ?>
    <form method="post" action="<?= e(url_for('favorite_toggle')) ?>" class="article-actions">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id_article" value="<?= $article->getId() ?>">
        <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
        <button type="submit" class="btn <?= $isFavorite ? 'btn-primary' : 'btn-ghost' ?>"><?= $isFavorite ? '★ Dans mes favoris' : '☆ Ajouter aux favoris' ?></button>
    </form>
    <?php endif; ?>
</article>
<?php if ($related): ?>
<section class="related">
    <h2>À lire aussi</h2>
    <div class="grid">
        <?php $favoriteIds = $isFavorite ? [$article->getId()] : []; foreach ($related as $article): require __DIR__ . '/partials/article_card.php'; endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
