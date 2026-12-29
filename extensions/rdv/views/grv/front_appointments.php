<?php
declare(strict_types=1);

$appointments = $appointments ?? [];
$doctors = $doctors ?? [];
$old = $old ?? [];
$toasts = $toasts ?? [];

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : (int)($old['id'] ?? 0);
$viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$editing = null;
$viewing = null;
foreach ($appointments as $a) {
    if ($editId > 0 && $a->getId() === $editId) { $editing = $a; }
    if ($viewId > 0 && $a->getId() === $viewId) { $viewing = $a; }
}
$isEditing = $editing !== null || $editId > 0;
$formAction = $isEditing ? 'grv_update' : 'grv_create';

$doctorFromQuery = isset($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$doctorValue = $old['doctor_id'] ?? ($editing ? (string)$editing->getDoctorId() : ($doctorFromQuery > 0 ? (string)$doctorFromQuery : ''));
$filtreValue = $old['filtre'] ?? ($editing ? $editing->getFiltre() : '');
$platsValue = $old['plats'] ?? ($editing ? ($editing->getPlats() ?? '') : '');
$reasonValue = $old['reason'] ?? ($editing ? $editing->getReason() : '');
$notesValue = $old['notes'] ?? ($editing ? ($editing->getNotes() ?? '') : '');
$locationValue = $old['location'] ?? ($editing ? $editing->getLocation() : '');
if ($editing === null && !isset($old['location']) && $doctorFromQuery > 0) {
    $cabinet = GrvController::findDoctorLocationByDoctor($doctorFromQuery);
    if ($cabinet !== null) {
        $locationValue = mb_substr($cabinet->getClinicName() . ', ' . $cabinet->getAddress() . ', ' . $cabinet->getCity(), 0, 255);
    }
}
$startValue = $old['start_datetime'] ?? ($editing ? GrvController::toLocalInput($editing->getStartDatetime()) : date('Y-m-d\TH:i', strtotime('+1 hour')));

ob_start();
?>
<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h2>Mes rendez-vous</h2>
        <p class="muted">Consultez vos rendez-vous, ajoutez-en un nouveau ou annulez un rendez-vous en attente.</p>
    </div>
    <a class="btn btn-outline" href="index.php?action=grv_map">Trouver un medecin</a>
</div>

<?php if ($viewing !== null): ?>
<div class="card" style="border-left:4px solid var(--primary);">
    <div class="card-header">
        <h3>Details du rendez-vous #<?= h($viewing->getId()) ?></h3>
        <a class="btn btn-sm btn-outline" href="index.php?action=grv_front">Fermer</a>
    </div>
    <div class="grid grid-2">
        <div>
            <p><strong>Medecin :</strong> <?= h($viewing->getDoctorName() !== '' ? $viewing->getDoctorName() : 'Non renseigne') ?></p>
            <p><strong>Specialite :</strong> <?= h($viewing->getDoctorSpecialty() !== '' ? $viewing->getDoctorSpecialty() : '-') ?></p>
            <p><strong>Motif :</strong> <?= h($viewing->getReason()) ?></p>
            <p><strong>Filtre :</strong> <?= h($viewing->getFiltre()) ?></p>
            <p><strong>Plats :</strong> <?= h($viewing->getPlats() !== null && $viewing->getPlats() !== '' ? $viewing->getPlats() : '-') ?></p>
        </div>
        <div>
            <p><strong>Date et heure :</strong> <?= h(GrvController::formatDateTime($viewing->getStartDatetime())) ?></p>
            <p><strong>Lieu :</strong> <?= h($viewing->getLocation()) ?></p>
            <p><strong>Statut :</strong> <span class="badge <?= h($viewing->getStatus()) ?>"><?= h(GrvController::statusLabel($viewing->getStatus())) ?></span></p>
            <p><strong>Notes :</strong> <?= h($viewing->getNotes() !== null && $viewing->getNotes() !== '' ? $viewing->getNotes() : '-') ?></p>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="grid grid-2">
    <?php if ($currentRole !== 'admin' || $isEditing): ?>
    <div class="card">
        <div class="card-header bordered">
            <h3><?= $isEditing ? 'Modifier le rendez-vous' : 'Nouveau rendez-vous' ?></h3>
            <?php if ($isEditing): ?><a class="btn btn-sm btn-outline" href="index.php?action=grv_front">Annuler</a><?php endif; ?>
        </div>
        <form id="appointmentForm" method="post" action="index.php?action=<?= h($formAction) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
            <?php if ($isEditing): ?><input type="hidden" name="id" value="<?= h($editId) ?>"><?php endif; ?>
            <div class="form-grid">
                <div class="field">
                    <label for="doctor_id">Medecin</label>
                    <select id="doctor_id" name="doctor_id">
                        <option value="">-- Choisir un medecin --</option>
                        <?php foreach ($doctors as $d): ?>
                            <option value="<?= h($d->getId()) ?>" <?= (string)$doctorValue === (string)$d->getId() ? 'selected' : '' ?>>
                                <?= h($d->getName()) ?> (<?= h($d->getSpecialty()) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= fe('doctor_id') ?>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="filtre">Type / filtre</label>
                        <input type="text" id="filtre" name="filtre" list="filtre-options" value="<?= h($filtreValue) ?>" placeholder="Ex: Consultation">
                        <?= fe('filtre') ?>
                    </div>
                    <div class="field">
                        <label for="start_datetime">Date et heure</label>
                        <input type="datetime-local" id="start_datetime" name="start_datetime" value="<?= h($startValue) ?>">
                        <?= fe('start_datetime') ?>
                    </div>
                </div>
                <datalist id="filtre-options">
                    <option value="Consultation"></option>
                    <option value="Suivi"></option>
                    <option value="Urgence"></option>
                    <option value="Controle"></option>
                </datalist>
                <div class="field">
                    <label for="plats">Plats / preference alimentaire (optionnel)</label>
                    <input type="text" id="plats" name="plats" value="<?= h($platsValue) ?>" placeholder="Ex: Regime mediterraneen">
                    <?= fe('plats') ?>
                </div>
                <div class="field">
                    <label for="reason">Motif</label>
                    <input type="text" id="reason" name="reason" value="<?= h($reasonValue) ?>" placeholder="Ex: Bilan de sante">
                    <?= fe('reason') ?>
                </div>
                <div class="field">
                    <label for="location">Lieu / clinique</label>
                    <input type="text" id="location" name="location" value="<?= h($locationValue) ?>" placeholder="Ex: Clinique du Coeur, Tunis">
                    <?= fe('location') ?>
                </div>
                <div class="field">
                    <label for="notes">Notes (optionnel)</label>
                    <textarea id="notes" name="notes" placeholder="Informations utiles..."><?= h($notesValue) ?></textarea>
                    <?= fe('notes') ?>
                </div>
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary"><?= $isEditing ? 'Enregistrer les modifications' : 'Ajouter le rendez-vous' ?></button>
                </div>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header bordered"><h3>Rappels utiles</h3><span class="badge">Info</span></div>
        <ul style="margin:0; padding-left:18px;">
            <li>Choisissez un medecin et une date valide.</li>
            <li>Vous ne pouvez pas avoir deux rendez-vous a la meme date et heure.</li>
            <li>Les rendez-vous passes ou termines ne peuvent plus etre annules.</li>
            <li>Un rappel doit etre programme avant le debut du rendez-vous.</li>
        </ul>
        <div class="divider"></div>
        <p class="muted" style="margin:0;">Besoin d'aide pour choisir ? <a href="index.php?action=grv_map">Voir la carte des medecins</a>.</p>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h3>Liste des rendez-vous</h3>
        <span class="badge blue"><?= h(count($appointments)) ?> rendez-vous</span>
    </div>
    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr><th>Date</th><th>Medecin</th><th>Specialite</th><th>Lieu</th><th>Statut</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($appointments === []): ?>
                    <tr><td colspan="6" class="text-center muted">Aucun rendez-vous pour le moment.</td></tr>
                <?php else: ?>
                    <?php foreach ($appointments as $a): ?>
                        <tr>
                            <td><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                            <td><?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : '-') ?></td>
                            <td><?= h($a->getDoctorSpecialty() !== '' ? $a->getDoctorSpecialty() : '-') ?></td>
                            <td><?= h($a->getLocation()) ?></td>
                            <td><span class="badge <?= h($a->getStatus()) ?>"><?= h(GrvController::statusLabel($a->getStatus())) ?></span></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_front&view=<?= h($a->getId()) ?>">Details</a>
                                    <a class="btn btn-sm btn-outline" href="index.php?action=grv_front&edit=<?= h($a->getId()) ?>">Modifier</a>
                                    <?php if (!in_array($a->getStatus(), ['cancelled', 'completed'], true)): ?>
                                        <form class="inline-form" method="post" action="index.php?action=grv_cancel_appointment" onsubmit="return confirm('Annuler ce rendez-vous ?');">
                                            <input type="hidden" name="csrf_token" value="<?= h($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= h($a->getId()) ?>">
                                            <button type="submit" class="btn btn-sm btn-warning">Annuler</button>
                                        </form>
                                    <?php endif; ?>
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
