<?php
declare(strict_types=1);
$reminders = $reminders ?? [];
$appointments = $appointments ?? [];
$old = $old ?? [];
$frequencies = GrvController::frequencies();
$statuses = GrvController::statuses();

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : (int)($old['id'] ?? 0);
$editing = null;
foreach ($reminders as $r) { if ($editId > 0 && $r->getId() === $editId) { $editing = $r; break; } }
$isEditing = $editing !== null || $editId > 0;
$formAction = $isEditing ? 'grv_admin_reminder_update' : 'grv_admin_reminder_create';

$rvValue = $old['rv_id'] ?? ($editing ? (string)$editing->getRvId() : '');
$titleValue = $old['title'] ?? ($editing ? $editing->getTitle() : '');
$descValue = $old['description'] ?? ($editing ? $editing->getDescription() : '');
$remindValue = $old['remind_at'] ?? ($editing ? GrvController::toLocalInput($editing->getRemindAt()) : date('Y-m-d\TH:i', strtotime('+30 minutes')));
$frequencyValue = $old['frequency'] ?? ($editing ? $editing->getFrequency() : 'Ponctuel');
$statusValue = $old['status'] ?? ($editing ? $editing->getStatus() : 'Active');

$q = Validator::query('q');
$filtered = [];
foreach ($reminders as $r) {
    if ($q !== '') {
        $hay = mb_strtolower($r->getTitle() . ' ' . $r->getUserName() . ' ' . $r->getDescription());
        if (strpos($hay, mb_strtolower($q)) === false) continue;
    }
    $filtered[] = $r;
}

ob_start();
?>
<div class="grid grid-2">
    <div class="card">
        <div class="card-header bordered">
            <h3><?= $isEditing ? 'Modifier un rappel' : 'Ajouter un rappel' ?></h3>
            <?php if ($isEditing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_reminders">Annuler</a><?php endif; ?>
        </div>
        <form method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?><input type="hidden" name="id" value="<?= h($editId) ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="rv_id">Rendez-vous lie</label>
                    <select id="rv_id" name="rv_id">
                        <option value="">-- Choisir un rendez-vous --</option>
                        <?php foreach ($appointments as $a): ?>
                            <option value="<?= h($a->getId()) ?>" <?= (string)$rvValue === (string)$a->getId() ? 'selected' : '' ?>>
                                <?= h($a->getUserName()) ?> - <?= h(GrvController::formatDateTime($a->getStartDatetime())) ?> (<?= h($a->getReason()) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('rv_id') ?>
                </div>
                <div class="field">
                    <label for="title">Titre</label>
                    <input type="text" id="title" name="title" value="<?= h($titleValue) ?>">
                    <?= fe('title') ?>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description"><?= h($descValue) ?></textarea>
                    <?= fe('description') ?>
                </div>
                <div class="field">
                    <label for="remind_at">Date et heure</label>
                    <input type="datetime-local" id="remind_at" name="remind_at" value="<?= h($remindValue) ?>">
                    <?= fe('remind_at') ?>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="frequency">Frequence</label>
                        <select id="frequency" name="frequency">
                            <?php foreach ($frequencies as $k => $label): ?><option value="<?= h($k) ?>" <?= $frequencyValue === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                        </select>
                        <?= fe('frequency') ?>
                    </div>
                    <div class="field">
                        <label for="status">Statut</label>
                        <select id="status" name="status">
                            <?php foreach ($statuses as $k => $label): ?><option value="<?= h($k) ?>" <?= $statusValue === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                        </select>
                        <?= fe('status') ?>
                    </div>
                </div>
                <div class="btn-row"><button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer' : 'Ajouter' ?></button></div>
            </div>
        </form>
    </div>
    <div class="card">
        <div class="card-header bordered"><h3>Recherche</h3></div>
        <form method="get" action="index.php">
            <input type="hidden" name="action" value="grv_admin_reminders">
            <div class="form-grid">
                <div class="field">
                    <label for="q">Rechercher</label>
                    <input type="text" id="q" name="q" value="<?= h($q) ?>" placeholder="Titre, patient...">
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                    <a class="btn btn-outline btn-sm" href="index.php?action=grv_admin_reminders">Reinitialiser</a>
                </div>
            </div>
        </form>
        <div class="divider"></div>
        <p class="muted" style="margin:0;">Les rappels sont lies a un rendez-vous. La date du rappel doit etre avant la date du rendez-vous.</p>
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Liste des rappels</h3><span class="badge blue"><?= h(count($filtered)) ?> rappel(s)</span></div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Patient</th><th>Titre</th><th>Date</th><th>Rendez-vous</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="6" class="text-center muted">Aucun rappel trouve.</td></tr>
            <?php else: foreach ($filtered as $r): ?>
                <tr>
                    <td><?= h($r->getUserName()) ?></td>
                    <td><strong><?= h($r->getTitle()) ?></strong><br><span class="muted"><?= h($r->getDescription()) ?></span></td>
                    <td><?= h(GrvController::formatDateTime($r->getRemindAt())) ?></td>
                    <td><?= h(GrvController::formatDateTime($r->getRvStart())) ?></td>
                    <td><span class="badge <?= $r->getStatus() === 'Active' ? 'active' : 'disabled' ?>"><?= h($r->getStatus()) ?></span></td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_reminders&edit=<?= h($r->getId()) ?>">Modifier</a>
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
