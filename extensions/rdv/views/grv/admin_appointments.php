<?php
declare(strict_types=1);
$appointments = $appointments ?? [];
$users = $users ?? [];
$doctors = $doctors ?? [];
$old = $old ?? [];

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : (int)($old['id'] ?? 0);
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$editing = null; $viewing = null;
foreach ($appointments as $a) {
    if ($editId > 0 && $a->getId() === $editId) $editing = $a;
    if ($viewId > 0 && $a->getId() === $viewId) $viewing = $a;
}
$isEditing = $editing !== null || $editId > 0;
$formAction = 'grv_admin_update';

$userValue = $old['user_id'] ?? ($editing ? (string)$editing->getUserId() : '');
$doctorValue = $old['doctor_id'] ?? ($editing ? (string)$editing->getDoctorId() : '');
$filtreValue = $old['filtre'] ?? ($editing ? $editing->getFiltre() : '');
$platsValue = $old['plats'] ?? ($editing ? ($editing->getPlats() ?? '') : '');
$reasonValue = $old['reason'] ?? ($editing ? $editing->getReason() : '');
$notesValue = $old['notes'] ?? ($editing ? ($editing->getNotes() ?? '') : '');
$locationValue = $old['location'] ?? ($editing ? $editing->getLocation() : '');
$statusValue = $old['status'] ?? ($editing ? $editing->getStatus() : 'pending');
$startValue = $old['start_datetime'] ?? ($editing ? GrvController::toLocalInput($editing->getStartDatetime()) : date('Y-m-d\TH:i', strtotime('+1 hour')));

// Filters
$fq = Validator::query('q');
$fDate = Validator::queryDate('date');
$fDoctor = isset($_GET['doctor']) ? (int)$_GET['doctor'] : 0;
$fPatient = isset($_GET['patient']) ? (int)$_GET['patient'] : 0;
$fStatus = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$filtered = [];
foreach ($appointments as $a) {
    if ($fq !== '') {
        $hay = mb_strtolower($a->getUserName() . ' ' . $a->getDoctorName() . ' ' . $a->getReason() . ' ' . $a->getLocation());
        if (strpos($hay, mb_strtolower($fq)) === false) continue;
    }
    if ($fDate !== '' && substr($a->getStartDatetime(), 0, 10) !== $fDate) continue;
    if ($fDoctor > 0 && (int)$a->getDoctorId() !== $fDoctor) continue;
    if ($fPatient > 0 && $a->getUserId() !== $fPatient) continue;
    if ($fStatus !== '' && $a->getStatus() !== $fStatus) continue;
    $filtered[] = $a;
}

ob_start();
?>
<?php if ($viewing !== null): ?>
<div class="card" style="border-left:4px solid var(--primary);">
    <div class="card-header"><h3>Details rendez-vous #<?= h($viewing->getId()) ?></h3><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin">Fermer</a></div>
    <div class="grid grid-2">
        <div>
            <p><strong>Patient :</strong> <?= h($viewing->getUserName()) ?></p>
            <p><strong>Medecin :</strong> <?= h($viewing->getDoctorName() !== '' ? $viewing->getDoctorName() : '-') ?></p>
            <p><strong>Specialite :</strong> <?= h($viewing->getDoctorSpecialty() !== '' ? $viewing->getDoctorSpecialty() : '-') ?></p>
            <p><strong>Motif :</strong> <?= h($viewing->getReason()) ?></p>
            <p><strong>Filtre :</strong> <?= h($viewing->getFiltre()) ?></p>
            <p><strong>Plats :</strong> <?= h($viewing->getPlats() !== null && $viewing->getPlats() !== '' ? $viewing->getPlats() : '-') ?></p>
        </div>
        <div>
            <p><strong>Date :</strong> <?= h(GrvController::formatDateTime($viewing->getStartDatetime())) ?></p>
            <p><strong>Lieu :</strong> <?= h($viewing->getLocation()) ?></p>
            <p><strong>Statut :</strong> <span class="badge <?= h($viewing->getStatus()) ?>"><?= h(GrvController::statusLabel($viewing->getStatus())) ?></span></p>
            <p><strong>Notes :</strong> <?= h($viewing->getNotes() ?? '-') ?></p>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($isEditing): ?>
