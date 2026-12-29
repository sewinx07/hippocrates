<?php require __DIR__ . '/partials/header.php'; ?>
<h1 class="page-title">Mon profil</h1>
<div class="two-col">
    <section class="panel">
        <h2>Informations</h2>
        <dl class="info-list">
            <dt>Nom d'utilisateur</dt><dd><?= e($user->getUsername()) ?></dd>
            <dt>E-mail</dt><dd><?= e($user->getEmail()) ?></dd>
            <dt>Rôle</dt><dd><?= e($user->getRole()) ?></dd>
            <dt>Articles favoris</dt><dd><a href="<?= e(url_for('favorites')) ?>"><?= (int) $favoriteCount ?></a></dd>
        </dl>
    </section>
    <section class="panel">
        <h2>Alertes SMS</h2>
        <p class="muted">Recevez un SMS quand un nouvel article est publié dans les catégories choisies.</p>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>
        <form method="post" action="<?= e(url_for('profile_save')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="field">
                <label for="phone">Téléphone</label>
                <input type="text" id="phone" name="phone" value="<?= e($phoneValue) ?>" placeholder="20 123 456 ou +216 20 123 456" inputmode="tel">
            </div>
            <fieldset class="field">
                <legend>Catégories suivies</legend>
                <?php foreach ($categories as $category): ?>
                    <label class="check"><input type="checkbox" name="categories[]" value="<?= $category->getId() ?>" <?= in_array($category->getId(), $subscribedIds, true) ? 'checked' : '' ?>> <?= e($category->getName()) ?></label>
                <?php endforeach; ?>
            </fieldset>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
