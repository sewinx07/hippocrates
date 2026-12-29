<?php
declare(strict_types=1);
$user = $user ?? null;
$old = $old ?? [];
$fullName = $old['full_name'] ?? ($user ? $user->getFullName() : '');
$email = $old['email'] ?? ($user ? $user->getEmail() : '');
$phone = $old['phone'] ?? ($user ? $user->getPhone() : '');

ob_start();
?>
<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h2>Mon profil</h2>
        <p class="muted">Consultez et mettez a jour vos informations personnelles.</p>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header bordered"><h3>Informations du compte</h3></div>
        <p><strong>Nom d'utilisateur :</strong> <?= h($user ? $user->getUsername() : '') ?></p>
        <p><strong>Role :</strong> <span class="badge"><?= h($user ? $user->getRole() : '') ?></span></p>
        <p><strong>Statut :</strong> <span class="badge <?= h($user && $user->getStatus() === 'active' ? 'success' : 'danger') ?>"><?= h($user ? $user->getStatus() : '') ?></span></p>
        <p style="margin-bottom:0;"><strong>Membre depuis :</strong> <?= h($user && $user->getCreatedAt() ? GrvController::formatDate($user->getCreatedAt()) : '-') ?></p>
    </div>

    <div class="card">
        <div class="card-header bordered"><h3>Modifier mon profil</h3></div>
        <form method="post" action="index.php?action=grv_profile_update" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="full_name">Nom complet</label>
                    <input type="text" id="full_name" name="full_name" value="<?= h($fullName) ?>">
                    <?= fe('full_name') ?>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input type="text" id="email" name="email" value="<?= h($email) ?>">
                    <?= fe('email') ?>
                </div>
                <div class="field">
                    <label for="phone">Telephone</label>
                    <input type="text" id="phone" name="phone" value="<?= h($phone) ?>" placeholder="Ex: +216 71 000 000">
                    <?= fe('phone') ?>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">Enregistrer</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
