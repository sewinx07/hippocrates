<?php
declare(strict_types=1);
$appointments = $appointments ?? [];
$doctors = $doctors ?? [];
$users = $users ?? [];
$recentAppointments = $recentAppointments ?? [];

$totalAppointments = count($appointments);
$totalDoctors = count($doctors);
$totalPatients = 0;
foreach ($users as $u) { if ($u->getRole() === 'user') { $totalPatients++; } }
$pending = 0; $confirmed = 0; $cancelled = 0; $completed = 0;
foreach ($appointments as $a) {
    if ($a->getStatus() === 'pending') $pending++;
    if ($a->getStatus() === 'confirmed') $confirmed++;
    if ($a->getStatus() === 'cancelled') $cancelled++;
    if ($a->getStatus() === 'completed') $completed++;
}

$month = date('Y-m');
$firstDay = new DateTime($month . '-01');
$daysInMonth = (int)$firstDay->format('t');
$startWeekday = (int)$firstDay->format('N');
$byDate = [];
foreach ($appointments as $a) {
    $d = substr($a->getStartDatetime(), 0, 10);
    if (strpos($d, $month) === 0) {
        if (!isset($byDate[$d])) $byDate[$d] = 0;
        $byDate[$d]++;
    }
}
$maxStatus = max(1, $pending, $confirmed, $cancelled, $completed);

ob_start();
?>
<div class="card welcome-card">
    <div class="welcome-text">
        <p class="muted" style="margin-bottom:6px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;font-size:.8rem;">Administration</p>
        <h2 style="font-size:1.8rem;margin-bottom:8px;">Tableau de bord</h2>
        <p class="muted" style="margin-bottom:0;">Vue d'ensemble des rendez-vous, medecins et patients.</p>
    </div>
    <div class="welcome-illu" aria-hidden="true">
        <svg viewBox="0 0 260 200" xmlns="http://www.w3.org/2000/svg">
            <rect x="10" y="20" width="240" height="160" rx="24" fill="#eef9fa"/>
            <rect x="45" y="55" width="170" height="100" rx="12" fill="#fff" stroke="#d7e8ea"/>
            <rect x="65" y="115" width="18" height="25" rx="4" fill="#0F9FA8"/>
            <rect x="95" y="100" width="18" height="40" rx="4" fill="#1677E8"/>
            <rect x="125" y="85" width="18" height="55" rx="4" fill="#22C55E"/>
            <rect x="155" y="105" width="18" height="35" rx="4" fill="#F59E0B"/>
            <rect x="65" y="70" width="80" height="6" rx="3" fill="#d9ecef"/>
            <rect x="65" y="82" width="55" height="6" rx="3" fill="#eaf2f4"/>
        </svg>
    </div>
</div>

<div class="grid grid-4">
    <div class="stat-card"><div class="stat-label">Total rendez-vous</div><div class="stat-value"><?= h($totalAppointments) ?></div></div>
    <div class="stat-card blue"><div class="stat-label">Medecins</div><div class="stat-value"><?= h($totalDoctors) ?></div></div>
    <div class="stat-card success"><div class="stat-label">Patients</div><div class="stat-value"><?= h($totalPatients) ?></div></div>
    <div class="stat-card warning"><div class="stat-label">En attente</div><div class="stat-value"><?= h($pending) ?></div></div>
