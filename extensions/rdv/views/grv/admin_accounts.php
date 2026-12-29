<?php
declare(strict_types=1);
ob_start();
?>
<div class="card"><h3>Ajouter un administrateur</h3>
    <?php $formAction = 'grv_admin_account_create'; $submitLabel = 'Créer l\'administrateur'; require dirname(__DIR__) . '/auth/_register_form.php'; ?>
</div>
<div class="card"><h3>Administrateurs</h3><div class="table-responsive"><table class="data-table">
    <thead><tr><th>ID</th><th>Nom</th><th>Nom d'utilisateur</th><th>Email</th><th>Statut</th></tr></thead>
    <tbody><?php foreach ($admins as $a): ?><tr><?php foreach (['id', 'full_name', 'username', 'email', 'status'] as $k): ?><td><?= h($a[$k]) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
</table></div></div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
