<?php
require __DIR__ . '/partials/header.php';
$maxCat = max(1, ...array_map(fn($r) => $r['total'], $byCategory ?: [['total' => 1]]));
$maxMonth = max(1, ...array_values($monthly));
$maxAuthor = max(1, ...array_map(fn($r) => $r['total'], $topAuthors ?: [['total' => 1]]));
$statusColors = ['published' => 'published', 'pending' => 'pending', 'draft' => 'draft', 'rejected' => 'rejected'];
?>
<section class="stat-grid">
    <div class="stat"><span class="stat-value"><?= (int) $totalArticles ?></span><span class="stat-label">Articles</span></div>
    <div class="stat stat-accent"><span class="stat-value"><?= (int) $statusCounts['pending'] ?></span><span class="stat-label">À modérer</span></div>
    <div class="stat"><span class="stat-value"><?= (int) $totalViews ?></span><span class="stat-label">Lectures</span></div>
    <div class="stat"><span class="stat-value"><?= (int) $totalUsers ?></span><span class="stat-label">Utilisateurs</span></div>
    <div class="stat"><span class="stat-value"><?= (int) $totalSubs ?></span><span class="stat-label">Abonnements SMS</span></div>
    <div class="stat"><span class="stat-value"><?= (int) $totalSms ?></span><span class="stat-label">SMS envoyés</span></div>
</section>

<div class="dash-grid">
    <section class="panel">
        <h2>Répartition par statut</h2>
        <?php if ($totalArticles > 0): ?>
        <div class="stacked" role="img" aria-label="Répartition des articles par statut">
            <?php foreach ($statusCounts as $s => $n): if ($n === 0) continue; ?>
                <span class="seg seg-<?= e($s) ?>" style="width: <?= round($n / $totalArticles * 100, 1) ?>%" title="<?= e(status_label($s)) ?> : <?= $n ?>"></span>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <ul class="legend">
            <?php foreach ($statusCounts as $s => $n): ?>
                <li><span class="dot seg-<?= e($s) ?>"></span> <?= e(status_label($s)) ?> <strong><?= $n ?></strong></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel">
        <h2>Articles par catégorie</h2>
        <?php foreach ($byCategory as $row): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($row['label']) ?></span>
                <span class="bar-track"><span class="bar-fill" style="width: <?= round($row['total'] / $maxCat * 100) ?>%"></span></span>
                <span class="bar-value"><?= $row['total'] ?></span>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="panel">
        <h2>Articles créés (6 derniers mois)</h2>
        <div class="columns">
            <?php foreach ($monthly as $month => $n): ?>
                <div class="col">
                    <span class="col-value"><?= $n ?></span>
                    <span class="col-bar" style="height: <?= max(3, round($n / $maxMonth * 100)) ?>%"></span>
                    <span class="col-label"><?= e(substr($month, 5)) ?>/<?= e(substr($month, 2, 2)) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="panel">
        <h2>Auteurs les plus actifs</h2>
        <?php foreach ($topAuthors as $row): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($row['label']) ?></span>
                <span class="bar-track"><span class="bar-fill alt" style="width: <?= round($row['total'] / $maxAuthor * 100) ?>%"></span></span>
                <span class="bar-value"><?= $row['total'] ?></span>
            </div>
        <?php endforeach; ?>
    </section>

    <section class="panel">
        <h2>Articles les plus lus</h2>
        <ol class="rank">
            <?php foreach ($topViewed as $a): ?>
                <li><a href="<?= e(url_for('article_details', ['id' => $a->getId()])) ?>"><?= e($a->getTitle()) ?></a> <span class="muted"><?= $a->getViews() ?> lectures</span></li>
            <?php endforeach; ?>
            <?php if (!$topViewed): ?><li class="muted">Aucune lecture pour l'instant.</li><?php endif; ?>
        </ol>
    </section>

    <section class="panel">
        <h2>En attente de modération</h2>
        <?php if (!$pending): ?>
            <p class="muted">Rien à modérer. 🎉</p>
        <?php else: ?>
        <ul class="todo">
            <?php foreach ($pending as $a): ?>
                <li>
                    <div><strong><?= e($a->getTitle()) ?></strong><br><span class="muted"><?= e($a->getCategoryName()) ?> · <?= e($a->getAuthorName()) ?></span></div>
                    <form method="post" action="<?= e(url_for('admin_article_status')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_article" value="<?= $a->getId() ?>">
                        <input type="hidden" name="return_url" value="<?= e(current_return_url()) ?>">
                        <button name="status" value="published" class="btn btn-small btn-success">Publier</button>
                        <button name="status" value="rejected" class="btn btn-small btn-danger">Rejeter</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
        <a href="<?= e(url_for('admin_articles', ['status' => 'pending'])) ?>">Tout voir &raquo;</a>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
