<?php
declare(strict_types=1);

$appointments = $appointments ?? [];
$upcomingAppointments = $upcomingAppointments ?? [];
$stats = $stats ?? ['upcoming' => 0, 'completed' => 0, 'pending' => 0];
$doctor = $doctor ?? null;
$displayName = $_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'Médecin');

ob_start();
?>
<div class="card welcome-card">
    <div class="welcome-text">
        <p class="muted" style="margin-bottom:6px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;font-size:.8rem;">Espace médecin</p>
        <h2 style="font-size:1.8rem;margin-bottom:8px;">Bonjour, <?= h($displayName) ?> 👋</h2>
        <?php if ($doctor !== null): ?>
            <p class="muted" style="margin-bottom:16px;"><?= h($doctor->getName()) ?> — <?= h($doctor->getSpecialty()) ?>. Consultez ici les rendez-vous qui vous sont associés.</p>
        <?php else: ?>
            <p class="muted" style="margin-bottom:16px;">Aucune fiche médecin n'est associée à votre compte. Contactez l'administrateur.</p>
        <?php endif; ?>
        <div class="btn-row">
            <a class="btn btn-primary" href="index.php?action=grv_doctor_appointments">Voir mes rendez-vous</a>
            <a class="btn btn-outline" href="index.php?action=grv_map">Voir la carte</a>
        </div>
    </div>
</div>

<div class="grid grid-4">
    <div class="stat-card">
        <div class="stat-label">Rendez-vous a venir</div>
        <div class="stat-value"><?= h($stats['upcoming']) ?></div>
        <span class="stat-icon" aria-hidden="true">&#128197;</span>
    </div>
    <div class="stat-card blue">
        <div class="stat-label">Rendez-vous termines</div>
        <div class="stat-value"><?= h($stats['completed']) ?></div>
        <span class="stat-icon" aria-hidden="true">&#10003;</span>
    </div>
    <div class="stat-card warning">
        <div class="stat-label">En attente</div>
        <div class="stat-value"><?= h($stats['pending']) ?></div>
        <span class="stat-icon" aria-hidden="true">&#8987;</span>
    </div>
    <div class="stat-card success">
        <div class="stat-label">Total associes</div>
        <div class="stat-value"><?= h(count($appointments)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#9776;</span>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header">
        <h2>Prochains rendez-vous</h2>
        <a class="btn btn-sm btn-outline" href="index.php?action=grv_doctor_appointments">Voir tout</a>
    </div>
    <?php if ($upcomingAppointments === []): ?>
        <p class="muted">Aucun rendez-vous a venir.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Date</th><th>Patient</th><th>Motif</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($upcomingAppointments as $a): ?>
                    <tr>
                        <td><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                        <td><?= h($a->getUserName() !== '' ? $a->getUserName() : '-') ?></td>
                        <td><?= h($a->getReason()) ?></td>
                        <td><span class="badge <?= h($a->getStatus()) ?>"><?= h(GrvController::statusLabel($a->getStatus())) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
