<?php
declare(strict_types=1);
$doctors = $doctors ?? [];
$old = $old ?? [];
$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : (int)($old['id'] ?? 0);
$editing = null;
foreach ($doctors as $d) { if ($editId > 0 && $d->getId() === $editId) { $editing = $d; break; } }

$nameValue = $old['name'] ?? ($editing ? $editing->getName() : '');
$specialtyValue = $old['specialty'] ?? ($editing ? $editing->getSpecialty() : '');
$phoneValue = $old['phone'] ?? ($editing ? ($editing->getPhone() ?? '') : '');

$q = Validator::query('q');
$fs = Validator::query('specialty');
$specialties = [];
$filtered = [];
foreach ($doctors as $d) {
    $specialties[$d->getSpecialty()] = $d->getSpecialty();
    if ($q !== '' && strpos(mb_strtolower($d->getName()), mb_strtolower($q)) === false) continue;
    if ($fs !== '' && $d->getSpecialty() !== $fs) continue;
    $filtered[] = $d;
}
sort($specialties);

ob_start();
?>
<div class="grid grid-2">
    <div class="card">
        <div class="card-header bordered">
            <h3><?= $editing ? 'Modifier un medecin' : 'Ajouter un medecin' ?></h3>
            <?php if ($editing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_doctors">Annuler</a><?php endif; ?>
        </div>
        <form method="post" action="index.php?action=grv_admin_doctor_save" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= h($editing ? $editing->getId() : 0) ?>">
            <div class="form-grid">
                <div class="field">
                    <label for="name">Nom</label>
                    <input type="text" id="name" name="name" value="<?= h($nameValue) ?>" placeholder="Ex: Dr. Amira Ben Salah">
                    <?= fe('name') ?>
                </div>
                <div class="field">
                    <label for="specialty">Specialite</label>
                    <input type="text" id="specialty" name="specialty" value="<?= h($specialtyValue) ?>" placeholder="Ex: Cardiologie">
                    <?= fe('specialty') ?>
                </div>
                <div class="field">
                    <label for="phone">Telephone</label>
                    <input type="text" id="phone" name="phone" value="<?= h($phoneValue) ?>" placeholder="Ex: +216 71 100 200">
                    <?= fe('phone') ?>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $editing ? 'Enregistrer' : 'Ajouter le medecin' ?></button>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header bordered"><h3>Recherche</h3></div>
        <form method="get" action="index.php">
            <input type="hidden" name="action" value="grv_admin_doctors">
            <div class="form-grid">
                <div class="field">
                    <label for="q">Nom du medecin</label>
                    <input type="text" id="q" name="q" value="<?= h($q) ?>" placeholder="Rechercher...">
                </div>
                <div class="field">
                    <label for="fs">Specialite</label>
                    <select id="fs" name="specialty">
                        <option value="">Toutes</option>
                        <?php foreach ($specialties as $sp): ?><option value="<?= h($sp) ?>" <?= $fs === $sp ? 'selected' : '' ?>><?= h($sp) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                    <a class="btn btn-outline btn-sm" href="index.php?action=grv_admin_doctors">Reinitialiser</a>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Liste des medecins</h3><span class="badge blue"><?= h(count($filtered)) ?> medecin(s)</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Nom</th><th>Specialite</th><th>Telephone</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="4" class="text-center muted">Aucun medecin trouve.</td></tr>
            <?php else: foreach ($filtered as $d): ?>
                <tr>
                    <td><?= h($d->getName()) ?></td>
                    <td><?= h($d->getSpecialty()) ?></td>
                    <td><?= h($d->getPhone() ?? '-') ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_doctors&edit=<?= h($d->getId()) ?>">Modifier</a>
                        </div>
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
