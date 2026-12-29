<?php $pageTitle = 'Connexion'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion — VitaCare</title>
    <link rel="stylesheet" href="assets/css/front.css">
</head>
<body class="front login-page">
<main class="login-card">
    <div class="brand login-brand"><span class="brand-mark">♥</span> VitaCare</div>
    <h1>Connexion</h1>
    <p class="muted">Accédez aux articles de sensibilisation.</p>
    <?php if (!empty($notice)): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['text']) ?></div><?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" action="<?= e(url_for('login_submit')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field">
            <label for="login">Nom d'utilisateur ou e-mail</label>
            <input type="text" id="login" name="login" value="<?= e($oldLogin ?? '') ?>" autocomplete="username" autofocus>
        </div>
        <div class="field">
            <label for="password">Mot de passe</label>
            <input type="password" id="password" name="password" autocomplete="current-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
    <p class="demo-hint">Démo : <code>user1</code> · <code>pro1</code> · <code>admin1</code> — mot de passe <code>password123</code></p>
</main>
</body>
</html>
