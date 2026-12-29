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
$formAction = $isEditing ? 'grv_reminder_update' : 'grv_reminder_create';

$rvValue = $old['rv_id'] ?? ($editing ? (string)$editing->getRvId() : '');
$titleValue = $old['title'] ?? ($editing ? $editing->getTitle() : '');
$descValue = $old['description'] ?? ($editing ? $editing->getDescription() : '');
$remindValue = $old['remind_at'] ?? ($editing ? GrvController::toLocalInput($editing->getRemindAt()) : date('Y-m-d\TH:i', strtotime('+30 minutes')));
$frequencyValue = $old['frequency'] ?? ($editing ? $editing->getFrequency() : 'Ponctuel');
$statusValue = $old['status'] ?? ($editing ? $editing->getStatus() : 'Active');

ob_start();
?>
<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h2>Mes rappels</h2>
        <p class="muted">Ajoutez des rappels pour ne pas oublier vos rendez-vous.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=grv_front">Voir mes rendez-vous</a>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="card-header bordered">
            <h3><?= $isEditing ? 'Modifier le rappel' : 'Nouveau rappel' ?></h3>
            <?php if ($isEditing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders">Annuler</a><?php endif; ?>
        </div>
        <?php if ($appointments === []): ?>
            <div class="alert alert-info">Vous devez d'abord creer un rendez-vous avant d'ajouter un rappel.</div>
        <?php endif; ?>
        <form id="reminderForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?><input type="hidden" name="id" value="<?= h($editId) ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="rv_id">Rendez-vous lie</label>
                    <select id="rv_id" name="rv_id">
                        <option value="">-- Choisir un rendez-vous --</option>
                        <?php foreach ($appointments as $a): ?>
                            <option value="<?= h($a->getId()) ?>" data-start="<?= h(GrvController::toLocalInput($a->getStartDatetime())) ?>" <?= (string)$rvValue === (string)$a->getId() ? 'selected' : '' ?>>
                                <?= h(GrvController::formatDateTime($a->getStartDatetime())) ?> - <?= h($a->getReason()) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('rv_id') ?>
                </div>
                <div class="field">
                    <label for="title">Titre du rappel</label>
                    <input type="text" id="title" name="title" value="<?= h($titleValue) ?>" placeholder="Ex: Prendre mes documents">
                    <?= fe('title') ?>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" placeholder="Details du rappel..."><?= h($descValue) ?></textarea>
                    <?= fe('description') ?>
                </div>
                <div class="field">
                    <label for="remind_at">Date et heure du rappel</label>
                    <input type="datetime-local" id="remind_at" name="remind_at" value="<?= h($remindValue) ?>">
                    <?= fe('remind_at') ?>
                    <span class="hint">Le rappel doit etre avant le rendez-vous.</span>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="frequency">Frequence</label>
                        <select id="frequency" name="frequency">
                            <?php foreach ($frequencies as $k => $label): ?>
                                <option value="<?= h($k) ?>" <?= $frequencyValue === $k ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= fe('frequency') ?>
                    </div>
                    <div class="field">
                        <label for="status">Statut</label>
                        <select id="status" name="status">
                            <?php foreach ($statuses as $k => $label): ?>
                                <option value="<?= h($k) ?>" <?= $statusValue === $k ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= fe('status') ?>
                    </div>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary" <?= $appointments === [] ? 'disabled' : '' ?>><?= $isEditing ? 'Enregistrer les modifications' : 'Ajouter le rappel' ?></button>
                </div>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header bordered"><h3>Conseil</h3><span class="badge">Info</span></div>
        <p class="muted">Un bon rappel contient un titre clair, une date et une description courte. Exemple : "Apporter analyses" la veille du rendez-vous.</p>
        <ul style="margin:0; padding-left:18px;">
            <li>Le titre est obligatoire.</li>
            <li>La date du rappel doit etre valide.</li>
            <li>Le rappel doit etre avant le rendez-vous choisi.</li>
        </ul>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h3>Liste des rappels</h3>
        <span class="badge blue"><?= h(count($reminders)) ?> rappel(s)</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Titre</th><th>Description</th><th>Date</th><th>Rendez-vous</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($reminders === []): ?>
                <tr><td colspan="6" class="text-center muted">Aucun rappel pour le moment.</td></tr>
            <?php else: ?>
                <?php foreach ($reminders as $r): ?>
                    <tr>
                        <td><strong><?= h($r->getTitle()) ?></strong></td>
                        <td><?= h($r->getDescription() !== '' ? $r->getDescription() : '-') ?></td>
                        <td><?= h(GrvController::formatDateTime($r->getRemindAt())) ?></td>
                        <td><?= h(GrvController::formatDateTime($r->getRvStart())) ?><br><span class="muted"><?= h($r->getRvReason()) ?></span></td>
                        <td><span class="badge <?= $r->getStatus() === 'Active' ? 'active' : 'disabled' ?>"><?= h($r->getStatus()) ?></span></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders&edit=<?= h($r->getId()) ?>">Modifier</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
