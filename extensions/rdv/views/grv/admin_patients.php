<?php
declare(strict_types=1);
$users = $users ?? [];
$q = Validator::query('q');
$filtered = [];
foreach ($users as $u) {
    if ($u->getRole() !== 'user') continue;
    if ($q !== '') {
        $hay = mb_strtolower($u->getDisplayName() . ' ' . $u->getUsername() . ' ' . $u->getEmail());
        if (strpos($hay, mb_strtolower($q)) === false) continue;
    }
    $filtered[] = $u;
}

ob_start();
?>
<div class="card">
    <div class="card-header">
        <h3>Patients</h3>
        <form method="get" action="index.php" class="btn-row">
            <input type="hidden" name="action" value="grv_admin_patients">
            <input type="text" name="q" value="<?= h($q) ?>" placeholder="Rechercher un patient..." style="max-width:260px;">
            <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
            <a class="btn btn-outline btn-sm" href="index.php?action=grv_admin_patients">Reinitialiser</a>
        </form>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Nom</th><th>Nom d'utilisateur</th><th>Email</th><th>Telephone</th><th>Statut</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="6" class="text-center muted">Aucun patient trouve.</td></tr>
            <?php else: foreach ($filtered as $u): ?>
                <tr>
                    <td><?= h($u->getDisplayName()) ?></td>
                    <td><?= h($u->getUsername()) ?></td>
                    <td><?= h($u->getEmail()) ?></td>
                    <td><?= h($u->getPhone() !== '' ? $u->getPhone() : '-') ?></td>
                    <td><span class="badge <?= $u->getStatus() === 'active' ? 'success' : 'danger' ?>"><?= h($u->getStatus()) ?></span></td>
                    <td>
                        <form class="inline-form" method="post" action="index.php?action=grv_admin_patient_status">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= h($u->getId()) ?>">
                            <?php if ($u->getStatus() === 'active'): ?>
                                <input type="hidden" name="status" value="blocked">
                                <button type="submit" class="btn btn-sm btn-warning">Bloquer</button>
                            <?php else: ?>
                                <input type="hidden" name="status" value="active">
                                <button type="submit" class="btn btn-sm btn-primary">Activer</button>
                            <?php endif; ?>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
