<?php
declare(strict_types=1);
$appointments = $appointments ?? [];
$doctors = $doctors ?? [];
$users = $users ?? [];

$totalAppointments = count($appointments);
$totalDoctors = count($doctors);
$totalPatients = 0;
foreach ($users as $u) { if ($u->getRole() === 'user') $totalPatients++; }
$pending = 0; $confirmed = 0; $cancelled = 0; $completed = 0;
foreach ($appointments as $a) {
    if ($a->getStatus() === 'pending') $pending++;
    if ($a->getStatus() === 'confirmed') $confirmed++;
    if ($a->getStatus() === 'cancelled') $cancelled++;
    if ($a->getStatus() === 'completed') $completed++;
}
$max = max(1, $pending, $confirmed, $cancelled, $completed);

// appointments per doctor
$byDoctor = [];
foreach ($appointments as $a) {
    $name = $a->getDoctorName() !== '' ? $a->getDoctorName() : 'Non assigne';
    if (!isset($byDoctor[$name])) $byDoctor[$name] = 0;
    $byDoctor[$name]++;
}
arsort($byDoctor);

ob_start();
?>
<div class="card-header" style="margin-bottom:18px;">
    <div>
        <h2>Statistiques</h2>
        <p class="muted">Statistiques simples basees sur les donnees existantes.</p>
    </div>
</div>

<div class="grid grid-4">
    <div class="stat-card"><div class="stat-label">Rendez-vous</div><div class="stat-value"><?= h($totalAppointments) ?></div></div>
    <div class="stat-card blue"><div class="stat-label">Medecins</div><div class="stat-value"><?= h($totalDoctors) ?></div></div>
    <div class="stat-card success"><div class="stat-label">Patients</div><div class="stat-value"><?= h($totalPatients) ?></div></div>
    <div class="stat-card warning"><div class="stat-label">En attente</div><div class="stat-value"><?= h($pending) ?></div></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header"><h3>Rendez-vous par statut</h3></div>
        <div class="chart">
            <?php foreach ([['En attente',$pending,'#F59E0B'],['Confirmes',$confirmed,'#22C55E'],['Annules',$cancelled,'#EF4444'],['Termines',$completed,'#1677E8']] as $bar): ?>
                <div class="chart-col">
                    <div class="chart-value"><?= h($bar[1]) ?></div>
                    <div class="chart-bar-wrap">
                        <div class="chart-bar" style="height:<?= h((int)round(($bar[1]/$max)*160)) ?>px;background:linear-gradient(180deg,<?= h($bar[2]) ?>,<?= h($bar[2]) ?>);"></div>
                    </div>
                    <div class="chart-label"><?= h($bar[0]) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Rendez-vous par medecin</h3></div>
        <?php if ($byDoctor === []): ?>
            <p class="muted">Aucune donnee disponible.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Medecin</th><th>Nombre de rendez-vous</th></tr></thead>
                    <tbody>
                    <?php foreach ($byDoctor as $name => $count): ?>
                        <tr><td><?= h($name) ?></td><td><?= h($count) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
