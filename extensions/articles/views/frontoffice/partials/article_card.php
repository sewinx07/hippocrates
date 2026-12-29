<?php
/** Variables : $article, $favoriteIds */
$isFav = in_array($article->getId(), $favoriteIds ?? [], true);
?>
<article class="card">
    <a class="card-media" href="<?= e(url_for('article_details', ['id' => $article->getId()])) ?>">
        <?php if ($article->getImage()): ?>
            <img src="uploads/<?= e($article->getImage()) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="card-placeholder" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($article->getCategoryName(), 0, 1))) ?></span>
        <?php endif; ?>
    </a>
    <div class="card-body">
        <div class="card-meta">
            <span class="chip"><?= e($article->getCategoryName()) ?></span>
            <span class="muted"><?= e(format_date($article->getPublishedAt() ?? $article->getCreatedAt())) ?></span>
        </div>
        <h3><a href="<?= e(url_for('article_details', ['id' => $article->getId()])) ?>"><?= e($article->getTitle()) ?></a></h3>
        <p><?= e(excerpt($article->getContent(), 120)) ?></p>
        <div class="card-foot">
            <span class="muted">Par <?= e($article->getAuthorName()) ?> · <?= $article->getViews() ?> lecture<?= $article->getViews() > 1 ? 's' : '' ?></span>
            <form method="post" action="<?= e(url_for('favorite_toggle')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_article" value="<?= $article->getId() ?>">
                <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
                <button type="submit" class="fav-btn<?= $isFav ? ' is-fav' : '' ?>" aria-pressed="<?= $isFav ? 'true' : 'false' ?>"
                        title="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"><?= $isFav ? '★' : '☆' ?></button>
            </form>
        </div>
    </div>
</article>
