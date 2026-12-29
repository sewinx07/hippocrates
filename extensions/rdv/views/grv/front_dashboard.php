<?php
declare(strict_types=1);

$appointments = $appointments ?? [];
$upcomingAppointments = $upcomingAppointments ?? [];
$upcomingReminders = $upcomingReminders ?? [];
$stats = $stats ?? ['upcoming' => 0, 'completed' => 0, 'pending' => 0];
$displayName = $_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'Patient');

ob_start();
?>
<div class="card welcome-card">
    <div class="welcome-text">
        <p class="muted" style="margin-bottom:6px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;font-size:.8rem;">Espace patient</p>
        <h2 style="font-size:1.8rem;margin-bottom:8px;">Bonjour, <?= h($displayName) ?> 👋</h2>
        <p class="muted" style="margin-bottom:16px;">Bienvenue sur Hippocrates. Suivez vos rendez-vous, vos rappels et trouvez facilement un medecin a Tunis.</p>
        <div class="btn-row">
            <a class="btn btn-primary" href="index.php?action=grv_front">Prendre un rendez-vous</a>
            <a class="btn btn-outline" href="index.php?action=grv_map">Voir la carte</a>
        </div>
    </div>
    <div class="welcome-illu" aria-hidden="true">
        <svg viewBox="0 0 260 200" xmlns="http://www.w3.org/2000/svg" role="img">
            <defs>
                <linearGradient id="g1" x1="0" x2="1" y1="0" y2="1">
                    <stop offset="0%" stop-color="#dff3f5"/>
                    <stop offset="100%" stop-color="#eef7ff"/>
                </linearGradient>
            </defs>
            <rect x="10" y="20" width="240" height="160" rx="24" fill="url(#g1)"/>
            <circle cx="190" cy="70" r="34" fill="#cfeff2"/>
            <rect x="38" y="52" width="110" height="96" rx="12" fill="#ffffff" stroke="#d7e8ea"/>
            <rect x="52" y="66" width="50" height="6" rx="3" fill="#b9dfe3"/>
            <rect x="52" y="80" width="82" height="6" rx="3" fill="#e5eff2"/>
            <rect x="52" y="92" width="72" height="6" rx="3" fill="#e5eff2"/>
            <rect x="52" y="110" width="34" height="22" rx="6" fill="#0F9FA8"/>
            <rect x="92" y="110" width="34" height="22" rx="6" fill="#e8f2fd"/>
            <circle cx="188" cy="72" r="18" fill="#fff" stroke="#9fd7db" stroke-width="2"/>
            <path d="M188 62 v20 M178 72 h20" stroke="#0F9FA8" stroke-width="3" stroke-linecap="round"/>
            <path d="M165 130c10-18 35-18 46 0" fill="none" stroke="#1677E8" stroke-width="3" stroke-linecap="round"/>
            <circle cx="172" cy="122" r="4" fill="#1677E8"/>
            <circle cx="204" cy="122" r="4" fill="#1677E8"/>
            <rect x="150" y="140" width="76" height="10" rx="5" fill="#ffffff" stroke="#d7e8ea"/>
        </svg>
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
        <div class="stat-label">Rappels a venir</div>
        <div class="stat-value"><?= h(count($upcomingReminders)) ?></div>
        <span class="stat-icon" aria-hidden="true">&#9200;</span>
    </div>
</div>

<div class="grid grid-2" style="margin-top:20px;">
    <div class="card">
        <div class="card-header">
            <h2>Prochains rendez-vous</h2>
            <a class="btn btn-sm btn-outline" href="index.php?action=grv_front">Voir tout</a>
        </div>
        <?php if ($upcomingAppointments === []): ?>
            <p class="muted">Aucun rendez-vous a venir.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Date</th><th>Medecin</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($upcomingAppointments as $a): ?>
                        <tr>
                            <td><?= h(GrvController::formatDateTime($a->getStartDatetime())) ?></td>
                            <td><?= h($a->getDoctorName() !== '' ? $a->getDoctorName() : $a->getReason()) ?><br><span class="muted"><?= h($a->getDoctorSpecialty()) ?></span></td>
                            <td><span class="badge <?= h($a->getStatus()) ?>"><?= h(GrvController::statusLabel($a->getStatus())) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>Rappels a venir</h2>
            <a class="btn btn-sm btn-outline" href="index.php?action=grv_reminders">Voir tout</a>
        </div>
        <?php if ($upcomingReminders === []): ?>
            <p class="muted">Aucun rappel a venir.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="data-table">
                    <thead><tr><th>Titre</th><th>Date</th><th>Statut</th></tr></thead>
                    <tbody>
                    <?php foreach ($upcomingReminders as $r): ?>
                        <tr>
                            <td><?= h($r->getTitle()) ?><br><span class="muted"><?= h($r->getDescription()) ?></span></td>
                            <td><?= h(GrvController::formatDateTime($r->getRemindAt())) ?></td>
                            <td><span class="badge <?= $r->getStatus() === 'Active' ? 'active' : 'disabled' ?>"><?= h($r->getStatus()) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
require dirname(__DIR__) . '/layouts/layout.php';
