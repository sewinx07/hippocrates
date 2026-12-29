<?php
declare(strict_types=1);
$user = $user ?? null;
ob_start();
?>
<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h2>Parametres</h2>
        <p class="muted">Parametres simples bases sur les donnees existantes.</p>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header bordered"><h3>Compte administrateur</h3></div>
        <p><strong>Nom d'utilisateur :</strong> <?= h($user ? $user->getUsername() : '') ?></p>
        <p><strong>Nom complet :</strong> <?= h($user && $user->getFullName() !== '' ? $user->getFullName() : '-') ?></p>
        <p><strong>Email :</strong> <?= h($user ? $user->getEmail() : '') ?></p>
        <p><strong>Role :</strong> <span class="badge admin">admin</span></p>
        <p class="muted" style="margin-bottom:0;">Pour modifier votre profil, utilisez l'espace patient ou la base de donnees.</p>
    </div>
    <div class="card">
        <div class="card-header bordered"><h3>Application</h3></div>
        <p><strong>Nom :</strong> Hippocrates</p>
        <p><strong>Module :</strong> G.RV - Rendez-vous et rappels</p>
        <p><strong>Base de donnees :</strong> grv_db</p>
        <p><strong>Carte :</strong> Tunis (SVG statique, donnees demo)</p>
        <p class="muted" style="margin-bottom:0;">Les parametres avances ne sont pas necessaires pour cette version.</p>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