</div>
<div class="grid grid-3" style="margin-top:20px;">
    <div class="stat-card warning"><div class="stat-label">En attente</div><div class="stat-value"><?= h($pending) ?></div></div>
    <div class="stat-card success"><div class="stat-label">Confirmes</div><div class="stat-value"><?= h($confirmed) ?></div></div>
    <div class="stat-card danger"><div class="stat-label">Annules</div><div class="stat-value"><?= h($cancelled) ?></div></div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header"><h3>Statut des rendez-vous</h3></div>
        <div class="chart" style="min-height:200px;">
            <?php foreach ([['En attente',$pending,'#F59E0B'],['Confirmes',$confirmed,'#22C55E'],['Annules',$cancelled,'#EF4444'],['Termines',$completed,'#1677E8']] as $bar): ?>
                <div class="chart-col">
                    <div class="chart-value"><?= h($bar[1]) ?></div>
                    <div class="chart-bar-wrap">
                        <div class="chart-bar" style="height:<?= h((int)round(($bar[1]/$maxStatus)*150)) ?>px;background:linear-gradient(180deg,<?= h($bar[2]) ?>,<?= h($bar[2]) ?>);"></div>
                    </div>
                    <div class="chart-label"><?= h($bar[0]) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3>Calendrier (mois courant)</h3>
            <span class="badge blue"><?= h($firstDay->format('m/Y')) ?></span>
        </div>
        <div class="table-responsive">
            <table class="calendar">
                <thead><tr><th>Lun</th><th>Mar</th><th>Mer</th><th>Jeu</th><th>Ven</th><th>Sam</th><th>Dim</th></tr></thead>
                <tbody>
                <?php
                $day = 1; $started = false;
                for ($row = 0; $row < 6 && $day <= $daysInMonth; $row++) {
                    echo '<tr>';
                    for ($col = 1; $col <= 7; $col++) {
                        if (!$started && $col === $startWeekday) { $started = true; }
                        if ($started && $day <= $daysInMonth) {
                            $dateStr = $month . '-' . str_pad((string)$day, 2, '0', STR_PAD_LEFT);
                            $count = $byDate[$dateStr] ?? 0;
                            $cls = $dateStr === date('Y-m-d') ? 'day-today' : '';
                            echo '<td class="' . $cls . '" style="height:60px;">';
                            echo '<div class="day-num">' . h($day) . '</div>';
                            if ($count > 0) { echo '<span class="cal-event">' . h($count) . ' RDV</span>'; }
                            echo '</td>';
                            $day++;
                        } else {
                            echo '<td class="day-muted" style="height:60px;"></td>';
                        }
                    }
                    echo '</tr>';
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header"><h3>Rendez-vous recents</h3><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin">Voir tout</a></div>
        <div class="table-responsive">
            <table class="data-table">
                <thead><tr><th>Patient</th><th>Medecin</th><th>Date</th><th>Statut</th></tr></thead>
                <tbody>
                <?php if ($recentAppointments === []): ?>
                    <tr><td colspan="4" class="muted text-center">Aucun rendez-vous.</td></tr>
                <?php else: foreach ($recentAppointments as $a): ?>
                    <tr>
                        <td><?= h($a->getUserName()) ?></td>
                        <td><?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : '-') ?></td>
                        <td><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                        <td><span class="badge <?= h($a->getStatus()) ?>"><?= h(GrvController::statusLabel($a->getStatus())) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3>Medecins</h3><a class="btn btn-sm btn-outline" href="index.php?action=grv_admin_doctors">Gerer</a></div>
        <?php if ($doctors === []): ?>
            <p class="muted">Aucun medecin enregistre.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Nom</th><th>Specialite</th><th>Telephone</th></tr></thead>
                    <tbody>
                    <?php foreach ($doctors as $d): ?>
                        <tr>
                            <td><?= h($d->getName()) ?></td>
                            <td><?= h($d->getSpecialty()) ?></td>
                            <td><?= h($d->getPhone() ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card" style="margin-top:20px;">
    <div class="card-header"><h3>Activite recente</h3></div>
    <?php if ($recentAppointments === []): ?>
        <p class="muted">Aucune activite recente.</p>
    <?php else: ?>
        <ul style="margin:0; padding-left:18px;">
            <?php foreach (array_slice($recentAppointments, 0, 5) as $a): ?>
                <li style="margin-bottom:8px;">
                    <strong><?= h($a->getUserName()) ?></strong> - rendez-vous <?= h(GrvController::statusLabel($a->getStatus())) ?>
                    avec <?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : 'un medecin') ?>
                    le <?= h(GrvController::formatDateTime($a->getStartDatetime())) ?>.
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout_admin.php';
