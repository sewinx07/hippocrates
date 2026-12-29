<?php
declare(strict_types=1);
ob_start();
?>
<section class="auth-wrap"><div class="card auth-card" style="max-width:520px;padding:30px;">
    <h2>Créer un compte patient</h2>
    <?php $formAction = 'grv_register_submit'; $submitLabel = 'Créer mon compte'; require __DIR__ . '/_register_form.php'; ?>
    <p class="muted">Déjà inscrit ? <a href="index.php?action=grv_login">Se connecter</a></p>
</div></section>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
