<?php require __DIR__ . '/partials/header.php'; $isAdminForm = false; $editing = $mode === 'edit'; ?>
<h1 class="page-title"><?= $editing ? 'Modifier l\'article' : 'Nouvel article' ?></h1>
<?php if ($errors): ?>
    <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
<?php endif; ?>
<?php if ($editing && $old['status'] === 'published'): ?>
    <div class="alert alert-warning">Cet article est publié : après modification, il repassera « En attente » jusqu'à une nouvelle validation.</div>
<?php endif; ?>
<form class="panel form-panel" method="post" enctype="multipart/form-data"
      action="<?= e(url_for($editing ? 'article_update' : 'article_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <?php if ($editing): ?><input type="hidden" name="id_article" value="<?= (int) $old['id'] ?>"><?php endif; ?>
    <?php require __DIR__ . '/../partials/article_fields.php'; ?>
    <div class="form-actions">
        <button type="submit" name="submit_action" value="submit" class="btn btn-primary">Envoyer pour validation</button>
        <button type="submit" name="submit_action" value="draft" class="btn btn-ghost">Enregistrer en brouillon</button>
        <a class="btn btn-link" href="<?= e(url_for('my_articles')) ?>">Annuler</a>
    </div>
</form>
<?php require __DIR__ . '/partials/footer.php'; ?>
