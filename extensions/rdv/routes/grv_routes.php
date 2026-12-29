<?php
declare(strict_types=1);

if ($routeHandled) {
    return;
}

require_once __DIR__ . '/../controllers/GrvController.php';

switch ($action) {
    /* ---------------- Patient pages ---------------- */
    case 'grv_dashboard':
        Security::requireAnyRole('user', 'admin');
        $pageTitle = 'Tableau de bord - Hippocrates';
        $appointments = GrvController::myAppointments(Security::currentUserId());
        $upcomingAppointments = GrvController::upcomingAppointmentsForUser(Security::currentUserId(), 5);
        $upcomingReminders = GrvController::upcomingRemindersForUser(Security::currentUserId(), 5);
        $stats = [
            'upcoming' => GrvController::countAppointmentsForUser(Security::currentUserId(), 'pending') + GrvController::countAppointmentsForUser(Security::currentUserId(), 'confirmed'),
            'completed' => GrvController::countAppointmentsForUser(Security::currentUserId(), 'completed'),
            'pending' => GrvController::countAppointmentsForUser(Security::currentUserId(), 'pending'),
        ];
        require __DIR__ . '/../views/grv/front_dashboard.php';
        $routeHandled = true;
        break;

    case 'grv_chart':
        Security::requireAnyRole('user', 'admin');
        $pageTitle = 'Graphique - Hippocrates';
        $period = Validator::query('period', 10);
        if (!in_array($period, ['week', 'month', 'year'], true)) { $period = 'week'; }
        $chartData = GrvController::appointmentsByPeriod(Security::currentUserId(), $period);
        require __DIR__ . '/../views/grv/front_chart.php';
        $routeHandled = true;
        break;

    case 'grv_calendar':
        Security::requireAnyRole('user', 'admin');
        $pageTitle = 'Calendrier - Hippocrates';
        $month = Validator::query('month', 7) ?: date('Y-m');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) { $month = date('Y-m'); }
        $selectedDate = Validator::queryDate('date') ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) { $selectedDate = date('Y-m-d'); }
        $appointments = GrvController::myAppointments(Security::currentUserId());
        require __DIR__ . '/../views/grv/front_calendar.php';
        $routeHandled = true;
        break;

    case 'grv_front':
        Security::requireAnyRole('user', 'admin');
        $pageTitle = 'Mes rendez-vous - Hippocrates';
        $appointments = GrvController::myAppointments(Security::currentUserId());
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/grv/front_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_reminders':
        Security::requireAnyRole('user', 'admin');
        $pageTitle = 'Mes rappels - Hippocrates';
        $reminders = GrvController::myReminders(Security::currentUserId());
        $appointments = GrvController::appointmentsForUser(Security::currentUserId());
        require __DIR__ . '/../views/grv/front_reminders.php';
        $routeHandled = true;
        break;

    case 'grv_profile':
        Security::requireAuth();
        $pageTitle = 'Mon profil - Hippocrates';
        $user = GrvController::findUser(Security::currentUserId());
        require __DIR__ . '/../views/grv/front_profile.php';
        $routeHandled = true;
        break;

    case 'grv_profile_update':
        GrvController::updateProfile();
        $routeHandled = true;
        break;

    /* ---------------- Espace medecin (lecture seule) ---------------- */
    case 'grv_doctor_dashboard':
        Security::requireRole('doctor');
        $pageTitle = 'Espace medecin - Hippocrates';
        $appointments = GrvController::doctorAppointments(Security::currentUserId());
        $upcomingAppointments = GrvController::upcomingDoctorAppointments(Security::currentUserId(), 5);
        $stats = [
            'upcoming' => GrvController::countDoctorAppointments(Security::currentUserId(), 'pending') + GrvController::countDoctorAppointments(Security::currentUserId(), 'confirmed'),
            'completed' => GrvController::countDoctorAppointments(Security::currentUserId(), 'completed'),
            'pending' => GrvController::countDoctorAppointments(Security::currentUserId(), 'pending'),
        ];
        $doctor = GrvController::currentDoctor();
        require __DIR__ . '/../views/grv/doctor_dashboard.php';
        $routeHandled = true;
        break;

    case 'grv_doctor_appointments':
        Security::requireRole('doctor');
        $pageTitle = 'Mes rendez-vous - Espace medecin';
        $appointments = GrvController::doctorAppointments(Security::currentUserId());
        $doctor = GrvController::currentDoctor();
        $viewId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
        $viewing = $viewId > 0 ? GrvController::findDoctorAppointment($viewId, Security::currentUserId()) : null;
        require __DIR__ . '/../views/grv/doctor_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_locations_search':
        Security::requireAuth();
        $g = static fn(string $k): string => Validator::query($k);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(GrvController::searchLocations($g('governorate'), $g('specialty'), $g('q')), JSON_UNESCAPED_UNICODE);
        exit;

    case 'grv_map':
        Security::requireAuth();
        $pageTitle = 'Carte des medecins - Hippocrates';
        $locations = GrvController::allDoctorLocations();
        $doctors = GrvController::allDoctors();
        $specialties = GrvController::doctorSpecialties();
        require __DIR__ . '/../views/grv/front_map.php';
        $routeHandled = true;
        break;

    case 'locate_doctor':
        $located = GrvController::locateDoctor();
        $g = static fn(string $k): string => Validator::query($k);
        $filters = ['q' => $g('q'), 'governorate' => $g('governorate'), 'specialty' => $g('specialty')];
        $pageTitle = 'Localiser un medecin - Hippocrates';
        $locations = GrvController::allDoctorLocations();
        $doctors = GrvController::allDoctors();
        $specialties = GrvController::doctorSpecialties();
        require __DIR__ . '/../views/grv/front_map.php';
        $routeHandled = true;
        break;

    case 'grv_cancel_appointment':
        GrvController::cancelAppointment();
        $routeHandled = true;
        break;

    case 'grv_create':
        GrvController::createAppointment(false);
        $routeHandled = true;
        break;
    case 'grv_update':
        GrvController::updateAppointment(false);
        $routeHandled = true;
        break;
    case 'grv_delete':
        http_response_code(403);
        die('Acces refuse : la suppression est desactivee.');
    case 'grv_reminder_create':
        GrvController::createReminder(false);
        $routeHandled = true;
        break;
    case 'grv_reminder_update':
        GrvController::updateReminder(false);
        $routeHandled = true;
        break;
    case 'grv_reminder_delete':
        http_response_code(403);
        die('Acces refuse : la suppression est desactivee.');

    /* ---------------- Admin pages ---------------- */
    case 'grv_admin_dashboard':
        Security::requireRole('admin');
        $pageTitle = 'Tableau de bord - Administration';
        $appointments = GrvController::allAppointments();
        $doctors = GrvController::allDoctors();
        $users = GrvController::allUsers();
        $recentAppointments = GrvController::recentAppointments(6);
        require __DIR__ . '/../views/grv/admin_dashboard.php';
        $routeHandled = true;
        break;

    case 'grv_admin':
        Security::requireRole('admin');
        $pageTitle = 'Rendez-vous - Administration';
        $appointments = GrvController::allAppointments();
        $users = GrvController::allPatients();
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/grv/admin_appointments.php';
        $routeHandled = true;
        break;

    case 'grv_admin_doctors':
        Security::requireRole('admin');
        $pageTitle = 'Medecins - Administration';
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/grv/admin_doctors.php';
        $routeHandled = true;
        break;

    case 'grv_admin_patients':
        Security::requireRole('admin');
        $pageTitle = 'Patients - Administration';
        $users = GrvController::allUsers();
        require __DIR__ . '/../views/grv/admin_patients.php';
        $routeHandled = true;
        break;

    case 'grv_admin_reminders':
        Security::requireRole('admin');
        $pageTitle = 'Rappels - Administration';
        $reminders = GrvController::allReminders();
        $appointments = GrvController::allAppointments();
        $users = GrvController::allUsers();
        require __DIR__ . '/../views/grv/admin_reminders.php';
        $routeHandled = true;
        break;

    case 'grv_admin_locations':
        Security::requireRole('admin');
        $pageTitle = 'Emplacements medecins - Administration';
        $locations = GrvController::allDoctorLocations();
        $doctors = GrvController::allDoctors();
        require __DIR__ . '/../views/grv/admin_locations.php';
        $routeHandled = true;
        break;

    case 'grv_admin_stats':
        Security::requireRole('admin');
        $pageTitle = 'Statistiques - Administration';
        $appointments = GrvController::allAppointments();
        $doctors = GrvController::allDoctors();
        $users = GrvController::allUsers();
        require __DIR__ . '/../views/grv/admin_stats.php';
        $routeHandled = true;
        break;

    case 'grv_admin_settings':
        Security::requireRole('admin');
        $pageTitle = 'Parametres - Administration';
        $user = GrvController::findUser(Security::currentUserId());
        require __DIR__ . '/../views/grv/admin_settings.php';
        $routeHandled = true;
        break;

    case 'grv_admin_create':
        GrvController::createAppointment(true);
        $routeHandled = true;
        break;
    case 'grv_admin_update':
        GrvController::updateAppointment(true);
        $routeHandled = true;
        break;
    case 'grv_admin_delete':
        http_response_code(403);
        die('Acces refuse : la suppression est desactivee.');
    case 'grv_admin_status':
        GrvController::updateAppointmentStatus();
        $routeHandled = true;
        break;
    case 'grv_admin_reminder_create':
        GrvController::createReminder(true);
        $routeHandled = true;
        break;
    case 'grv_admin_reminder_update':
        GrvController::updateReminder(true);
        $routeHandled = true;
        break;
    case 'grv_admin_reminder_delete':
        http_response_code(403);
        die('Acces refuse : la suppression est desactivee.');
    case 'grv_admin_doctor_save':
        GrvController::saveDoctor();
        $routeHandled = true;
        break;
    case 'grv_admin_doctor_delete':
        http_response_code(403);
        die('Acces refuse : la suppression est desactivee.');
    case 'grv_admin_location_save':
        GrvController::saveDoctorLocation();
        $routeHandled = true;
        break;
    case 'grv_admin_location_delete':
        http_response_code(403);
        die('Acces refuse : la suppression est desactivee.');
    case 'grv_admin_patient_status':
        GrvController::updatePatientStatus();
        $routeHandled = true;
        break;
}