<div class="card">
    <div class="card-header bordered">
        <h3>Modifier un rendez-vous</h3>
        <?php if ($isEditing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin">Annuler</a><?php endif; ?>
    </div>
    <form method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
        <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
        <?php if ($isEditing): ?><input type="hidden" name="id" value="<?= h($editId) ?>"><?php endif; ?>
        <div class="form-grid">
            <div class="form-row">
                <div class="field">
                    <label for="user_id">Patient</label>
                    <select id="user_id" name="user_id">
                        <option value="">-- Choisir un patient --</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= h($u->getId()) ?>" <?= (string)$userValue === (string)$u->getId() ? 'selected' : '' ?>><?= h($u->getDisplayName()) ?> (<?= h($u->getEmail()) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('user_id') ?>
                </div>
                <div class="field">
                    <label for="doctor_id">Medecin</label>
                    <select id="doctor_id" name="doctor_id">
                        <option value="">-- Choisir un medecin --</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= h($d->getId()) ?>" <?= (string)$doctorValue === (string)$d->getId() ? 'selected' : '' ?>><?= h($d->getName()) ?> (<?= h($d->getSpecialty()) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('doctor_id') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="filtre">Type</label>
                    <input type="text" id="filtre" name="filtre" value="<?= h($filtreValue) ?>">
                    <?= fe('filtre') ?>
                </div>
                <div class="field">
                    <label for="start_datetime">Date et heure</label>
                    <input type="datetime-local" id="start_datetime" name="start_datetime" value="<?= h($startValue) ?>">
                    <?= fe('start_datetime') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="reason">Motif</label>
                    <input type="text" id="reason" name="reason" value="<?= h($reasonValue) ?>">
                    <?= fe('reason') ?>
                </div>
                <div class="field">
                    <label for="plats">Plats / preference alimentaire (optionnel)</label>
                    <input type="text" id="plats" name="plats" value="<?= h($platsValue) ?>">
                    <?= fe('plats') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="location">Lieu</label>
                    <input type="text" id="location" name="location" value="<?= h($locationValue) ?>">
                    <?= fe('location') ?>
                </div>
                <div class="field">
                    <label for="notes">Notes</label>
                    <input type="text" id="notes" name="notes" value="<?= h($notesValue) ?>">
                    <?= fe('notes') ?>
                </div>
            </div>
            <div class="form-row">
                <div class="field">
                    <label for="status">Statut</label>
                    <select id="status" name="status">
                        <?php foreach (GrvController::APPOINTMENT_STATUSES as $k => $label): ?>
                            <option value="<?= h($k) ?>" <?= $statusValue === $k ? 'selected' : '' ?>><?= h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('status') ?>
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </div>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-header"><h3>Liste des rendez-vous</h3></div>
    <form method="get" action="index.php" style="margin-bottom:16px;">
        <input type="hidden" name="action" value="grv_admin">
        <div class="form-row">
            <div class="field"><label for="q">Recherche</label><input type="text" id="q" name="q" value="<?= h($fq) ?>" placeholder="Patient, medecin, motif..."></div>
            <div class="field"><label for="date">Date</label><input type="date" id="date" name="date" value="<?= h($fDate) ?>"></div>
        </div>
        <div class="form-row" style="margin-top:10px;">
            <div class="field">
                <label for="doctor">Medecin</label>
                <select id="doctor" name="doctor">
                    <option value="0">Tous</option>
                    <?php foreach ($doctors as $d): ?><option value="<?= h($d->getId()) ?>" <?= $fDoctor === (int)$d->getId() ? 'selected' : '' ?>><?= h($d->getName()) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="patient">Patient</label>
                <select id="patient" name="patient">
                    <option value="0">Tous</option>
                    <?php foreach ($users as $u): ?><option value="<?= h($u->getId()) ?>" <?= $fPatient === (int)$u->getId() ? 'selected' : '' ?>><?= h($u->getDisplayName()) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row" style="margin-top:10px;">
            <div class="field">
                <label for="status_filter">Statut</label>
                <select id="status_filter" name="status">
                    <option value="">Tous</option>
                    <?php foreach (GrvController::APPOINTMENT_STATUSES as $k => $label): ?><option value="<?= h($k) ?>" <?= $fStatus === $k ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="field" style="justify-content:flex-end;">
                <label>&nbsp;</label>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
                    <a class="btn btn-outline btn-sm" href="index.php?action=grv_admin">Reinitialiser</a>
                </div>
            </div>
        </div>
    </form>

    <div class="table-responsive">
        <table class="data-table">
            <thead><tr><th>Patient</th><th>Medecin</th><th>Date</th><th>Statut</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if ($filtered === []): ?>
                <tr><td colspan="5" class="text-center muted">Aucun rendez-vous trouve.</td></tr>
            <?php else: foreach ($filtered as $a): ?>
                <tr>
                    <td><?= h($a->getUserName()) ?></td>
                    <td><?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : '-') ?><br><span class="muted"><?= h($a->getDoctorSpecialty()) ?></span></td>
                    <td><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                    <td>
                        <form class="inline-form" method="post" action="index.php?action=grv_admin_status" style="display:flex;gap:6px;align-items:center;">
                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= h($a->getId()) ?>">
                            <select name="status" style="width:auto;min-width:130px;padding:6px 8px;">
                                <?php foreach (GrvController::APPOINTMENT_STATUSES as $k => $label): ?>
                                    <option value="<?= h($k) ?>" <?= $a->getStatus() === $k ? 'selected' : '' ?>><?= h($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline">OK</button>
                        </form>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin&view=<?= h($a->getId()) ?>">Details</a>
                            <a class="btn btn-sm btn-outline" href="index.php?action=grv_admin&edit=<?= h($a->getId()) ?>">Modifier</a>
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
