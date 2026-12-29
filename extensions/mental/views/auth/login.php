<?php
declare(strict_types=1);

$old = $old ?? [];
$toasts = $toasts ?? [];
ob_start();
?>
<section class="auth-wrap">
    <div class="card auth-card">
        <div class="auth-split">
            <div class="auth-hero">
                <div class="icon-badge icon-badge-light">H</div>
                <h1>Santé mentale</h1>
                <p>Suivez votre humeur au quotidien et enregistrez vos exercices d'activité dans un espace personnel.</p>
                <p class="muted">Connectez-vous pour accéder à votre journal ou à l'administration.</p>
                <div class="auth-badges">
                    <span class="badge auth-badge">Journal d'humeur</span>
                    <span class="badge auth-badge">Facteurs</span>
                    <span class="badge auth-badge">Activités</span>
                </div>
            </div>
            <div class="auth-panel">
                <h2>Connexion</h2>
                <p class="muted">Entrez vos identifiants pour continuer.</p>
                <form id="loginForm" method="post" action="index.php?action=mh_login_submit" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                    <div class="form-grid">
                        <div class="field">
                            <label for="login">Email ou nom d'utilisateur</label>
                            <input type="text" id="login" name="login" autocomplete="username" value="<?= h($old['login'] ?? '') ?>" required>
                            <span class="field-error" id="login-error"></span>
                        </div>
                        <div class="field">
                            <label for="password">Mot de passe</label>
                            <input type="password" id="password" name="password" autocomplete="current-password" required>
                            <span class="field-error" id="password-error"></span>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
                    </div>
                </form>
                <div class="divider"></div>
                <p class="demo-note">
                    Demo patient : <code>user@grv.local</code> / <code>Hippocrates2026!</code><br>
                    Demo admin : <code>admin@grv.local</code> / <code>Hippocrates2026!</code>
                </p>
            </div>
        </div>
    </div>
</section>
<script>
(function () {
    var form = document.getElementById('loginForm');
    if (!form) return;
    form.addEventListener('submit', function (event) {
        var ok = true;
        var login = form.elements['login'].value.trim();
        var pass = form.elements['password'].value;
        document.getElementById('login-error').textContent = login === '' ? 'Veuillez saisir votre identifiant.' : '';
        document.getElementById('password-error').textContent = pass === '' ? 'Veuillez saisir votre mot de passe.' : '';
        if (login === '' || pass === '') { event.preventDefault(); }
    });
})();
</script>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
